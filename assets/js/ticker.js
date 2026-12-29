/*
 * Animated product sliders.
 *   flow: the cards pass by at a constant speed.
 *   step: one card at a time stops in the middle, grows and lights up.
 * The cards are copied until they fill the view, so the row never ends.
 * With several rows (--rows) the cards fill one column after another and a column moves as one piece.
 */
(() => {
	'use strict';

	const MOVE = 550;
	const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
	const ease = (t) => (t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

	function start(root) {
		if (root.dataset.ready) return;
		root.dataset.ready = '1';

		const view = root.querySelector('.tno-ticker__view');
		const track = root.querySelector('.tno-ticker__track');
		const own = [...track.children];
		if (!own.length) return;

		const step = root.dataset.mode === 'step';
		const flip = root.matches('.is-flip.has-layout');
		const side = root.dataset.direction === 'right' ? 1 : -1;
		const speed = Number(root.dataset.speed) || 60;
		const delay = (Number(root.dataset.delay) || 1.5) * 1000;

		let items = own;
		let rows = 0;
		let heads = own; // First card of every column in one set.
		let loop = 0; // Width of one set of cards.
		let pos = 0; // How far the row has moved, always below one loop.
		let index = 0; // Column in the middle (step).
		let slide = null; // Running move: { from, to, time }.
		let wait = 0;
		let last = 0;
		let frame = 0;
		let seen = false;
		let held = false; // Mouse over the cards, or a card has the focus.
		let drag = null;

		const wrap = (value) => ((value % loop) + loop) % loop;
		const paint = () => { track.style.transform = `translate3d(${side * pos}px,0,0)`; };
		const start0 = (el) => (side < 0 ? el.offsetLeft : track.offsetWidth - el.offsetLeft - el.offsetWidth);
		const middle = (i) => start0(heads[i]) + heads[i].offsetWidth / 2 - view.clientWidth / 2;
		const column = (i) => Math.floor(i / rows);

		/* Mark the card in the middle: it grows (near) and lights up (lit). */
		function mark(lit, still) {
			if (!step) return;
			const centre = view.clientWidth / 2 + (slide ? slide.to : pos);
			let best = null;
			items.forEach((el, i) => {
				if (i % rows) return;
				const away = Math.abs(start0(el) + el.offsetWidth / 2 - centre);
				if (!best || away < best.away) best = { column: column(i), away };
			});
			if (still) root.classList.add('is-still');
			items.forEach((el, i) => {
				el.classList.toggle('is-near', column(i) === best.column);
				el.classList.toggle('is-lit', lit && column(i) === best.column);
			});
			if (still) {
				void root.offsetWidth;
				root.classList.remove('is-still');
			}
		}

		/* Copy the cards until there are enough of them. One set ends with a full column: the first cards fill it up. */
		function fill(count, set) {
			while (items.length < count) {
				const i = items.length;
				const copy = own[(i % set) % own.length].cloneNode(true);
				copy.setAttribute('aria-hidden', 'true');
				copy.classList.remove('is-near', 'is-lit');
				copy.querySelectorAll('a').forEach((a) => { a.tabIndex = -1; });
				track.appendChild(copy);
				items.push(copy);
			}
			items.forEach((el, i) => {
				el.style.setProperty('--row', i % rows);
				// Every second card is upside down, across and down.
				if (flip) el.firstElementChild.classList.toggle('is-reversed', (column(i) + i % rows) % 2 === 1);
			});
		}

		function measure() {
			if (root.classList.contains('is-bleed')) root.style.setProperty('--edge', `${document.documentElement.clientWidth}px`);
			const width = view.clientWidth;
			if (!width) return;
			const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
			const now = Math.max(1, parseInt(getComputedStyle(root).getPropertyValue('--rows'), 10) || 1);
			if (now !== rows) {
				rows = now;
				items.slice(own.length).forEach((el) => el.remove());
				items = [...own];
				index = 0;
			}
			const set = Math.ceil(own.length / rows) * rows;
			fill(set, set);
			heads = items.slice(0, set).filter((el, i) => i % rows === 0);
			loop = heads.reduce((sum, el) => sum + el.offsetWidth + gap, 0);

			// A step may start just before the end of a loop and go one card on.
			fill((Math.ceil((width + heads[0].offsetWidth * 2 + gap * 2) / loop) + 1) * set, set);

			slide = null;
			pos = wrap(step ? middle(index) : pos);
			paint();
			mark(true, true);
			wait = 0;
			last = performance.now();
			run();
		}

		function go(to) {
			slide = { from: pos, to, time: 0 };
			mark(false);
		}

		/* One card on (1) or back (-1). */
		function turn(way) {
			const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
			if (step) {
				if (slide) return;
				const next = (index + way + heads.length) % heads.length;
				const size = (heads[index].offsetWidth + heads[next].offsetWidth) / 2 + gap;
				if (way < 0 && pos < size) {
					pos += loop;
					paint();
					mark(true, true);
				}
				index = next;
				go(pos + way * size);
			} else {
				const size = heads[0].offsetWidth + gap;
				const base = slide ? slide.to : pos;
				if (way < 0 && base < size) {
					pos += loop;
					go(base + loop - size);
				} else {
					go(base + way * size);
				}
			}
		}

		function tick(now) {
			frame = 0;
			if (!root.isConnected || !loop) return;
			const time = Math.min(64, now - last);
			last = now;

			if (slide) {
				slide.time += time;
				const part = Math.min(1, slide.time / MOVE);
				pos = slide.from + (slide.to - slide.from) * ease(part);
				if (part === 1) {
					const jumped = pos >= loop || pos < 0;
					pos = wrap(pos);
					slide = null;
					wait = 0;
					paint();
					if (jumped && step) mark(false, true);
					mark(true);
				}
				paint();
			} else if (!drag && !held && !calm.matches) {
				if (step) {
					wait += time;
					if (wait >= delay) turn(1);
				} else {
					pos = wrap(pos + speed * time / 1000);
					paint();
				}
			}
			run();
		}

		function run() {
			if (!frame && seen) frame = requestAnimationFrame(tick);
		}

		/* ---- Swipe ---- */
		view.addEventListener('pointerdown', (event) => {
			if (event.button !== 0 || !loop) return;
			slide = null;
			drag = { id: event.pointerId, x: event.clientX, from: pos, moved: false };
		});
		view.addEventListener('pointermove', (event) => {
			if (!drag || event.pointerId !== drag.id) return;
			const by = event.clientX - drag.x;
			if (!drag.moved) {
				if (Math.abs(by) < 6) return;
				drag.moved = true;
				view.setPointerCapture(event.pointerId);
				root.classList.add('is-dragging');
				items.forEach((el) => el.classList.remove('is-near', 'is-lit'));
			}
			pos = wrap(drag.from + side * by);
			paint();
		});
		const drop = (event) => {
			if (!drag || event.pointerId !== drag.id) return;
			const { moved } = drag;
			drag = null;
			root.classList.remove('is-dragging');
			if (!step) return;
			if (!moved) {
				if (pos !== wrap(middle(index))) measure();
				return;
			}
			// Settle on the nearest card.
			let best = null;
			heads.forEach((el, i) => {
				const away = wrap(middle(i) - pos + loop / 2) - loop / 2;
				if (!best || Math.abs(away) < Math.abs(best.away)) best = { i, away };
			});
			index = best.i;
			if (pos + best.away < 0) pos += loop;
			paint();
			go(pos + best.away);
		};
		view.addEventListener('pointerup', drop);
		view.addEventListener('pointercancel', drop);
		// The click that ends a swipe opens no product.
		let swiped = 0;
		view.addEventListener('lostpointercapture', () => { swiped = performance.now(); });
		view.addEventListener('click', (event) => {
			if (performance.now() - swiped < 80 && swiped) {
				event.preventDefault();
				event.stopPropagation();
			}
		}, true);
		view.addEventListener('dragstart', (event) => event.preventDefault());

		/* ---- Pause ---- */
		if (root.dataset.pause === '1') {
			root.addEventListener('pointerenter', (event) => { if (event.pointerType === 'mouse') held = true; });
			root.addEventListener('pointerleave', () => { held = root.contains(document.activeElement) && document.activeElement.matches(':focus-visible'); });
		}
		root.addEventListener('focusin', (event) => {
			if (!event.target.matches(':focus-visible')) return;
			held = true;
			const i = own.findIndex((el) => el.contains(event.target));
			if (i < 0) return;
			index = column(i);
			slide = null;
			// Nothing stands before the first card, so it may stay beside the middle.
			pos = Math.max(0, middle(index));
			paint();
			items.forEach((el, j) => ['is-near', 'is-lit'].forEach((name) => el.classList.toggle(name, step && column(j) === index)));
		});
		root.addEventListener('focusout', (event) => {
			if (root.contains(event.relatedTarget)) return;
			held = false;
			if (step) measure();
		});

		root.addEventListener('click', (event) => {
			const button = event.target.closest('[data-ticker-step]');
			if (button && loop) turn((button.dataset.tickerStep === 'left') === (side < 0) ? 1 : -1);
		});

		new ResizeObserver(measure).observe(view);
		new IntersectionObserver((entries) => {
			seen = entries[entries.length - 1].isIntersecting;
			last = performance.now();
			run();
		}, { rootMargin: '100px 0px' }).observe(root);
	}

	const all = (scope) => scope.querySelectorAll('.tno-ticker').forEach(start);

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => all(document));
	else all(document);

	// The Elementor editor prints the widget again after every change.
	const hook = () => ['tno_flash_deal', 'trendino_products', 'tno_carousel'].forEach((name) => {
		window.elementorFrontend.hooks.addAction(`frontend/element_ready/${name}.default`, ($scope) => all($scope[0]));
	});
	if (window.elementorFrontend && window.elementorFrontend.hooks) hook();
	else if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', hook);
})();
