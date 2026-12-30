<?php
/**
 * Speed: theme settings > «سرعت».
 *
 * Everything that is safe on every shop is on from the start. What depends on the host (browser cache rules) or on the
 * owner (old pictures, page cache) is checked and explained on the settings page.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNO_PERF_DEFAULTS = array(
	'tno_perf_webp'    => 1,
	'tno_perf_quality' => 82,
	'tno_perf_css'     => 1,
	'tno_perf_jquery'  => 1,
	'tno_perf_extras'  => 1,
	'tno_perf_cache'   => 0,
);

function tno_perf( string $key ): int {
	return (int) get_theme_mod( "tno_perf_$key", TNO_PERF_DEFAULTS[ "tno_perf_$key" ] );
}

/* ==========================================================================
   Settings
   ========================================================================== */

add_filter( 'tno_settings_schema', function ( array $sections ): array {
	$groups = array(
		'تصویرها' => array(
			'tno_perf_webp'    => array( 'label' => 'ساخت خودکار نسخه سبک تصویرها (WebP)', 'type' => 'checkbox', 'description' => 'کنار هر PNG و JPG یک نسخه سبک ساخته و در سایت همان نشان داده می‌شود. فایل اصلی دست نمی‌خورد؛ کمی فضای بیشتر روی هاست لازم است.' ),
			'tno_perf_quality' => array( 'label' => 'کیفیت تصویر سبک', 'type' => 'number', 'min' => 60, 'max' => 95, 'description' => 'پیشنهاد: ۸۲. عدد کمتر یعنی سریع‌تر. با تغییر آن، نسخه‌ها دوباره ساخته می‌شوند.', 'when' => array( 'tno_perf_webp' => array( '1' ) ) ),
		),
		'کدهای صفحه' => array(
			'tno_perf_css'    => array( 'label' => 'فشرده‌سازی فایل‌های ظاهری (CSS)', 'type' => 'checkbox', 'description' => 'فایل اصلی قالب فشرده می‌شود و فایل‌های کوچک داخل خود صفحه می‌آیند تا نمایش صفحه منتظر آن‌ها نماند.' ),
			'tno_perf_jquery' => array( 'label' => 'بارگذاری jQuery در پایان صفحه', 'type' => 'checkbox', 'description' => 'در سبد خرید، تسویه حساب و حساب کاربری اعمال نمی‌شود. اگر بخشی از یک افزونه در صفحه‌های دیگر از کار افتاد، این گزینه را خاموش کنید.' ),
			'tno_perf_extras' => array( 'label' => 'حذف فایل‌های بی‌استفاده', 'type' => 'checkbox', 'description' => 'شکلک‌های قدیمی وردپرس، فونت Roboto گوگل که المنتور بار می‌کند و استایل‌های ووکامرس که قالب لازم ندارد.' ),
		),
		'مرورگر مشتری' => array(
			'tno_perf_cache' => array( 'label' => 'ماندگاری فایل‌ها در مرورگر مشتری', 'type' => 'checkbox', 'description' => 'چند خط به فایل ⁦.htaccess⁩ اضافه می‌کند تا تصویر، فونت و کد فقط یک بار دانلود شوند. برای هاست‌های آپاچی و لایت‌اسپید؛ با خاموش کردن، همان خط‌ها حذف می‌شوند.' ),
		),
	);
	foreach ( $groups as $group => $fields ) {
		foreach ( array_keys( $fields ) as $key ) {
			$groups[ $group ][ $key ]['default'] = TNO_PERF_DEFAULTS[ $key ];
		}
	}
	$sections['perf'] = array(
		'title'       => 'سرعت',
		'icon'        => 'dashicons-performance',
		'description' => 'تصویرهای سبک‌تر، کد کمتر و بررسی هاست. تنظیمات پیشنهادی از ابتدا روشن هستند.',
		'render'      => 'tno_perf_panel',
		'groups'      => $groups,
	);
	return $sections;
} );

/** Filled in by assets/js/admin-perf.js when the tab is opened: the checks ask the site itself and take a moment. */
function tno_perf_panel(): void {
	?>
	<section class="tno-card" id="tno-perf">
		<div class="tno-card-head"><div><span class="tno-card-indicator"></span><h3>وضعیت سرعت سایت</h3></div><button type="button" class="tno-perf-again" data-perf-check>بررسی دوباره</button></div>
		<div class="tno-perf-body">
			<ul class="tno-perf-list" data-perf-list aria-live="polite"><li>در حال بررسی…</li></ul>
			<div class="tno-perf-images" data-perf-images hidden>
				<div class="tno-perf-bar"><span data-perf-bar></span></div>
				<p data-perf-text role="status"></p>
				<button type="button" class="tno-perf-run" data-perf-run>بهینه‌سازی همین حالا</button>
			</div>
		</div>
	</section>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( string $hook ): void {
	if ( 'toplevel_page_tno-settings' !== $hook ) {
		return;
	}
	$file = '/assets/js/admin-perf.js';
	wp_enqueue_script( 'tno-admin-perf', get_template_directory_uri() . $file, array( 'tno-settings' ), (string) filemtime( get_template_directory() . $file ), true );
}, 20 );

add_action( 'tno_settings_saved', function ( string $tab ): void {
	if ( 'perf' !== $tab ) {
		return;
	}
	if ( tno_perf_htaccess( (bool) tno_perf( 'cache' ) ) && tno_perf( 'cache' ) ) {
		// Some hosts forbid such lines and answer every request with an error. Then they go again at once.
		$answer = wp_remote_get( get_template_directory_uri() . '/style.css?tno-check=' . time(), array( 'timeout' => 10, 'sslverify' => false ) );
		if ( 500 <= (int) wp_remote_retrieve_response_code( $answer ) ) {
			tno_perf_htaccess( false );
		}
	}
	tno_perf_schedule();
} );

/* ==========================================================================
   WebP copies: photo.png gets photo.png.webp beside it, as most image plugins name it
   ========================================================================== */

function tno_perf_can_webp(): bool {
	static $can = null;
	return $can = $can ?? wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
}

/** Pictures are done once per quality. */
function tno_perf_mark(): string {
	return 'v1-' . tno_perf( 'quality' );
}

/** Makes the copy of one file. False when there is none, also when it would not be smaller. */
function tno_perf_make_webp( string $file ): bool {
	if ( ! preg_match( '~\.(png|jpe?g)$~i', $file ) || ! is_file( $file ) || ! tno_perf_can_webp() ) {
		return false;
	}
	$size = wp_getimagesize( $file );
	if ( ! $size || $size[0] * $size[1] > 30000000 ) {
		return false;
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return false;
	}
	$editor->set_quality( tno_perf( 'quality' ) );
	$saved = $editor->save( $file . '.webp', 'image/webp' );
	if ( is_wp_error( $saved ) || ! is_file( $file . '.webp' ) ) {
		return false;
	}
	if ( filesize( $file . '.webp' ) >= filesize( $file ) ) {
		unlink( $file . '.webp' );
		return false;
	}
	return true;
}

/** Copies of a picture and all its sizes. */
function tno_perf_webp_of( int $id, array $meta ): void {
	$file = (string) get_attached_file( $id );
	if ( ! $file || empty( $meta['file'] ) ) {
		return;
	}
	$names = array( wp_basename( $file ) );
	foreach ( (array) ( $meta['sizes'] ?? array() ) as $size ) {
		$names[] = (string) ( $size['file'] ?? '' );
	}
	foreach ( array_unique( array_filter( $names ) ) as $name ) {
		tno_perf_make_webp( dirname( $file ) . '/' . $name );
	}
	update_post_meta( $id, '_tno_webp', tno_perf_mark() );
}

/** New uploads. */
add_filter( 'wp_generate_attachment_metadata', function ( $meta, $id ) {
	if ( is_array( $meta ) && tno_perf( 'webp' ) && in_array( get_post_mime_type( $id ), array( 'image/png', 'image/jpeg' ), true ) ) {
		tno_perf_webp_of( (int) $id, $meta );
	}
	return $meta;
}, 20, 2 );

/** A copy goes with its picture. */
add_filter( 'wp_delete_file', function ( $file ) {
	if ( is_string( $file ) && preg_match( '~\.(png|jpe?g)$~i', $file ) && is_file( $file . '.webp' ) ) {
		unlink( $file . '.webp' );
	}
	return $file;
} );

/** Pictures without copies: how many, or the next one. */
function tno_perf_pending( bool $count = true ): int {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		'SELECT ' . ( $count ? 'COUNT(*)' : 'p.ID' ) . " FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_tno_webp'
		WHERE p.post_type = 'attachment' AND p.post_mime_type IN ('image/png','image/jpeg') AND ( m.meta_value IS NULL OR m.meta_value <> %s )" . ( $count ? '' : ' ORDER BY p.ID DESC LIMIT 1' ), // phpcs:ignore WordPress.DB.PreparedSQL
		tno_perf_mark()
	) );
}

/** Works on old pictures for some seconds and returns how many are left. */
function tno_perf_work( int $seconds ): int {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$end = time() + $seconds;
	while ( time() < $end ) {
		$id = tno_perf_pending( false );
		if ( ! $id ) {
			break;
		}
		// Marked before the work: a broken picture that stops PHP is not tried forever.
		update_post_meta( $id, '_tno_webp', tno_perf_mark() );
		// Sizes the picture lacks, for example those of this theme for uploads from before it.
		$meta = wp_update_image_subsizes( $id );
		if ( is_wp_error( $meta ) || ! $meta ) {
			$meta = wp_get_attachment_metadata( $id );
		}
		if ( is_array( $meta ) ) {
			tno_perf_webp_of( $id, $meta );
		}
	}
	return tno_perf_pending();
}

/** The old pictures of a shop are done in the background, also when nobody opens the settings. */
function tno_perf_schedule(): void {
	if ( tno_perf( 'webp' ) && tno_perf_can_webp() && ! wp_next_scheduled( 'tno_perf_images' ) && tno_perf_pending() ) {
		wp_schedule_single_event( time() + 30, 'tno_perf_images' );
	}
}
add_action( 'after_switch_theme', 'tno_perf_schedule' );
add_action( 'import_end', 'tno_perf_schedule' );
add_action( 'admin_init', function (): void {
	// Once after an update that brought this feature, then daily for pictures that came in some other way.
	if ( ! wp_doing_ajax() && ! get_transient( 'tno_perf_looked' ) ) {
		set_transient( 'tno_perf_looked', 1, DAY_IN_SECONDS );
		tno_perf_schedule();
	}
} );
add_action( 'tno_perf_images', function (): void {
	if ( tno_perf( 'webp' ) && tno_perf_work( 20 ) ) {
		wp_schedule_single_event( time() + 60, 'tno_perf_images' );
	}
} );

/* ==========================================================================
   The finished page: lighter copies and https addresses
   ========================================================================== */

add_action( 'template_redirect', function (): void {
	if ( is_feed() || is_robots() || is_customize_preview() || isset( $_GET['elementor-preview'] ) || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'POST' ), true ) ) {
		return;
	}
	ob_start( 'tno_perf_page' );
}, -5 );

/** Callback of the output buffer. Whatever goes wrong, the page goes out as it was. */
function tno_perf_page( string $html ): string {
	if ( false === stripos( $html, '</html>' ) ) {
		return $html;
	}
	$home = wp_parse_url( home_url() );
	if ( 'https' === ( $home['scheme'] ?? '' ) ) {
		// Pages saved before the shop moved to https.
		$html = str_replace( array( 'http://' . $home['host'] . '/', 'http:\/\/' . $home['host'] . '\/' ), array( 'https://' . $home['host'] . '/', 'https:\/\/' . $home['host'] . '\/' ), $html );
	}
	// Elementor writes these in front of a picture that already has them.
	$html = preg_replace( '~<img (loading|fetchpriority)="(\w+)"([^>]*?) \1="\2"~', '<img $1="$2"$3', $html ) ?? $html;
	if ( ! tno_perf( 'webp' ) ) {
		return $html;
	}
	// Only where a picture is shown. Links to the original and the addresses for search engines and shares stay.
	$done = preg_replace_callback(
		'~<(?:img|source)\b[^>]*>|\sstyle=(?:"[^"]*url\([^"]*"|\'[^\']*url\([^\']*\')|<link\b[^>]*\bas=["\']image["\'][^>]*>~i',
		static fn( array $part ): string => tno_perf_swap( $part[0] ),
		$html
	);
	return is_string( $done ) ? $done : $html;
}

/** Uploaded PNG and JPG addresses in a piece of HTML => their WebP copies, where there are some. */
function tno_perf_swap( string $part ): string {
	static $base = null, $folder = '', $known = array();
	if ( null === $base ) {
		$uploads = wp_upload_dir( null, false );
		$base    = (string) preg_replace( '~^https?:~', '', $uploads['baseurl'] ) . '/';
		$folder  = $uploads['basedir'] . '/';
	}
	return (string) preg_replace_callback(
		'~' . preg_quote( $base, '~' ) . '([^\s"\'<>()?&,]+\.(?:png|jpe?g))(?=[\s"\')&,?]|$)~i',
		static function ( array $match ) use ( &$known, $folder ): string {
			$path = rawurldecode( $match[1] );
			if ( ! isset( $known[ $path ] ) ) {
				$known[ $path ] = false === strpos( $path, '..' ) && is_file( $folder . $path . '.webp' );
			}
			return $known[ $path ] ? $match[0] . '.webp' : $match[0];
		},
		$part
	) ?: $part;
}

/** The product grid that is loaded while filtering comes as JSON; its pictures are printed by this function. */
add_filter( 'wp_get_attachment_image', static fn( $html ) => wp_doing_ajax() && tno_perf( 'webp' ) ? tno_perf_swap( (string) $html ) : $html );

/* ==========================================================================
   CSS and scripts
   ========================================================================== */

/** A minified copy of a stylesheet of the theme in uploads. Returns [ file, address ] or an empty array. */
function tno_perf_css_copy( string $file, string $url ): array {
	$uploads = wp_upload_dir( null, false );
	$folder  = $uploads['basedir'] . '/trendino-css';
	$name    = basename( $file, '.css' );
	$copy    = $name . '-' . substr( md5( $url . filemtime( $file ) . filesize( $file ) ), 0, 10 ) . '.css';
	if ( ! is_file( "$folder/$copy" ) ) {
		if ( ! wp_mkdir_p( $folder ) ) {
			return array();
		}
		foreach ( (array) glob( "$folder/$name-??????????.css" ) as $old ) {
			// A page cache can go on printing the address of an older copy for a while.
			if ( filemtime( $old ) < time() - 30 * DAY_IN_SECONDS ) {
				unlink( $old );
			}
		}
		$css  = tno_perf_minify( (string) file_get_contents( $file ), dirname( $url ) . '/' );
		$temp = "$folder/$copy." . wp_rand();
		if ( '' === $css || false === file_put_contents( $temp, $css ) || ! rename( $temp, "$folder/$copy" ) ) {
			return array();
		}
	}
	return array( "$folder/$copy", set_url_scheme( $uploads['baseurl'] ) . "/trendino-css/$copy" );
}

/** Takes out comments and needless spaces and makes the addresses absolute. Texts in quotes are left alone. */
function tno_perf_minify( string $css, string $base ): string {
	$css = (string) preg_replace( '~/\*.*?\*/~s', '', $css );
	$css = (string) preg_replace_callback( '~url\(\s*(["\']?)(?!data:|https?:|/|#)(?:\./)?([^"\')]+)\1\s*\)~i', static fn( array $url ): string => 'url("' . $base . str_replace( ' ', '%20', trim( $url[2] ) ) . '")', $css );
	$out = '';
	foreach ( (array) preg_split( '~("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\')~s', $css, -1, PREG_SPLIT_DELIM_CAPTURE ) as $i => $part ) {
		if ( 0 === $i % 2 ) {
			$short = preg_replace( array( '~\s+~', '~ ?([{};]) ?~', '~, ~', '~;}~' ), array( ' ', '$1', ',', '}' ), $part );
			$part  = $short ?? $part;
		}
		$out .= $part;
	}
	return trim( $out );
}

/** Path of a stylesheet of this site, or an empty string. */
function tno_perf_local_file( string $src ): string {
	$src = (string) strtok( $src, '?' );
	if ( 0 === strpos( $src, '/' ) && 0 !== strpos( $src, '//' ) ) {
		$src = site_url( $src );
	}
	foreach ( array( content_url( '/' ) => WP_CONTENT_DIR . '/', includes_url() => ABSPATH . WPINC . '/' ) as $url => $folder ) {
		$url = (string) preg_replace( '~^https?:~', '', $url );
		$at  = strpos( $src, $url );
		if ( false !== $at && $at <= 6 ) {
			$file = $folder . rawurldecode( substr( $src, $at + strlen( $url ) ) );
			return false === strpos( $file, '..' ) && is_file( $file ) ? $file : '';
		}
	}
	return '';
}

add_action( 'wp_enqueue_scripts', function (): void {
	if ( is_customize_preview() || isset( $_GET['elementor-preview'] ) ) {
		return;
	}
	// The styles of two blocks for articles.
	if ( ! is_singular() || ( ! has_block( 'trendino/highlight-box' ) && ! has_block( 'trendino/ad-banner' ) ) ) {
		wp_dequeue_style( 'tno-gutenberg-blocks' );
	}
	if ( tno_perf( 'extras' ) ) {
		tno_perf_drop_extras();
	}
	if ( tno_perf( 'css' ) ) {
		tno_perf_styles();
	}
	if ( tno_perf( 'jquery' ) ) {
		tno_perf_scripts();
	}
}, PHP_INT_MAX );

function tno_perf_drop_extras(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	wp_dequeue_style( 'wp-emoji-styles' );
	wp_dequeue_style( 'brands-styles' );
	$content = is_singular() ? (string) get_post_field( 'post_content', (int) get_queried_object_id() ) : '';
	if ( false === strpos( $content, 'wp:woocommerce/' ) ) {
		// WooCommerce asks for it in wp_head for notices this theme does not use. A block that needs it asks again.
		add_action( 'wp_head', static function (): void {
			wp_dequeue_style( 'wc-blocks-style' );
		}, 11 );
	}
}

add_filter( 'style_loader_tag', function ( $tag ) {
	// The two fonts Elementor asks Google for on a new site; the theme brings its own. Fonts the owner chose stay.
	return tno_perf( 'extras' ) && ! is_admin() && preg_match( '~fonts\.googleapis\.com/css2?\?family=Roboto(\+Slab|%20Slab)?(:[^|&"\']*)?(&(?!family)[^"\']*)?["\']~i', (string) $tag ) ? '' : $tag;
} );

/** Stylesheets of the theme are minified, and small ones of any origin go into the page itself (WordPress does that). */
function tno_perf_styles(): void {
	$styles = wp_styles();
	$theme  = get_template_directory_uri() . '/';
	$seen   = array();
	$queue  = $styles->queue;
	while ( $queue ) {
		$handle = array_shift( $queue );
		$style  = $styles->registered[ $handle ] ?? null;
		if ( ! $style || isset( $seen[ $handle ] ) ) {
			continue;
		}
		$seen[ $handle ] = true;
		$queue           = array_merge( $queue, $style->deps );
		if ( ! is_string( $style->src ) || '' === $style->src || ! empty( $style->extra['path'] ) || ! empty( $style->extra['rtl'] ) ) {
			continue;
		}
		$file = tno_perf_local_file( $style->src );
		if ( ! $file ) {
			continue;
		}
		if ( 0 === strpos( $style->src, $theme ) ) {
			$copy = tno_perf_css_copy( $file, $style->src );
			if ( $copy ) {
				$file       = $copy[0];
				$style->src = $copy[1];
				$style->ver = null;
			}
		}
		if ( filesize( $file ) <= 20000 ) {
			$style->extra['path'] = $file;
		}
	}
}
add_filter( 'styles_inline_size_limit', static fn( $limit ) => tno_perf( 'css' ) ? max( (int) $limit, 70000 ) : $limit );

/** jQuery and what needs it go to the end of the page. Scripts written into the page before it wait in a queue. */
function tno_perf_scripts(): void {
	if ( is_user_logged_in() && is_admin_bar_showing() ) {
		return;
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return;
	}
	$scripts = wp_scripts();
	$known   = array();
	// Does this script need jQuery? If so it is moved, together with what it needs itself.
	$move = static function ( string $handle ) use ( &$move, &$known, $scripts ): bool {
		if ( ! isset( $known[ $handle ] ) ) {
			$known[ $handle ] = in_array( $handle, array( 'jquery', 'jquery-core', 'jquery-migrate' ), true );
			foreach ( $scripts->registered[ $handle ]->deps ?? array() as $dep ) {
				$known[ $handle ] = $move( $dep ) || $known[ $handle ];
			}
			if ( $known[ $handle ] && isset( $scripts->registered[ $handle ] ) ) {
				$scripts->add_data( $handle, 'group', 1 );
			}
		}
		return $known[ $handle ];
	};
	if ( ! array_filter( $scripts->queue, $move ) ) {
		return;
	}
	// Printed at once: this runs inside wp_head, before any script of a plugin.
	echo '<script>window.jQuery||(function(w){var q=[],j=function(a){var o={};if(typeof a=="function")q.push(function(){w.jQuery(a)});["ready","on","one","off","trigger"].forEach(function(m){o[m]=function(){var g=arguments;q.push(function(){var x=w.jQuery(a);x[m].apply(x,g)});return o}});return o};j.tno=q;w.jQuery=j})(window)</script>' . "\n";
	$scripts->add_inline_script( 'jquery-core', 'var tnoQueue=window.jQuery&&window.jQuery.tno||[];', 'before' );
	$scripts->add_inline_script( 'jquery-core', 'tnoQueue.forEach(function(f){try{f()}catch(e){setTimeout(function(){throw e})}});', 'after' );
}

/* ==========================================================================
   Browser cache rules
   ========================================================================== */

function tno_perf_is_apache(): bool {
	return (bool) preg_match( '~apache|litespeed~i', (string) ( $_SERVER['SERVER_SOFTWARE'] ?? '' ) );
}

/** Writes or removes our lines in .htaccess, between markers as WordPress does with its own. */
function tno_perf_htaccess( bool $on ): bool {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$file = get_home_path() . '.htaccess';
	if ( ! $on ) {
		return ! is_file( $file ) || false === strpos( (string) file_get_contents( $file ), 'AddType font/woff2 .woff2' ) || insert_with_markers( $file, 'Trendino Speed', array() );
	}
	return tno_perf_is_apache() && insert_with_markers( $file, 'Trendino Speed', array(
		'<IfModule mod_mime.c>',
		'AddType image/webp .webp',
		'AddType font/woff2 .woff2',
		'</IfModule>',
		'<IfModule mod_expires.c>',
		'ExpiresActive On',
		'ExpiresByType image/webp "access plus 1 year"',
		'ExpiresByType image/png "access plus 1 year"',
		'ExpiresByType image/jpeg "access plus 1 year"',
		'ExpiresByType image/svg+xml "access plus 1 year"',
		'ExpiresByType font/woff2 "access plus 1 year"',
		'ExpiresByType text/css "access plus 1 year"',
		'ExpiresByType text/javascript "access plus 1 year"',
		'ExpiresByType application/javascript "access plus 1 year"',
		'</IfModule>',
		'<IfModule mod_deflate.c>',
		'AddOutputFilterByType DEFLATE text/html text/css text/javascript application/javascript application/json application/manifest+json image/svg+xml',
		'</IfModule>',
	) );
}
add_action( 'switch_theme', function (): void {
	tno_perf_htaccess( false );
} );

/* ==========================================================================
   Checks and the work on old pictures, for the settings page
   ========================================================================== */

function tno_perf_guard(): void {
	check_ajax_referer( 'tno_settings_ajax', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) || ! tno_license_active() ) {
		wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
	}
}

add_action( 'wp_ajax_tno_perf_images', function (): void {
	tno_perf_guard();
	if ( ! tno_perf_can_webp() ) {
		wp_send_json_error( array( 'message' => 'سرور نمی‌تواند WebP بسازد.' ) );
	}
	wp_raise_memory_limit( 'image' );
	wp_send_json_success( array( 'left' => tno_perf_work( 6 ) ) );
} );

add_action( 'wp_ajax_tno_perf_check', function (): void {
	tno_perf_guard();
	wp_send_json_success( array( 'checks' => tno_perf_checks(), 'left' => tno_perf( 'webp' ) && tno_perf_can_webp() ? tno_perf_pending() : 0 ) );
} );

/** @return array<int, array{state: string, text: string}> state: ok, warn or info */
function tno_perf_checks(): array {
	$checks = array();
	$add    = static function ( string $state, string $text ) use ( &$checks ): void {
		$checks[] = array( 'state' => $state, 'text' => $text );
	};
	$get = static fn( string $url ) => wp_remote_get( $url, array( 'timeout' => 12, 'decompress' => false, 'headers' => array( 'Accept-Encoding' => 'gzip' ), 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) );

	if ( ! tno_perf( 'webp' ) ) {
		$add( 'warn', 'ساخت نسخه سبک تصویرها خاموش است.' );
	} elseif ( ! tno_perf_can_webp() ) {
		$add( 'warn', 'سرور نمی‌تواند WebP بسازد. از پشتیبانی هاست بخواهید Imagick یا GD را با پشتیبانی WebP فعال کند.' );
	} else {
		$add( tno_perf_pending() ? 'info' : 'ok', tno_perf_pending() ? 'بعضی تصویرهای قبلی هنوز نسخه سبک ندارند. در پس‌زمینه ساخته می‌شوند؛ با دکمه زیر زودتر تمام می‌شود.' : 'همه تصویرها نسخه سبک دارند.' );
	}

	$file  = $get( get_template_directory_uri() . '/style.css?tno-check=' . time() );
	$first = $get( add_query_arg( 'tno-check', time(), home_url( '/' ) ) );
	if ( is_wp_error( $file ) || is_wp_error( $first ) ) {
		$add( 'info', 'سرور اجازه نداد سایت خودش را بررسی کند؛ فشرده‌سازی و کش را با PageSpeed بسنجید.' );
	} else {
		$add( ...( wp_remote_retrieve_header( $file, 'content-encoding' ) ? array( 'ok', 'سرور فایل‌ها را فشرده می‌فرستد.' ) : array( 'warn', 'سرور فایل‌ها را فشرده نمی‌فرستد. از پشتیبانی هاست بخواهید Gzip یا Brotli را فعال کند.' ) ) );

		$age     = preg_match( '~max-age=(\d+)~', (string) wp_remote_retrieve_header( $file, 'cache-control' ), $match ) ? (int) $match[1] : 0;
		$expires = strtotime( (string) wp_remote_retrieve_header( $file, 'expires' ) );
		if ( max( $age, $expires ? $expires - time() : 0 ) >= WEEK_IN_SECONDS ) {
			$add( 'ok', 'فایل‌ها در مرورگر مشتری می‌مانند.' );
		} elseif ( tno_perf_is_apache() ) {
			$add( 'warn', tno_perf( 'cache' ) ? 'ماندگاری فایل‌ها روشن است ولی سرور آن را اجرا نمی‌کند. از پشتیبانی هاست بخواهید mod_expires را فعال کند.' : 'فایل‌ها در مرورگر مشتری نمی‌مانند. گزینه «ماندگاری فایل‌ها در مرورگر مشتری» را پایین همین صفحه روشن کنید.' );
		} else {
			$add( 'warn', 'فایل‌ها در مرورگر مشتری نمی‌مانند. سرور شما nginx یا مشابه آن است؛ از پشتیبانی هاست بخواهید برای تصویر، فونت، CSS و JS زمان ماندگاری یک‌ساله بگذارد.' );
		}

		// A visitor's page, asked for twice: with a page cache the second one comes at once.
		$get( home_url( '/' ) );
		$start = microtime( true );
		$get( home_url( '/' ) );
		$ms = (int) round( ( microtime( true ) - $start ) * 1000 );
		$add( ...( $ms <= 600 ? array( 'ok', "صفحه اصلی در $ms میلی‌ثانیه آماده می‌شود." ) : array( 'warn', "آماده شدن صفحه اصلی $ms میلی‌ثانیه طول می‌کشد. یک افزونه کش صفحه نصب کنید (روی هاست لایت‌اسپید: LiteSpeed Cache)؛ سبد خرید، تسویه حساب و حساب کاربری را از کش بیرون بگذارید." ) ) );
	}

	if ( PHP_VERSION_ID < 80100 ) {
		$add( 'warn', 'PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' قدیمی است. نسخه ۸٫۲ همین سایت را سریع‌تر اجرا می‌کند.' );
	}
	if ( 'https' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
		$add( 'warn', 'نشانی سایت https نیست.' );
	}
	if ( ! get_option( 'blog_public' ) ) {
		$add( 'warn', 'سایت از موتورهای جستجو پنهان است و نمره سئو پایین می‌آید. قبل از شروع فروش، تیک آن را در تنظیمات ← خواندن بردارید.' );
	}
	return $checks;
}
