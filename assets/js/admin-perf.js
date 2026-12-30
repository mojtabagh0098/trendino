/** «سرعت» in the theme settings: the checks and the work on old pictures. Server side: inc/performance.php. */
(() => {
	'use strict';

	const cfg = window.tnoSettingsConfig;
	const app = document.getElementById('tno-settings-app');
	const box = document.getElementById('tno-perf');
	if (!cfg || !app || !box) return;

	const part = (name) => box.querySelector(`[data-perf-${name}]`);
	const list = part('list');
	const images = part('images');
	const run = part('run');
	const again = part('check');
	const digits = (n) => Number(n).toLocaleString('fa-IR', { useGrouping: false });
	const ICONS = { ok: 'yes', warn: 'warning', info: 'info-outline' };
	let total = 0;
	let working = false;
	let checked = false;

	const call = async (action) => {
		const body = new FormData();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		const response = await fetch(cfg.ajaxUrl || window.ajaxurl, { method: 'POST', body, credentials: 'same-origin' });
		const json = await response.json();
		if (!json.success) throw new Error(json.data?.message || '');
		return json.data;
	};

	const progress = (left, text) => {
		total = Math.max(total, left);
		images.hidden = !total;
		part('bar').style.width = `${total ? Math.round(((total - left) / total) * 100) : 100}%`;
		part('text').textContent = text || (left ? `${digits(left)} تصویر باقی مانده است.` : 'همه تصویرها بهینه شدند.');
		run.hidden = !left;
	};

	const check = async () => {
		checked = true;
		again.disabled = true;
		try {
			const data = await call('tno_perf_check');
			list.replaceChildren(...data.checks.map(({ state, text }) => {
				const item = document.createElement('li');
				item.className = `is-${state}`;
				const icon = document.createElement('span');
				icon.className = `dashicons dashicons-${ICONS[state]}`;
				icon.setAttribute('aria-hidden', 'true');
				item.append(icon, text.replace(/\d+/g, digits));
				return item;
			}));
			if (!working) progress(data.left);
		} catch (error) {
			list.textContent = error.message || 'بررسی انجام نشد. دوباره امتحان کنید.';
		}
		again.disabled = false;
	};

	const work = async () => {
		working = true;
		run.textContent = 'توقف';
		let failures = 0;
		while (working) {
			try {
				const { left } = await call('tno_perf_images');
				failures = 0;
				progress(left);
				if (!left) break;
			} catch (error) {
				// One picture can be too much for the server; the next call goes on with the one after it.
				failures++;
				if (failures > 3) {
					part('text').textContent = error.message || 'سرور پاسخ نداد. کمی بعد دوباره امتحان کنید؛ کار از همان‌جا ادامه پیدا می‌کند.';
					break;
				}
			}
		}
		const finished = working;
		working = false;
		run.textContent = 'بهینه‌سازی همین حالا';
		if (finished) check();
	};

	run.addEventListener('click', () => {
		if (working) working = false;
		else work();
	});
	again.addEventListener('click', check);
	app.addEventListener('tno:saved', ({ detail }) => {
		if (detail.tab === 'perf') {
			total = 0;
			check();
		}
	});

	// The checks take some seconds, so they start when the tab comes into view.
	new IntersectionObserver((entries) => {
		if (!checked && entries.some((entry) => entry.isIntersecting)) check();
	}).observe(box);
})();
