(() => {
	'use strict';

	const cfg = window.tnoBlogConfig || { ajaxUrl: '', nonce: '', i18n: {} };

	const copy = async (text) => {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			await navigator.clipboard.writeText(text);
			return;
		}
		const tmp = document.createElement('textarea');
		tmp.value = text;
		tmp.style.cssText = 'position:fixed;top:0;opacity:0';
		document.body.appendChild(tmp);
		tmp.select();
		const done = document.execCommand('copy');
		tmp.remove();
		if (!done) throw new Error('copy');
	};

	// These apps have no public share address: open the share sheet of the phone, or copy the link.
	document.addEventListener('click', async (e) => {
		const button = e.target.closest('[data-share]');
		if (!button || button.dataset.busy) return;

		if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
			navigator.share({ title: document.title, url: button.dataset.share }).catch(() => {});
			return;
		}

		let message = cfg.i18n.copied;
		try {
			await copy(button.dataset.share);
		} catch (_) {
			message = cfg.i18n.copyFailed;
		}
		const label = button.querySelector('span');
		const before = label.textContent;
		const status = document.querySelector('[data-share-status]');
		button.dataset.busy = '1';
		label.textContent = message;
		if (status) status.textContent = message;
		setTimeout(() => {
			label.textContent = before;
			delete button.dataset.busy;
		}, 2000);
	});

	// Blog Newsletter AJAX Form
	const newsletterForm = document.getElementById('tno-blog-newsletter-form');
	if (newsletterForm) {
		const emailInput = document.getElementById('tno-blog-newsletter-email');
		const submitBtn = document.getElementById('tno-blog-newsletter-submit');
		const feedbackEl = document.getElementById('tno-blog-newsletter-feedback');

		newsletterForm.addEventListener('submit', async (e) => {
			e.preventDefault();
			const email = emailInput ? emailInput.value.trim() : '';

			if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
				if (feedbackEl) {
					feedbackEl.hidden = false;
					feedbackEl.className = 'tno-post-news__note is-error';
					feedbackEl.textContent = cfg.i18n.invalidEmail || 'لطفاً یک ایمیل معتبر وارد کنید.';
				}
				return;
			}

			if (submitBtn) {
				submitBtn.disabled = true;
				submitBtn.setAttribute('aria-busy', 'true');
			}

			try {
				const body = new URLSearchParams({
					action: 'tno_blog_newsletter',
					nonce: cfg.nonce,
					email,
				});

				const res = await fetch(cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString(),
				});
				const json = await res.json();

				if (feedbackEl) {
					feedbackEl.hidden = false;
					feedbackEl.className = 'tno-post-news__note ' + (json.success ? 'is-success' : 'is-error');
					feedbackEl.textContent = json.data?.message || cfg.i18n.errorGeneric;
				}
				if (json.success && emailInput) {
					emailInput.value = '';
				}
			} catch (_) {
				if (feedbackEl) {
					feedbackEl.hidden = false;
					feedbackEl.className = 'tno-post-news__note is-error';
					feedbackEl.textContent = cfg.i18n.errorGeneric;
				}
			} finally {
				if (submitBtn) {
					submitBtn.disabled = false;
					submitBtn.removeAttribute('aria-busy');
				}
			}
		});
	}
})();
