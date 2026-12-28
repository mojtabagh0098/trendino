(() => {
	'use strict';

	const cfg = window.tnoSettingsConfig;
	const app = document.getElementById('tno-settings-app');
	const testBox = document.getElementById('tno-sms-test');
	if (!cfg || !app || !testBox) return;

	const byId = (id) => document.getElementById(id);
	const form = testBox.closest('form');
	const backup = byId('tno-sms-backup');
	const via = byId('tno-sms-via');
	const phone = byId('tno-sms-phone');
	const result = byId('tno-sms-test-result');
	const areas = { main: byId('tno-sms-main'), backup: byId('tno-sms-second'), rest: byId('tno-sms-rest') };
	const chosen = () => form.querySelector('input[name="sms[provider]"]:checked').value;

	const el = (tag, className, text) => {
		const node = document.createElement(tag);
		if (className) node.className = className;
		if (text) node.textContent = text;
		return node;
	};

	/* ---- Which services are open ---- */
	const arrange = () => {
		const main = chosen();
		if (backup.value === main) backup.value = '';
		[...backup.options].forEach((option) => {
			option.disabled = option.value === main;
		});
		form.querySelectorAll('.tno-sms-panel').forEach((panel) => {
			const id = panel.dataset.gateway;
			const area = id === main ? areas.main : (id === backup.value ? areas.backup : areas.rest);
			if (panel.parentElement !== area) area.append(panel);
		});
		via.hidden = !backup.value;
		if (!backup.value) via.querySelector('select').value = 'main';
	};
	form.addEventListener('change', (e) => {
		if (e.target.name === 'sms[provider]' || e.target === backup) {
			arrange();
			result.hidden = true;
		}
	});
	arrange();

	/* ---- Pattern text follows the name of the variable ---- */
	form.addEventListener('input', (e) => {
		if (!e.target.matches('[data-param]')) return;
		const variable = e.target.closest('.tno-sms-message').querySelector('[data-var]');
		variable.textContent = variable.dataset.var.replace('{p}', e.target.value.replace(/[%#{}[\]\s]/g, '') || e.target.placeholder);
	});

	form.addEventListener('click', async (e) => {
		const eye = e.target.closest('.tno-sms-eye');
		if (eye) {
			const input = eye.parentElement.querySelector('input');
			const isShown = input.type === 'password';
			input.type = isShown ? 'text' : 'password';
			eye.setAttribute('aria-pressed', String(isShown));
			eye.firstElementChild.className = `dashicons dashicons-${isShown ? 'hidden' : 'visibility'}`;
		}
		const copy = e.target.closest('[data-copy]');
		if (copy) {
			const sample = copy.parentElement.querySelector('[data-sample]');
			const old = 'کپی متن';
			try {
				await navigator.clipboard.writeText(sample.textContent);
				copy.textContent = 'کپی شد';
			} catch (_) {
				// Without HTTPS there is no clipboard: select the text instead.
				getSelection().selectAllChildren(sample);
				copy.textContent = 'انتخاب شد؛ Ctrl+C را بزنید';
			}
			setTimeout(() => { copy.textContent = old; }, 2500);
		}
		const check = e.target.closest('[data-check]');
		if (check) runCheck(check);
	});

	/* ---- Requests ---- */
	const request = async (action, extra = {}) => {
		const body = new FormData(form);
		body.set('action', action);
		body.set('nonce', cfg.nonce);
		Object.entries(extra).forEach(([key, value]) => body.set(key, value));
		const res = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
		let json = null;
		try {
			json = await res.json();
		} catch (_) { /* Handled below. */ }
		if (json?.success) return json.data;
		const expired = res.status === 403 && !json?.data?.message;
		const error = new Error(json?.data?.message || (expired ? 'صفحه منقضی شده است. آن را دوباره باز کنید.' : 'سایت پاسخ درستی نداد. دوباره امتحان کنید.'));
		error.field = json?.data?.field;
		throw error;
	};
	const during = async (button, text, work) => {
		const label = button.querySelector('span:last-child');
		const old = label.textContent;
		button.disabled = true;
		button.classList.add('is-loading');
		label.textContent = text;
		try {
			await work();
		} finally {
			button.disabled = false;
			button.classList.remove('is-loading');
			label.textContent = old;
		}
	};
	const messageOf = (error) => (error instanceof TypeError ? 'ارتباط با سایت برقرار نشد. اینترنت خود را بررسی کنید.' : error.message);

	const icons = { ok: 'yes-alt', info: 'info-outline', warn: 'warning', fail: 'dismiss' };
	function runCheck(button) {
		const list = button.parentElement.querySelector('.tno-sms-checks');
		const show = (rows) => {
			list.replaceChildren(...rows.map((row) => {
				const li = el('li', `is-${row.state}`);
				const icon = el('span', `dashicons dashicons-${icons[row.state]}`);
				icon.setAttribute('aria-hidden', 'true');
				const box = el('div');
				box.append(el('strong', '', row.label), el('p', '', row.text));
				if (row.detail) box.append(el('small', '', row.detail));
				li.append(icon, box);
				return li;
			}));
			list.hidden = false;
		};
		during(button, 'در حال بررسی ...', async () => {
			try {
				show((await request('tno_sms_check', { gateway: button.closest('.tno-sms-panel').dataset.gateway })).rows);
			} catch (error) {
				show([{ state: 'fail', label: 'بررسی انجام نشد', text: messageOf(error) }]);
			}
		});
	}

	const showResult = (state, title, text, detail, note) => {
		result.className = `tno-sms-result is-${state}`;
		result.replaceChildren(el('strong', '', title));
		if (text) result.append(el('p', '', text));
		if (detail) result.append(el('small', '', detail));
		if (note) result.append(el('p', 'tno-sms-unsaved', note));
		result.hidden = false;
	};
	const send = byId('tno-sms-send');
	send.addEventListener('click', () => {
		const isBackup = !via.hidden && via.querySelector('select').value === 'backup';
		during(send, 'در حال ارسال ...', async () => {
			try {
				const data = await request('tno_sms_test', {
					gateway: isBackup ? backup.value : chosen(),
					message: byId('tno-sms-message').value,
					phone: phone.value,
				});
				showResult(
					data.ok ? 'ok' : 'fail',
					data.title,
					data.text,
					data.detail,
					data.saved ? '' : 'این تست با مقدارهایی انجام شد که هنوز ذخیره نکرده‌اید.'
				);
				byId('tno-sms-log').innerHTML = data.log;
				showStatus(data.status);
			} catch (error) {
				showResult('fail', 'تست انجام نشد', messageOf(error));
				if (error.field === 'phone') phone.focus();
			}
		});
	});
	phone.addEventListener('keydown', (e) => {
		if (e.key !== 'Enter') return;
		// Enter here means «send the test», not «save the settings».
		e.preventDefault();
		if (!send.disabled) send.click();
	});

	byId('tno-sms-clear').addEventListener('click', async () => {
		if (!window.confirm('گزارش پیامک‌ها پاک شود؟')) return;
		try {
			byId('tno-sms-log').innerHTML = (await request('tno_sms_clear_log')).log;
		} catch (error) {
			window.alert(messageOf(error));
		}
	});

	/* ---- State ---- */
	const looks = {
		ok: ['ready', 'yes-alt', 'is-ok'],
		custom: ['ready', 'admin-plugins', 'is-ok'],
		error: ['error', 'warning', 'is-error'],
	};
	function showStatus(status) {
		if (!status) return;
		const [banner, icon, dot] = looks[status.state] || ['warning', 'info-outline', 'is-warn'];
		const box = byId('tno-sms-status-banner');
		box.className = `tno-alert ${banner}`;
		box.querySelector('.dashicons').className = `dashicons dashicons-${icon}`;
		byId('tno-sms-status-title').textContent = status.title;
		byId('tno-sms-status-desc').textContent = status.text;
		const nav = byId('tno-sms-nav-dot');
		nav.className = `tno-nav-badge ${dot}`;
		nav.title = status.title;
	}

	app.addEventListener('tno:saved', ({ detail }) => {
		showStatus(detail.sms);
		if (detail.tab !== 'sms') return;
		form.querySelectorAll('.tno-sms-gateway').forEach((card) => {
			card.querySelector('em').hidden = !detail.sms?.ready.includes(card.querySelector('input').value);
		});
		// The key itself never comes back to the page.
		form.querySelectorAll('.tno-sms-secret').forEach((box) => {
			const input = box.querySelector('input');
			const meta = box.parentElement.querySelector('[data-saved-key]');
			const clear = meta.querySelector('input');
			if (input.value.trim()) meta.hidden = false;
			else if (clear.checked) meta.hidden = true;
			input.value = '';
			input.placeholder = meta.hidden ? '' : '••••••••••••';
			clear.checked = false;
		});
	});
})();
