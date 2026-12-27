/**
 * Header menu: desktop dropdowns and mega menu, the "more" item, and the phone drawer.
 */
(function () {
	'use strict';

	const nav = document.querySelector('.main-header-menu');
	const list = nav && nav.querySelector(':scope > ul');

	if (list) {
		initDesktop(nav, list);
	}
	initDrawer();

	function initDesktop(nav, list) {
		const OPEN_DELAY = 90;
		const CLOSE_DELAY = 220;
		const timers = new WeakMap();
		const linkOf = (item) => item.querySelector(':scope > a');
		const panelOf = (item) => item.querySelector(':scope > .sub-menu, :scope > .tno-megamenu-dropdown');
		const parents = () => nav.querySelectorAll('li.menu-item-has-children');

		function setOpen(item, open) {
			clearTimeout(timers.get(item));
			if (!item.isConnected || item.classList.contains('is-open') === open) return;
			item.classList.toggle('is-open', open);
			linkOf(item).setAttribute('aria-expanded', String(open));

			if (!open) {
				item.querySelectorAll('li.is-open').forEach((child) => setOpen(child, false));
				return;
			}
			[...item.parentElement.children].forEach((other) => {
				if (other !== item && other.classList.contains('is-open')) setOpen(other, false);
			});
			fit(item);
		}

		// Keep a panel inside the window.
		function fit(item) {
			const panel = panelOf(item);
			if (!panel) return;
			if (panel.classList.contains('sub-menu') && item.parentElement !== list) {
				panel.classList.remove('is-flipped');
				panel.classList.toggle('is-flipped', item.getBoundingClientRect().left - panel.offsetWidth < 8);
				return;
			}
			if (panel.classList.contains('sub-menu')) {
				panel.style.right = '';
				const overflow = 8 - (item.getBoundingClientRect().right - panel.offsetWidth);
				if (overflow > 0) panel.style.right = -overflow + 'px';
			}
		}

		function later(item, open) {
			clearTimeout(timers.get(item));
			timers.set(item, setTimeout(() => setOpen(item, open), open ? OPEN_DELAY : CLOSE_DELAY));
		}

		function closeAll() {
			nav.querySelectorAll('li.is-open').forEach((item) => setOpen(item, false));
		}

		function bind(item) {
			const link = linkOf(item);
			if (!link || !panelOf(item)) return;
			link.setAttribute('aria-haspopup', 'true');
			link.setAttribute('aria-expanded', 'false');
			if (!link.hasAttribute('href')) {
				link.tabIndex = 0;
				link.setAttribute('role', 'button');
			}

			item.addEventListener('pointerenter', (event) => event.pointerType === 'mouse' && later(item, true));
			item.addEventListener('pointerleave', (event) => event.pointerType === 'mouse' && later(item, false));

			// Touch: the first tap opens the panel, the second follows the link.
			let touch = false;
			link.addEventListener('pointerdown', (event) => { touch = event.pointerType !== 'mouse'; });
			link.addEventListener('click', (event) => {
				const href = link.getAttribute('href');
				const isPlaceholder = !href || href === '#';
				const isOpen = item.classList.contains('is-open');
				if (isPlaceholder || (touch && !isOpen)) {
					event.preventDefault();
					setOpen(item, touch || event.detail === 0 ? !isOpen : true);
				}
				touch = false;
			});
		}

		parents().forEach(bind);

		// Mega menu tabs. A short delay lets the pointer cross other tabs on its way to the columns.
		nav.querySelectorAll('.tno-megamenu-dropdown').forEach((panel) => {
			let timer;
			const show = (tab) => {
				panel.querySelectorAll('.tno-mm-tab-item').forEach((other) => other.classList.toggle('active', other === tab));
				panel.querySelectorAll('.tno-mm-panel').forEach((box) => box.classList.toggle('active', box.id === tab.dataset.tabTarget));
			};
			panel.querySelectorAll('.tno-mm-tab-item').forEach((tab) => {
				tab.addEventListener('pointerenter', (event) => {
					clearTimeout(timer);
					if (event.pointerType === 'mouse') timer = setTimeout(show, 100, tab);
				});
				tab.addEventListener('pointerleave', () => clearTimeout(timer));
				tab.addEventListener('focusin', () => show(tab));
				let touch = false;
				tab.addEventListener('pointerdown', (event) => { touch = event.pointerType !== 'mouse' && !tab.classList.contains('active'); });
				tab.addEventListener('click', (event) => {
					if (touch) event.preventDefault();
					touch = false;
					show(tab);
				});
			});
		});

		nav.addEventListener('keydown', (event) => {
			const item = event.target.closest('li.menu-item-has-children');

			if (event.key === 'Escape') {
				const open = event.target.closest('li.is-open');
				if (open) {
					event.stopPropagation();
					linkOf(open).focus();
					setOpen(open, false);
				}
				return;
			}

			const row = [...list.children].find((li) => li.contains(event.target));
			const onTop = row && linkOf(row) === event.target;

			if (onTop && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
				const next = event.key === 'ArrowLeft' ? row.nextElementSibling : row.previousElementSibling;
				if (next) {
					event.preventDefault();
					linkOf(next).focus();
				}
				return;
			}
			const opensHere = item && linkOf(item) === event.target;
			const isPlaceholder = opensHere && !event.target.getAttribute('href');
			if (opensHere && ((onTop && event.key === 'ArrowDown') || (!onTop && event.key === 'ArrowLeft') || (isPlaceholder && (event.key === 'Enter' || event.key === ' ')))) {
				event.preventDefault();
				setOpen(item, true);
				const first = panelOf(item).querySelector('a');
				if (first) requestAnimationFrame(() => first.focus());
				return;
			}
			if (!onTop && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
				const li = event.target.closest('li');
				const next = li && (event.key === 'ArrowDown' ? li.nextElementSibling : li.previousElementSibling);
				const link = next && next.querySelector('a');
				if (link) {
					event.preventDefault();
					link.focus();
				}
			}
		});

		nav.addEventListener('focusout', (event) => {
			nav.querySelectorAll('li.is-open').forEach((item) => {
				if (event.relatedTarget && !item.contains(event.relatedTarget)) setOpen(item, false);
			});
		});
		document.addEventListener('pointerdown', (event) => {
			if (!nav.contains(event.target)) closeAll();
		});
		document.addEventListener('keydown', (event) => event.key === 'Escape' && closeAll());

		// Items that do not fit in one line go into "more".
		const more = document.createElement('li');
		more.className = 'menu-item menu-item-has-children tno-menu-more';
		more.innerHTML = '<a>بیشتر<svg class="tno-menu-chevron" width="12" height="7" viewBox="0 0 12 7" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 1l5 5 5-5"/></svg></a><ul class="sub-menu"></ul>';
		const moreList = more.lastElementChild;
		bind(more);

		function arrange() {
			if (!nav.clientWidth) return;
			closeAll();
			clearTimeout(timers.get(more));
			while (moreList.firstElementChild) list.insertBefore(moreList.firstElementChild, more.parentElement ? more : null);
			more.remove();

			const fits = () => {
				const last = list.lastElementChild;
				return !last || last.getBoundingClientRect().left >= nav.getBoundingClientRect().left - 1;
			};
			if (fits()) return;
			list.append(more);
			while (!fits() && list.children.length > 2) {
				moreList.prepend(more.previousElementSibling);
			}
		}

		arrange();
		let width = nav.clientWidth;
		new ResizeObserver(() => {
			if (nav.clientWidth !== width) {
				width = nav.clientWidth;
				arrange();
			}
		}).observe(nav);
		if (document.fonts && document.fonts.status !== 'loaded') document.fonts.ready.then(arrange);

		nav.classList.add('is-ready');
	}

	function initDrawer() {
		const menu = document.getElementById('tno-mobile-menu');
		const toggle = document.querySelector('.c-header__menu-btn');
		const overlay = document.querySelector('.tno-mobile-menu__overlay');
		if (!menu || !toggle) return;

		const isOpen = () => document.body.classList.contains('tno-menu-open');

		function setOpen(open) {
			if (open === isOpen()) return;
			document.body.classList.toggle('tno-menu-open', open);
			menu.inert = !open;
			toggle.setAttribute('aria-expanded', String(open));
			(open ? menu.querySelector('.tno-mobile-menu__close') : toggle).focus({ preventScroll: true });
		}

		toggle.addEventListener('click', () => setOpen(!isOpen()));
		overlay && overlay.addEventListener('click', () => setOpen(false));
		menu.querySelector('.tno-mobile-menu__close').addEventListener('click', () => setOpen(false));
		window.matchMedia('(min-width: 769px)').addEventListener('change', (event) => event.matches && setOpen(false));

		document.addEventListener('keydown', (event) => {
			if (!isOpen()) return;
			if (event.key === 'Escape') setOpen(false);
			if (event.key !== 'Tab') return;
			const stops = [...menu.querySelectorAll('a[href], button')].filter((el) => el.checkVisibility({ visibilityProperty: true }));
			const edge = event.shiftKey ? stops[0] : stops[stops.length - 1];
			if (document.activeElement === edge) {
				event.preventDefault();
				(event.shiftKey ? stops[stops.length - 1] : stops[0]).focus();
			}
		});

		menu.addEventListener('click', (event) => {
			const link = event.target.closest('a');
			const row = event.target.closest('.tno-dm-row');
			const button = row && row.querySelector('.tno-dm-toggle');
			const href = link && link.getAttribute('href');

			if (link && href && href !== '#') {
				if (href.includes('#')) setOpen(false);
				return;
			}
			if (!button) return;
			event.preventDefault();
			const item = row.parentElement;
			const open = !item.classList.contains('is-open');
			[...item.parentElement.children].forEach((other) => {
				if (other !== item && other.classList.contains('is-open')) {
					other.classList.remove('is-open');
					other.querySelector(':scope > .tno-dm-row .tno-dm-toggle').setAttribute('aria-expanded', 'false');
				}
			});
			item.classList.toggle('is-open', open);
			button.setAttribute('aria-expanded', String(open));
		});
	}
}());
