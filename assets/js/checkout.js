/* Checkout steps, saved addresses, coupon box and the order result page. */
(() => {
	'use strict';

	const cfg = window.tnoCheckoutConfig || { ajaxUrl: '', nonce: '', cities: {}, i18n: {} };
	const $ = window.jQuery;

	/* ---- Order result ---- */
	const ticket = document.querySelector('[data-copy-coupon]');
	if (ticket) {
		ticket.addEventListener('click', async () => {
			const code = ticket.dataset.copyCoupon;
			try {
				await navigator.clipboard.writeText(code);
			} catch (_) {
				const field = document.createElement('textarea');
				field.value = code;
				document.body.appendChild(field);
				field.select();
				document.execCommand('copy');
				field.remove();
			}
			document.getElementById('tno-ticket-status').textContent = cfg.i18n.copied;
		});
	}

	const print = document.querySelector('[data-print]');
	if (print) print.addEventListener('click', () => window.print());

	/* ---- Checkout ---- */
	const app = document.getElementById('tno-checkout-app');
	if (!app) return;

	const form = app.querySelector('form.checkout');
	const byId = (id) => document.getElementById(id);
	const addressPane = app.querySelector('[data-pane="address"]');
	const refresh = () => $ && $(document.body).trigger('update_checkout');
	const latin = (text) => text.replace(/[۰-۹٠-٩]/g, (d) => String(d.charCodeAt(0) & 15));

	/* Text of the problem with a field, or an empty string. */
	function problem(field) {
		const value = field.value.trim();
		if (!value) return field.required ? cfg.i18n.required : '';
		if (field.id === 'billing_phone') {
			const digits = latin(value).replace(/\D/g, '').length;
			return digits < 10 || digits > 15 ? cfg.i18n.phone : '';
		}
		return '';
	}

	function mark(field) {
		const text = problem(field);
		const box = field.closest('.tno-buy-field, .form-row') || field.parentElement;
		let note = box.querySelector('.tno-buy-field__error');
		box.classList.toggle('is-invalid', text !== '');
		if (text === '') {
			if (note) note.remove();
			field.removeAttribute('aria-invalid');
			return true;
		}
		if (!note) {
			note = document.createElement('span');
			note.className = 'tno-buy-field__error';
			note.id = `${field.id}-error`;
			box.appendChild(note);
			field.setAttribute('aria-describedby', note.id);
		}
		note.textContent = text;
		field.setAttribute('aria-invalid', 'true');
		return false;
	}

	const fields = () => [...addressPane.querySelectorAll('input:not([type="radio"], [type="checkbox"], [type="hidden"]), select, textarea')];

	function syncButton() {
		byId('tno-chk-go-payment').classList.toggle('is-waiting', fields().some((field) => problem(field) !== ''));
	}

	function setStep(step, remember = true) {
		if (step === 'payment') {
			const wrong = fields().filter((field) => !mark(field));
			if (wrong.length) {
				// A select2 field is hidden; its visible box takes the focus.
				const shown = wrong[0].parentElement.querySelector('.select2-selection') || wrong[0];
				shown.focus({ preventScroll: true });
				shown.scrollIntoView({ behavior: 'smooth', block: 'center' });
				return false;
			}
		}
		if (app.dataset.step === step) return true;

		app.dataset.step = step;
		app.querySelectorAll('[data-pane]').forEach((pane) => { pane.hidden = pane.dataset.pane !== step; });
		app.querySelectorAll('[data-step-nav]').forEach((item) => {
			if (item.dataset.stepNav === step) item.setAttribute('aria-current', 'step');
			else item.removeAttribute('aria-current');
		});
		// The phone's back button leads from the payment to the address, not out of the checkout.
		if (remember && step === 'payment') window.history.pushState({ tnoStep: step }, '');
		window.scrollTo(0, 0);
		if (step === 'payment') app.querySelector('[data-pane="payment"] .tno-buy-title').focus({ preventScroll: true });
		return true;
	}

	function backToAddress() {
		if (window.history.state && window.history.state.tnoStep === 'payment') window.history.back();
		else setStep('address', false);
	}

	window.addEventListener('popstate', (event) => {
		setStep(event.state && event.state.tnoStep === 'payment' ? 'payment' : 'address', false);
	});

	/* ---- Address ---- */
	const repaint = (field) => $ && $(field).trigger('change.select2');

	/* Fill the city list for the chosen province and pick one; a town outside the list is added to it. */
	function listCities(chosen) {
		const city = byId('billing_city');
		const names = [...(cfg.cities[byId('billing_state').value] || [])];
		if (chosen && !names.includes(chosen)) names.push(chosen);
		city.replaceChildren(new Option(city.dataset.placeholder, ''), ...names.map((name) => new Option(name, name)));
		city.value = chosen;
		repaint(city);
	}

	/* One spelling for the letters and spaces people type differently. */
	const plain = (text) => text.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[آأإ]/g, 'ا').replace(/[\s\u200c]/g, '').toLowerCase();

	function enhance(field, options) {
		const box = $(field);
		box.selectWoo({
			width: '100%',
			dir: 'rtl',
			placeholder: field.dataset.placeholder,
			dropdownCssClass: 'tno-buy-drop',
			matcher: (query, item) => (!query.term || (item.id && plain(item.text).includes(plain(query.term))) ? item : null),
			...options,
		});
		field.parentElement.querySelector('.select2-selection__rendered').setAttribute('aria-label', field.closest('.tno-buy-field').querySelector('label').textContent);
		box.on('change', (event) => {
			// select2 reports a choice through jQuery only; plain listeners need a real event.
			if (event.originalEvent) return;
			field.dispatchEvent(new Event('input', { bubbles: true }));
			field.dispatchEvent(new Event('change', { bubbles: true }));
		});
		box.on('select2:open', () => {
			const search = document.querySelector('.tno-buy-drop .select2-search__field');
			if (!search) return;
			search.placeholder = options.search;
			search.setAttribute('aria-label', options.search);
			// On a phone the keyboard would cover the list, so it opens only when the search is tapped.
			if (window.matchMedia('(pointer: fine)').matches) search.focus();
		});
	}

	function useSavedAddress(radio) {
		byId('billing_state').value = radio.dataset.state;
		byId('billing_postcode').value = radio.dataset.postcode;
		byId('billing_address_1').value = radio.dataset.address;
		repaint(byId('billing_state'));
		listCities(radio.dataset.city);
		fields().filter((field) => field.getAttribute('aria-invalid')).forEach(mark);
		syncButton();
		refresh();
	}

	const addressIds = ['billing_state', 'billing_city', 'billing_postcode', 'billing_address_1'];

	app.addEventListener('input', (event) => {
		const field = event.target;
		if (field.getAttribute('aria-invalid')) mark(field);
		if (addressIds.includes(field.id)) {
			const picked = app.querySelector('input[name="tno_saved_address"]:checked');
			if (picked) picked.checked = false;
		}
		if (addressPane.contains(field)) syncButton();
	}, true); // Capture: WooCommerce stops these events at the form.

	app.addEventListener('change', (event) => {
		const field = event.target;
		if (field.name === 'tno_saved_address') {
			useSavedAddress(field);
		} else if (field.id === 'billing_state') {
			listCities('');
			mark(field);
			syncButton();
		} else if (field.id === 'billing_phone' && field.value) {
			mark(field);
		}
	}, true);

	app.addEventListener('click', (event) => {
		const target = event.target;
		const goto = target.closest('[data-goto-step]');
		if (goto) {
			if (goto.dataset.gotoStep === 'payment') setStep('payment');
			else if (app.dataset.step === 'payment') backToAddress();
		} else if (target.closest('#tno-chk-go-payment')) {
			setStep('payment');
		} else if (target.closest('[data-step-back]') && app.dataset.step === 'payment') {
			event.preventDefault();
			backToAddress();
		} else if (target.closest('[data-remove-coupon]')) {
			coupon('remove', target.closest('[data-remove-coupon]').dataset.removeCoupon);
		} else if (target.closest('#tno-chk-coupon-apply')) {
			coupon('apply', byId('tno-chk-coupon-input').value.trim());
		}
	});

	app.addEventListener('keydown', (event) => {
		if (event.key === 'Enter' && event.target.id === 'tno-chk-coupon-input') {
			event.preventDefault();
			coupon('apply', event.target.value.trim());
		}
	});

	/* ---- Coupon ---- */
	async function coupon(mode, code) {
		const note = byId('tno-chk-coupon-feedback');
		const button = byId('tno-chk-coupon-apply');
		const say = (ok, text) => {
			note.className = ok ? 'is-success' : 'is-error';
			note.textContent = text;
		};
		if (!code) {
			say(false, cfg.i18n.couponEmpty);
			return;
		}

		button.disabled = true;
		try {
			const response = await fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: new URLSearchParams({ action: 'tno_checkout_coupon', nonce: cfg.nonce, mode, coupon_code: code }),
			});
			const answer = await response.json();
			say(Boolean(answer.success), (answer.data && answer.data.message) || cfg.i18n.errorGeneric);
			if (!answer.success) return;

			if (mode === 'apply') byId('tno-chk-coupon-input').value = '';
			byId('tno-chk-applied-coupons').replaceChildren(...Object.values(answer.data.coupons).map((name) => {
				const chip = document.createElement('span');
				const remove = document.createElement('button');
				remove.type = 'button';
				remove.dataset.removeCoupon = name;
				remove.setAttribute('aria-label', 'حذف کد تخفیف');
				remove.textContent = '×';
				chip.append(name, remove);
				return chip;
			}));
			refresh();
		} catch (_) {
			say(false, cfg.i18n.errorGeneric);
		} finally {
			button.disabled = false;
		}
	}

	/* ---- WooCommerce ---- */
	if ($) {
		const busy = (on) => {
			const box = byId('tno-chk-summary');
			if (box) box.setAttribute('aria-busy', String(on));
		};
		$(document.body)
			.on('update_checkout', () => busy(true))
			.on('updated_checkout', () => busy(false))
			// The shop refused an address field: show that field again.
			.on('checkout_error', () => {
				const ids = [...form.querySelectorAll('.woocommerce-NoticeGroup [data-id]')].map((el) => el.dataset.id);
				if (app.dataset.step === 'payment' && ids.some((id) => byId(id) && addressPane.contains(byId(id)))) backToAddress();
			});
		// Enter in an address field goes to the payment step instead of placing the order.
		$(form).on('checkout_place_order', () => {
			if (app.dataset.step === 'payment') return true;
			setStep('payment');
			return false;
		});
	}

	// The basket in the header changed the cart.
	document.addEventListener('tno:cart-updated', refresh);

	const picked = app.querySelector('input[name="tno_saved_address"]:checked');
	if (picked && !byId('billing_address_1').value.trim()) useSavedAddress(picked);
	if (window.history.state && window.history.state.tnoStep) window.history.replaceState(null, '');

	if ($ && $.fn.selectWoo) {
		enhance(byId('billing_state'), {
			search: 'جستجوی استان',
			language: { noResults: () => 'استانی با این نام پیدا نشد.' },
		});
		enhance(byId('billing_city'), {
			search: 'جستجو یا نوشتن نام شهر',
			tags: true,
			// A town outside the list can still be chosen by typing its name.
			createTag: ({ term }) => {
				const name = term.trim();
				const known = [...byId('billing_city').options].some((option) => option.value && plain(option.value) === plain(name));
				return name.length < 2 || known ? null : { id: name, text: name, isNew: true };
			},
			insertTag: (list, tag) => list.push(tag),
			templateResult: (item) => (item.isNew ? `ثبت «${item.text}»` : item.text),
			language: { noResults: () => (byId('billing_state').value ? 'نام شهر را بنویسید.' : 'اول استان را انتخاب کنید.') },
		});
	}
	syncButton();
})();
