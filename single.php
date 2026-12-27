<?php
declare(strict_types=1);

get_header();

while ( have_posts() ) :
	the_post();
	$post_id   = get_the_ID();
	$title     = get_the_title();
	$permalink = (string) get_permalink();
	$blog_url  = tno_blog_url();
	$cat       = tno_blog_primary_category( $post_id );
	$count     = (int) get_comments_number();

	$related_args = array(
		'post_type'        => 'post',
		'posts_per_page'   => 4,
		'post__not_in'     => array( $post_id ),
		'suppress_filters' => false,
	);
	$related      = get_posts( $related_args + array( 'category__in' => wp_get_post_categories( $post_id ) ) );
	$related      = $related ?: get_posts( $related_args );
	?>

	<main class="tno-blog tno-blog--single" dir="rtl">
		<?php tno_blog_topbar( $title, $blog_url ); ?>

		<div class="tno-blog-container">
			<nav class="tno-blog-crumbs" aria-label="مسیر صفحه">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="صفحه اصلی"><?php echo tno_blog_icon( 'house', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<a href="<?php echo esc_url( $blog_url ); ?>">بلاگ</a>
				<a href="<?php echo esc_url( $cat['url'] ); ?>"><?php echo esc_html( $cat['name'] ); ?></a>
				<span aria-current="page"><?php echo esc_html( $title ); ?></span>
			</nav>

			<div class="tno-post-cover"><?php echo tno_blog_image( $post_id, '(max-width: 767px) 353px, 1280px', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>

			<article id="post-<?php the_ID(); ?>" <?php post_class( 'tno-post' ); ?>>
				<header class="tno-post__head">
					<div class="tno-post__meta">
						<a href="<?php echo esc_url( $cat['url'] ); ?>" class="tno-blog-pill"><?php echo esc_html( $cat['name'] ); ?></a>
						<time datetime="<?php echo esc_attr( tno_blog_iso_date( $post_id ) ); ?>"><?php echo esc_html( tno_blog_jalali_date( $post_id ) ); ?></time>
						<?php if ( $count || comments_open() ) : ?>
							<a href="#comments"><?php echo tno_blog_icon( 'chat', 18 ) . esc_html( tno_fa_digits( (string) $count ) . ' دیدگاه' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						<?php endif; ?>
					</div>
					<h1><?php echo esc_html( $title ); ?></h1>
				</header>

				<div class="tno-post__content">
					<?php
					the_content();
					wp_link_pages( array( 'before' => '<nav class="tno-post__pages">صفحه‌ها: ', 'after' => '</nav>' ) );
					?>
				</div>

				<section class="tno-post-news" aria-labelledby="tno-post-news-title">
					<div>
						<h2 id="tno-post-news-title">عضویت در خبرنامه بلاگ ترندینو</h2>
						<p>با عضویت در خبرنامه از جدیدترین اخبار و آموزش های ما مطلع شوید.</p>
					</div>
					<form id="tno-blog-newsletter-form" novalidate>
						<input type="email" id="tno-blog-newsletter-email" name="email" placeholder="ایمیل خود را وارد کنید ..." aria-label="ایمیل" autocomplete="email" required>
						<button type="submit" id="tno-blog-newsletter-submit">عضویت<span> در خبرنامه</span></button>
					</form>
					<p class="tno-post-news__note" id="tno-blog-newsletter-feedback" hidden aria-live="polite"></p>
				</section>

				<div class="tno-post-share">
					<span>اشتراک گذاری محتوا :</span>
					<div>
						<button type="button" data-share="<?php echo esc_url( $permalink ); ?>" aria-label="اشتراک گذاری در بله"><?php echo tno_blog_icon( 'bale', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>بله</span></button>
						<a href="<?php echo esc_url( 'https://t.me/share/url?url=' . rawurlencode( $permalink ) . '&text=' . rawurlencode( html_entity_decode( $title, ENT_QUOTES ) ) ); ?>" target="_blank" rel="noopener noreferrer" aria-label="اشتراک گذاری در تلگرام"><?php echo tno_blog_icon( 'telegram', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>تلگرام</span></a>
						<button type="button" data-share="<?php echo esc_url( $permalink ); ?>" aria-label="اشتراک گذاری در اینستاگرام"><?php echo tno_blog_icon( 'instagram', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>اینستاگرام</span></button>
					</div>
					<p class="screen-reader-text" data-share-status aria-live="polite"></p>
				</div>
			</article>

			<?php if ( $related ) : ?>
				<section class="tno-blog-section tno-post-related">
					<?php tno_blog_head( 'مقالات پیشنهادی', $blog_url ); ?>
					<div class="tno-blog-cards">
						<?php array_map( static fn( WP_Post $item ) => tno_blog_card( $item->ID ), $related ); ?>
					</div>
				</section>
			<?php endif; ?>

			<?php
			if ( comments_open() || $count ) {
				comments_template();
			}
			?>
		</div>
	</main>

	<?php
endwhile;

get_footer();
