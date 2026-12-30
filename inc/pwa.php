<?php
/**
 * Web app: customers put the shop on the home screen of their phone and open it like an app.
 *
 * Settings: theme settings > «وب اپلیکیشن». Addresses, all below the home page so that they cover the whole site:
 *   /?tno_pwa=manifest   name, icons, colours and shortcuts
 *   /?tno_pwa=sw         service worker (assets/js/pwa-sw.js with its values in front)
 *   /?tno_pwa=offline    page for when there is no connection
 *
 * Shop pages are never kept on the phone: an old price or an old cart would be worse than no page.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The values an untouched site has. Names come from the site itself. */
function tno_pwa_defaults(): array {
	$name  = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
	$name  = '' !== trim( $name ) ? trim( $name ) : 'فروشگاه';
	$words = preg_split( '/\s+/u', $name );
	return array(
		'tno_pwa_enable'          => 1,
		'tno_pwa_name'            => $name,
		'tno_pwa_short_name'      => mb_strlen( $name ) <= 12 ? $name : mb_substr( $words[0], 0, 12 ),
		'tno_pwa_description'     => 'خرید آنلاین، پیگیری سفارش و باشگاه مشتریان، با یک لمس از صفحه اصلی گوشی.',
		'tno_pwa_icon'            => 0,
		'tno_pwa_theme_color'     => '#012561',
		'tno_pwa_bg_color'        => '#ffffff',
		'tno_pwa_display'         => 'standalone',
		'tno_pwa_orientation'     => 'portrait',
		'tno_pwa_start'           => 'home',
		'tno_pwa_short_shop'      => 1,
		'tno_pwa_short_cart'      => 1,
		'tno_pwa_short_orders'    => 1,
		'tno_pwa_short_wishlist'  => 1,
		'tno_pwa_prompt'          => 1,
		'tno_pwa_prompt_title'    => 'نصب اپلیکیشن ' . $name,
		'tno_pwa_prompt_text'     => 'بدون دانلود از مارکت؛ فروشگاه و سفارش‌ها همیشه دم دست شما.',
		'tno_pwa_prompt_button'   => 'نصب',
		'tno_pwa_prompt_views'    => 2,
		'tno_pwa_prompt_days'     => 14,
		'tno_pwa_offline_title'   => 'اینترنت وصل نیست',
		'tno_pwa_offline_text'    => 'اتصال گوشی را بررسی کنید و دوباره امتحان کنید. سبد خرید شما سر جایش می‌ماند.',
		'tno_pwa_offline_button'  => 'تلاش دوباره',
	);
}

/** A setting. A text that was emptied goes back to its default. */
function tno_pwa_option( string $key ) {
	$default = tno_pwa_defaults()[ $key ];
	$value   = get_theme_mod( $key, $default );
	return is_string( $default ) && '' === trim( (string) $value ) ? $default : $value;
}

function tno_pwa_enabled(): bool {
	return (bool) tno_pwa_option( 'tno_pwa_enable' );
}

function tno_pwa_url( string $what ): string {
	return add_query_arg( 'tno_pwa', $what, home_url( '/' ) );
}

/** Colour of the bar above the page. Untouched, it follows the main colour of the theme. */
function tno_pwa_theme_color(): string {
	$color = (string) tno_pwa_option( 'tno_pwa_theme_color' );
	if ( 0 === strcasecmp( $color, '#012561' ) ) {
		$color = (string) get_theme_mod( 'tno_color_primary', $color );
	}
	return sanitize_hex_color( $color ) ?: '#012561';
}

/* ==========================================================================
   Settings
   ========================================================================== */

add_filter( 'tno_settings_schema', function ( array $sections ): array {
	$on     = array( 'tno_pwa_enable' => array( '1' ) );
	$prompt = $on + array( 'tno_pwa_prompt' => array( '1' ) );
	$groups = array(
		'برنامه' => array(
			'tno_pwa_enable'      => array( 'label' => 'فعال بودن وب اپلیکیشن', 'type' => 'checkbox', 'description' => 'مشتری می‌تواند فروشگاه را مثل یک اپلیکیشن روی گوشی نصب کند. اگر افزونه دیگری همین کار را می‌کند، یکی را خاموش کنید.' ),
			'tno_pwa_name'        => array( 'label' => 'نام کامل', 'type' => 'text', 'description' => 'در پنجره نصب دیده می‌شود. خالی = نام سایت.', 'when' => $on ),
			'tno_pwa_short_name'  => array( 'label' => 'نام کوتاه زیر آیکون', 'type' => 'text', 'description' => 'تا ۱۲ نویسه؛ بلندتر از آن روی گوشی بریده می‌شود.', 'when' => $on ),
			'tno_pwa_description' => array( 'label' => 'توضیح کوتاه', 'type' => 'text', 'wide' => true, 'when' => $on ),
		),
		'آیکون و ظاهر' => array(
			'tno_pwa_icon'        => array( 'label' => 'آیکون اپلیکیشن', 'type' => 'media', 'square' => 512, 'description' => 'PNG مربع، ۵۱۲ در ۵۱۲ پیکسل. خالی = فاوآیکون سایت در تب عمومی. اندازه‌های لازم برای اندروید و آیفون خودکار ساخته می‌شوند.', 'when' => $on ),
			'tno_pwa_theme_color' => array( 'label' => 'رنگ نوار بالای گوشی', 'type' => 'color', 'description' => 'تا وقتی عوض نشود، از رنگ اصلی قالب پیروی می‌کند.', 'when' => $on ),
			'tno_pwa_bg_color'    => array( 'label' => 'زمینه صفحه شروع', 'type' => 'color', 'description' => 'لحظه باز شدن برنامه، پشت آیکون دیده می‌شود.', 'when' => $on ),
			'tno_pwa_display'     => array( 'label' => 'شکل باز شدن', 'type' => 'select', 'choices' => array( 'standalone' => 'مثل اپلیکیشن، بدون نوار مرورگر', 'minimal-ui' => 'با دکمه‌های برگشت و تازه‌سازی' ), 'when' => $on ),
			'tno_pwa_orientation' => array( 'label' => 'چرخش صفحه', 'type' => 'select', 'choices' => array( 'portrait' => 'فقط عمودی', 'any' => 'آزاد' ), 'when' => $on ),
		),
		'شروع و میانبرها' => array(
			'tno_pwa_start'          => array( 'label' => 'برنامه با کدام صفحه باز شود؟', 'type' => 'select', 'choices' => array( 'home' => 'صفحه اصلی', 'shop' => 'فروشگاه', 'account' => 'حساب کاربری' ), 'wide' => true, 'description' => 'میانبرهای زیر با نگه داشتن انگشت روی آیکون برنامه باز می‌شوند (اندروید).', 'when' => $on ),
			'tno_pwa_short_shop'     => array( 'label' => 'میانبر فروشگاه', 'type' => 'checkbox', 'when' => $on ),
			'tno_pwa_short_cart'     => array( 'label' => 'میانبر سبد خرید', 'type' => 'checkbox', 'when' => $on ),
			'tno_pwa_short_orders'   => array( 'label' => 'میانبر سفارش‌های من', 'type' => 'checkbox', 'when' => $on ),
			'tno_pwa_short_wishlist' => array( 'label' => 'میانبر علاقه‌مندی‌ها', 'type' => 'checkbox', 'when' => $on ),
		),
		'پیشنهاد نصب در موبایل' => array(
			'tno_pwa_prompt'        => array( 'label' => 'نمایش کارت پیشنهاد نصب', 'type' => 'checkbox', 'description' => 'در سبد خرید، تسویه حساب و صفحه ورود نمایش داده نمی‌شود. در آیفون، راهنمای نصب می‌آید.', 'when' => $on ),
			'tno_pwa_prompt_title'  => array( 'label' => 'عنوان کارت', 'type' => 'text', 'when' => $prompt ),
			'tno_pwa_prompt_button' => array( 'label' => 'متن دکمه', 'type' => 'text', 'when' => $prompt ),
			'tno_pwa_prompt_text'   => array( 'label' => 'متن کارت', 'type' => 'text', 'wide' => true, 'when' => $prompt ),
			'tno_pwa_prompt_views'  => array( 'label' => 'از چندمین صفحه نمایش داده شود؟', 'type' => 'number', 'min' => 1, 'max' => 20, 'description' => '۲ یعنی بازدیدکننده تازه‌وارد در اولین صفحه کارتی نمی‌بیند.', 'when' => $prompt ),
			'tno_pwa_prompt_days'   => array( 'label' => 'فاصله نمایش دوباره بعد از بستن (روز)', 'type' => 'number', 'min' => 1, 'max' => 365, 'when' => $prompt ),
		),
		'صفحه بدون اینترنت' => array(
			'tno_pwa_offline_title'  => array( 'label' => 'عنوان', 'type' => 'text', 'when' => $on ),
			'tno_pwa_offline_button' => array( 'label' => 'متن دکمه', 'type' => 'text', 'when' => $on ),
			'tno_pwa_offline_text'   => array( 'label' => 'توضیح', 'type' => 'text', 'wide' => true, 'when' => $on ),
		),
	);
	$defaults = tno_pwa_defaults();
	foreach ( $groups as $group => $fields ) {
		foreach ( array_keys( $fields ) as $key ) {
			$groups[ $group ][ $key ]['default'] = $defaults[ $key ];
		}
	}
	$sections['pwa'] = array(
		'title'       => 'وب اپلیکیشن',
		'icon'        => 'dashicons-smartphone',
		'description' => 'نصب فروشگاه روی گوشی مشتری، بدون مارکت.',
		'render'      => 'tno_pwa_status_panel',
		'groups'      => $groups,
	);
	return $sections;
} );

/** Above the fields: is everything in place for phones to offer the installation? */
function tno_pwa_status_panel(): void {
	$source = tno_pwa_icon_source();
	$icons  = tno_pwa_icons();
	$origin = array(
		'app'     => 'آیکون اختصاصی',
		'favicon' => 'فاوآیکون سایت',
		'theme'   => 'آیکون پیش‌فرض قالب؛ آیکون خودتان را بگذارید',
	);
	$host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$secure = 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) || in_array( $host, array( 'localhost', '127.0.0.1' ), true );
	$width  = $source ? (int) ( wp_getimagesize( $source['file'] )[0] ?? 0 ) : 0;
	$other  = defined( 'SUPERPWA_VERSION' ) || defined( 'PWAFORWP_PLUGIN_VERSION' );
	$checks = array(
		array( tno_pwa_enabled(), 'وب اپلیکیشن فعال است.', 'وب اپلیکیشن خاموش است. نسخه‌های نصب‌شده مثل یک صفحه معمولی باز می‌شوند.' ),
		array( $secure, 'نشانی سایت https است.', 'نشانی سایت https نیست؛ گوشی‌ها بدون آن اجازه نصب نمی‌دهند.' ),
		array( (bool) $source, 'آیکون آماده است: ' . ( $source ? $origin[ $source['from'] ] : '' ) . '.', 'آیکون ندارید. فاوآیکون را در تب عمومی یا آیکون اپلیکیشن را پایین همین صفحه انتخاب کنید.' ),
	);
	if ( $source && $width < 512 ) {
		$checks[] = array( false, '', 'آیکون کوچک‌تر از ۵۱۲ پیکسل است و روی گوشی تار دیده می‌شود.' );
	}
	if ( $other ) {
		$checks[] = array( false, '', 'یک افزونه وب اپلیکیشن دیگر هم فعال است. یکی از آن دو را خاموش کنید.' );
	}
	$ready = ! in_array( false, array_column( $checks, 0 ), true );
	?>
	<div id="tno-pwa-status" class="tno-alert tno-pwa-status <?php echo $ready ? 'ready' : 'warning'; ?>" role="status">
		<span class="tno-pwa-app">
			<?php if ( $icons ) : ?><img src="<?php echo esc_url( $icons['maskable']['src'] ?? $icons['512']['src'] ); ?>" alt="" width="60" height="60"><?php endif; ?>
			<span><?php echo esc_html( tno_pwa_option( 'tno_pwa_short_name' ) ); ?></span>
		</span>
		<div>
			<strong><?php echo $ready ? 'آماده نصب روی گوشی' : ( tno_pwa_enabled() ? 'هنوز کامل نیست' : 'خاموش است' ); ?></strong>
			<ul>
				<?php foreach ( $checks as $check ) : ?>
					<li><span class="dashicons dashicons-<?php echo $check[0] ? 'yes' : 'warning'; ?>" aria-hidden="true"></span><?php echo esc_html( $check[0] ? $check[1] : $check[2] ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p>برای گذاشتن دکمه نصب در فهرست، فوتر یا المنتور، لینک آن را <code dir="ltr">#install-app</code> بگذارید.</p>
		</div>
	</div>
	<?php
}

add_action( 'admin_print_footer_scripts', function (): void {
	if ( 'tno-settings' !== ( $_GET['page'] ?? '' ) ) {
		return;
	}
	// The state above depends on this tab and on the favicon and colours of the general tab.
	?>
	<script>
	document.getElementById('tno-settings-app')?.addEventListener('tno:saved', async ({ detail }) => {
		if (!['pwa', 'general'].includes(detail.tab)) return;
		const page = await fetch(location.href, { credentials: 'same-origin' }).then((r) => r.text()).catch(() => '');
		const fresh = new DOMParser().parseFromString(page, 'text/html').getElementById('tno-pwa-status');
		if (fresh) document.getElementById('tno-pwa-status').replaceWith(fresh);
	});
	</script>
	<?php
} );

/* ==========================================================================
   Icons
   ========================================================================== */

/** The picture the icons are made of: file, address and where it comes from. Empty when the shop has none. */
function tno_pwa_icon_source(): array {
	foreach ( array( 'app' => (int) tno_pwa_option( 'tno_pwa_icon' ), 'favicon' => (int) get_option( 'site_icon' ) ) as $from => $id ) {
		$file = $id ? get_attached_file( $id ) : '';
		if ( $file && is_file( $file ) ) {
			return array( 'file' => $file, 'url' => (string) wp_get_attachment_url( $id ), 'from' => $from );
		}
	}
	// The mark of Trendino stands in as long as the header shows its logo too, not on a shop with a logo of its own.
	if ( tno_site_logo_id() ) {
		return array();
	}
	return array(
		'file' => get_template_directory() . '/assets/img/pwa/app-icon.png',
		'url'  => get_template_directory_uri() . '/assets/img/pwa/app-icon.png',
		'from' => 'theme',
	);
}

/**
 * Icons of the app: 192, 512, maskable (Android cuts it into its own shape) and apple.
 *
 * @return array<string, array{src: string, size: int, type: string}>
 */
function tno_pwa_icons(): array {
	$source = tno_pwa_icon_source();
	if ( ! $source ) {
		return array();
	}
	$background = (string) tno_pwa_option( 'tno_pwa_bg_color' );
	$key        = substr( md5( $source['file'] . '|' . filemtime( $source['file'] ) . '|' . $background ), 0, 10 );
	$uploads    = wp_upload_dir( null, false );
	$saved      = get_option( 'tno_pwa_icons', array() );
	if ( ( $saved['key'] ?? '' ) !== $key ) {
		$saved = array( 'key' => $key, 'files' => tno_pwa_make_icons( $source['file'], $background, $uploads['basedir'] . '/trendino-pwa', $key ) );
		update_option( 'tno_pwa_icons', $saved );
	}

	$icons = array();
	foreach ( $saved['files'] as $name => $size ) {
		$icons[ $name ] = array( 'src' => set_url_scheme( $uploads['baseurl'] ) . "/trendino-pwa/$name-$key.png", 'size' => $size, 'type' => 'image/png' );
	}
	if ( ! $icons ) {
		// The server cannot make pictures. The one that was chosen still does.
		$info         = wp_getimagesize( $source['file'] );
		$icons['512'] = array( 'src' => $source['url'], 'size' => (int) ( $info[0] ?? 512 ), 'type' => (string) ( $info['mime'] ?? 'image/png' ) );
	}
	return $icons;
}

/** Draws the icons and returns name => size; empty when that is not possible. */
function tno_pwa_make_icons( string $file, string $background, string $folder, string $key ): array {
	if ( ! function_exists( 'imagecreatefromstring' ) || ! wp_mkdir_p( $folder ) ) {
		return array();
	}
	wp_raise_memory_limit( 'image' );
	$picture = @imagecreatefromstring( (string) file_get_contents( $file ) );
	if ( ! $picture ) {
		return array();
	}
	imagepalettetotruecolor( $picture );
	$width  = imagesx( $picture );
	$height = imagesy( $picture );

	// An icon with a filled background goes on in the colour of its corner, one without gets the colour of the settings.
	$corner = imagecolorsforindex( $picture, imagecolorat( $picture, 0, 0 ) );
	$filled = 0 === $corner['alpha'];
	$fill   = $filled ? array( $corner['red'], $corner['green'], $corner['blue'] ) : array_map( 'hexdec', str_split( ltrim( tno_pwa_long_hex( $background ), '#' ), 2 ) );

	foreach ( (array) glob( $folder . '/*.png' ) as $old ) {
		wp_delete_file( $old );
	}
	$files = array();
	// name => size, share of the picture, background
	foreach ( array(
		'192'      => array( 192, 1, false ),
		'512'      => array( 512, 1, false ),
		'maskable' => array( 512, $filled ? 0.8 : 0.64, true ),
		'apple'    => array( 180, $filled ? 1 : 0.8, true ),
	) as $name => $icon ) {
		list( $size, $share, $solid ) = $icon;
		$canvas = imagecreatetruecolor( $size, $size );
		imagealphablending( $canvas, false );
		imagesavealpha( $canvas, true );
		imagefill( $canvas, 0, 0, $solid ? imagecolorallocate( $canvas, $fill[0], $fill[1], $fill[2] ) : imagecolorallocatealpha( $canvas, 255, 255, 255, 127 ) );
		imagealphablending( $canvas, $solid );
		$scale = $size * $share / max( $width, $height );
		$w     = (int) round( $width * $scale );
		$h     = (int) round( $height * $scale );
		imagecopyresampled( $canvas, $picture, (int) ( ( $size - $w ) / 2 ), (int) ( ( $size - $h ) / 2 ), 0, 0, $w, $h, $width, $height );
		if ( imagepng( $canvas, "$folder/$name-$key.png", 9 ) ) {
			$files[ $name ] = $size;
		}
		unset( $canvas );
	}
	return 4 === count( $files ) ? $files : array();
}

/** #abc => #aabbcc */
function tno_pwa_long_hex( string $color ): string {
	$color = sanitize_hex_color( $color ) ?: '#ffffff';
	return 4 === strlen( $color ) ? '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3] : $color;
}

/* ==========================================================================
   Manifest, service worker and offline page
   ========================================================================== */

/** Pages of the shop a shortcut or the start can point at. */
function tno_pwa_pages(): array {
	$home = home_url( '/' );
	if ( ! function_exists( 'wc_get_page_permalink' ) ) {
		return array( 'home' => $home );
	}
	return array(
		'home'     => $home,
		'shop'     => wc_get_page_permalink( 'shop' ),
		'cart'     => wc_get_cart_url(),
		'account'  => wc_get_page_permalink( 'myaccount' ),
		'orders'   => wc_get_account_endpoint_url( 'orders' ),
		'wishlist' => wc_get_account_endpoint_url( 'tno-wishlist' ),
	);
}

function tno_pwa_manifest(): array {
	$pages     = tno_pwa_pages();
	$shortcuts = array();
	foreach ( array( 'shop' => 'فروشگاه', 'cart' => 'سبد خرید', 'orders' => 'سفارش‌های من', 'wishlist' => 'علاقه‌مندی‌ها' ) as $page => $label ) {
		if ( tno_pwa_option( "tno_pwa_short_$page" ) && ! empty( $pages[ $page ] ) ) {
			$shortcuts[] = array( 'name' => $label, 'url' => $pages[ $page ] );
		}
	}
	$icons = array();
	foreach ( tno_pwa_icons() as $name => $icon ) {
		if ( 'apple' !== $name ) {
			$icons[] = array( 'src' => $icon['src'], 'sizes' => $icon['size'] . 'x' . $icon['size'], 'type' => $icon['type'], 'purpose' => 'maskable' === $name ? 'maskable' : 'any' );
		}
	}
	return apply_filters( 'tno_pwa_manifest', array(
		'id'               => home_url( '/' ),
		'name'             => tno_pwa_option( 'tno_pwa_name' ),
		'short_name'       => tno_pwa_option( 'tno_pwa_short_name' ),
		'description'      => tno_pwa_option( 'tno_pwa_description' ),
		'lang'             => 'fa',
		'dir'              => 'rtl',
		'start_url'        => $pages[ tno_pwa_option( 'tno_pwa_start' ) ] ?? $pages['home'],
		'scope'            => home_url( '/' ),
		'display'          => tno_pwa_option( 'tno_pwa_display' ),
		'orientation'      => tno_pwa_option( 'tno_pwa_orientation' ),
		'theme_color'      => tno_pwa_theme_color(),
		'background_color' => tno_pwa_option( 'tno_pwa_bg_color' ),
		'categories'       => array( 'shopping' ),
		'icons'            => $icons,
		'shortcuts'        => $shortcuts,
	) );
}

/** The service worker. Once the web app is switched off, the same address removes it from the phones. */
function tno_pwa_worker(): string {
	$file   = get_template_directory() . '/assets/js/pwa-sw.js';
	$config = array( 'on' => tno_pwa_enabled() );
	if ( $config['on'] ) {
		$fonts   = get_template_directory_uri() . '/assets/fonts/yekanbakh/webfonts/YekanBakhFa-';
		$config += array(
			'offline'  => tno_pwa_url( 'offline' ),
			'precache' => array( $fonts . '400.woff2', $fonts . '700.woff2' ),
			'assets'   => trailingslashit( (string) wp_parse_url( get_template_directory_uri(), PHP_URL_PATH ) ),
			'skip'     => array( (string) wp_parse_url( admin_url(), PHP_URL_PATH ), (string) wp_parse_url( site_url( 'wp-login.php' ), PHP_URL_PATH ) ),
		);
		$config['version'] = substr( md5( tno_pwa_offline_page() . wp_json_encode( $config ) . filemtime( $file ) . filemtime( get_template_directory() . '/style.css' ) ), 0, 10 );
	}
	return 'const CONFIG = ' . wp_json_encode( $config, JSON_UNESCAPED_SLASHES ) . ";\n" . file_get_contents( $file );
}

/** Everything is inside the page itself, except the fonts, which are kept on the phone with it. */
function tno_pwa_offline_page(): string {
	$icon  = tno_pwa_icons()['192'] ?? array();
	$icon  = $icon ? wp_upload_dir( null, false )['basedir'] . '/trendino-pwa/' . basename( $icon['src'] ) : '';
	$fonts = get_template_directory_uri() . '/assets/fonts/yekanbakh/webfonts/YekanBakhFa-';
	ob_start();
	?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="<?php echo esc_attr( tno_pwa_theme_color() ); ?>">
<title><?php echo esc_html( tno_pwa_option( 'tno_pwa_offline_title' ) . ' | ' . tno_pwa_option( 'tno_pwa_name' ) ); ?></title>
<style>
@font-face{font-family:TnoFa;font-weight:400;font-display:swap;src:url(<?php echo esc_url( $fonts . '400.woff2' ); ?>) format("woff2")}
@font-face{font-family:TnoFa;font-weight:700;font-display:swap;src:url(<?php echo esc_url( $fonts . '700.woff2' ); ?>) format("woff2")}
body{display:grid;place-content:center;justify-items:center;min-height:100vh;min-height:100dvh;margin:0;padding:24px;box-sizing:border-box;background:#fff;color:#212121;font:400 15px/2 TnoFa,Tahoma,sans-serif;text-align:center}
img{width:88px;height:88px;border-radius:20px}
h1{margin:20px 0 6px;font-size:22px;line-height:1.7}
p{max-width:340px;margin:0;color:#5b5b5e}
button{min-width:180px;min-height:48px;margin-top:28px;padding:0 24px;border:0;border-radius:12px;background:<?php echo esc_html( tno_pwa_theme_color() ); ?>;color:#fff;font:700 15px TnoFa,Tahoma,sans-serif;cursor:pointer}
</style>
</head>
<body>
<?php if ( $icon && is_file( $icon ) ) : ?><img src="data:image/png;base64,<?php echo base64_encode( (string) file_get_contents( $icon ) ); // phpcs:ignore ?>" alt=""><?php endif; ?>
<h1><?php echo esc_html( tno_pwa_option( 'tno_pwa_offline_title' ) ); ?></h1>
<p><?php echo esc_html( tno_pwa_option( 'tno_pwa_offline_text' ) ); ?></p>
<button type="button" onclick="location.reload()"><?php echo esc_html( tno_pwa_option( 'tno_pwa_offline_button' ) ); ?></button>
<script>addEventListener('online',function(){location.reload()});document.addEventListener('visibilitychange',function(){if(!document.hidden&&navigator.onLine)location.reload()})</script>
</body>
</html>
	<?php
	return trim( (string) ob_get_clean() );
}

add_action( 'wp_loaded', function (): void {
	$what = isset( $_GET['tno_pwa'] ) && is_string( $_GET['tno_pwa'] ) ? $_GET['tno_pwa'] : '';
	if ( is_admin() || ! in_array( $what, array( 'manifest', 'sw', 'offline' ), true ) ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( 'sw' !== $what && ! tno_pwa_enabled() ) {
		status_header( 404 );
		exit;
	}
	$types = array( 'manifest' => 'application/manifest+json', 'sw' => 'text/javascript', 'offline' => 'text/html' );
	status_header( 200 );
	header( 'Content-Type: ' . $types[ $what ] . '; charset=utf-8' );
	header( 'Cache-Control: no-cache' );
	header( 'X-Robots-Tag: noindex' );
	header( 'X-Content-Type-Options: nosniff' );
	if ( 'manifest' === $what ) {
		echo wp_json_encode( tno_pwa_manifest(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	} else {
		echo 'sw' === $what ? tno_pwa_worker() : tno_pwa_offline_page(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above.
	}
	exit;
}, 1 );

/* ==========================================================================
   On the pages of the site
   ========================================================================== */

/** For wp_head and for the login page, which prints its own head. */
function tno_pwa_head(): void {
	if ( ! tno_pwa_enabled() ) {
		return;
	}
	$apple = tno_pwa_icons()['apple']['src'] ?? '';
	printf( '<link rel="manifest" href="%s">' . "\n", esc_url( tno_pwa_url( 'manifest' ) ) );
	printf( '<meta name="theme-color" content="%s">' . "\n", esc_attr( tno_pwa_theme_color() ) );
	echo '<meta name="mobile-web-app-capable" content="yes">' . "\n" . '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
	printf( '<meta name="apple-mobile-web-app-title" content="%s">' . "\n", esc_attr( tno_pwa_option( 'tno_pwa_short_name' ) ) );
	if ( $apple ) {
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $apple ) );
	}
}
add_action( 'wp_head', 'tno_pwa_head', 3 );

/** One icon for iPhones: the one above. */
add_filter( 'site_icon_meta_tags', function ( array $tags ): array {
	if ( is_admin() || ! tno_pwa_enabled() || empty( tno_pwa_icons()['apple'] ) ) {
		return $tags;
	}
	return array_filter( $tags, static fn( string $tag ): bool => false === strpos( $tag, 'apple-touch-icon' ) );
} );

add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! tno_pwa_enabled() || is_customize_preview() || isset( $_GET['elementor-preview'] ) ) {
		return;
	}
	$base  = '/assets/js/pwa.js';
	$style = '/assets/css/pwa.css';
	$quiet = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() );
	wp_enqueue_script( 'tno-pwa', get_template_directory_uri() . $base, array(), (string) filemtime( get_template_directory() . $base ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_add_inline_script( 'tno-pwa', 'window.tnoPwa=' . wp_json_encode( array(
		'sw'     => tno_pwa_url( 'sw' ),
		'scope'  => (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ),
		'css'    => get_template_directory_uri() . $style . '?ver=' . filemtime( get_template_directory() . $style ),
		'icon'   => tno_pwa_icons()['192']['src'] ?? ( tno_pwa_icons()['512']['src'] ?? '' ),
		'prompt' => tno_pwa_option( 'tno_pwa_prompt' ) && ! $quiet,
		'views'  => (int) tno_pwa_option( 'tno_pwa_prompt_views' ),
		'days'   => (int) tno_pwa_option( 'tno_pwa_prompt_days' ),
		'title'  => tno_pwa_option( 'tno_pwa_prompt_title' ),
		'text'   => tno_pwa_option( 'tno_pwa_prompt_text' ),
		'button' => tno_pwa_option( 'tno_pwa_prompt_button' ),
	), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ';', 'before' );
} );
