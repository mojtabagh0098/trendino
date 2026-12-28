/* Cart page: change quantities and remove items without a page load. */
(() => {
	'use strict';

	if (!document.getElementById('tno-cart')) return;

	let timer = 0;
	let request = null;

	const toNumber = (text) => Number(text.replace(/[۰-۹٠-٩]/g, (d) => String(d.charCodeAt(0) & 15)).replace(/\D/g, '')) || 0;

	/* Take the cart, the header basket and its counters out of the page the shop answers with. */
	function show(html) {
		const page = new DOMParser().parseFromString(html, 'text/html');
		const fresh = page.getElementById('tno-cart');
		if (!fresh) {
			window.location.reload();
			return;
		}

		const active = document.activeElement;
		const row = active && active.closest('.tno-cart-qty');
		const field = row ? row.querySelector('input').name : '';
		const step = active && active.dataset ? active.dataset.qtyStep : '';

		document.getElementById('tno-cart').replaceWith(fresh);
		['.tno-cart-dropdown', '.c-header__cart-qty', '.tno-tabbar'].forEach((selector) => {
			const from = page.querySelector(selector);
			const to = document.querySelector(selector);
			if (from && to) to.innerHTML = from.innerHTML;
		});

		// Keep the keyboard where it was.
		const input = field && fresh.querySelector(`input[name="${CSS.escape(field)}"]`);
		if (input) {
			const button = step && input.parentElement.querySelector(`[data-qty-step="${step}"]`);
			(button && !button.disabled ? button : input).focus({ preventScroll: true });
		}
	}

	async function send(url, body) {
		if (request) request.abort();
		const current = new AbortController();
		request = current;

		document.querySelectorAll('.tno-cart-rows, .tno-cart .tno-buy-sum').forEach((el) => el.setAttribute('aria-busy', 'true'));
		try {
			const response = await fetch(url, { method: body ? 'POST' : 'GET', body, credentials: 'same-origin', signal: current.signal });
			if (!response.ok) throw new Error(String(response.status));
			const html = await response.text();
			if (request === current) show(html);
		} catch (error) {
			if (error.name !== 'AbortError') window.location.reload();
		}
	}

	function update() {
		clearTimeout(timer);
		const form = document.querySelector('.woocommerce-cart-form');
		if (form) send(form.action, new FormData(form));
	}

	document.addEventListener('click', (event) => {
		const button = event.target.closest('#tno-cart [data-qty-step]');
		if (button) {
			const input = button.parentElement.querySelector('input');
			const max = Number(input.dataset.max) || Infinity;
			const now = Math.min(max, Math.max(0, toNumber(input.value) + Number(button.dataset.qtyStep)));
			input.value = now.toLocaleString('fa-IR', { useGrouping: false });
			button.disabled = now >= max && button.dataset.qtyStep === '1';
			clearTimeout(timer);
			timer = setTimeout(update, 350);
			return;
		}

		const link = event.target.closest('#tno-cart [data-cart-remove], #tno-cart .restore-item');
		if (link && !event.ctrlKey && !event.metaKey) {
			event.preventDefault();
			clearTimeout(timer);
			send(link.href);
		}
	});

	document.addEventListener('change', (event) => {
		const input = event.target;
		if (!input.matches('#tno-cart .tno-cart-qty input')) return;
		// An unreadable quantity goes back to the last one instead of removing the item.
		if (!/^[0-9۰-۹٠-٩]+$/.test(input.value.trim())) input.value = input.defaultValue;
		else if (Number(input.dataset.max) && toNumber(input.value) > Number(input.dataset.max)) input.value = input.dataset.max;
		update();
	});

	document.addEventListener('submit', (event) => {
		if (event.target.matches('.woocommerce-cart-form')) {
			event.preventDefault();
			update();
		}
	});

	// The basket in the header changed the cart.
	document.addEventListener('tno:cart-updated', () => send(window.location.pathname));
})();
