<?php
/**
 * Gallery with its tool rail and thumbnails. Behaviour: assets/js/pdp.js and pdp-gallery.js.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product  = $args['product'];
$images   = $args['images'];
$total    = count( $images );
$wishlist = is_user_logged_in() ? (array) get_user_meta( get_current_user_id(), '_tno_wishlist', true ) : array();
$tools    = array(
	array( 'js-toggle-wishlist' . ( in_array( $args['product_id'], array_map( 'intval', $wishlist ), true ) ? ' is-active' : '' ), 'heart', is_user_logged_in() ? 'افزودن به علاقه‌مندی‌ها' : 'جهت افزودن به علاقه‌مندی وارد شوید' ),
	array( 'js-share-product', 'share', 'اشتراک گذاری محصول' ),
	array( 'js-open-price-chart', 'chart', 'نمودار قیمت' ),
	array( 'js-open-compare', 'compare', 'مقایسه محصول' ),
	array( 'js-open-video', 'video', $args['video_url'] ? 'ویدیو محصول' : 'ویدیویی برای این محصول ثبت نشده', ! $args['video_url'] ),
	array( 'js-open-catalog', 'upload', $args['catalog_url'] ? 'کاتالوگ محصول' : 'کاتالوگی برای این محصول ثبت نشده', ! $args['catalog_url'] ),
);
?>
<div class="tno-pdp-gallery">
	<div class="tno-pdp-gallery__stage">
		<div class="tno-gallery-actions tno-pdp-rail">
			<?php if ( $product->get_review_count() ) : ?>
			<span class="tno-pdp-rail__rate"><?php echo tno_pdp_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( number_format( (float) $product->get_average_rating(), 1 ) ); ?></span>
			<?php endif; ?>
			<?php foreach ( $tools as $tool ) : ?>
			<button type="button" class="tno-action-icon <?php echo esc_attr( $tool[0] ); ?>" aria-label="<?php echo esc_attr( $tool[2] ); ?>" data-tooltip="<?php echo esc_attr( $tool[2] ); ?>"<?php disabled( ! empty( $tool[3] ) ); ?>><?php echo tno_pdp_icon( $tool[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php endforeach; ?>
		</div>
		<button type="button" class="tno-pdp-gallery__main js-open-lightbox" aria-label="بزرگ‌نمایی تصویر">
			<?php
			$attr = array(
				'id'            => 'tno-main-product-img',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'decoding'      => 'async',
				'sizes'         => '(max-width: 767px) 90vw, 330px',
			);
			echo $images // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				? wp_get_attachment_image( $images[0], 'large', false, $attr )
				: wc_placeholder_img( 'large', $attr );
			?>
		</button>
	</div>
	<?php if ( $total > 1 ) : ?>
	<div class="tno-pdp-thumbs">
		<?php foreach ( array_slice( $images, 0, 4 ) as $i => $image_id ) : ?>
		<button type="button" class="tno-thumb-item js-switch-thumb<?php echo $i ? '' : ' is-active'; ?>" data-index="<?php echo (int) $i; ?>" data-large="<?php echo esc_url( wp_get_attachment_image_url( $image_id, 'large' ) ); ?>" aria-label="<?php echo esc_attr( 'تصویر ' . tno_fa_num( $i + 1 ) ); ?>"><?php echo wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'alt' => '', 'sizes' => '94px' ) ); ?></button>
		<?php endforeach; ?>
		<?php if ( $total > 4 ) : ?>
		<button type="button" class="tno-pdp-thumbs__more js-open-gallery-modal" data-index="3" aria-label="<?php echo esc_attr( '+' . tno_fa_num( $total - 3 ) . ' تصویر' ); ?>"><b dir="ltr">+<?php echo esc_html( tno_fa_num( $total - 3 ) ); ?></b><span>تصویر</span><i aria-hidden="true">•••</i></button>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<div class="tno-pdp-reports">
		<button type="button" class="js-open-price-modal"><?php echo tno_pdp_icon( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>قیمت بهتری سراغ دارید ، اعلام کنید</button>
		<button type="button" class="js-open-report-modal"><?php echo tno_pdp_icon( 'question' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>گزارش مشخصات کالا یا موارد قانونی</button>
	</div>
</div>
