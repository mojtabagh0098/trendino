<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Articles in one page of the main list. */
const TNO_BLOG_PER_PAGE = 5;

/**
 * Whether the current request shows the blog, one of its archives or a post search.
 */
function tno_is_blog_archive(): bool {
	return is_home()
		|| is_category()
		|| is_tag()
		|| is_author()
		|| is_date()
		|| is_page_template( 'page-blog.php' )
		|| ( is_search() && get_query_var( 'post_type' ) === 'post' );
}

/**
 * Whether the current request is a blog screen, single articles included.
 */
function tno_is_blog_view(): bool {
	return is_singular( 'post' ) || tno_is_blog_archive();
}

/**
 * The URL of the blog: the posts page, else the page that uses the blog template.
 */
function tno_blog_url(): string {
	$page_id = (int) get_option( 'page_for_posts' );
	if ( $page_id <= 0 ) {
		$pages   = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => 'page-blog.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		) );
		$page_id = (int) ( $pages[0] ?? 0 );
	}
	return $page_id > 0 ? (string) get_permalink( $page_id ) : home_url( '/' );
}

/** The main query and the list must agree on the page size, or the last pages answer 404. */
add_action( 'pre_get_posts', function ( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || $query->is_feed() ) {
		return;
	}
	$is_post_search = $query->is_search() && 'post' === $query->get( 'post_type' );
	if ( $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_date() || $is_post_search ) {
		$query->set( 'posts_per_page', TNO_BLOG_PER_PAGE );
		$query->set( 'ignore_sticky_posts', true );
	}
} );

add_filter( 'body_class', function ( array $classes ): array {
	// A front page keeps the shop header, even when it lists articles.
	if ( tno_is_blog_view() && ! is_front_page() ) {
		$classes[] = 'tno-blog-view';
	}
	return $classes;
} );

/** Preload the two weights of the text above the fold. */
add_action( 'wp_head', function (): void {
	if ( ! tno_is_blog_view() ) {
		return;
	}
	foreach ( array( 'YekanBakhFa-400', 'YekanBakhFa-800' ) as $font ) {
		echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/yekanbakh/webfonts/' . $font . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}, 2 );

/** The blog never uses the shop listing files. */
add_action( 'wp_enqueue_scripts', function (): void {
	if ( tno_is_blog_archive() && ! is_page() ) {
		wp_dequeue_script( 'tno-plp-script' );
		wp_dequeue_style( 'tno-plp-style' );
	}
}, 100 );

/**
 * Enqueue the blog files on blog screens only.
 */
add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! tno_is_blog_view() ) {
		return;
	}
	$is_single_post = is_singular( 'post' );

	$theme_uri  = get_template_directory_uri();
	$theme_path = get_template_directory();

	$css_path = $theme_path . '/assets/css/blog.css';
	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'tno-blog-style',
			$theme_uri . '/assets/css/blog.css',
			array( 'style' ),
			(string) filemtime( $css_path )
		);
	}

	if ( $is_single_post ) {
		$js_path = $theme_path . '/assets/js/blog-single.js';
		if ( file_exists( $js_path ) ) {
			wp_enqueue_script(
				'tno-blog-single',
				$theme_uri . '/assets/js/blog-single.js',
				array(),
				(string) filemtime( $js_path ),
				true
			);

			wp_localize_script( 'tno-blog-single', 'tnoBlogConfig', array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'tno_blog_nonce' ),
				'i18n'    => array(
					'copied'       => 'کپی شد ✓',
					'copyFailed'   => 'کپی نشد',
					'invalidEmail' => 'لطفاً یک ایمیل معتبر وارد کنید.',
					'errorGeneric' => 'خطایی رخ داد، لطفاً دوباره تلاش کنید.',
				),
			) );
		}
	}
}, 30 );

/**
 * Format post publish date in Jalali with Persian digits.
 */
function tno_blog_jalali_date( int $post_id ): string {
	$ts = (int) get_post_time( 'U', false, $post_id );
	if ( $ts <= 0 ) {
		$ts = current_time( 'timestamp' );
	}

	if ( function_exists( 'tno_gregorian_to_jalali' ) && function_exists( 'tno_fa_digits' ) ) {
		$j = tno_gregorian_to_jalali( $ts );
		return sprintf(
			'%s %s %s',
			tno_fa_digits( (string) $j['day'] ),
			$j['month_name'],
			tno_fa_digits( (string) $j['year'] )
		);
	}

	return get_the_date( '', $post_id );
}

/**
 * Get primary category name & URL for a post.
 *
 * @return array{name: string, url: string}
 */
function tno_blog_primary_category( int $post_id ): array {
	$cats = get_the_category( $post_id );
	if ( is_array( $cats ) && isset( $cats[0] ) && $cats[0] instanceof WP_Term ) {
		return array(
			'name' => $cats[0]->name,
			'url'  => (string) get_category_link( $cats[0]->term_id ),
		);
	}

	return array(
		'name' => 'مقالات',
		'url'  => tno_blog_url(),
	);
}

/**
 * Get post thumbnail URL with clean fallback placeholder.
 */
function tno_blog_thumb_url( int $post_id, string $size = 'medium_large' ): string {
	$url = get_the_post_thumbnail_url( $post_id, $size );
	if ( $url ) {
		return (string) $url;
	}

	return get_template_directory_uri() . '/assets/img/blog-placeholder.svg';
}

/**
 * Route blog post searches (?s=...&post_type=post) to home.php instead of storefront index.php.
 */
add_filter( 'template_include', function ( string $template ): string {
	if ( is_search() && get_query_var( 'post_type' ) === 'post' ) {
		$blog_tpl = locate_template( 'home.php' );
		if ( $blog_tpl !== '' ) {
			return $blog_tpl;
		}
	}
	return $template;
}, 99 );

/**
 * Estimate article reading time in minutes (Persian digits).
 */
function tno_blog_reading_time( int $post_id ): string {
	$content    = (string) get_post_field( 'post_content', $post_id );
	$plain      = trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	$word_count = $plain !== '' ? count( preg_split( '/\s+/u', $plain ) ?: array() ) : 0;
	$minutes    = max( 1, (int) ceil( $word_count / 200 ) );
	$num_str    = function_exists( 'tno_fa_digits' ) ? tno_fa_digits( (string) $minutes ) : (string) $minutes;

	return $num_str . ' دقیقه زمان مطالعه';
}

/**
 * AJAX: Subscribe email to Blog Newsletter.
 */
function tno_ajax_blog_newsletter(): void {
	check_ajax_referer( 'tno_blog_nonce', 'nonce' );

	if ( ! tno_rate_limit_hit( 'blog_newsletter', 3, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.' ), 429 );
	}

	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => 'لطفاً یک ایمیل معتبر وارد کنید.' ), 400 );
	}

	$subscribers = get_option( 'tno_blog_newsletter_subscribers', array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}

	$email_lc = strtolower( $email );
	if ( ! in_array( $email_lc, $subscribers, true ) ) {
		// Hard cap protects the options table from unlimited submissions.
		if ( count( $subscribers ) >= 10000 ) {
			wp_send_json_error( array( 'message' => 'ظرفیت خبرنامه تکمیل شده است.' ), 429 );
		}
		$subscribers[] = $email_lc;
		update_option( 'tno_blog_newsletter_subscribers', $subscribers, false );
	}

	wp_send_json_success( array( 'message' => 'ایمیل شما با موفقیت در خبرنامه بلاگ ثبت شد.' ) );
}
add_action( 'wp_ajax_tno_blog_newsletter', 'tno_ajax_blog_newsletter' );
add_action( 'wp_ajax_nopriv_tno_blog_newsletter', 'tno_ajax_blog_newsletter' );

/* ==========================================================================
   Parts shared by the blog templates
   ========================================================================== */

/**
 * An icon of the design (Phosphor set, plus the two messengers).
 */
function tno_blog_icon( string $name, int $size = 24 ): string {
	$icons = array(
		'chat' => '<path d="M128,24A104,104,0,0,0,36.18,176.88L24.83,210.93a16,16,0,0,0,20.24,20.24l34.05-11.35A104,104,0,1,0,128,24ZM84,140a12,12,0,1,1,12-12A12,12,0,0,1,84,140Zm44,0a12,12,0,1,1,12-12A12,12,0,0,1,128,140Zm44,0a12,12,0,1,1,12-12A12,12,0,0,1,172,140Z"/>',
		'house' => '<path d="M219.31,108.68l-80-80a16,16,0,0,0-22.62,0l-80,80A15.87,15.87,0,0,0,32,120v96a8,8,0,0,0,8,8h64a8,8,0,0,0,8-8V160h32v56a8,8,0,0,0,8,8h64a8,8,0,0,0,8-8V120A15.87,15.87,0,0,0,219.31,108.68ZM208,208H160V152a8,8,0,0,0-8-8H104a8,8,0,0,0-8,8v56H48V120l80-80,80,80Z"/>',
		'arrow' => '<path d="M224,128a8,8,0,0,1-8,8H59.31l58.35,58.34a8,8,0,0,1-11.32,11.32l-72-72a8,8,0,0,1,0-11.32l72-72a8,8,0,0,1,11.32,11.32L59.31,120H216A8,8,0,0,1,224,128Z"/>',
		'caret' => '<path d="M165.66,202.34a8,8,0,0,1-11.32,11.32l-80-80a8,8,0,0,1,0-11.32l80-80a8,8,0,0,1,11.32,11.32L91.31,128Z"/>',
		'search' => '<path d="M229.66,218.34l-50.07-50.06a88.11,88.11,0,1,0-11.31,11.31l50.06,50.07a8,8,0,0,0,11.32-11.32ZM40,112a72,72,0,1,1,72,72A72.08,72.08,0,0,1,40,112Z"/>',
		'instagram' => '<path d="M128,80a48,48,0,1,0,48,48A48.05,48.05,0,0,0,128,80Zm0,80a32,32,0,1,1,32-32A32,32,0,0,1,128,160ZM176,24H80A56.06,56.06,0,0,0,24,80v96a56.06,56.06,0,0,0,56,56h96a56.06,56.06,0,0,0,56-56V80A56.06,56.06,0,0,0,176,24Zm40,152a40,40,0,0,1-40,40H80a40,40,0,0,1-40-40V80A40,40,0,0,1,80,40h96a40,40,0,0,1,40,40ZM192,76a12,12,0,1,1-12-12A12,12,0,0,1,192,76Z"/>',
		'telegram' => '<path d="M222.5 40.4 34.9 112.8c-12.8 5.1-12.7 12.3-2.3 15.5l48.1 15 111.4-70.3c5.3-3.2 10.1-1.5 6.1 2l-90.2 81.4-3.5 49.7c4.9 0 7-2.2 9.7-4.9l23.4-22.7 48.6 35.9c9 4.9 15.4 2.4 17.6-8.3l31.9-150.3c3.3-13.1-5-19-13.2-15.4Z"/>',
		'bale'     => '<path d="M128 24A104 104 0 0 0 24 128v88c0 10 11 16 19 10l22-17A104 104 0 1 0 128 24Zm54 82-62 62a16 16 0 0 1-22.600 0l-29-29a16 16 0 0 1 22.600-22.600L109 134l50-50a16 16 0 0 1 23 22Z"/>',
	);
	return '<svg class="tno-blog-icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false">' . ( $icons[ $name ] ?? '' ) . '</svg>';
}

/**
 * The picture of an article. The browser picks the file that fits $sizes.
 */
function tno_blog_image( int $post_id, string $sizes, bool $is_main = false ): string {
	$attr = array(
		'alt'      => the_title_attribute( array( 'echo' => false, 'post' => $post_id ) ),
		'loading'  => $is_main ? 'eager' : 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
	);
	if ( $is_main ) {
		$attr['fetchpriority'] = 'high';
	}
	$html = get_the_post_thumbnail( $post_id, $is_main ? 'large' : 'medium_large', $attr );

	return $html !== '' ? $html : sprintf(
		'<img src="%s" alt="%s" width="730" height="430" loading="%s">',
		esc_url( tno_blog_thumb_url( $post_id ) ),
		esc_attr( $attr['alt'] ),
		esc_attr( $attr['loading'] )
	);
}

/**
 * Category and date line of an article. Inside a linked card the category must stay plain text.
 */
function tno_blog_meta( int $post_id, bool $link_category = false ): string {
	$cat  = tno_blog_primary_category( $post_id );
	$pill = $link_category
		? '<a class="tno-blog-pill" href="' . esc_url( $cat['url'] ) . '">' . esc_html( $cat['name'] ) . '</a>'
		: '<span class="tno-blog-pill">' . esc_html( $cat['name'] ) . '</span>';

	return '<span class="tno-blog-meta">' . $pill . '<time datetime="' . esc_attr( (string) get_the_date( 'c', $post_id ) ) . '">' . esc_html( tno_blog_jalali_date( $post_id ) ) . '</time></span>';
}

/**
 * Section title with the red dot and the line of the design.
 */
function tno_blog_head( string $title, string $link = '' ): void {
	?>
	<header class="tno-blog-head">
		<h2><i aria-hidden="true"></i><?php echo esc_html( $title ); ?></h2>
		<hr>
		<?php if ( $link !== '' ) : ?>
			<a href="<?php echo esc_url( $link ); ?>">مشاهده همه <?php echo tno_blog_icon( 'caret', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<?php endif; ?>
	</header>
	<?php
}

/**
 * Article card of the four column rows.
 */
function tno_blog_card( int $post_id ): void {
	?>
	<a href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>" class="tno-blog-card">
		<span class="tno-blog-card__img"><?php echo tno_blog_image( $post_id, '(max-width: 767px) 240px, 300px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
		<span class="tno-blog-card__foot">
			<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $post_id ) ); ?>"><?php echo esc_html( tno_blog_jalali_date( $post_id ) ); ?></time>
			<?php echo tno_blog_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</span>
	</a>
	<?php
}

/**
 * Phone title bar; it stands in for the shop header on blog screens.
 */
function tno_blog_topbar( string $title, string $back_url ): void {
	?>
	<div class="tno-blog-topbar">
		<a href="<?php echo esc_url( $back_url ); ?>" aria-label="بازگشت"><?php echo tno_blog_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<span><?php echo esc_html( $title ); ?></span>
	</div>
	<?php
}

/** Blog texts in the theme settings. */
add_filter( 'tno_settings_schema', function ( array $sections ): array {
	$categories = array( 0 => 'خودکار (دسته آموزشی یا آخرین مقالات)' );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $term ) {
		$categories[ $term->term_id ] = $term->name;
	}
	$blog = array(
		'blog' => array(
			'title'       => 'بلاگ',
			'icon'        => 'dashicons-welcome-write-blog',
			'description' => 'متن‌های صفحه بلاگ و بخش مقالات آموزشی.',
			'groups'      => array(
				'بالای صفحه'    => array(
					'tno_blog_bar_title' => array( 'label' => 'عنوان نوار بالای موبایل', 'type' => 'text', 'default' => tno_blog_default( 'tno_blog_bar_title' ) ),
					'tno_blog_title'     => array( 'label' => 'عنوان', 'type' => 'text', 'default' => tno_blog_default( 'tno_blog_title' ) ),
					'tno_blog_mark'      => array( 'label' => 'بخش رنگی عنوان', 'type' => 'text', 'default' => tno_blog_default( 'tno_blog_mark' ), 'description' => 'این کلمه‌ها اگر داخل عنوان باشند، زمینه رنگی می‌گیرند.' ),
					'tno_blog_desc'      => array( 'label' => 'توضیح', 'type' => 'textarea', 'default' => tno_blog_default( 'tno_blog_desc' ) ),
				),
				'مقالات آموزشی' => array(
					'tno_blog_guides_cat'   => array( 'label' => 'دسته‌بندی', 'type' => 'select', 'default' => 0, 'choices' => $categories ),
					'tno_blog_guides_badge' => array( 'label' => 'برچسب', 'type' => 'text', 'default' => tno_blog_default( 'tno_blog_guides_badge' ) ),
					'tno_blog_guides_title' => array( 'label' => 'عنوان', 'type' => 'text', 'default' => tno_blog_default( 'tno_blog_guides_title' ) ),
					'tno_blog_guides_desc'  => array( 'label' => 'توضیح', 'type' => 'textarea', 'default' => tno_blog_default( 'tno_blog_guides_desc' ) ),
				),
			),
		),
	);
	$update = isset( $sections['update'] ) ? array( 'update' => $sections['update'] ) : array();
	unset( $sections['update'] );
	return $sections + $blog + $update;
} );

/**
 * Texts shown until the shop owner writes others.
 */
function tno_blog_default( string $key ): string {
	$texts = array(
		'tno_blog_bar_title'    => 'ترندینو بلاگ',
		'tno_blog_title'        => 'به بلاگ ترندینو خوش آمدید!',
		'tno_blog_mark'         => 'بلاگ ترندینو',
		'tno_blog_desc'         => 'جدیدترین اخبار دنیای فناوری، بررسی تخصصی محصولات دیجیتال و راهنمای خرید هوشمندانه در بلاگ ترندینو منتشر می‌شود تا همیشه یک قدم جلوتر باشید.',
		'tno_blog_guides_badge' => 'آموزشی',
		'tno_blog_guides_title' => 'مقالات آموزشی و راهنمای خرید',
		'tno_blog_guides_desc'  => 'جدیدترین راهنماهای تخصصی، نکات کاربردی و بررسی‌های حرفه‌ای برای انتخاب، نگهداری و خرید وسایل تکنولوژی',
	);
	return $texts[ $key ] ?? '';
}

function tno_blog_text( string $key ): string {
	return trim( (string) get_theme_mod( $key, tno_blog_default( $key ) ) );
}

/** «عنوان با خط» for headings such as «جمع بندی». */
add_action( 'init', function (): void {
	register_block_style( 'core/heading', array( 'name' => 'tno-line', 'label' => 'با خط (جمع‌بندی)' ) );
} );
