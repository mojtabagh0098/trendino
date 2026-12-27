<?php
/**
 * Purchase box.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product    = $args['product'];
$product_id = $args['product_id'];
$price      = $args['price'];
$views      = tno_pdp_week_views( $product_id );
$points     = tno_pdp_club_points( $product, $price['price'] );
$in_stock   = $product->is_in_stock();
$rows       = array(
	array( 'truck', get_post_meta( $product_id, '_tno_shipping_text', true ) ?: 'موجود در انبار فروشنده (ارسال فوری)' ),
	array( 'shield-on', get_post_meta( $product_id, '_tno_warranty_text', true ) ?: 'ضمانت ۱۰۰% اصالت کالا' ),
);
?>
<div class="tno-pdp-buybox">
	<ul class="tno-pdp-buybox__list">
		<?php foreach ( $rows as $row ) : ?>
		<li><span><?php echo esc_html( $row[1] ); ?></span><?php echo tno_pdp_icon( $row[0], 'is-' . $row[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
		<?php endforeach; ?>
		<?php if ( $views ) : ?>
		<li class="is-dark"><span><b dir="ltr">+<?php echo esc_html( tno_fa_num( $views ) ); ?></b> بازدید در یک هفته اخیر</span><?php echo tno_pdp_icon( 'fire' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
		<?php endif; ?>
		<?php if ( $points ) : ?>
		<li class="is-dark"><span><b><?php echo esc_html( tno_fa_num( $points ) ); ?> امتیاز</b> با خرید محصول دریافت میکنید</span><?php echo tno_pdp_icon( 'coin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
		<?php endif; ?>
	</ul>
	<div class="tno-pdp-buybox__buy">
		<div class="tno-pdp-buybox__price">
			<strong>خرید نقدی محصول</strong>
			<span class="tno-pdp-off"<?php echo $price['off'] ? '' : ' hidden'; ?>><?php echo esc_html( tno_fa_num( $price['off'] ) ); ?>٪</span>
			<div class="tno-pdp-price">
				<?php if ( null !== $price['price'] ) : ?>
				<del<?php echo $price['off'] ? '' : ' hidden'; ?>><?php echo esc_html( tno_pdp_price( $price['regular'] ) ); ?></del>
				<ins><?php echo $price['from'] ? '<small class="is-from">از</small> ' : ''; ?><b><?php echo esc_html( tno_pdp_price( $price['price'] ) ); ?></b> <small><?php echo esc_html( tno_pdp_currency() ); ?></small></ins>
				<?php else : ?>
				<ins><small>تماس بگیرید</small></ins>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( ! $in_stock ) : ?>
			<button type="button" class="tno-btn-add-to-cart" disabled>ناموجود</button>
		<?php elseif ( $product->is_type( 'simple' ) && $product->is_purchasable() ) : ?>
			<?php do_action( 'woocommerce_before_add_to_cart_form' ); ?>
			<form class="cart tno-cart-form js-tno-cart-form" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post">
				<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
				<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product_id ); ?>">
				<button type="submit" class="single_add_to_cart_button tno-btn-add-to-cart">افزودن به سبد خرید</button>
				<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
				<p class="tno-cart-error" role="alert" hidden></p>
			</form>
			<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>
		<?php else : ?>
			<?php woocommerce_template_single_add_to_cart(); // WooCommerce's own forms for variable and other product types. ?>
		<?php endif; ?>
	</div>
</div>
