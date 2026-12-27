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
$can_buy  = null !== $price['price'] && $product->is_purchasable() && $product->is_in_stock();
?>
<div class="tno-pdp-sticky">
	<p><span>قیمت محصول</span><span class="tno-pdp-price"><ins>
		<?php if ( null !== $price['price'] ) : ?><b><?php echo esc_html( tno_pdp_price( $price['price'] ) ); ?></b> <small><?php echo esc_html( tno_pdp_currency() ); ?></small><?php else : ?><small>تماس بگیرید</small><?php endif; ?>
	</ins></span></p>
	<button type="button" class="js-sticky-buy"<?php disabled( ! $can_buy ); ?>><?php echo esc_html( $can_buy ? 'افزودن به سبد خرید' : ( $product->is_in_stock() ? 'تماس بگیرید' : 'ناموجود' ) ); ?></button>
	<?php if ( $modified ) : ?>
	<small>موجودی و قیمت بروز شده تاریخ <?php echo esc_html( tno_pdp_date( $modified->getTimestamp(), 'long' ) ); ?></small>
	<?php endif; ?>
</div>
<div class="tno-pdp-toast" role="status" aria-live="polite"></div>
