<?php
/**
 * «عمومی» in the theme settings: name, logo, favicon and brand colours, and where they are printed.
 *
 * Name, tagline, logo and favicon stay in the places WordPress itself keeps them (blogname, blogdescription,
 * custom_logo, site_icon), so plugins, Elementor and «تنظیمات > عمومی» always see the same values.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNO_LOGO_HEIGHT        = 56;
const TNO_LOGO_HEIGHT_MOBILE = 44;

/**
 * Brand colours: theme mod => default and CSS name.
 *
 * The styles use them as var(--tno-primary, #012561). A name is printed only when the colour was changed,
 * so an untouched site keeps every shade of the design.
 */
function tno_brand_colors(): array {
	return array(
		'tno_color_primary' => array( 'default' => '#012561', 'var' => 'primary' ),
		'tno_color_accent'  => array( 'default' => '#E81327', 'var' => 'accent' ),
		'tno_color_sale'    => array( 'default' => '#E54B4B', 'var' => 'sale' ),
	);
}

/** Section of tno_settings_schema(). */
function tno_general_settings_section(): array {
	$colors = tno_brand_colors();
	return array(
		'title'       => 'عمومی',
		'icon'        => 'dashicons-admin-home',
		'description' => 'نام سایت، لوگو، فاوآیکون و رنگ‌های اصلی قالب.',
		'groups'      => array(
			'هویت سایت' => array(
				'blogname'                => array( 'label' => 'نام سایت', 'type' => 'text', 'option' => 'blogname', 'required' => true, 'description' => 'در عنوان مرورگر، نتایج گوگل، ایمیل‌ها و فاکتور دیده می‌شود.' ),
				'blogdescription'         => array( 'label' => 'معرفی کوتاه سایت', 'type' => 'text', 'option' => 'blogdescription', 'description' => 'یک جمله درباره فروشگاه؛ در عنوان صفحه اصلی کنار نام سایت می‌آید.' ),
				'custom_logo'             => array( 'label' => 'لوگوی سایت', 'type' => 'media', 'default' => 0, 'description' => 'لوگوی هدر در دسکتاپ و موبایل. اگر لوگوی صفحه ورود و فاکتور را جدا انتخاب نکرده باشید، آنجا هم همین دیده می‌شود. PNG یا WebP با زمینه شفاف بهتر است؛ وردپرس فایل SVG را نمی‌پذیرد.' ),
				'tno_logo_height'         => array( 'label' => 'ارتفاع لوگو در دسکتاپ (پیکسل)', 'type' => 'number', 'default' => TNO_LOGO_HEIGHT, 'min' => 24, 'max' => 90, 'when' => array( 'custom_logo' => 'filled' ) ),
				'tno_logo_height_mobile'  => array( 'label' => 'ارتفاع لوگو در موبایل (پیکسل)', 'type' => 'number', 'default' => TNO_LOGO_HEIGHT_MOBILE, 'min' => 20, 'max' => 78, 'when' => array( 'custom_logo' => 'filled' ) ),
				'site_icon'               => array( 'label' => 'فاوآیکون', 'type' => 'media', 'option' => 'site_icon', 'default' => 0, 'square' => 512, 'description' => 'آیکون کنار عنوان صفحه در مرورگر و نتایج گوگل. تصویر مربع PNG، بهتر است ۵۱۲ در ۵۱۲ پیکسل باشد. وردپرس فایل SVG را نمی‌پذیرد.' ),
			),
			'رنگ‌های قالب' => array(
				'tno_color_primary' => array( 'label' => 'رنگ اصلی', 'type' => 'color', 'default' => $colors['tno_color_primary']['default'], 'on_white' => true, 'description' => 'سرمه‌ای قالب: فوتر، دکمه‌های اصلی، لینک‌ها و نوار اعلان.' ),
				'tno_color_accent'  => array( 'label' => 'رنگ تأکیدی', 'type' => 'color', 'default' => $colors['tno_color_accent']['default'], 'on_white' => true, 'description' => 'قرمز قالب: دکمه خرید، تب فعال، نشان‌ها و شمارنده هدر.' ),
				'tno_color_sale'    => array( 'label' => 'رنگ برچسب تخفیف', 'type' => 'color', 'default' => $colors['tno_color_sale']['default'], 'on_white' => true, 'description' => 'زمینه درصد تخفیف کنار قیمت‌ها.' ),
			),
		),
	);
}

/* ==========================================================================
   Logo and favicon
   ========================================================================== */

/** Id of the logo the shop chose, or 0. */
function tno_site_logo_id(): int {
	$id = (int) get_theme_mod( 'custom_logo' );
	return $id && wp_get_attachment_image_url( $id, 'full' ) ? $id : 0;
}

/** Address of the logo the shop chose, or the given picture of the theme. */
function tno_site_logo_url( string $fallback = '' ): string {
	$id = tno_site_logo_id();
	return $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : $fallback;
}

/** Logo of the header. */
function tno_header_logo( bool $is_mobile = false ): void {
	$id = tno_site_logo_id();
	if ( ! $id ) {
		printf( '<img src="%s" alt="%s" />', esc_url( get_template_directory_uri() . '/assets/img/logo-header.png' ), esc_attr( get_bloginfo( 'name' ) ) );
		return;
	}
	$height = $is_mobile
		? (int) get_theme_mod( 'tno_logo_height_mobile', TNO_LOGO_HEIGHT_MOBILE )
		: (int) get_theme_mod( 'tno_logo_height', TNO_LOGO_HEIGHT );
	echo wp_get_attachment_image( $id, 'full', false, array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		'class'    => 'tno-site-logo',
		'alt'      => get_bloginfo( 'name', 'display' ),
		'loading'  => 'eager',
		'decoding' => 'async',
		'sizes'    => '240px',
		'style'    => 'height:' . $height . 'px',
	) );
}

/** Small copies of a new favicon, the ones WordPress makes in its own settings; without them browsers load the full picture. */
add_action( 'tno_settings_saved', function ( string $tab ): void {
	$id   = (int) get_option( 'site_icon' );
	$file = 'general' === $tab && $id ? get_attached_file( $id ) : '';
	if ( ! $file || ! is_file( $file ) || ! wp_attachment_is_image( $id ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';

	$meta  = (array) wp_get_attachment_metadata( $id );
	$sizes = array();
	foreach ( ( new WP_Site_Icon() )->site_icon_sizes as $size ) {
		if ( $size < (int) ( $meta['width'] ?? 0 ) && empty( $meta['sizes'][ "site_icon-$size" ] ) ) {
			$sizes[ "site_icon-$size" ] = array( 'width' => $size, 'height' => $size, 'crop' => true );
		}
	}
	$editor = $sizes ? wp_get_image_editor( $file ) : null;
	if ( $editor && ! is_wp_error( $editor ) ) {
		$meta['sizes'] = $editor->multi_resize( $sizes ) + (array) ( $meta['sizes'] ?? array() );
		wp_update_attachment_metadata( $id, $meta );
	}
} );

/* ==========================================================================
   Colours
   ========================================================================== */

/** Mix a colour with black or white. */
function tno_color_mix( string $hex, int $with, float $share ): string {
	$parts = array_map( static fn( string $part ): int => (int) round( hexdec( $part ) * ( 1 - $share ) + $with * $share ), str_split( ltrim( $hex, '#' ), 2 ) );
	return vsprintf( '#%02x%02x%02x', $parts );
}

/** CSS of the colours that differ from the design, or an empty string. */
function tno_brand_css(): string {
	$vars  = array();
	$rules = '';
	foreach ( tno_brand_colors() as $mod => $color ) {
		$value = strtolower( (string) sanitize_hex_color( (string) get_theme_mod( $mod, $color['default'] ) ) );
		if ( 4 === strlen( $value ) ) {
			$value = '#' . $value[1] . $value[1] . $value[2] . $value[2] . $value[3] . $value[3];
		}
		if ( ! $value || strtolower( $color['default'] ) === $value ) {
			continue;
		}
		$name   = '--tno-' . $color['var'];
		$vars[] = "$name:$value";
		if ( 'sale' === $color['var'] ) {
			continue;
		}
		$vars[] = "$name-dark:" . tno_color_mix( $value, 0, 0.22 );
		$vars[] = "$name-soft:" . tno_color_mix( $value, 255, 0.9 );
		$vars[] = "$name-ring:" . tno_color_mix( $value, 255, 0.75 );
		// Icons carry the colour of the design in their own markup.
		$rules .= sprintf( '[fill="%1$s" i]{fill:%2$s}[stroke="%1$s" i]{stroke:%2$s}', $color['default'], $value );
	}
	return $vars ? ':root{' . implode( ';', $vars ) . '}' . $rules : '';
}

add_action( 'wp_enqueue_scripts', function (): void {
	$css = tno_brand_css();
	if ( $css ) {
		wp_add_inline_style( 'style', $css );
	}
}, 20 );

/** For the pages that print their own head: login and invoice. */
function tno_print_brand_css(): void {
	$css = tno_brand_css();
	if ( $css ) {
		echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hex colours only.
	}
}

/** A colour of a part of the page. While it has its default value it follows the brand colour. */
function tno_part_color( string $mod, string $default, string $var = '' ): string {
	$value = sanitize_hex_color( (string) get_theme_mod( $mod, $default ) ) ?: $default;
	return $var && 0 === strcasecmp( $value, $default ) ? "var(--tno-$var, $default)" : $value;
}

/* ==========================================================================
   Customizer: the settings of the theme are in one place only
   ========================================================================== */

add_action( 'customize_register', function ( WP_Customize_Manager $customizer ): void {
	$customizer->remove_section( 'title_tagline' );
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$customizer->add_section( 'tno_settings_link', array( 'title' => 'تنظیمات قالب ترندینو', 'priority' => 1 ) );
	$customizer->add_control( 'tno_settings_link', array(
		'section'     => 'tno_settings_link',
		'settings'    => array(),
		'type'        => 'hidden',
		'label'       => 'لوگو، رنگ‌ها، هدر، فوتر و فروشگاه',
		'description' => sprintf(
			'این تنظیمات در صفحه «تنظیمات قالب» هستند تا همه چیز یک جا باشد.<br><br><a class="button button-primary" href="%s" target="_top">رفتن به تنظیمات قالب</a>',
			esc_url( admin_url( 'admin.php?page=tno-settings' ) )
		),
	) );
}, 30 );
