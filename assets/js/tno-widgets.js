// ==========================================
// ۰. سوالات متداول دسته‌بندی‌شده (مستقل از jQuery)
// ==========================================
(function () {
    'use strict';

    if (window.__tnoFaqBound) return;
    window.__tnoFaqBound = true;

    document.addEventListener('click', function (e) {
        /* ۱) تغییر تب دسته‌بندی */
        const tabBtn = e.target.closest('.tno-faq__tab');
        if (tabBtn) {
            e.preventDefault();
            const root = tabBtn.closest('.tno-faq');
            if (!root) return;

            const selectedCat = (tabBtn.dataset.cat || 'all').trim();
            const openFirst = root.dataset.openFirst === 'true';

            root.querySelectorAll('.tno-faq__tab').forEach(function (btn) {
                const isActive = btn === tabBtn;
                btn.classList.toggle('is-active', isActive);
                btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            let firstOpened = false;
            root.querySelectorAll('.tno-faq__item').forEach(function (item) {
                const cats = (item.dataset.cats || '')
                    .split(',')
                    .map(function (c) { return c.trim(); })
                    .filter(Boolean);

                const isMatch = selectedCat === 'all' || cats.includes(selectedCat);
                item.hidden = !isMatch;
                item.classList.toggle('is-hidden', !isMatch);

                const shouldOpen = isMatch && openFirst && !firstOpened;
                if (shouldOpen) firstOpened = true;

                item.classList.toggle('is-open', shouldOpen);
                const trigger = item.querySelector('.tno-faq__trigger');
                if (trigger) {
                    trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
                }
            });
            return;
        }

        /* ۲) باز و بسته کردن آکاردئون سوال */
        const trigger = e.target.closest('.tno-faq__trigger');
        if (trigger) {
            e.preventDefault();
            const item = trigger.closest('.tno-faq__item');
            const root = trigger.closest('.tno-faq');
            if (!item || !root) return;

            const willOpen = !item.classList.contains('is-open');
            const singleOpen = root.dataset.singleOpen === 'true';

            if (singleOpen && willOpen) {
                root.querySelectorAll('.tno-faq__item.is-open').forEach(function (openItem) {
                    if (openItem === item) return;
                    openItem.classList.remove('is-open');
                    const openTrigger = openItem.querySelector('.tno-faq__trigger');
                    if (openTrigger) {
                        openTrigger.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            item.classList.toggle('is-open', willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
    });
})();
jQuery(window).on('elementor/frontend/init', function () {

    // ==========================================
    // ۱. شمارنده زمان معکوس
    // ==========================================
    var TNO_Countdown = function ($scope, $) {
        var $countdown = $scope.find('.tno-countdown');
        if (!$countdown.length) return;

        var endTime = $countdown.data('end-time');
        if (!endTime) return;

        var countDownDate = new Date(endTime).getTime();

        // در چیدمان «شمارنده در وسط» عددهای یک‌رقمی بدون صفر نوشته می‌شوند.
        var plain = $countdown[0].hasAttribute('data-plain');
        var two = function (number) { return !plain && number < 10 ? "0" + number : number; };

        var x;
        var tick = function () {
            var now = new Date().getTime();
            var distance = countDownDate - now;

            if (distance < 0) {
                clearInterval(x);
                $countdown.html('<span class="expired">زمان به پایان رسیده است</span>');
                return;
            }

            var days = Math.floor(distance / (1000 * 60 * 60 * 24));
            var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);

            $countdown.find('.days').text(two(days));
            $countdown.find('.hours').text(two(hours));
            $countdown.find('.minutes').text(two(minutes));
            $countdown.find('.seconds').text(two(seconds));
        };
        x = setInterval(tick, 1000);
        tick();
    };
    elementorFrontend.hooks.addAction('frontend/element_ready/tno_box_title.default', TNO_Countdown);

    // ==========================================
    // ۲. ویجت هیرو
    // ==========================================
    elementorFrontend.hooks.addAction('frontend/element_ready/tno_hero.default', function ($scope) {
        initTnoHeroCarousels($scope[0]);
    });

    // ==========================================
    // ۳. تب‌های محصولات (سازگاری با ویرایشگر المنتور)
    // ==========================================
    elementorFrontend.hooks.addAction('frontend/element_ready/trendino_products.default', function ($scope) {
        initTrendinoTabs();
        initTrendinoBestSellersTabs();
        initBestSellersSliders($scope[0]);
    });

    // ==========================================
    // ۴. پیشنهاد شگفت‌انگیز (اسلایدر)
    // ==========================================
    elementorFrontend.hooks.addAction('frontend/element_ready/tno_flash_deal.default', function ($scope) {
        const swiperElement = $scope[0].querySelector('.tno-flash-swiper');

        if (swiperElement) {
            const settings = JSON.parse(swiperElement.getAttribute('data-settings'));
            const wrapperId = swiperElement.closest('.tno-flash-deal-wrapper').id;

            const swiperOptions = {
                slidesPerView: settings.slidesPerView,
                spaceBetween: settings.spaceBetween,
                loop: settings.loop,
                breakpoints: settings.breakpoints
            };

            if (settings.autoplay) {
                swiperOptions.autoplay = settings.autoplay;
            }

            const prevBtn = document.querySelector(`#${wrapperId} .tno-swiper-prev`);
            const nextBtn = document.querySelector(`#${wrapperId} .tno-swiper-next`);
            if (prevBtn && nextBtn) {
                swiperOptions.navigation = {
                    nextEl: nextBtn,
                    prevEl: prevBtn,
                };
            }

            const paginationEl = document.querySelector(`#${wrapperId} .swiper-pagination`);
            if (paginationEl) {
                swiperOptions.pagination = {
                    el: paginationEl,
                    clickable: true,
                };
            }

            tnoStartSwiper(swiperElement, swiperOptions);
        }
    });

    // ==========================================
    // ۵. مقالات (اسلایدر)
    // ==========================================
    elementorFrontend.hooks.addAction('frontend/element_ready/tno_articles.default', function ($scope) {
        const swiperElement = $scope[0].querySelector('.tno-articles-swiper');

        if (swiperElement) {
            const settings = JSON.parse(swiperElement.getAttribute('data-settings'));
            const wrapperId = swiperElement.closest('.tno-articles-wrapper').id;

            const swiperOptions = {
                slidesPerView: settings.slidesPerView,
                spaceBetween: settings.spaceBetween,
                loop: settings.loop,
                breakpoints: settings.breakpoints
            };

            if (settings.autoplay) {
                swiperOptions.autoplay = settings.autoplay;
            }

            const prevBtn = document.querySelector(`#${wrapperId} .tno-swiper-prev`);
            const nextBtn = document.querySelector(`#${wrapperId} .tno-swiper-next`);
            if (prevBtn && nextBtn) {
                swiperOptions.navigation = {
                    nextEl: nextBtn,
                    prevEl: prevBtn,
                };
            }

            const paginationEl = document.querySelector(`#${wrapperId} .swiper-pagination`);
            if (paginationEl) {
                swiperOptions.pagination = {
                    el: paginationEl,
                    clickable: true,
                };
            }

            tnoStartSwiper(swiperElement, swiperOptions);
        }
    });

    // ==========================================
    // ۶. نظرات مشتریان درباره ما (کاروسل)
    // ==========================================
    elementorFrontend.hooks.addAction('frontend/element_ready/tno_about_testimonials.default', function ($scope) {
        initAboutTestimonialsCarousel($scope[0]);
    });

    // ==========================================
    // ۷. کاروسل عمومی ترندینو (سازگار با ویرایشگر المنتور)
    // ==========================================
    elementorFrontend.hooks.addAction('frontend/element_ready/tno_carousel.default', function ($scope) {
        initTnoCarousels($scope[0]);
    });

});

// ==========================================
// توابع عمومی و اجرای خارج از ویرایشگر المنتور (Front-End)
// ==========================================
document.addEventListener("DOMContentLoaded", function () {
    initTrendinoTabs();
    initTrendinoBestSellersTabs();
    initAboutTestimonialsCarousel(document);
    initTnoHeroCarousels(document);
    initTnoCarousels(document);
    initBestSellersSliders(document);
});

if (window.elementorFrontend && window.elementorFrontend.hooks) {
    window.elementorFrontend.hooks.addAction('frontend/element_ready/tno_hero.default', function ($scope) {
        initTnoHeroCarousels($scope[0]);
    });
    window.elementorFrontend.hooks.addAction('frontend/element_ready/tno_carousel.default', function ($scope) {
        initTnoCarousels($scope[0]);
    });
    initTnoHeroCarousels(document);
    initTnoCarousels(document);
}

// ==========================================
// تعداد ردیف اسلایدرها (inc/elementor/trait-tno-rows.php)
// ==========================================
function tnoRows(el) {
    return Math.max(1, parseInt(getComputedStyle(el).getPropertyValue('--rows'), 10) || 1);
}

// هر چند کارت یک ستون می‌شوند و هر ستون یک اسلاید است. برمی‌گرداند: تعداد ردیف.
function tnoGroupSlides(el) {
    const wrapper = el.querySelector('.swiper-wrapper');
    wrapper.querySelectorAll(':scope > .tno-slide-col').forEach((column) => {
        [...column.children].forEach((cell) => {
            cell.classList.remove('tno-slide-cell');
            cell.classList.add('swiper-slide');
        });
        column.replaceWith(...column.children);
    });

    const rows = tnoRows(el);
    if (rows < 2) return 1;
    const cells = [...wrapper.children];
    for (let i = 0; i < cells.length; i += rows) {
        const column = document.createElement('div');
        column.className = 'swiper-slide tno-slide-col';
        cells[i].before(column);
        cells.slice(i, i + rows).forEach((cell) => {
            cell.classList.remove('swiper-slide');
            cell.classList.add('tno-slide-cell');
            column.append(cell);
        });
    }
    return rows;
}

function tnoStartSwiper(el, options) {
    if (!el.classList.contains('tno-rows')) return new Swiper(el, options);

    const style = el.getAttribute('style');
    let rows;
    const start = () => {
        rows = tnoGroupSlides(el);
        const settings = { ...options };
        // ستون‌ها کمتر از کارت‌ها هستند؛ حلقه با اسلاید کم درست کار نمی‌کند و از آخر به اول برمی‌گردد.
        const views = [options, ...Object.values(options.breakpoints || {})].map((item) => item.slidesPerView || 1);
        if (settings.loop && rows > 1 && el.querySelectorAll('.tno-slide-col').length <= Math.ceil(Math.max(...views))) {
            settings.loop = false;
            settings.rewind = true;
        }
        new Swiper(el, settings);
    };
    start();

    // با عوض شدن اندازه صفحه شاید تعداد ردیف هم عوض شود.
    ['(max-width: 1024px)', '(max-width: 767px)'].forEach((query) => {
        window.matchMedia(query).addEventListener('change', () => {
            if (!el.isConnected || !el.swiper || tnoRows(el) === rows) return;
            el.swiper.destroy(true, true);
            // Swiper ویژگی style را هم پاک می‌کند که متغیرهای ردیف در آن است.
            el.setAttribute('style', style);
            start();
        });
    });
}

function initTnoHeroCarousels(root) {
    if (typeof Swiper === 'undefined') return;
    const heroes = (root || document).querySelectorAll('.tno-hero-swiper');
    heroes.forEach((el) => {
        if (el._tnoHeroRaf) {
            cancelAnimationFrame(el._tnoHeroRaf);
        }

        const initOne = () => {
            el._tnoHeroRaf = null;

            if (el.swiper && !el.swiper.destroyed) {
                el.swiper.update();
                return;
            }

            if (el.swiper && typeof el.swiper.destroy === 'function') {
                el.swiper.destroy(true, false);
            }

            const slideCount = el.querySelectorAll('.swiper-wrapper > .swiper-slide').length;
            if (!slideCount) return;

            const isLoop = el.dataset.loop === 'true' && slideCount > 1;
            const swiperOptions = {
                slidesPerView: 1,
                spaceBetween: 0,
                loop: isLoop,
                observer: true,
                observeParents: true,
                watchOverflow: true,
            };

            const nextEl = el.querySelector('.tno-hero-next');
            const prevEl = el.querySelector('.tno-hero-prev');
            if (nextEl && prevEl) {
                swiperOptions.navigation = {
                    nextEl: nextEl,
                    prevEl: prevEl,
                };
            }

            const paginationEl = el.querySelector('.tno-hero-pagination');
            if (paginationEl) {
                swiperOptions.pagination = {
                    el: paginationEl,
                    type: 'bullets',
                    clickable: true,
                };
            }

            tnoStartSwiper(el, swiperOptions);

            el.querySelectorAll('img').forEach((img) => {
                if (!img.complete) {
                    img.addEventListener('load', () => {
                        if (el.swiper && !el.swiper.destroyed) {
                            el.swiper.update();
                        }
                    }, { once: true });
                }
            });
        };

        // Defer one frame so Elementor editor layout width settles first
        el._tnoHeroRaf = requestAnimationFrame(initOne);
    });
}

function initTnoCarousels(root) {
    if (typeof Swiper === 'undefined') return;
    const carousels = (root || document).querySelectorAll('.tno-carousel');
    carousels.forEach((el) => {
        if (el._tnoCarouselRaf) {
            cancelAnimationFrame(el._tnoCarouselRaf);
        }

        const initOne = () => {
            el._tnoCarouselRaf = null;
            if (el.swiper && !el.swiper.destroyed) {
                el.swiper.update();
                return;
            }

            let settings = {};
            try {
                settings = JSON.parse(el.getAttribute('data-settings') || '{}');
            } catch (_) {
                settings = {};
            }

            if (el.swiper && typeof el.swiper.destroy === 'function') {
                el.swiper.destroy(true, false);
            }

            const outer = el.closest('.tno-carousel-outer');
            const prevBtn = outer ? outer.querySelector('.tno-carousel-prev') : null;
            const nextBtn = outer ? outer.querySelector('.tno-carousel-next') : null;
            if (prevBtn && nextBtn) {
                settings.navigation = {
                    prevEl: prevBtn,
                    nextEl: nextBtn,
                };
            }

            tnoStartSwiper(el, settings);

            el.querySelectorAll('img').forEach((img) => {
                if (!img.complete) {
                    img.addEventListener('load', () => {
                        if (el.swiper && !el.swiper.destroyed) {
                            el.swiper.update();
                        }
                    }, { once: true });
                }
            });
        };

        // Defer one animation frame so Elementor editor container width is settled
        el._tnoCarouselRaf = requestAnimationFrame(initOne);
    });
}

function initAboutTestimonialsCarousel(root) {
    const containers = (root || document).querySelectorAll('[data-tno-testi-carousel]');
    containers.forEach((carousel) => {
        if (carousel.dataset.tnoTestiBound === '1') return;
        carousel.dataset.tnoTestiBound = '1';

        const track = carousel.querySelector('[data-testi-track]');
        const slides = track ? Array.from(track.querySelectorAll('.tno-about-testi__slide')) : [];
        const prevBtn = carousel.querySelector('[data-testi-prev]');
        const nextBtn = carousel.querySelector('[data-testi-next]');

        if (!track || slides.length === 0) return;

        let index = 0;

        function getVisibleCount() {
            if (window.innerWidth <= 767) return 1;
            if (window.innerWidth <= 1024) return 2;
            return 3;
        }

        function getLastIndex() {
            return Math.max(0, Math.ceil(slides.length / tnoRows(carousel)) - getVisibleCount());
        }

        function update() {
            const visible = getVisibleCount();
            const maxIndex = getLastIndex();
            if (index > maxIndex) index = maxIndex;
            if (index < 0) index = 0;

            const isRtl = getComputedStyle(carousel).direction === 'rtl';
            const stepPct = 100 / visible;
            const offset = index * stepPct;
            track.style.transform = `translateX(${isRtl ? offset : -offset}%)`;

            if (prevBtn) prevBtn.disabled = (index <= 0);
            if (nextBtn) nextBtn.disabled = (index >= maxIndex);
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                const maxIndex = getLastIndex();
                index = index > 0 ? index - 1 : maxIndex;
                update();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                const maxIndex = getLastIndex();
                index = index < maxIndex ? index + 1 : 0;
                update();
            });
        }

        window.addEventListener('resize', update);
        update();
    });
}

function initTrendinoTabs() {
    const tabButtons = document.querySelectorAll('.tr-tab-btn');
    tabButtons.forEach(btn => {
        btn.removeEventListener('click', tabClickHandler);
        btn.addEventListener('click', tabClickHandler);
    });
}

function tabClickHandler(e) {
    const btn = e.currentTarget;
    const targetId = btn.getAttribute('data-target');
    const wrapper = btn.closest('.trendino-widget-wrapper');

    wrapper.querySelectorAll('.tr-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    wrapper.querySelectorAll('.tr-tab-pane').forEach(pane => pane.classList.remove('active'));
    wrapper.querySelector(`#${targetId}`).classList.add('active');
}

function initTrendinoBestSellersTabs() {
    const tabButtons = document.querySelectorAll('.tno-bestsellers-wrapper .tno-tab-btn');
    tabButtons.forEach(btn => {
        btn.removeEventListener('click', handleBestSellerTabClick);
        btn.addEventListener('click', handleBestSellerTabClick);
    });
}

function handleBestSellerTabClick(e) {
    const btn = e.currentTarget;
    const targetId = btn.getAttribute('data-target');
    const wrapper = btn.closest('.tno-bestsellers-wrapper');

    wrapper.querySelectorAll('.tno-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    wrapper.querySelectorAll('.tno-tab-pane').forEach(pane => pane.classList.remove('active'));
    const targetPane = wrapper.querySelector(`#${targetId}`);
    if (targetPane) {
        targetPane.classList.add('active');
        initBestSellersSliders(targetPane);
    }
}

// اسلایدر هر تب وقتی ساخته می‌شود که تب باز است؛ تب پنهان عرض ندارد.
function initBestSellersSliders(root) {
    if (typeof Swiper === 'undefined') return;
    root.querySelectorAll('.tno-bs-swiper').forEach((el) => {
        const pane = el.closest('.tno-tab-pane');
        if (el.swiper || (pane && !pane.classList.contains('active'))) return;

        const options = JSON.parse(el.dataset.settings || '{}');
        const slider = el.closest('.tno-bs-slider');
        const prevEl = slider.querySelector('.tno-swiper-prev');
        const nextEl = slider.querySelector('.tno-swiper-next');
        const dots = el.querySelector('.swiper-pagination');
        if (prevEl && nextEl) options.navigation = { prevEl, nextEl };
        if (dots) options.pagination = { el: dots, clickable: true };
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) delete options.autoplay;

        tnoStartSwiper(el, options);
    });
}