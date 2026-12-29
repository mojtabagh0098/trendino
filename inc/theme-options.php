<?php
defined('ABSPATH') || exit;

function tf_footer_default($key) {
    $defaults = array(
        'brand_name'        => 'ترندینو',
        'description_1'     => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است.',
        'description_2'     => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است.',
        'newsletter_title'  => 'آدرس ایمیل خود را وارد کنید',
        'newsletter_button' => 'عضویت',
        'phone_1'           => '091212345678',
        'phone_2'           => '326-1234567',
        'email'             => 'abcdefg@gmail.com',
        'address'           => 'تهران، خیابان ولیعصر، بالاتر از میدان ونک، پلاک ۵۵، طبقه اول',
        'bg_color'          => '#06265f',
        'accent_color'      => '#ff4354',
    );

    return isset($defaults[$key]) ? $defaults[$key] : '';
}

function tf_footer_mod($key) {
    return get_theme_mod('tf_footer_' . $key, tf_footer_default($key));
}

add_action('after_setup_theme', function () {
    register_nav_menus(array(
        'tf_footer_quick'      => 'فوتر: دسترسی سریع',
        'tf_footer_products'   => 'فوتر: محصولات پرفروش',
        'tf_footer_categories' => 'فوتر: دسته‌بندی محصولات',
    ));
});

add_action('wp_enqueue_scripts', function () {
    // wp_enqueue_style(
    //     'tf-custom-footer',
    //     get_theme_file_uri('/assets/css/custom-footer.css'),
    //     array(),
    //     '1.0.0'
    // );
});

/* لینک‌های نمونه تا قبل از ساخت فهرست‌های اختصاصی */
function tf_footer_menu($location) {
    $examples = array(
        'tf_footer_quick' => array(
            array('محصولات', '/shop/'),
            array('درباره ما', '/about-us/'),
            array('تماس با ما', '/contact-us/'),
            array('بلاگ', '/blog/'),
            array('شگفت‌انگیزها', '/shop/'),
        ),
        'tf_footer_products' => array(
            array('گوشی آیفون', '/shop/'),
            array('گوشی سامسونگ', '/shop/'),
            array('محافظ گوشی', '/shop/'),
            array('گوشی شیائومی', '/shop/'),
            array('کنسول بازی', '/shop/'),
        ),
        'tf_footer_categories' => array(
            array('لپتاپ', '/shop/'),
            array('گوشی', '/shop/'),
            array('ساعت هوشمند', '/shop/'),
            array('هدفون', '/shop/'),
            array('کنسول بازی', '/shop/'),
        ),
    );

    if (has_nav_menu($location)) {
        wp_nav_menu(array(
            'theme_location' => $location,
            'container'      => false,
            'menu_class'     => 'tf-footer__links',
            'depth'          => 1,
        ));
        return;
    }

    echo '<ul class="tf-footer__links">';
    foreach ($examples[$location] as $item) {
        printf(
            '<li><a href="%s">%s</a></li>',
            esc_url(home_url($item[1])),
            esc_html($item[0])
        );
    }
    echo '</ul>';
}

function tf_footer_newsletter_submit() {
    $status = 'error';

    if (
        isset($_POST['tf_footer_nonce']) &&
        wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['tf_footer_nonce'])),
            'tf_footer_newsletter'
        ) &&
        empty($_POST['website'])
    ) {
        $email = isset($_POST['subscriber_email'])
            ? sanitize_email(wp_unslash($_POST['subscriber_email']))
            : '';

        // Saved in the list first: a site without working mail used to lose the address.
        if ( is_email( $email ) && tno_rate_limit_hit( 'footer_newsletter', 5, HOUR_IN_SECONDS ) && tno_signup_add( 'footer', array( 'email' => $email, 'page' => tno_signup_page() ) ) ) {
            $status = 'success';
        }
    }

    $referer = wp_get_referer();
    $target  = $referer ? $referer : home_url('/');
    $target  = remove_query_arg('tf_footer_status', $target);
    $target  = add_query_arg('tf_footer_status', $status, $target);

    wp_safe_redirect($target . '#theme-footer');
    exit;
}

add_action('admin_post_nopriv_tf_footer_newsletter', 'tf_footer_newsletter_submit');
add_action('admin_post_tf_footer_newsletter', 'tf_footer_newsletter_submit');

/**
 * متغیرهای CSS نوار اعلان و شمارنده هدر (تنظیمات قالب > هدر و اعلان)
 * رنگی که عوض نشده باشد از رنگ‌های تب «عمومی» پیروی می‌کند.
 */
add_action( 'wp_head', 'tno_header_customizer_dynamic_css', 99 );
function tno_header_customizer_dynamic_css() {
    // نوار اعلان
    $ann_bg      = tno_part_color( 'tno_ann_bg_color', '#012561', 'primary' );
    $ann_text    = tno_part_color( 'tno_ann_text_color', '#ffffff' );
    $ann_bold    = tno_part_color( 'tno_ann_bold_color', '#ffffff' );
    $ann_font    = get_theme_mod( 'tno_ann_font_family', 'rokh' );
    $ann_size    = absint( get_theme_mod( 'tno_ann_font_size', 16 ) );
    $ann_weight  = get_theme_mod( 'tno_ann_font_weight', '400' );
    $ann_pad_y   = absint( get_theme_mod( 'tno_ann_padding_y', 10 ) );

    // تایمر شگفت‌انگیز هدر
    $hd_primary  = tno_part_color( 'tno_hdeal_primary_color', '#E81327', 'accent' );
    $hd_title    = tno_part_color( 'tno_hdeal_title_color', '#212121' );
    $hd_num      = tno_part_color( 'tno_hdeal_num_color', '#ffffff' );
    $hd_font     = get_theme_mod( 'tno_hdeal_font_family', "'Yekan Bakh'" );
    $hd_size     = absint( get_theme_mod( 'tno_hdeal_title_size', 15 ) );

    // Only allow the font stacks of the settings page.
    $allowed_fonts = array( 'rokh', 'yekanbakh', "'Yekan Bakh'", 'inherit' );
    $ann_font      = in_array( $ann_font, $allowed_fonts, true ) ? $ann_font : 'rokh';
    $hd_font       = in_array( $hd_font, $allowed_fonts, true ) ? $hd_font : "'Yekan Bakh'";
    $allowed_weights = array( '300', '400', '500', '700', '800' );
    $ann_weight    = in_array( (string) $ann_weight, $allowed_weights, true ) ? (string) $ann_weight : '400';
    ?>
    <style id="tno-header-customizer-css">
        :root {
            --tno-ann-bg: <?php echo esc_attr( $ann_bg ); ?>;
            --tno-ann-text: <?php echo esc_attr( $ann_text ); ?>;
            --tno-ann-bold: <?php echo esc_attr( $ann_bold ); ?>;
            --tno-ann-font: <?php echo $ann_font; ?>;
            --tno-ann-size: <?php echo $ann_size; ?>px;
            --tno-ann-weight: <?php echo esc_attr( $ann_weight ); ?>;
            --tno-ann-pad-y: <?php echo $ann_pad_y; ?>px;

            --tno-hd-primary: <?php echo esc_attr( $hd_primary ); ?>;
            --tno-hd-title: <?php echo esc_attr( $hd_title ); ?>;
            --tno-hd-num: <?php echo esc_attr( $hd_num ); ?>;
            --tno-hd-font: <?php echo $hd_font; ?>;
            --tno-hd-size: <?php echo $hd_size; ?>px;
        }
    </style>
    <?php
}

/**
 * اسکریپت فرانت‌اند برای شمارش معکوس تایمر هدر (اعداد فارسی) و دکمه بستن نوار اعلان
 */
add_action( 'wp_footer', 'tno_header_deal_and_ann_scripts', 98 );
function tno_header_deal_and_ann_scripts() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // ۱. بستن نوار اعلان بالا
        const closeBtn = document.querySelector('.c-announcement__close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                const bar = this.closest('.c-announcement');
                if (bar) {
                    bar.style.display = 'none';
                }
            });
        }

        // ۲. تایمر شگفت‌انگیز هدر با تبدیل به اعداد فارسی
        const timerEl = document.querySelector('.tno-header-deal__timer');
        if (!timerEl) return;

        const endTimeStr = timerEl.getAttribute('data-end');
        if (!endTimeStr) return;

        const targetDate = new Date(endTimeStr).getTime();
        if (isNaN(targetDate)) return;

        const toPersianDigits = function(num) {
            const persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            return String(num).replace(/\d/g, function(d) { return persian[d]; });
        };

        const elDays = timerEl.querySelector('[data-unit="days"]');
        const elHours = timerEl.querySelector('[data-unit="hours"]');
        const elMinutes = timerEl.querySelector('[data-unit="minutes"]');
        const elSeconds = timerEl.querySelector('[data-unit="seconds"]');

        const updateHeaderTimer = function() {
            const now = new Date().getTime();
            const diff = targetDate - now;

            if (diff <= 0) {
                if (elDays) elDays.textContent = '۰';
                if (elHours) elHours.textContent = '۰';
                if (elMinutes) elMinutes.textContent = '۰';
                if (elSeconds) elSeconds.textContent = '۰';
                return;
            }

            const d = Math.floor(diff / (1000 * 60 * 60 * 24));
            const h = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const s = Math.floor((diff % (1000 * 60)) / 1000);

            if (elDays) elDays.textContent = toPersianDigits(d);
            if (elHours) elHours.textContent = toPersianDigits(h);
            if (elMinutes) elMinutes.textContent = toPersianDigits(m < 10 ? '0' + m : m);
            if (elSeconds) elSeconds.textContent = toPersianDigits(s < 10 ? '0' + s : s);
        };

        updateHeaderTimer();
        setInterval(updateHeaderTimer, 1000);
    });
    </script>
    <?php
}