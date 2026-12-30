<?php
/*
 * The marketplace copy has files encoded with ionCube. Without its loader PHP stops at the first of them, also in the
 * dashboard, where the shop owner could no longer switch the theme. So nothing is loaded then, and the reason is shown.
 */
if ( ! extension_loaded( 'ionCube Loader' ) && is_file( __DIR__ . '/inc/RTL_License_2d3758bd234fcc3b.php' ) ) {
	add_action( 'admin_notices', static function (): void {
		echo '<div class="notice notice-error"><p><strong>قالب ترندینو اجرا نشد:</strong> ionCube Loader روی این هاست فعال نیست. از پشتیبانی هاست بخواهید آن را برای PHP ' . esc_html( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ) . ' فعال کند، یا تا آن زمان قالب دیگری را فعال کنید.</p></div>';
	} );
	add_action( 'template_redirect', static function (): void {
		wp_die( current_user_can( 'switch_themes' ) ? 'ionCube Loader روی این هاست فعال نیست و قالب ترندینو بدون آن اجرا نمی‌شود. فقط مدیر سایت این توضیح را می‌بیند.' : 'سایت در حال به‌روزرسانی است. لطفاً کمی بعد دوباره سر بزنید.', 'در حال به‌روزرسانی', array( 'response' => 503 ) );
	} );
	return;
}

/**
 * Lightweight per-IP rate limiter for public (unauthenticated) AJAX endpoints.
 *
 * Uses transients so it works even when object caching is not available.
 *
 * @param string $action Unique action identifier.
 * @param int    $max    Maximum allowed hits inside the window.
 * @param int    $window Time window in seconds.
 * @return bool True when the request may proceed, false when the limit is reached.
 */
function tno_rate_limit_hit( string $action, int $max = 5, int $window = 600 ): bool {
    $max    = max( 1, $max );
    $window = max( 1, $window );
    $ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
    $user   = get_current_user_id();
    $key    = 'tno_rl_' . md5( $action . '|' . $ip . '|' . $user );
    $data   = get_transient( $key );

    if ( ! is_array( $data ) || ! isset( $data['count'], $data['start'] ) ) {
        $data = array( 'count' => 0, 'start' => time() );
    }

    if ( ( time() - (int) $data['start'] ) > $window ) {
        $data = array( 'count' => 0, 'start' => time() );
    }

    if ( (int) $data['count'] >= $max ) {
        return false;
    }

    $data['count'] = (int) $data['count'] + 1;
    set_transient( $key, $data, $window );

    return true;
}

function add_theme_scripts() {
	$style_path = get_stylesheet_directory() . '/style.css';
	$style_ver  = file_exists( $style_path ) ? (string) filemtime( $style_path ) : null;
	wp_enqueue_style( 'style', get_stylesheet_uri(), array(), $style_ver );

	// wp_enqueue_style( 'slider', get_template_directory_uri() . '/css/slider.css', array(), '1.1', 'all' );

    $widgets_js_path = get_template_directory() . '/assets/js/tno-widgets.js';
    $widgets_js_ver  = file_exists( $widgets_js_path ) ? (string) filemtime( $widgets_js_path ) : '1.1';
    wp_register_script( 
        'tno-widgets-script', 
        get_template_directory_uri() . '/assets/js/tno-widgets.js', 
        [ 'jquery', 'elementor-frontend' ], // وابستگی‌ها
        $widgets_js_ver, 
        true 
    );

    // انیمیشن‌های اسلایدر محصولات؛ ویجت آن‌ها را فقط در صورت نیاز بارگذاری می‌کند
    wp_register_style( 'tno-ticker', get_template_directory_uri() . '/assets/css/ticker.css', [ 'style' ], (string) filemtime( get_template_directory() . '/assets/css/ticker.css' ) );
    wp_register_script( 'tno-ticker', get_template_directory_uri() . '/assets/js/ticker.js', [], (string) filemtime( get_template_directory() . '/assets/js/ticker.js' ), true );

	// wp_enqueue_script( 'script', get_template_directory_uri() . '/js/script.js', array( 'jquery' ), 1.1, true );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
    if ( is_404() ) {
        $css_404 = get_template_directory() . '/assets/css/404.css';
        $js_404  = get_template_directory() . '/assets/js/404.js';
        if ( file_exists( $css_404 ) ) {
            wp_enqueue_style( 'tno-404', get_template_directory_uri() . '/assets/css/404.css', array( 'style' ), filemtime( $css_404 ) );
        }
        if ( file_exists( $js_404 ) ) {
            wp_enqueue_script( 'tno-404', get_template_directory_uri() . '/assets/js/404.js', array(), filemtime( $js_404 ), true );
        }
    }

    if ( function_exists( 'is_product' ) && is_product() ) {
        $pdp_css = get_template_directory() . '/assets/css/pdp.css';
        $pdp_js  = get_template_directory() . '/assets/js/pdp.js';
        $gal_js  = get_template_directory() . '/assets/js/pdp-gallery.js';

        if ( file_exists( $pdp_css ) ) {
            wp_enqueue_style(
                'tno-pdp-style',
                get_template_directory_uri() . '/assets/css/pdp.css',
                array(),
                filemtime( $pdp_css )
            );
        }

        if ( file_exists( $pdp_js ) ) {
            wp_enqueue_script(
                'tno-pdp-script',
                get_template_directory_uri() . '/assets/js/pdp.js',
                array(),
                filemtime( $pdp_js ),
                true
            );

            wp_localize_script( 'tno-pdp-script', 'tnoPdpData', array(
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'nonce'     => wp_create_nonce( 'tno_pdp_nonce' ),
                'productId' => get_queried_object_id(),
                'isLogged'  => is_user_logged_in(),
                'cartUrl'   => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '',
            ) );
        }

        if ( file_exists( $gal_js ) ) {
            wp_enqueue_script(
                'tno-pdp-gallery',
                get_template_directory_uri() . '/assets/js/pdp-gallery.js',
                array( 'tno-pdp-script' ),
                filemtime( $gal_js ),
                true
            );
        }
    }
}
add_action( 'wp_enqueue_scripts', 'add_theme_scripts' );
function register_trendino_menu() {
  	register_nav_menu( 'header-menu', 'منوی اصلی هدر' );
}
add_action( 'init', 'register_trendino_menu' );

require_once get_template_directory() . '/inc/dates.php';
require_once get_template_directory() . '/inc/prices.php';
require_once get_template_directory() . '/inc/megamenu.php';
require_once get_template_directory() . '/inc/header-ajax.php';
require_once get_template_directory() . '/inc/page-functions.php';

function tno_elementor_init() {
	// فراخوانی فایل تنظیمات المنتور
	require_once get_template_directory() . '/inc/elementor/elementor-init.php';
}
// استفاده از اکشن init برای اطمینان از لود شدن کلاسهای المنتور
add_action( 'init', 'tno_elementor_init' );

if (!function_exists("disable_emojis")) {
    function disable_emojis() {
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
        remove_action( 'admin_print_styles', 'print_emoji_styles' );
        remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
        remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
        remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
        }
    add_action( 'init', 'disable_emojis' );
}

include_once 'inc/theme-options.php';

function trendino_widgets_init() {
    // ثبت ۴ ستون برای فوتر
    for ( $i = 1; $i <= 4; $i++ ) {
        register_sidebar( array(
            'name'          => esc_html__( 'ستون فوتر ', 'trendino' ) . $i,
            'id'            => 'footer-col-' . $i,
            'description'   => esc_html__( 'ابزارک‌های این بخش در ستون ' . $i . ' فوتر نمایش داده می‌شوند.', 'trendino' ),
            'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
            'after_widget'  => '</div>',
            'before_title'  => '<h4 class="widget-title">',
            'after_title'   => '</h4>',
        ) );
    }
}
add_action( 'widgets_init', 'trendino_widgets_init' );

function trendino_register_footer_menu() {
    register_nav_menu( 'footer-menu', __( 'منوی ستون اول فوتر', 'trendino' ) );
}
add_action( 'init', 'trendino_register_footer_menu' );

// لیست فهرست‌های ساخته‌شده در وردپرس برای فیلد انتخاب
function mytheme_get_menus_choices() {
    $choices = array( '' => '— پیش‌فرض (جایگاه منو / لینک‌های نمونه) —' );
    $menus   = wp_get_nav_menus();
    if ( ! empty( $menus ) ) {
        foreach ( $menus as $menu ) {
            $choices[ $menu->term_id ] = $menu->name;
        }
    }
    return $choices;
}

// نمایش منوی ستون فوتر
// اولویت: ۱) فهرست انتخاب‌شده در تنظیمات قالب > فوتر  ۲) جایگاه منو  ۳) لینک‌های نمونه
function mytheme_footer_menu( $col, $location, $fallback_html ) {
    $menu_id = absint( get_theme_mod( 'footer_col' . $col . '_menu', 0 ) );

    if ( $menu_id && wp_get_nav_menu_object( $menu_id ) ) {
        wp_nav_menu( array(
            'menu'        => $menu_id,
            'container'   => false,
            'menu_class'  => 'footer-links',
            'depth'       => 1,
            'fallback_cb' => false,
        ) );
    } elseif ( has_nav_menu( $location ) ) {
        wp_nav_menu( array(
            'theme_location' => $location,
            'container'      => false,
            'menu_class'     => 'footer-links',
            'depth'          => 1,
        ) );
    } else {
        echo $fallback_html;
    }
}
if ( ! function_exists( 'mytheme_style_footer_title' ) ) {
    /**
     * Fallback for missing footer title styling function.
     * Sanitizes output to prevent XSS vulnerabilities.
     */
    function mytheme_style_footer_title( $title ) {
        return esc_html( $title );
    }
}

if ( ! function_exists( 'tno_render_footer_title' ) ) {
    /**
     * Render a footer title in two parts:
     * a plain title and an optional accent text with a custom color.
     *
     * @param string $title        Main title.
     * @param string $accent       Optional emphasized text.
     * @param string $accent_color Optional hex color for the emphasized text.
     */
    function tno_render_footer_title( $title, $accent = '', $accent_color = '' ) {
        echo '<span class="footer-title__main">' . mytheme_style_footer_title( $title ) . '</span>';

        $accent = trim( (string) $accent );
        if ( $accent !== '' ) {
            $style        = '';
            $accent_color = function_exists( 'sanitize_hex_color' ) ? sanitize_hex_color( $accent_color ) : '';
            if ( $accent_color ) {
                $style = ' style="color:' . esc_attr( $accent_color ) . '"';
            }
            echo '<span class="footer-title__accent"' . $style . '>' . esc_html( $accent ) . '</span>';
        }
    }
}
// Resolve conflicts between WordPress output buffering and server zlib compression
remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );
add_action( 'shutdown', function() {
    while ( @ob_end_flush() );
} );

require_once get_template_directory() . '/inc/plp-functions.php';
require_once get_template_directory() . '/inc/product-labels.php';
require_once get_template_directory() . '/inc/sms-providers.php';
require_once get_template_directory() . '/inc/sms.php';
require_once get_template_directory() . '/inc/login.php';
require_once get_template_directory() . '/inc/images.php';
require_once get_template_directory() . '/inc/general-settings.php';
require_once get_template_directory() . '/inc/admin-settings.php';
require_once get_template_directory() . '/inc/pdp-icons.php';
require_once get_template_directory() . '/inc/pdp-view.php';
require_once get_template_directory() . '/inc/pdp-functions.php';
require_once get_template_directory() . '/inc/pdp-modals.php';
require_once get_template_directory() . '/inc/compare-functions.php';
require_once get_template_directory() . '/inc/checkout-settings.php';
require_once get_template_directory() . '/inc/checkout-functions.php';
require_once get_template_directory() . '/inc/purchase-view.php';
require_once get_template_directory() . '/inc/club-settings.php';
require_once get_template_directory() . '/inc/club-functions.php';
require_once get_template_directory() . '/inc/myaccount-functions.php';
require_once get_template_directory() . '/inc/invoice.php';
require_once get_template_directory() . '/inc/signups.php';
require_once get_template_directory() . '/inc/signup-services.php';
require_once get_template_directory() . '/inc/stock-alerts.php';
require_once get_template_directory() . '/inc/pwa.php';
require_once get_template_directory() . '/inc/performance.php';
if ( is_admin() ) {
	require_once get_template_directory() . '/inc/sms-settings.php';
	require_once get_template_directory() . '/inc/signups-admin.php';
}
require_once get_template_directory() . '/inc/blog-functions.php';
require_once get_template_directory() . '/inc/blog-sections.php';
require_once get_template_directory() . '/inc/content-query.php';
require_once get_template_directory() . '/inc/blog-blocks.php';
require_once get_template_directory() . '/inc/stories-functions.php';
// Demo content: only while the WordPress importer runs.
add_action( 'import_start', static function (): void {
	require_once get_template_directory() . '/inc/demo-import.php';
} );

/**
 * 1. Declare Theme & WooCommerce Support.
 */
add_action( 'after_setup_theme', function() {
    load_theme_textdomain( 'trendino', get_template_directory() . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'custom-logo', array(
        'height'      => 60,
        'width'       => 200,
        'flex-height' => true,
        'flex-width'  => true,
    ) );

    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
}, 10 );

/**
 * 2. Load PDP Backend Module (already required above).
 */

/**
 * 3. Force Load Custom woocommerce/single-product.php (Bypasses WC_Template_Loader & Elementor)
 */
add_filter( 'template_include', function( $template ) {
    if ( is_singular( 'product' ) ) {
        $custom_pdp = get_stylesheet_directory() . '/woocommerce/single-product.php';
        if ( file_exists( $custom_pdp ) ) {
            return $custom_pdp;
        }
    }
    return $template;
}, 99999 );

/**
 * 4. Intercept wc_get_template_part if called directly
 */
add_filter( 'wc_get_template_part', function( $template, $slug, $name ) {
    if ( $slug === 'content' && $name === 'single-product' ) {
        $custom_pdp = get_stylesheet_directory() . '/woocommerce/single-product.php';
        if ( file_exists( $custom_pdp ) ) {
            return $custom_pdp;
        }
    }
    return $template;
}, 99999, 3 );

/**
 * 5. Enqueue PDP Assets is handled once in add_theme_scripts() above.
 */

require_once get_template_directory() . '/inc/pdp-gallery.php';
