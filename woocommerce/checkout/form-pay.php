<?php
/**
 * Pay page of an order that is not paid yet, for example after a failed payment.
 *
 * @version 8.2.0
 *
 * @var WC_Order $order
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<main class="tno-buy tno-chk" data-step="payment" dir="rtl">
	<?php tno_purchase_steps( 'payment' ); ?>

	<div class="tno-buy-container">
		<form id="order_review" method="post" class="tno-buy-layout">
			<div class="tno-buy-main" id="payment">
				<h1 class="tno-buy-title"><i></i>انتخاب روش پرداخت</h1>
				<?php echo tno_render_payment_gateways_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<aside class="tno-buy-side">
				<h2 class="tno-buy-side__title">مجموع قابل پرداخت</h2>
				<div class="tno-buy-sum">
					<div class="tno-buy-lines">
						<?php foreach ( $order->get_items() as $item ) :
							$qty = (int) $item->get_quantity();
							?>
							<div class="tno-buy-line">
								<span class="tno-buy-line__name"><?php echo esc_html( wp_strip_all_tags( $item->get_name() ) ); ?><?php if ( $qty > 1 ) : ?> <em>×<?php echo esc_html( tno_fa_digits( (string) $qty ) ); ?></em><?php endif; ?></span>
								<?php echo tno_purchase_money( (float) $order->get_line_subtotal( $item, true ), 'tno-buy-line__price' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="tno-buy-rows tno-buy-rows--checkout">
						<?php if ( (float) $order->get_shipping_total() > 0 ) : ?>
							<div class="tno-buy-row"><span>هزینه ارسال <small class="tno-buy-row__note"><?php echo esc_html( $order->get_shipping_method() ); ?></small></span><?php echo tno_purchase_money( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<?php endif; ?>
						<?php foreach ( $order->get_fees() as $fee ) : ?>
							<div class="tno-buy-row"><span><?php echo esc_html( $fee->get_name() ); ?></span><?php echo tno_purchase_money( (float) $fee->get_total() + (float) $fee->get_total_tax() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<?php endforeach; ?>
						<?php if ( (float) $order->get_total_discount( false ) > 0 ) : ?>
							<div class="tno-buy-row tno-buy-row--off"><span>کد تخفیف</span><?php echo tno_purchase_money( (float) $order->get_total_discount( false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<?php endif; ?>
					</div>
					<div class="tno-buy-total"><span>مبلغ قابل پرداخت</span><?php echo tno_purchase_money( (float) $order->get_total() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</div>

				<input type="hidden" name="woocommerce_pay" value="1">
				<?php if ( wc_terms_and_conditions_checkbox_enabled() ) : ?>
					<div class="tno-buy-terms">
						<label><input type="checkbox" name="terms" id="terms"><span><?php wc_terms_and_conditions_checkbox_text(); ?></span></label>
						<input type="hidden" name="terms-field" value="1">
					</div>
				<?php endif; ?>
				<?php do_action( 'woocommerce_pay_order_before_submit' ); ?>
				<button type="submit" class="tno-buy-btn" id="place_order" value="پرداخت" data-value="پرداخت و خرید محصول">پرداخت و خرید محصول</button>
				<?php do_action( 'woocommerce_pay_order_after_submit' ); ?>
				<?php wp_nonce_field( 'woocommerce-pay', 'woocommerce-pay-nonce' ); ?>
			</aside>
		</form>
	</div>
</main>
