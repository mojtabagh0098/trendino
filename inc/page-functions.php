<?php
/**
 * Ordinary pages: which layout they get, their breadcrumb and their stylesheet.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function (): void {
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_post_type_support( 'page', 'excerpt' );
} );

/**
 * Whether a page brings its own layout, so the theme must not add a title or a content box.
 *
 * True for pages built with Elementor, the cart, checkout and account pages, and the comparison page.
 */
function tno_page_has_own_layout( int $page_id ): bool {
	$has_layout = 'builder' === get_post_meta( $page_id, '_elementor_edit_mode', true )
		|| ( isset( $_GET['elementor-preview'] ) && (int) $_GET['elementor-preview'] === $page_id ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! $has_layout && function_exists( 'is_cart' ) ) {
		$has_layout = is_cart() || is_checkout() || is_account_page();
	}

	if ( ! $has_layout ) {
		$content = (string) get_post_field( 'post_content', $page_id );
		foreach ( [ 'tno_compare', 'woocommerce_cart', 'woocommerce_checkout', 'woocommerce_my_account' ] as $shortcode ) {
			if ( has_shortcode( $content, $shortcode ) ) {
				$has_layout = true;
				break;
			}
		}
	}

	/**
	 * Filters whether a page is printed without the theme's title and content box.
	 */
	return (bool) apply_filters( 'tno_page_has_own_layout', $has_layout, $page_id );
}

/**
 * Whether the current request shows a page in the theme's default layout.
 */
function tno_is_default_page(): bool {
	return is_page()
		&& ! is_page_template()
		&& ! tno_page_has_own_layout( (int) get_queried_object_id() );
}

add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! tno_is_default_page() ) {
		return;
	}

	$styles = [ 'tno-page' => '/assets/css/page.css' ];
	if ( comments_open() || get_comments_number() ) {
		$styles['tno-blog-style'] = '/assets/css/blog.css'; // Holds the comment form.
	}
	foreach ( $styles as $handle => $file ) {
		wp_enqueue_style( $handle, get_template_directory_uri() . $file, [ 'style' ], (string) filemtime( get_template_directory() . $file ) );
	}
} );

/**
 * Print the path to a page: home, parent pages, the page itself.
 */
function tno_page_breadcrumb( int $page_id ): void {
	?>
	<nav class="tno-page-crumbs" aria-label="مسیر صفحه">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a>
		<?php foreach ( array_reverse( get_post_ancestors( $page_id ) ) as $parent_id ) : ?>
			<a href="<?php echo esc_url( (string) get_permalink( $parent_id ) ); ?>"><?php echo esc_html( get_the_title( $parent_id ) ); ?></a>
		<?php endforeach; ?>
		<span aria-current="page"><?php echo esc_html( get_the_title( $page_id ) ); ?></span>
	</nav>
	<?php
}

/**
 * Drop the shop listing files, which these pages never use, and preload the fonts of the title and the text.
 */
add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! tno_is_default_page() ) {
		return;
	}
	$content = (string) get_post_field( 'post_content', (int) get_queried_object_id() );
	if ( ! str_contains( $content, '[' ) && ! str_contains( $content, 'wp:woocommerce/' ) ) {
		wp_dequeue_script( 'tno-plp-script' );
		wp_dequeue_style( 'tno-plp-style' );
	}
}, 100 );

add_action( 'wp_head', function (): void {
	if ( ! tno_is_default_page() ) {
		return;
	}
	foreach ( [ 'YekanBakhFa-400', 'YekanBakhFa-800' ] as $font ) {
		echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/yekanbakh/webfonts/' . $font . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}, 2 );
