/** Web app: registers the service worker and offers the installation on phones. Settings: inc/pwa.php. */
(() => {
	'use strict';

	const cfg = window.tnoPwa;
	if (!cfg) return;

	const agent = navigator.userAgent;
	const installed = matchMedia('(display-mode: standalone), (display-mode: minimal-ui)').matches || navigator.standalone === true;
	const isPhone = matchMedia('(max-width: 767px)').matches;
	const isApple = /iphone|ipad|ipod/i.test(agent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
	// The browsers inside other apps cannot install anything.
	const isInsideApp = /instagram|fban|fbav|telegram|line\//i.test(agent);
	const links = [...document.querySelectorAll('a[href$="#install-app"]')];
	const KEY = 'tno-pwa';

	const read = () => {
		try {
			return JSON.parse(localStorage.getItem(KEY)) || {};
		} catch (error) {
			return {};
		}
	};
	const write = (change) => {
		try {
			localStorage.setItem(KEY, JSON.stringify({ ...read(), ...change }));
		} catch (error) { /* Private window: the card may come again. */ }
	};

	if ('serviceWorker' in navigator) {
		const register = () => navigator.serviceWorker.register(cfg.sw, { scope: cfg.scope }).catch(() => {});
		if (document.readyState === 'complete') register();
		else addEventListener('load', register);
	}
	if (installed) {
		links.forEach((link) => {
			link.hidden = true;
			link.style.display = 'none';
		});
		return;
	}

	const views = Math.min((read().views || 0) + 1, 999);
	write({ views });

	let question = null; // The installation dialog the browser has ready.
	let card = null;

	const close = (days) => {
		if (days) write({ until: Date.now() + days * 864e5 });
		if (!card) return;
		card.remove();
		card = null;
	};

	const ask = async () => {
		const ready = question;
		question = null;
		close(0);
		ready.prompt();
		const { outcome } = await ready.userChoice;
		write({ until: Date.now() + (outcome === 'accepted' ? 3650 : cfg.days) * 864e5 });
	};

	const el = (tag, className, text) => {
		const node = document.createElement(tag);
		node.className = className;
		if (text) node.textContent = text;
		return node;
	};

	const loadStyle = () => new Promise((resolve) => {
		if (document.getElementById('tno-pwa-css')) return resolve();
		const link = el('link', '');
		link.id = 'tno-pwa-css';
		link.rel = 'stylesheet';
		link.href = cfg.css;
		link.onload = resolve;
		link.onerror = resolve;
		document.head.append(link);
	});

	/** Height of the bar at the bottom of the screen, so that the card does not cover it. */
	const barHeight = () => {
		const bar = document.elementFromPoint(innerWidth / 2, innerHeight - 6)?.closest('.tno-tabbar, .tno-pdp-sticky');
		return bar ? Math.round(innerHeight - bar.getBoundingClientRect().top) : 0;
	};

	const show = async () => {
		if (card) return;
		card = el('section', 'tno-pwa-card');
		const current = card;
		await loadStyle();
		if (card !== current) return;

		const canAsk = Boolean(question);
		const how = isApple
			? 'دکمه اشتراک‌گذاری مرورگر را بزنید و «\u2068Add to Home Screen\u2069» را انتخاب کنید.'
			: 'از منوی مرورگر، «نصب برنامه» یا «افزودن به صفحه اصلی» را انتخاب کنید.';
		const head = el('div', 'tno-pwa-card__head');
		if (cfg.icon) {
			const icon = el('img', 'tno-pwa-card__icon');
			icon.src = cfg.icon;
			icon.alt = '';
			icon.width = 52;
			icon.height = 52;
			head.append(icon);
		}
		const words = el('div', 'tno-pwa-card__words');
		words.append(el('strong', '', cfg.title), el('p', '', canAsk ? cfg.text : how));
		head.append(words);

		const buttons = el('div', 'tno-pwa-card__buttons');
		if (canAsk) {
			const yes = el('button', 'tno-pwa-card__yes', cfg.button);
			yes.type = 'button';
			yes.addEventListener('click', ask);
			buttons.append(yes);
		}
		const no = el('button', 'tno-pwa-card__no', canAsk ? 'فعلاً نه' : 'متوجه شدم');
		no.type = 'button';
		no.addEventListener('click', () => close(cfg.days));
		buttons.append(no);

		card.setAttribute('aria-label', cfg.title);
		card.append(head, buttons);
		card.style.setProperty('--bar', `${barHeight()}px`);
		document.body.append(card);
	};

	const offer = () => {
		if (!cfg.prompt || !isPhone || isInsideApp || views < cfg.views || (read().until || 0) > Date.now()) return;
		setTimeout(show, 3000);
	};

	addEventListener('beforeinstallprompt', (event) => {
		// Without a card or a link of ours the browser goes on with its own hint.
		if (!links.length && !(cfg.prompt && isPhone)) return;
		event.preventDefault();
		question = event;
		offer();
	});
	addEventListener('appinstalled', () => close(3650));
	if (isApple) offer();

	document.addEventListener('click', (event) => {
		if (!event.target.closest?.('a[href$="#install-app"]')) return;
		event.preventDefault();
		if (question) ask();
		else show();
	});
})();
