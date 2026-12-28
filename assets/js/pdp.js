/**
 * Trendino Single Product Page (PDP) Interactive Controller
 * Dialogs, lightbox and add to cart live in pdp-gallery.js; review and question forms in pdp-modals.js.
 */
(function () {
    'use strict';

    const cfg = window.tnoPdpData;
    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const fa = (value) => String(value).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
    if (!cfg || !$('.tno-pdp')) return;

    // Short message at the bottom of the page.
    const toastBox = $('.tno-pdp-toast');
    let toastTimer;
    function toast(text) {
        toastBox.textContent = text;
        toastBox.classList.add('is-on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastBox.classList.remove('is-on'), 4000);
    }

    // Resolves with the response data; rejects with a message for the visitor.
    async function send(action, data = {}) {
        const body = data instanceof FormData ? data : new FormData();
        if (!(data instanceof FormData)) Object.entries(data).forEach(([key, value]) => body.append(key, value));
        body.append('action', action);
        body.append('nonce', cfg.nonce);
        body.append('product_id', cfg.productId);
        let result;
        try {
            result = await (await fetch(cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })).json();
        } catch (_) {
            throw new Error('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.');
        }
        if (!result || !result.success) throw new Error(result?.data?.message || 'صفحه را دوباره بارگذاری کنید و باز تلاش کنید.');
        return result.data || {};
    }

    // Thumbnails.
    const mainImg = $('#tno-main-product-img');
    $$('.js-switch-thumb').forEach((btn) => btn.addEventListener('click', () => {
        $$('.tno-thumb-item').forEach((el) => el.classList.toggle('is-active', el === btn));
        if (!mainImg || !btn.dataset.large) return;
        mainImg.removeAttribute('srcset');
        mainImg.src = btn.dataset.large;
    }));

    // CSS cuts long reviews to a few lines. Those that are really cut get the "continue" button when they come near.
    const near = new IntersectionObserver((entries) => entries.forEach(({ isIntersecting, target }) => {
        if (!isIntersecting) return;
        near.unobserve(target);
        if (target.scrollHeight > target.clientHeight + 4) $('.tno-pdp-expand', target.closest('.tno-pdp-review')).hidden = false;
    }), { rootMargin: '300px' });
    const watch = () => $$('.tno-pdp-review__text.is-clamped').forEach((text) => near.observe(text));
    (document.fonts ? document.fonts.ready : Promise.resolve()).then(watch);

    // Lists: sort, filter and "show more".
    [
        ['#tno-reviews-list-container', '.js-sort-reviews', '.js-more-reviews', 'tno_filter_comments'],
        ['#tno-qa-list-container', '.js-sort-questions', '.js-more-questions', 'tno_filter_questions'],
    ].forEach(([listSel, sortSel, moreSel, action]) => {
        const list = $(listSel);
        const more = $(moreSel);
        if (!list) return;
        let sort = 'newest';
        let run = 0;
        const load = async (offset) => {
            const id = ++run;
            list.classList.add('is-loading');
            more.disabled = true;
            try {
                const data = await send(action, { sort, offset });
                if (id !== run) return;
                if (offset) list.insertAdjacentHTML('beforeend', data.html);
                else list.innerHTML = data.html;
                more.hidden = !data.rest;
                $('span', more).textContent = data.more;
                watch();
            } catch (error) {
                toast(error.message);
            } finally {
                if (id === run) { list.classList.remove('is-loading'); more.disabled = false; }
            }
        };
        $$(sortSel).forEach((btn) => btn.addEventListener('click', () => {
            if (sort === btn.dataset.sort) return;
            $$(sortSel).forEach((el) => el.classList.toggle('is-active', el === btn));
            sort = btn.dataset.sort;
            load(0);
        }));
        more.addEventListener('click', () => load($$('article', list).length));
    });

    async function vote(btn) {
        const buttons = $$('.js-vote-comment', btn.closest('.tno-helpful-box'));
        buttons.forEach((el) => { el.disabled = true; });
        try {
            const data = await send('tno_vote_comment', { comment_id: btn.dataset.id, vote_type: btn.dataset.type });
            buttons.forEach((el) => {
                $('.tno-vote-count', el).textContent = el.dataset.type === 'like' ? data.likes : data.dislikes;
                el.setAttribute('aria-pressed', String(el === btn));
            });
        } catch (error) {
            toast(error.message);
        }
        buttons.forEach((el) => { el.disabled = false; });
    }

    // Delegated, so it also works on cards that arrive by AJAX.
    document.addEventListener('click', async (event) => {
        const hit = (sel) => event.target.closest(sel);
        let el;
        if ((el = hit('.js-vote-comment'))) {
            vote(el);
        } else if ((el = hit('.js-toggle-answers'))) {
            el.closest('.tno-pdp-question').classList.remove('is-folded');
            el.remove();
        } else if ((el = hit('.tno-pdp-expand'))) {
            $('.tno-pdp-review__text', el.closest('.tno-pdp-review')).classList.remove('is-clamped');
            el.hidden = true;
        } else if ((el = hit('.js-copy-comment'))) {
            el.closest('details').open = false;
            const url = location.href.split('#')[0] + el.dataset.hash;
            try { await navigator.clipboard.writeText(url); toast('لینک دیدگاه کپی شد.'); } catch (_) { toast(url); }
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('.tno-review-thumb')) event.target.click();
    });

    $('.js-toggle-wishlist')?.addEventListener('click', async function () {
        try {
            const data = await send('tno_toggle_wishlist');
            this.classList.toggle('is-active', data.active);
            toast(data.active ? 'به علاقه‌مندی‌ها اضافه شد.' : 'از علاقه‌مندی‌ها حذف شد.');
        } catch (error) {
            toast(error.message);
        }
    });

    // Price and product reports.
    $$('.js-pdp-form').forEach((form) => form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const btn = $('[type=submit]', form);
        const box = $('.tno-pdp-form__error', form);
        btn.disabled = true;
        box.hidden = true;
        try {
            const data = await send(form.dataset.action, new FormData(form));
            form.reset();
            $('.js-close-modal', form.closest('.tno-modal-backdrop')).click();
            toast(data.message);
        } catch (error) {
            box.textContent = error.message;
            box.hidden = false;
        }
        btn.disabled = false;
    }));

    // Tabs follow the scroll position.
    const tabs = $$('.tno-pdp-tabs a');
    const sections = tabs.map((tab) => document.getElementById(tab.hash.slice(1)));
    let ticking = false;
    addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            ticking = false;
            let on = 0;
            sections.forEach((sec, i) => { if (sec && sec.getBoundingClientRect().top < innerHeight * 0.35) on = i; });
            tabs.forEach((tab, i) => tab.classList.toggle('is-active', i === on));
        });
    }, { passive: true });

    // Product rows. They are measured only when they come near, so loading the page costs no layout work.
    const rows = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        rows.unobserve(entry.target);
        const track = $('.tno-pdp-row__track', entry.target);
        const prev = $('.is-prev', entry.target);
        const next = $('.is-next', entry.target);
        const state = () => {
            const max = track.scrollWidth - track.clientWidth;
            const x = Math.abs(track.scrollLeft);
            prev.disabled = x < 4;
            next.disabled = x > max - 4;
            prev.hidden = next.hidden = max < 4;
        };
        const go = (dir) => track.scrollBy({ left: dir * track.clientWidth * 0.8, behavior: 'smooth' });
        prev.addEventListener('click', () => go(1));
        next.addEventListener('click', () => go(-1));
        track.addEventListener('scroll', state, { passive: true });
        addEventListener('resize', state);
        state();
    }), { rootMargin: '300px' });
    $$('.tno-pdp-row__wrap').forEach((wrap) => rows.observe(wrap));

    // Phone purchase bar: buys simple products, leads to the options of the others.
    $('.js-sticky-buy')?.addEventListener('click', () => {
        const form = $('.js-tno-cart-form');
        if (form) form.requestSubmit();
        else $('.tno-pdp-buybox').scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    // Sold out: ask to be told when the product is back.
    const alertForm = $('.js-stock-alert');
    alertForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const btn = $('[type=submit]', alertForm);
        const error = $('.tno-cart-error', alertForm);
        btn.disabled = true;
        error.hidden = true;
        try {
            await send('tno_stock_alert', new FormData(alertForm));
            alertForm.classList.add('is-done');
            btn.hidden = true;
            $('.tno-pdp-notify__done', alertForm).hidden = false;
        } catch (err) {
            error.textContent = err.message;
            error.hidden = false;
        }
        btn.disabled = false;
    });

    // Options of a variable product. A colour swatch sets the hidden list WooCommerce works with.
    const options = $('.variations_form.tno-pdp-buybox');
    if (options && window.jQuery) {
        const button = $('.single_add_to_cart_button', options);
        const label = button.textContent;
        const error = $('.tno-cart-error', options);
        const selects = $$('.variations select', options);
        const colors = $$('.tno-pdp-option.is-color', options).map((box) => ({ box, select: $('select', box), swatches: $$('.tno-pdp-swatches button', box) }));

        const sync = () => {
            colors.forEach(({ box, select, swatches }) => {
                const open = new Set(Array.from(select.options).filter((o) => o.value && !o.disabled).map((o) => o.value));
                const chosen = swatches.find((el) => el.dataset.value === select.value);
                swatches.forEach((el, i) => {
                    el.setAttribute('aria-checked', String(el === chosen));
                    el.disabled = !open.has(el.dataset.value);
                    el.tabIndex = el === chosen || (!chosen && i === 0) ? 0 : -1;
                });
                $('.js-option-name', box).textContent = chosen ? chosen.title : '';
            });
            if (selects.every((el) => el.value)) $$('.is-missing', options).forEach((el) => el.classList.remove('is-missing'));
        };
        const choose = (select, value) => {
            select.value = value;
            window.jQuery(select).trigger('change');
        };

        colors.forEach(({ select, swatches }) => swatches.forEach((el) => {
            el.addEventListener('click', () => choose(select, select.value === el.dataset.value ? '' : el.dataset.value));
            el.addEventListener('keydown', (event) => {
                const step = { ArrowLeft: 1, ArrowDown: 1, ArrowRight: -1, ArrowUp: -1 }[event.key];
                if (!step) return;
                event.preventDefault();
                const usable = swatches.filter((item) => !item.disabled);
                const next = usable[(usable.indexOf(el) + step + usable.length) % usable.length];
                choose(select, next.dataset.value);
                next.focus();
            });
        }));

        // WooCommerce opens a browser alert for an incomplete choice; say it in the box instead.
        options.addEventListener('click', (event) => {
            if (!event.target.closest('.single_add_to_cart_button') || !button.classList.contains('disabled')) return;
            event.preventDefault();
            event.stopPropagation();
            const missing = selects.filter((el) => !el.value).map((el) => el.closest('.tno-pdp-option'));
            missing.forEach((el) => el.classList.add('is-missing'));
            error.textContent = missing.length
                ? 'لطفاً ' + missing.map((el) => $('label', el).firstChild.textContent.replace(':', '').trim()).join(' و ') + ' را انتخاب کنید.'
                : 'این مدل فعلاً موجود نیست. گزینه دیگری را انتخاب کنید.';
            error.hidden = false;
        }, true);

        window.jQuery(options)
            .on('woocommerce_update_variation_values', sync)
            .on('change', '.variations select', () => { error.hidden = true; sync(); })
            .on('show_variation', (event, variation, purchasable) => { button.textContent = purchasable ? label : 'ناموجود'; })
            .on('hide_variation', () => { button.textContent = label; });
        sync();
    }

    // Variable products: show the price of the chosen variation. WooCommerce announces it through jQuery.
    if (window.jQuery) {
        const box = $('.tno-pdp-buybox .tno-pdp-price');
        const off = $('.tno-pdp-buybox .tno-pdp-off');
        const first = box && off ? [box.innerHTML, off.textContent, off.hidden] : null;
        const num = (value) => fa(Number(value).toLocaleString('en-US'));
        const paint = (variation) => {
            const sale = variation.display_regular_price > variation.display_price;
            const free = Number(variation.display_price) === 0;
            $$('.tno-pdp-buybox ins b, .tno-pdp-sticky ins b').forEach((el) => { el.textContent = free ? 'رایگان' : num(variation.display_price); });
            $$('.tno-pdp-buybox ins .is-currency, .tno-pdp-sticky ins .is-currency').forEach((el) => { el.hidden = free; });
            const from = $('.is-from', box);
            if (from) from.remove();
            const del = $('del', box);
            if (del) { del.hidden = !sale; del.textContent = num(variation.display_regular_price); }
            off.hidden = !sale;
            off.textContent = fa(Math.round((1 - variation.display_price / variation.display_regular_price) * 100)) + '٪';
        };
        window.jQuery(document).on('found_variation', '.variations_form', (event, variation) => paint(variation))
            .on('reset_data', '.variations_form', () => {
                if (!first) return;
                [box.innerHTML, off.textContent, off.hidden] = first;
                const bar = $('.tno-pdp-sticky ins b');
                if (bar && $('ins b', box)) bar.textContent = $('ins b', box).textContent;
                const unit = $('.tno-pdp-sticky ins .is-currency');
                if (unit && $('.is-currency', box)) unit.hidden = $('.is-currency', box).hidden;
            });
    }

    // Count this view once per browser session.
    try {
        const key = 'tno_seen_' + cfg.productId;
        if (!sessionStorage.getItem(key)) {
            sessionStorage.setItem(key, '1');
            const count = () => send('tno_pdp_view').catch(() => {});
            if (window.requestIdleCallback) requestIdleCallback(count, { timeout: 4000 }); else setTimeout(count, 2000);
        }
    } catch (_) { /* Storage is blocked. */ }
})();
