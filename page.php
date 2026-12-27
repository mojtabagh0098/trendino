<?php
/**
 * Default template of every page.
 *
 * A page written in the editor gets a breadcrumb, a title and a styled content box. A page that
 * brings its own layout (Elementor, cart, checkout, account) is printed as it is.
 */
declare(strict_types=1);

get_header();

while ( have_posts() ) :
	the_post();
	$page_id = (int) get_the_ID();

	if ( tno_page_has_own_layout( $page_id ) ) {
		the_content();
		continue;
	}

	$is_front = is_front_page();
	$is_empty = trim( (string) get_the_content() ) === '' && ! post_password_required();
	?>
	<main class="tno-page">
		<div class="tno-page-container">

			<?php if ( ! $is_front ) : ?>
				<?php tno_page_breadcrumb( $page_id ); ?>

				<div class="tno-page-head">
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( has_post_thumbnail() && ! post_password_required() ) : ?>
				<div class="tno-page-cover">
					<?php the_post_thumbnail( 'full', [ 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1000px) 100vw, 960px' ] ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $is_empty ) : ?>
				<div class="tno-page-card tno-page-empty">
					<span class="tno-page-empty-icon"><?php echo tno_acc_icon( 'pencil', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<?php if ( current_user_can( 'edit_post', $page_id ) ) : ?>
						<h2>این برگه هنوز محتوا ندارد</h2>
						<p>متن و تصویر را در ویرایشگر وردپرس اضافه کنید یا برگه را با المنتور بسازید. این راهنما را فقط شما می‌بینید.</p>
						<a class="tno-page-btn" href="<?php echo esc_url( (string) get_edit_post_link( $page_id ) ); ?>">ویرایش برگه</a>
					<?php else : ?>
						<h2>محتوای این صفحه در حال آماده‌سازی است</h2>
						<p>به‌زودی اطلاعات کامل در همین صفحه قرار می‌گیرد.</p>
						<a class="tno-page-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">بازگشت به صفحه اصلی</a>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="tno-page-card tno-page-content">
					<?php
					the_content();

					wp_link_pages( [
						'before'      => '<nav class="tno-page-links" aria-label="بخش‌های صفحه">',
						'after'       => '</nav>',
						'link_before' => '<span>',
						'link_after'  => '</span>',
					] );
					?>
				</div>
			<?php endif; ?>

			<?php
			if ( ! $is_front && ( comments_open() || get_comments_number() ) ) {
				comments_template();
			}
			?>

		</div>
	</main>
	<?php
endwhile;

get_footer();
