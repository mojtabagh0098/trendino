(() => {
	'use strict';

	const cfg = window.tnoSettingsConfig || { ajaxUrl: '', nonce: '', baseUrl: '', activeTab: 'auth', sections: {} };

	document.addEventListener('DOMContentLoaded', () => {
		const app = document.getElementById('tno-settings-app');
		if (!app) return;

		const navButtons = app.querySelectorAll('[data-tno-tab]');
		const panels = app.querySelectorAll('[data-tab-panel]');
		const crumbEl = document.getElementById('tno-head-crumb');
		const titleEl = document.getElementById('tno-head-title');
		const descEl = document.getElementById('tno-head-desc');
		const iconEl = document.getElementById('tno-head-icon');
		const smsBanner = document.getElementById('tno-sms-status-banner');
		const jumpSmsBtn = document.getElementById('tno-jump-sms-btn');
		const toastEl = document.getElementById('tno-settings-toast');

		let toastTimer = null;

		function showToast(msg, type = 'success') {
			if (!toastEl) return;
			toastEl.hidden = false;
			toastEl.className = `tno-toast is-${type}`;
			toastEl.textContent = msg;
			clearTimeout(toastTimer);
			toastTimer = setTimeout(() => {
				toastEl.hidden = true;
			}, 3600);
		}

		/* ----------------------------------------------------------------------
		   1. Instant Client-Side Tab Switching (Zero Page Reload)
		   ---------------------------------------------------------------------- */
		function switchTab(tabId) {
			const meta = cfg.sections[tabId];
			if (!meta) return;

			navButtons.forEach((btn) => {
				const isMatch = btn.dataset.tnoTab === tabId;
				btn.classList.toggle('is-active', isMatch);
				btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
			});

			panels.forEach((panel) => {
				const isMatch = panel.dataset.tabPanel === tabId;
				panel.hidden = !isMatch;
				panel.classList.toggle('is-active', isMatch);
			});

			if (crumbEl) crumbEl.textContent = meta.title;
			if (titleEl) titleEl.textContent = meta.title;
			if (descEl) descEl.textContent = meta.description || '';
			if (iconEl) iconEl.className = 'tno-heading-icon dashicons ' + (meta.icon || 'dashicons-admin-generic');

			if (smsBanner) {
				const showSmsBanner = (tabId === 'auth' || tabId === 'sms');
				smsBanner.hidden = !showSmsBanner;
			}
			if (jumpSmsBtn) {
				jumpSmsBtn.hidden = (tabId !== 'auth');
			}

			if (window.history && window.history.replaceState) {
				const url = new URL(window.location.href);
				url.searchParams.set('page', 'tno-settings');
				url.searchParams.set('tab', tabId);
				url.searchParams.delete('saved');
				url.searchParams.delete('updated');
				window.history.replaceState({}, '', url.toString());
			}
		}

		navButtons.forEach((btn) => {
			btn.addEventListener('click', () => switchTab(btn.dataset.tnoTab));
		});

		if (jumpSmsBtn) {
			jumpSmsBtn.addEventListener('click', () => switchTab(jumpSmsBtn.dataset.jumpTab || 'sms'));
		}

		/* ----------------------------------------------------------------------
		   2. Media Picker & Color Readout Sync
		   ---------------------------------------------------------------------- */
		app.querySelectorAll('.tno-media').forEach((container) => {
			const input = container.querySelector('input');
			const img = container.querySelector('img');
			const preview = () => {
				img.src = input.value;
				img.hidden = !input.value;
			};

			container.querySelector('.tno-media-select').addEventListener('click', () => {
				if (!window.wp || !wp.media) return;
				const frame = wp.media({
					title: 'انتخاب تصویر',
					button: { text: 'استفاده از تصویر' },
					library: { type: 'image' },
					multiple: false,
				});
				frame.on('select', () => {
					input.value = frame.state().get('selection').first().toJSON().url;
					preview();
				});
				frame.open();
			});

			container.querySelector('.tno-media-clear').addEventListener('click', () => {
				input.value = '';
				preview();
			});
			input.addEventListener('change', preview);
		});

		app.querySelectorAll('.tno-color-wrap input[type="color"]').forEach((colorInput) => {
			const hexLabel = colorInput.parentElement.querySelector('.tno-color-hex');
			if (!hexLabel) return;
			colorInput.addEventListener('input', () => {
				hexLabel.textContent = colorInput.value.toUpperCase();
			});
		});

		/* ----------------------------------------------------------------------
		   3. AJAX Save Per Tab
		   ---------------------------------------------------------------------- */
		app.querySelectorAll('.tno-ajax-form').forEach((form) => {
			form.addEventListener('submit', async (e) => {
				if (!cfg.ajaxUrl) return;
				e.preventDefault();

				const saveBtn = form.querySelector('.tno-save');
				const labelEl = saveBtn ? saveBtn.querySelector('.tno-save-label') : null;
				const origLabel = labelEl ? labelEl.textContent : 'ذخیره تغییرات';

				if (saveBtn) {
					saveBtn.disabled = true;
					saveBtn.classList.add('is-loading');
					if (labelEl) labelEl.textContent = 'در حال ذخیره...';
				}

				try {
					const fd = new FormData(form);
					fd.set('action', 'tno_save_settings_ajax');
					fd.set('nonce', cfg.nonce);

					const res = await fetch(cfg.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						body: fd,
					});
					const json = await res.json();

					if (!json.success) {
						showToast(json.data?.message || 'خطا در ذخیره‌سازی تنظیمات.', 'error');
						return;
					}

					showToast(json.data?.message || 'تنظیمات با موفقیت ذخیره شد.', 'success');

					// Update live SMS status banner & nav dot
					if (typeof json.data?.smsConfigured === 'boolean') {
						const ok = json.data.smsConfigured;
						const dot = document.getElementById('tno-sms-nav-dot');
						if (dot) {
							dot.className = 'tno-nav-badge ' + (ok ? 'is-ok' : 'is-warn');
						}
						if (smsBanner) {
							smsBanner.className = 'tno-alert ' + (ok ? 'ready' : 'warning');
							const bIcon = smsBanner.querySelector('.dashicons');
							const bTitle = document.getElementById('tno-sms-status-title');
							const bDesc = document.getElementById('tno-sms-status-desc');
							if (bIcon) bIcon.className = 'dashicons ' + (ok ? 'dashicons-yes-alt' : 'dashicons-info-outline');
							if (bTitle) bTitle.textContent = ok ? 'تنظیمات اتصال پیامک فعال است' : 'اتصال پیامک نیاز به تنظیم دارد';
							if (bDesc) {
								const providerLabel = json.data?.smsProviderLabel || 'سرویس پیامک';
								bDesc.textContent = ok
									? `سرویس ${providerLabel} متصل است و ارسال کد تایید آماده استفاده می‌باشد.`
									: 'برای ثبت‌نام و بازیابی رمز، سرویس‌دهنده را انتخاب کنید و کلید/نام کاربری، الگو و مشخصات ارسال را در تب سامانه پیامکی وارد نمایید.';
							}
						}
					}

					// Reset secret field after saving/clearing
					const secretInput = form.querySelector('input[type="password"]');
					const clearCb = form.querySelector('input[name="clear_sms_key"]');
					if (secretInput && typeof json.data?.hasSmsKey === 'boolean') {
						secretInput.value = '';
						secretInput.placeholder = json.data.hasSmsKey
							? 'مقدار ذخیره شده است؛ برای تغییر، مقدار جدید وارد کنید'
							: 'کلید API یا رمز وب‌سرویس را وارد کنید';
						if (clearCb) clearCb.checked = false;
					}
				} catch (_) {
					showToast('ارتباط با سرور برقرار نشد.', 'error');
				} finally {
					if (saveBtn) {
						saveBtn.disabled = false;
						saveBtn.classList.remove('is-loading');
						if (labelEl) labelEl.textContent = origLabel;
					}
				}
			});
		});

		/* ----------------------------------------------------------------------
		   4. One-Step Git Theme Update + Return to Update Tab
		   ---------------------------------------------------------------------- */
		const updateBtn = document.getElementById('tno-one-click-update-btn');
		const updateFeedback = document.getElementById('tno-update-feedback');
		const updateHint = document.getElementById('tno-update-progress-hint');

		if (updateBtn) {
			updateBtn.addEventListener('click', async () => {
				if (!window.confirm('فایل‌های قالب اصلی از آخرین نسخه شاخه main گیت جایگزین می‌شوند. ادامه می‌دهید؟')) {
					return;
				}

				const textEl = updateBtn.querySelector('.tno-update-btn-text');
				const icon = updateBtn.querySelector('.dashicons');
				const origText = textEl ? textEl.textContent : '';

				updateBtn.disabled = true;
				updateBtn.classList.add('is-loading');
				if (icon) icon.className = 'dashicons dashicons-update';
				if (textEl) textEl.textContent = 'در حال دریافت و نصب...';
				if (updateHint) updateHint.hidden = false;
				if (updateFeedback) updateFeedback.hidden = true;

				try {
					const body = new URLSearchParams({
						action: 'tno_one_click_theme_update',
						nonce: cfg.nonce,
					});

					const res = await fetch(cfg.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: body.toString(),
					});
					const json = await res.json();

					if (!json.success) {
						if (updateFeedback) {
							updateFeedback.hidden = false;
							updateFeedback.className = 'tno-alert error';
							const msg = json.data?.message || 'بروزرسانی با خطا مواجه شد.';
							const icon = document.createElement('span');
							icon.className = 'dashicons dashicons-warning';
							const box = document.createElement('div');
							const title = document.createElement('strong');
							title.textContent = json.data?.fallbackUrl ? 'خطا در بروزرسانی مستقیم' : 'خطا در بروزرسانی';
							const para = document.createElement('p');
							para.textContent = msg;
							box.append(title, para);
							updateFeedback.replaceChildren(icon, box);
							if (json.data?.fallbackUrl) {
								const link = document.createElement('a');
								link.className = 'tno-inline-tab-link';
								link.textContent = 'نصب با صفحه استاندارد وردپرس ←';
								const u = String(json.data.fallbackUrl);
								if (/^https?:\/\//i.test(u)) link.href = u;
								updateFeedback.append(link);
							}
						}
						showToast(json.data?.message || 'خطا در بروزرسانی قالب.', 'error');
						return;
					}

					showToast(json.data?.message || 'قالب با موفقیت بروزرسانی شد!', 'success');

					// Reload directly back into the Update tab so fresh PHP files take effect immediately
					const targetUrl = json.data?.redirectUrl || `${cfg.baseUrl}&tab=update&updated=1`;
					window.location.assign(targetUrl);
				} catch (_) {
					showToast('ارتباط با سرور هنگام بروزرسانی قطع شد.', 'error');
				} finally {
					updateBtn.disabled = false;
					updateBtn.classList.remove('is-loading');
					if (icon) icon.className = 'dashicons dashicons-cloud-saved';
					if (textEl) textEl.textContent = origText;
					if (updateHint) updateHint.hidden = true;
				}
			});
		}
	});
})();
