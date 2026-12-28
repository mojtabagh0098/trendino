<?php
/**
 * Cart page.
 *
 * Quantities and removals are sent by assets/js/cart.js; without JavaScript the form and the links still work.
 *
 * @version 10.1.0
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sum   = tno_calculate_cart_totals_breakdown();
$count = tno_fa_digits( (string) $sum['item_count'] );
$is_1  = true;
?>
<main class="tno-buy tno-cart" id="tno-cart" dir="rtl">
	<?php tno_purchase_steps( 'cart' ); ?>

	<div class="tno-buy-container">
		<div class="tno-buy-notices" aria-live="polite"><?php do_action( 'woocommerce_before_cart' ); ?></div>

		<form class="woocommerce-cart-form tno-buy-layout" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
			<section class="tno-buy-main">
				<?php do_action( 'woocommerce_before_cart_table' ); ?>

				<div class="tno-cart-head">
					<h1 class="tno-buy-title"><i></i>کالاهای سبد خرید</h1>
					<b><?php echo esc_html( $count ); ?></b>
					<span>تعداد</span>
					<span>قیمت نهایی</span>
				</div>

				<ul class="tno-cart-rows">
					<?php
					do_action( 'woocommerce_before_cart_contents' );

					foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
						$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

						if ( ! $product instanceof WC_Product || ! $product->exists() || $cart_item['quantity'] <= 0
							|| ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
							continue;
						}

						$qty    = (int) $cart_item['quantity'];
						$single = $product->is_sold_individually();
						$max    = $single ? 1 : (int) $product->get_max_purchase_quantity();
						$url    = (string) apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
						$name   = wp_strip_all_tags( (string) apply_filters( 'woocommerce_cart_item_name', $product->get_title(), $cart_item, $cart_item_key ) );
						$prices = tno_purchase_item_prices( $cart_item );
						$image  = apply_filters(
							'woocommerce_cart_item_thumbnail',
							$product->get_image( 'woocommerce_thumbnail', $is_1 ? [ 'loading' => 'eager', 'sizes' => '112px' ] : [ 'loading' => 'lazy', 'sizes' => '112px' ] ),
							$cart_item,
							$cart_item_key
						);
						$is_1   = false;
						?>
						<li class="tno-cart-row <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
							<div class="tno-cart-item__image">
								<?php echo $url === '' ? $image : '<a href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>

							<div class="tno-cart-item__text">
								<h2><?php echo $url === '' ? esc_html( $name ) : '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>'; ?></h2>
								<?php do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key ); ?>
								<?php foreach ( tno_purchase_item_attributes( $cart_item ) as $row ) : ?>
									<p>
										<?php echo esc_html( $row['label'] ); ?> :
										<?php if ( $row['color'] !== '' ) : ?><i style="background:<?php echo esc_attr( $row['color'] ); ?>"></i><?php endif; ?>
										<span><?php echo esc_html( $row['value'] ); ?></span>
									</p>
								<?php endforeach; ?>
								<?php if ( $product->backorders_require_notification() && $product->is_on_backorder( $qty ) ) : ?>
									<p>ارسال پس از تأمین موجودی</p>
								<?php endif; ?>
							</div>

							<div class="tno-cart-qty">
								<button type="button" data-qty-step="1" aria-label="افزایش تعداد"<?php disabled( $max > 0 && $qty >= $max ); ?>><?php echo tno_purchase_icon( 'plus', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
								<input type="text" inputmode="numeric" autocomplete="off" maxlength="4" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]" value="<?php echo esc_attr( tno_fa_digits( (string) $qty ) ); ?>" data-max="<?php echo esc_attr( (string) max( 0, $max ) ); ?>" aria-label="<?php echo esc_attr( 'تعداد ' . $name ); ?>"<?php echo $single ? ' readonly' : ''; ?>>
								<?php if ( $qty > 1 ) : ?>
									<button type="button" data-qty-step="-1" aria-label="کاهش تعداد"><?php echo tno_purchase_icon( 'minus', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
								<?php else : ?>
									<?php
									echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
										'woocommerce_cart_item_remove_link',
										sprintf(
											'<a href="%s" class="remove" data-cart-remove aria-label="%s">%s</a>',
											esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
											esc_attr( 'حذف ' . $name . ' از سبد خرید' ),
											tno_purchase_icon( 'trash', 20 )
										),
										$cart_item_key
									);
									?>
								<?php endif; ?>
							</div>

							<div class="tno-cart-price">
								<?php if ( $prices['off'] > 0 ) : ?>
									<del><?php echo esc_html( tno_format_toman( $prices['regular'] ) ); ?></del>
									<span class="tno-cart-price__off"><?php echo esc_html( tno_fa_digits( (string) $prices['off'] ) ); ?>٪</span>
								<?php endif; ?>
								<?php echo tno_purchase_money( $prices['price'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</li>
					<?php endforeach; ?>

					<?php do_action( 'woocommerce_cart_contents' ); ?>
					<?php do_action( 'woocommerce_after_cart_contents' ); ?>
				</ul>

				<?php do_action( 'woocommerce_cart_actions' ); ?>
				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
				<input type="hidden" name="update_cart" value="1">
				<noscript><button type="submit" class="tno-buy-btn">به‌روزرسانی سبد خرید</button></noscript>
				<?php do_action( 'woocommerce_after_cart_table' ); ?>
			</section>

			<aside class="tno-buy-side">
				<?php do_action( 'woocommerce_before_cart_totals' ); ?>
				<h2 class="tno-buy-side__title">مجموع قابل پرداخت</h2>
				<div class="tno-buy-sum">
					<div class="tno-buy-rows">
						<div class="tno-buy-row">
							<span>قیمت کالاها (<?php echo esc_html( $count ); ?>)</span>
							<?php echo tno_purchase_money( $sum['regular_total'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
						<?php tno_purchase_extra_rows( $sum ); ?>
					</div>
					<div class="tno-buy-total">
						<span>قابل پرداخت</span>
						<?php echo tno_purchase_money( $sum['payable_goods'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
				<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="tno-buy-btn checkout-button">ادامه فرایند خرید</a>
				<?php do_action( 'woocommerce_after_cart_totals' ); ?>
			</aside>
		</form>

		<?php do_action( 'woocommerce_after_cart' ); ?>
	</div>
</main>
