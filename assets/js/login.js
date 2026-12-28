document.addEventListener('DOMContentLoaded', () => {
	const root = document.querySelector('#auth');
	if (!root) return;

	const $ = (s) => root.querySelector(s);
	const all = (s) => [...root.querySelectorAll(s)];
	const notice = $('.notice');
	const phoneForm = $('#phone-form');
	const passwordForm = $('#password-form');
	const otpForm = $('#otp-form');
	const newForm = $('#new-password-form');
	const otpRow = $('.otp-row');
	const inputs = all('.otp-row input');
	const strengthLabels = { strong: 'قوی', medium: 'متوسط', weak: 'ضعیف' };

	let phone = '';
	let purpose = '';
	let timer = null;

	const digits = (value) => value.replace(/[۰-۹٠-٩]/g, (c) => String(c.charCodeAt(0) & 15));
	const showNotice = (message) => {
		notice.querySelector('span').textContent = message;
		notice.hidden = !message;
	};
	const clearErrors = () => {
		showNotice('');
		all('.invalid').forEach((el) => el.classList.remove('invalid'));
	};
	const show = (step) => {
		all('[data-step]').forEach((el) => {
			el.hidden = el.dataset.step !== step;
		});
		clearErrors();
	};
	const askPhone = (forReset) => {
		purpose = forReset ? 'reset' : '';
		$('#phone-subtitle').textContent = forReset ? 'برای تغییر رمز عبور شماره موبایل خود را وارد کنید' : 'لطفا شماره موبایل خود را وارد کنید';
		$('.terms').hidden = forReset;
		show('phone');
	};

	async function request(step, data = {}) {
		const body = new URLSearchParams({ action: 'tno_auth', nonce: root.dataset.nonce, step, redirect_to: root.dataset.redirect, ...data });
		let result = null;
		try {
			const response = await fetch(root.dataset.ajax, { method: 'POST', credentials: 'same-origin', body });
			result = await response.json();
		} catch (_) {
			throw new Error('ارتباط با سرور برقرار نشد. اتصال اینترنت را بررسی کنید.');
		}
		if (result && result.success) return result.data || {};

		const info = (result && result.data) || {};
		if (info.reload) setTimeout(() => location.reload(), 1500);
		if (info.restart) {
			clearInterval(timer);
			askPhone(purpose === 'reset');
		}
		throw new Error(info.message || 'خطایی رخ داد. دوباره تلاش کنید.');
	}

	// One request at a time for a button; every failure ends in the notice.
	async function run(button, action, field) {
		if (button.dataset.busy) return;
		button.dataset.busy = '1';
		button.disabled = true;
		clearErrors();
		try {
			await action();
		} catch (error) {
			if (field && !field.closest('[data-step]').hidden) field.classList.add('invalid');
			showNotice(error.message);
		} finally {
			delete button.dataset.busy;
			button.disabled = false;
			update();
		}
	}

	const rules = (value) => [/[0-9]/.test(value), value.length >= 8, /[a-z]/.test(value) && /[A-Z]/.test(value), /[@#$%^&*!?]/.test(value)];
	const score = (value) => rules(value).filter(Boolean).length;
	const fill = (button, ready) => {
		button.disabled = !ready || Boolean(button.dataset.busy);
	};
	function update() {
		fill(phoneForm.querySelector('.primary'), phoneForm.phone.value.trim());
		fill(passwordForm.querySelector('.primary'), passwordForm.password.value);
		fill(otpForm.querySelector('.primary'), inputs.every((i) => i.value));
		fill(newForm.querySelector('.primary'), score(newForm.password.value) === 4 && newForm.confirm.value);
	}

	function countdown(seconds) {
		const end = Date.now() + seconds * 1000;
		const label = $('.timer span');
		const resend = $('#resend');
		const tick = () => {
			// Measured against the clock: phones pause timers while the SMS app is open.
			const left = Math.max(0, Math.round((end - Date.now()) / 1000));
			label.querySelector('b').textContent = `${String(Math.floor(left / 60)).padStart(2, '0')}:${String(left % 60).padStart(2, '0')}`;
			label.hidden = left === 0;
			resend.hidden = left > 0;
			if (!left) clearInterval(timer);
		};
		clearInterval(timer);
		timer = setInterval(tick, 1000);
		tick();
	}

	function otpScreen(wait) {
		$('#target-phone').textContent = phone;
		inputs.forEach((i) => {
			i.value = '';
		});
		$('#back-password').hidden = purpose !== 'login';
		show('otp');
		countdown(Number(wait) || 0);
		inputs[0].focus();
	}

	phoneForm.addEventListener('submit', (e) => {
		e.preventDefault();
		const forReset = purpose === 'reset';
		run(phoneForm.querySelector('.primary'), async () => {
			const result = await request('start', { phone: digits(phoneForm.phone.value), forgot: forReset ? '1' : '' });
			if (result.redirect) {
				location.assign(result.redirect);
				return;
			}
			phone = result.phone;
			if (result.step === 'password') {
				purpose = 'login';
				passwordForm.password.value = '';
				show('password');
				passwordForm.password.focus();
				return;
			}
			if (!forReset) purpose = 'register';
			otpScreen(result.wait);
		}, phoneForm.phone);
	});

	passwordForm.addEventListener('submit', (e) => {
		e.preventDefault();
		run(passwordForm.querySelector('.primary'), async () => {
			const result = await request('password', { password: passwordForm.password.value });
			location.assign(result.redirect);
		}, passwordForm.password);
	});

	$('#otp-login').addEventListener('click', (e) => run(e.currentTarget, async () => {
		otpScreen((await request('send')).wait);
	}));
	$('#resend').addEventListener('click', (e) => run(e.currentTarget, async () => {
		otpScreen((await request('send')).wait);
	}));
	$('#forgot').addEventListener('click', () => askPhone(true));
	$('#back-password').addEventListener('click', () => show('password'));
	$('.back-phone').addEventListener('click', () => askPhone(purpose === 'reset'));

	// Typing, pasting and the code the phone offers above the keyboard all arrive here.
	const spread = (from, value) => {
		value.split('').slice(0, inputs.length - from).forEach((digit, i) => {
			inputs[from + i].value = digit;
		});
		inputs[Math.min(from + value.length, inputs.length - 1)].focus();
	};
	inputs.forEach((input, index) => {
		input.addEventListener('focus', () => input.select());
		input.addEventListener('input', () => {
			const value = digits(input.value).replace(/\D/g, '');
			input.value = '';
			if (value) spread(value.length >= inputs.length ? 0 : index, value);
		});
		input.addEventListener('keydown', (e) => {
			if (e.key === 'Backspace' && !input.value && inputs[index - 1]) {
				inputs[index - 1].value = '';
				inputs[index - 1].focus();
				clearErrors();
				update();
			}
		});
		input.addEventListener('paste', (e) => {
			const value = digits(e.clipboardData.getData('text')).replace(/\D/g, '');
			e.preventDefault();
			if (value) spread(value.length >= inputs.length ? 0 : index, value);
			clearErrors();
			update();
		});
	});

	otpForm.addEventListener('submit', (e) => {
		e.preventDefault();
		run(otpForm.querySelector('.primary'), async () => {
			const result = await request('verify', { code: inputs.map((i) => i.value).join('') });
			if (result.redirect) {
				location.assign(result.redirect);
				return;
			}
			$('#new-title').textContent = purpose === 'register' ? 'انتخاب رمز عبور' : 'تغییر رمز عبور';
			newForm.querySelector('.primary').textContent = purpose === 'register' ? 'ثبت نام' : 'تغییر رمز عبور';
			show('newPassword');
			newForm.password.focus();
		}, otpRow);
	});

	newForm.password.addEventListener('input', () => {
		const value = newForm.password.value;
		const points = score(value);
		const level = !value ? '' : points === 4 ? 'strong' : points >= 2 ? 'medium' : 'weak';
		$('.strength').dataset.level = level;
		$('.strength-label').textContent = strengthLabels[level] || '';
		rules(value).forEach((ok, i) => all('.rules li')[i].classList.toggle('is-ok', ok));
	});
	newForm.addEventListener('submit', (e) => {
		e.preventDefault();
		run(newForm.querySelector('.primary'), async () => {
			if (newForm.password.value !== newForm.confirm.value) throw new Error('تکرار رمز عبور صحیح نمی‌باشد');
			const result = await request('set_password', { password: newForm.password.value, confirm: newForm.confirm.value });
			location.assign(result.redirect);
		}, newForm.confirm);
	});

	all('.eye').forEach((button) => button.addEventListener('click', () => {
		const input = button.parentElement.querySelector('input');
		const isShown = input.type === 'password';
		input.type = isShown ? 'text' : 'password';
		button.setAttribute('aria-pressed', String(isShown));
		button.setAttribute('aria-label', isShown ? 'پنهان کردن رمز عبور' : 'نمایش رمز عبور');
	}));

	root.addEventListener('input', () => {
		clearErrors();
		update();
	});
	askPhone(root.dataset.forgot === '1');
	update();
});
