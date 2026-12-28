<?php
/**
 * Purchase bar fixed to the bottom of phones. It replaces the tab bar on this page.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product  = $args['product'];
$price    = $args['price'];
$modified = $product->get_date_modified();
$state    = tno_pdp_state( $product, $price );
$phone    = 'call' === $state ? tno_pdp_call_phone() : '';
?>
<div class="tno-pdp-sticky">
	<p><span>قیمت محصول</span><span class="tno-pdp-price"><ins>
		<?php if ( 'free' === $state ) : ?><b>رایگان</b><?php elseif ( null !== $price['price'] ) : ?><b><?php echo esc_html( tno_is_free( $price['price'] ) ? tno_free_label() : tno_pdp_price( $price['price'] ) ); ?></b> <small class="is-currency"<?php echo tno_is_free( $price['price'] ) ? ' hidden' : ''; ?>><?php echo esc_html( tno_pdp_currency() ); ?></small><?php else : ?><small>استعلام از کارشناسان</small><?php endif; ?>
	</ins></span></p>
	<?php if ( '' !== $phone ) : ?>
	<a class="tno-pdp-sticky__call" href="<?php echo esc_url( tno_pdp_tel( $phone ), array( 'tel' ) ); ?>">تماس بگیرید</a>
	<?php else : ?>
	<button type="button" class="js-sticky-buy"><?php echo esc_html( array( 'out' => 'موجود شد خبرم کن', 'call' => 'استعلام قیمت' )[ $state ] ?? 'افزودن به سبد خرید' ); ?></button>
	<?php endif; ?>
	<?php if ( $modified ) : ?>
	<small>موجودی و قیمت بروز شده تاریخ <?php echo esc_html( tno_pdp_date( $modified->getTimestamp(), 'long' ) ); ?></small>
	<?php endif; ?>
</div>
<div class="tno-pdp-toast" role="status" aria-live="polite"></div>
