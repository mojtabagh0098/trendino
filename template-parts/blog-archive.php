<?php
/**
 * Blog home, archives and post search.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp_query;

$is_template  = is_page_template( 'page-blog.php' );
$paged        = max( 1, (int) ( get_query_var( 'paged' ) ?: get_query_var( 'page' ) ?: 1 ) );
$search_query = get_search_query( false );
$is_front     = ( is_home() || $is_template ) && 1 === $paged && '' === $search_query;
$blog_url     = tno_blog_url();

// A page with the blog template has no article query of its own.
$feed = $is_template
	? new WP_Query( tno_blog_section_args( 'feed' ) + array(
		'posts_per_page' => tno_blog_section_count( 'feed' ),
		'paged'          => $paged,
	) )
	: $wp_query;

$featured = $side = $latest = $guides = array();
if ( $is_front ) {
	$unique   = (bool) get_theme_mod( 'tno_blog_unique', 0 );
	$used     = array();
	$pick     = static function ( string $section, bool $skip_used ) use ( &$used ): array {
		$posts = tno_blog_section_posts( $section, $skip_used ? $used : array() );
		$used  = array_merge( $used, wp_list_pluck( $posts, 'ID' ) );
		return $posts;
	};
	$featured = $pick( 'featured', false );
	$side     = $pick( 'side', true ); // Next to the big article a second copy of it makes no sense.
	$latest   = $pick( 'latest', $unique );
	$guides   = $pick( 'guides', $unique );
}
$popular = tno_blog_section_posts( 'popular' );

$title = tno_blog_text( 'tno_blog_title' );
$desc  = tno_blog_text( 'tno_blog_desc' );
if ( '' !== $search_query ) {
	$title = 'نتایج جستجو برای: ' . $search_query;
} elseif ( is_category() || is_tag() ) {
	$title = single_term_title( '', false );
	$desc  = wp_strip_all_tags( term_description() ) ?: $desc;
} elseif ( is_author() ) {
	$title = 'مقالات ' . get_the_author_meta( 'display_name', (int) get_queried_object_id() );
} elseif ( is_date() ) {
	$title = 'بایگانی مقالات';
}

$mark       = tno_blog_text( 'tno_blog_mark' );
$title_html = esc_html( $title );
if ( '' !== $mark && ( is_home() || $is_template ) ) {
	$title_html = str_replace( esc_html( $mark ), '<mark>' . esc_html( $mark ) . '</mark>', $title_html );
}
?>

<main class="tno-blog" dir="rtl">
	<?php tno_blog_topbar( tno_blog_text( 'tno_blog_bar_title' ), is_home() || $is_template ? home_url( '/' ) : $blog_url ); ?>

	<div class="tno-blog-container">

		<header class="tno-blog-intro">
			<div>
				<h1><?php echo $title_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></h1>
				<?php if ( '' !== $desc ) : ?>
					<p><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<form class="tno-blog-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="post_type" value="post">
				<input type="search" name="s" value="<?php echo esc_attr( $search_query ); ?>" placeholder="جستجو در مقالات ..." aria-label="جستجو در مقالات">
				<button type="submit" aria-label="جستجو"><?php echo tno_blog_icon( 'search', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</form>
		</header>

		<?php if ( $featured || $side ) : ?>
			<section class="tno-blog-hero<?php echo $featured && $side ? '' : ' is-single'; ?>" aria-label="مقاله‌های برگزیده">
				<?php if ( $featured ) : ?>
					<a href="<?php echo esc_url( (string) get_permalink( $featured[0] ) ); ?>" class="tno-blog-featured">
						<?php echo tno_blog_image( $featured[0]->ID, '(max-width: 767px) 353px, 723px', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="tno-blog-pill"><?php echo esc_html( tno_blog_primary_category( $featured[0]->ID )['name'] ); ?></span>
						<span class="tno-blog-featured__text">
							<strong><?php echo esc_html( get_the_title( $featured[0] ) ); ?></strong>
							<span><?php echo esc_html( wp_trim_words( get_the_excerpt( $featured[0] ), 24 ) ); ?></span>
						</span>
						<span class="tno-blog-featured__more"><span>مطالعه مقاله</span><?php echo tno_blog_icon( 'caret', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					</a>
				<?php endif; ?>

				<?php if ( $side ) : ?>
					<div class="tno-blog-picks">
						<?php foreach ( $side as $item ) : ?>
							<a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>" class="tno-blog-pick">
								<?php echo tno_blog_image( $item->ID, '110px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="tno-blog-pick__text">
									<strong><?php echo esc_html( get_the_title( $item ) ); ?></strong>
									<?php echo tno_blog_meta( $item->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
								<?php echo tno_blog_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( $latest ) : ?>
			<section class="tno-blog-section">
				<?php tno_blog_head( (string) tno_blog_section_option( 'latest', 'title' ) ); ?>
				<div class="tno-blog-cards tno-blog-cards--plain">
					<?php array_map( static fn( WP_Post $item ) => tno_blog_card( $item->ID ), $latest ); ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $guides ) : ?>
			<section class="tno-blog-guides">
				<header>
					<div>
						<?php if ( '' !== tno_blog_text( 'tno_blog_guides_badge' ) ) : ?>
							<span class="tno-blog-guides__badge"><?php echo esc_html( tno_blog_text( 'tno_blog_guides_badge' ) ); ?></span>
						<?php endif; ?>
						<h2><?php echo esc_html( tno_blog_text( 'tno_blog_guides_title' ) ); ?></h2>
					</div>
					<p><?php echo esc_html( tno_blog_text( 'tno_blog_guides_desc' ) ); ?></p>
				</header>
				<div class="tno-blog-guides__list">
					<?php foreach ( $guides as $item ) : ?>
						<a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>" class="tno-blog-guide">
							<?php echo tno_blog_image( $item->ID, '(max-width: 767px) 240px, 368px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php echo tno_blog_meta( $item->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<h3><?php echo esc_html( get_the_title( $item ) ); ?></h3>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<section class="tno-blog-section">
			<?php tno_blog_head( is_home() || $is_template ? (string) tno_blog_section_option( 'feed', 'title' ) : 'مقالات' ); ?>

			<div class="tno-blog-columns<?php echo $popular ? '' : ' is-single'; ?>">
				<div>
					<?php if ( $feed->have_posts() ) : ?>
						<div class="tno-blog-feed">
							<?php foreach ( $feed->posts as $item ) : ?>
								<article class="tno-blog-row">
									<a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>" class="tno-blog-row__img" tabindex="-1" aria-hidden="true"><?php echo tno_blog_image( $item->ID, '(max-width: 767px) 88px, 288px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
									<div class="tno-blog-row__text">
										<?php echo tno_blog_meta( $item->ID, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<h3><a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a></h3>
										<p><?php echo esc_html( wp_trim_words( get_the_excerpt( $item ), 22 ) ); ?></p>
										<a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>" class="tno-blog-row__more" aria-label="<?php echo esc_attr( 'خواندن ' . get_the_title( $item ) ); ?>"><span>خواندن</span><?php echo tno_blog_icon( 'caret', 16 ) . tno_blog_icon( 'arrow', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
									</div>
								</article>
							<?php endforeach; ?>
						</div>

						<?php
						$links = paginate_links( array(
							'base'      => str_replace( '999999999', '%#%', get_pagenum_link( 999999999, false ) ),
							'format'    => '',
							'current'   => $paged,
							'total'     => (int) $feed->max_num_pages,
							'mid_size'  => 1,
							'end_size'  => 1,
							'prev_text' => '<span class="screen-reader-text">صفحه قبل</span>' . tno_blog_icon( 'caret' ),
							'next_text' => '<span class="screen-reader-text">صفحه بعد</span>' . tno_blog_icon( 'caret' ),
						) );
						if ( $links ) :
							?>
							<nav class="tno-blog-pages" aria-label="صفحه‌بندی مقالات"><?php echo tno_fa_num_html( $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></nav>
						<?php endif; ?>
					<?php else : ?>
						<p class="tno-blog-empty">مقاله‌ای پیدا نشد. <a href="<?php echo esc_url( $blog_url ); ?>">مشاهده همه مقالات</a></p>
					<?php endif; ?>
				</div>

				<?php if ( $popular ) : ?>
					<aside class="tno-blog-popular">
						<h2><?php echo esc_html( (string) tno_blog_section_option( 'popular', 'title' ) ); ?></h2>
						<?php foreach ( $popular as $item ) : ?>
							<a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>">
								<?php echo tno_blog_image( $item->ID, '100px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>
									<strong><?php echo esc_html( get_the_title( $item ) ); ?></strong>
									<?php echo tno_blog_meta( $item->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
								<?php echo tno_blog_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						<?php endforeach; ?>
					</aside>
				<?php endif; ?>
			</div>
		</section>

	</div>
</main>
