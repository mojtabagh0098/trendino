<?php
/**
 * Purchase box. Its content depends on the state of the product, see tno_pdp_state().
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product    = $args['product'];
$product_id = $args['product_id'];
$price      = $args['price'];
$state      = tno_pdp_state( $product, $price );

if ( in_array( $state, array( 'call', 'out' ), true ) ) {
	get_template_part( 'template-parts/pdp/buybox', 'call' === $state ? 'call' : 'notify', $args );
	return;
}

$points = tno_pdp_club_points( $product, $price['price'] );
$sales  = 'free' === $state ? tno_pdp_week_sales( $product_id ) : 0;
$views  = $sales ? 0 : tno_pdp_week_views( $product_id );
$rows   = array(
	array( 'truck', get_post_meta( $product_id, '_tno_shipping_text', true ) ?: 'موجود در انبار فروشنده (ارسال فوری)' ),
	array( 'shield-on', get_post_meta( $product_id, '_tno_warranty_text', true ) ?: 'ضمانت ٪۱۰۰ اصالت کالا' ),
);

if ( 'options' === $state ) {
	do_action( 'woocommerce_before_add_to_cart_form' );
	wp_enqueue_script( 'wc-add-to-cart-variation' );
	$few = count( $product->get_children() ) <= apply_filters( 'woocommerce_ajax_variation_threshold', 30, $product );
	printf(
		'<form class="variations_form cart tno-pdp-buybox is-options" action="%s" method="post" enctype="multipart/form-data" data-product_id="%d" data-product_variations="%s">',
		esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ),
		(int) $product_id,
		wc_esc_json( $few ? wp_json_encode( $product->get_available_variations() ) : 'false' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
	do_action( 'woocommerce_before_variations_form' );
} else {
	echo '<div class="tno-pdp-buybox is-' . esc_attr( $state ) . '">';
}
?>
	<div class="tno-pdp-buybox__card">
		<ul class="tno-pdp-buybox__list">
			<?php foreach ( $rows as $row ) : ?>
			<li><span><?php echo esc_html( $row[1] ); ?></span><?php echo tno_pdp_icon( $row[0], 'is-' . $row[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<?php endforeach; ?>
			<?php if ( $sales || $views ) : ?>
			<li class="is-dark"><span><b dir="ltr">+<?php echo esc_html( tno_fa_num( $sales ?: $views ) ); ?></b> <?php echo $sales ? 'فروش' : 'بازدید'; ?> در یک هفته اخیر</span><?php echo tno_pdp_icon( 'fire' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<?php endif; ?>
			<?php if ( $points ) : ?>
			<li class="is-dark"><span><b><?php echo esc_html( tno_fa_num( $points ) ); ?> امتیاز</b> با خرید محصول دریافت میکنید</span><?php echo tno_pdp_icon( 'coin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<?php endif; ?>
		</ul>
		<?php
		if ( 'options' === $state ) {
			get_template_part( 'template-parts/pdp/buybox', 'options', $args );
		}
		?>
	</div>
	<div class="tno-pdp-buybox__buy">
		<div class="tno-pdp-buybox__price">
			<?php if ( 'free' !== $state ) : ?>
			<strong>خرید نقدی محصول</strong>
			<span class="tno-pdp-off"<?php echo $price['off'] ? '' : ' hidden'; ?>><?php echo esc_html( tno_fa_num( $price['off'] ) ); ?>٪</span>
			<?php endif; ?>
			<div class="tno-pdp-price">
				<?php if ( 'free' === $state ) : ?>
				<ins><b>رایگان</b></ins>
				<?php elseif ( null !== $price['price'] ) : ?>
				<del<?php echo $price['off'] ? '' : ' hidden'; ?>><?php echo esc_html( tno_pdp_price( $price['regular'] ) ); ?></del>
				<ins><?php echo $price['from'] ? '<small class="is-from">از</small> ' : ''; ?><b><?php echo esc_html( tno_is_free( $price['price'] ) ? tno_free_label() : tno_pdp_price( $price['price'] ) ); ?></b> <small class="is-currency"<?php echo tno_is_free( $price['price'] ) ? ' hidden' : ''; ?>><?php echo esc_html( tno_pdp_currency() ); ?></small></ins>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( 'options' === $state ) : ?>
			<div class="single_variation_wrap">
				<?php
				// The box has its own button; plugins can still print beside it.
				remove_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20 );
				do_action( 'woocommerce_before_single_variation' );
				do_action( 'woocommerce_single_variation' );
				?>
				<div class="woocommerce-variation-add-to-cart variations_button">
					<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
					<button type="submit" class="single_add_to_cart_button tno-btn-add-to-cart">افزودن به سبد خرید</button>
					<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
					<input type="hidden" name="quantity" value="1">
					<input type="hidden" name="add-to-cart" value="<?php echo (int) $product_id; ?>">
					<input type="hidden" name="product_id" value="<?php echo (int) $product_id; ?>">
					<input type="hidden" name="variation_id" class="variation_id" value="0">
				</div>
				<?php do_action( 'woocommerce_after_single_variation' ); ?>
			</div>
			<p class="tno-cart-error" role="alert" hidden></p>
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
			<?php woocommerce_template_single_add_to_cart(); // WooCommerce's own forms for the other product types. ?>
		<?php endif; ?>
	</div>
<?php
if ( 'options' === $state ) {
	do_action( 'woocommerce_after_variations_form' );
	echo '</form>';
	do_action( 'woocommerce_after_add_to_cart_form' );
} else {
	echo '</div>';
}
