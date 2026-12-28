<?php
/**
 * Empty cart page.
 *
 * @version 7.0.1
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
$shop_url = (string) apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) );
?>
<main class="tno-buy tno-cart" id="tno-cart" dir="rtl">
	<?php tno_purchase_steps( 'cart' ); ?>

	<div class="tno-buy-container">
		<div class="tno-buy-notices" aria-live="polite"><?php wc_print_notices(); ?></div>
		<div class="tno-buy-empty">
			<span><?php echo tno_purchase_icon( 'bag', 48 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<h1>سبد خرید شما خالی است</h1>
			<p>کالاهای دلخواه خود را به سبد خرید اضافه کنید تا اینجا نمایش داده شوند.</p>
			<a class="tno-buy-btn" href="<?php echo esc_url( $shop_url ); ?>">مشاهده محصولات</a>
		</div>
		<?php do_action( 'woocommerce_cart_is_empty' ); ?>
	</div>
</main>
