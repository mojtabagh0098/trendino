<?php
/**
 * Shown in place of the checkout when something in the cart must be fixed first, such as a sold-out item.
 *
 * @version 3.5.0
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<main class="tno-buy" dir="rtl">
	<?php tno_purchase_steps( 'cart' ); ?>
	<div class="tno-buy-container">
		<div class="tno-buy-notices"><?php wc_print_notices(); ?></div>
		<div class="tno-buy-empty">
			<span><?php echo tno_purchase_icon( 'bag', 48 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<h1>سبد خرید را بررسی کنید</h1>
			<p>بعد از رفع مشکل بالا می‌توانید خرید را ادامه دهید.</p>
			<?php do_action( 'woocommerce_cart_has_errors' ); ?>
			<a class="tno-buy-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>">بازگشت به سبد خرید</a>
		</div>
	</div>
</main>
