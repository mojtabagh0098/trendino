<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Make billing email optional on custom checkout form (matches design without email field)
 * while keeping logged-in user email automatically populated.
 */
add_filter( 'woocommerce_checkout_fields', function ( array $fields ): array {
	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['required'] = false;
	}
	return $fields;
} );

/**
 * Accept a phone number and a postcode typed with Persian or Arabic digits.
 */
foreach ( [ 'billing_phone', 'billing_postcode' ] as $tno_field ) {
	add_filter( 'woocommerce_process_checkout_field_' . $tno_field, static fn( $value ) => is_string( $value ) ? tno_account_to_latin_digits( trim( $value ) ) : $value );
}

/**
 * Convert Latin digits to Persian digits.
 */
function tno_fa_digits( string $value ): string {
	return strtr( $value, [
		'0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
		'5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
	] );
}

/**
 * Format numeric price with commas and Persian digits.
 */
function tno_format_toman( float $amount ): string {
	return tno_fa_digits( number_format( round( $amount ) ) );
}

/**
 * Generate upcoming delivery dates based on Theme Settings.
 *
 * @return array<int, array{value: string, label: string}>
 */
function tno_get_delivery_days(): array {
	$offset = (int) tno_get_checkout_option( 'delivery_start_offset', 1 );
	$count  = (int) tno_get_checkout_option( 'delivery_days_count', 6 );
	$now    = time();
	$days   = [];

	for ( $i = 0; $i < $count; $i++ ) {
		$ts     = strtotime( '+' . ( $offset + $i ) . ' days', $now );
		$jalali = tno_gregorian_to_jalali( (int) $ts );
		$label  = sprintf( '%s %s %s', $jalali['weekday'], tno_fa_digits( (string) $jalali['day'] ), $jalali['month_name'] );
		$days[] = [
			'value' => tno_local_date( 'Y-m-d', (int) $ts ) . '|' . $label,
			'label' => $label,
		];
	}

	return $days;
}

/**
 * Provinces with their Persian name only; WooCommerce names them like "Tehran (تهران)".
 *
 * @return array<string, string>
 */
function tno_iran_states(): array {
	return array_map(
		static fn( $name ): string => preg_match( '/\(([^)]*\p{Arabic}[^)]*)\)\s*$/u', (string) $name, $m ) ? trim( $m[1] ) : (string) $name,
		WC()->countries->get_states( 'IR' ) ?: []
	);
}

/**
 * Parse configured delivery time slots from settings.
 *
 * @return string[]
 */
function tno_get_delivery_time_slots(): array {
	$raw   = (string) tno_get_checkout_option( 'delivery_time_slots', '' );
	$lines = preg_split( '/\r\n|\r|\n/', $raw ) ?: [];
	return array_values( array_filter( array_map( 'trim', $lines ) ) );
}

/**
 * Retrieve saved addresses for logged-in user (supports multiple saved entries + billing fallback).
 *
 * @return array<int, array{id: string, state: string, city: string, postcode: string, address_1: string, display: string}>
 */
function tno_get_user_saved_addresses( int $user_id ): array {
	if ( $user_id <= 0 ) {
		return [];
	}

	$saved = get_user_meta( $user_id, '_tno_saved_addresses', true );
	$list  = is_array( $saved ) ? $saved : [];

	if ( empty( $list ) ) {
		$addr1 = (string) get_user_meta( $user_id, 'billing_address_1', true );
		$city  = (string) get_user_meta( $user_id, 'billing_city', true );
		$state = (string) get_user_meta( $user_id, 'billing_state', true );
		$post  = (string) get_user_meta( $user_id, 'billing_postcode', true );

		if ( $addr1 !== '' ) {
			$states     = tno_iran_states();
			$state_name = $states[ $state ] ?? $state;
			$parts      = array_filter( [ $state_name, $city, $addr1 ] );
			$list[]     = [
				'id'        => 'billing_default',
				'state'     => $state,
				'city'      => $city,
				'postcode'  => $post,
				'address_1' => $addr1,
				'display'   => implode( '، ', $parts ),
			];
		}
	}

	return $list;
}

/**
 * Amounts printed in the cart, the checkout and the pay page.
 *
 * Prices follow the shop's "display prices in the cart" tax setting.
 *
 * @return array{regular_total: float, discount_total: float, discount_percent: int, item_count: int, fees: array<int, array{name: string, amount: float}>, tax: float, shipping: float, total: float, payable_goods: float}
 */
function tno_calculate_cart_totals_breakdown(): array {
	$data = [
		'regular_total'    => 0.0,
		'discount_total'   => 0.0,
		'discount_percent' => 0,
		'item_count'       => 0,
		'fees'             => [],
		'tax'              => 0.0,
		'shipping'         => 0.0,
		'total'            => 0.0,
		'payable_goods'    => 0.0,
	];

	$cart = WC()->cart;
	if ( ! $cart ) {
		return $data;
	}

	$with_tax = $cart->display_prices_including_tax();
	$sold_at  = 0.0;

	foreach ( $cart->get_cart() as $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		$prices = tno_purchase_item_prices( $item );

		$data['item_count']    += (int) $item['quantity'];
		$data['regular_total'] += $prices['regular'];
		$sold_at               += $prices['price'];
	}

	foreach ( $cart->get_fees() as $fee ) {
		$data['fees'][] = [
			'name'   => (string) $fee->name,
			'amount' => (float) $fee->total + ( $with_tax ? (float) $fee->tax : 0.0 ),
		];
	}

	$coupons                = (float) $cart->get_discount_total() + ( $with_tax ? (float) $cart->get_discount_tax() : 0.0 );
	$data['discount_total'] = max( 0.0, $data['regular_total'] - $sold_at ) + $coupons;
	$data['tax']            = $with_tax ? 0.0 : (float) $cart->get_total_tax();
	$data['shipping']       = (float) $cart->get_shipping_total() + ( $with_tax ? (float) $cart->get_shipping_tax() : 0.0 );
	$data['total']          = (float) $cart->get_total( 'edit' );
	$data['payable_goods']  = max( 0.0, $data['total'] - (float) $cart->get_shipping_total() - (float) $cart->get_shipping_tax() );

	if ( $data['regular_total'] > 0 ) {
		$data['discount_percent'] = min( 100, max( 0, (int) round( $data['discount_total'] / $data['regular_total'] * 100 ) ) );
	}

	return $data;
}

/**
 * Price of one cart line before and after its sale discount.
 *
 * @param array<string, mixed> $item Cart item.
 * @return array{price: float, regular: float, off: int}
 */
function tno_purchase_item_prices( array $item ): array {
	$product  = $item['data'];
	$qty      = (float) $item['quantity'];
	$with_tax = WC()->cart->display_prices_including_tax();
	$price    = (float) $item['line_subtotal'] + ( $with_tax ? (float) $item['line_subtotal_tax'] : 0.0 );
	$regular  = $price;

	if ( (float) $product->get_regular_price() > (float) $product->get_price() ) {
		$args    = [ 'price' => $product->get_regular_price(), 'qty' => $qty ];
		$regular = (float) ( $with_tax ? wc_get_price_including_tax( $product, $args ) : wc_get_price_excluding_tax( $product, $args ) );
	}

	return [
		'price'   => $price,
		'regular' => max( $regular, $price ),
		'off'     => $regular > $price ? max( 1, (int) round( ( 1 - $price / $regular ) * 100 ) ) : 0,
	];
}

/**
 * Whether the choice of a day and an hour of delivery belongs to this order.
 */
function tno_checkout_has_schedule(): bool {
	return (bool) tno_get_checkout_option( 'enable_delivery_schedule', 1 ) && WC()->cart && WC()->cart->needs_shipping();
}

/**
 * Render the order summary column of the checkout (also refreshed by WooCommerce over AJAX).
 */
function tno_render_checkout_summary_html(): string {
	$cart = WC()->cart;
	if ( ! $cart ) {
		return '';
	}

	$sum            = tno_calculate_cart_totals_breakdown();
	$needs_shipping = $cart->needs_shipping();
	$shipping_label = '';
	if ( $needs_shipping && WC()->session ) {
		$chosen = (array) WC()->session->get( 'chosen_shipping_methods', [] );
		foreach ( WC()->shipping()->get_packages() as $i => $package ) {
			if ( isset( $chosen[ $i ], $package['rates'][ $chosen[ $i ] ] ) ) {
				$shipping_label = (string) $package['rates'][ $chosen[ $i ] ]->get_label();
				break;
			}
		}
	}

	$notice = tno_get_checkout_option( 'invoice_notice_enabled', 1 ) ? (string) tno_get_checkout_option( 'invoice_notice_text', '' ) : '';

	ob_start();
	?>
	<div class="tno-buy-sum" id="tno-chk-summary">
		<div class="tno-buy-lines">
			<?php foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) :
				$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
				if ( ! $product instanceof WC_Product ) {
					continue;
				}
				$qty = (int) $cart_item['quantity'];
				?>
				<div class="tno-buy-line">
					<span class="tno-buy-line__name"><?php echo esc_html( wp_strip_all_tags( $product->get_name() ) ); ?><?php if ( $qty > 1 ) : ?> <em>×<?php echo esc_html( tno_fa_digits( (string) $qty ) ); ?></em><?php endif; ?></span>
					<?php echo tno_purchase_money( tno_purchase_item_prices( $cart_item )['price'], 'tno-buy-line__price' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="tno-buy-rows tno-buy-rows--checkout">
			<div class="tno-buy-row">
				<span>قیمت کالاها (<?php echo esc_html( tno_fa_digits( (string) $sum['item_count'] ) ); ?>)</span>
				<?php echo tno_purchase_money( $sum['regular_total'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<?php if ( $needs_shipping ) : ?>
				<div class="tno-buy-row">
					<span>
						<span class="tno-buy-on-address">نحوه ارسال</span><span class="tno-buy-on-payment">هزینه ارسال</span>
						<?php if ( $shipping_label !== '' ) : ?>
							<small class="tno-buy-row__note"><?php echo esc_html( $shipping_label ); ?></small>
						<?php endif; ?>
					</span>
					<?php if ( $shipping_label === '' ) : ?>
						<b class="tno-buy-money"><small>پس از انتخاب آدرس</small></b>
					<?php elseif ( $sum['shipping'] > 0 ) : ?>
						<?php echo tno_purchase_money( $sum['shipping'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<b class="tno-buy-money">رایگان</b>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php tno_purchase_extra_rows( $sum ); ?>
		</div>

		<div class="tno-buy-total">
			<span>مبلغ قابل پرداخت</span>
			<?php echo tno_purchase_money( $sum['total'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<?php if ( $notice !== '' ) : ?>
			<p class="tno-buy-notice tno-buy-on-payment"><?php echo tno_purchase_icon( 'info', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $notice ); ?></span></p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Print the fee, tax and discount rows shared by the cart and the checkout.
 *
 * @param array<string, mixed> $sum Result of tno_calculate_cart_totals_breakdown().
 */
function tno_purchase_extra_rows( array $sum ): void {
	foreach ( $sum['fees'] as $fee ) {
		echo '<div class="tno-buy-row"><span>' . esc_html( $fee['name'] ) . '</span>' . tno_purchase_money( $fee['amount'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	if ( $sum['tax'] > 0 ) {
		echo '<div class="tno-buy-row"><span>مالیات</span>' . tno_purchase_money( $sum['tax'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	if ( $sum['discount_total'] > 0 ) {
		echo '<div class="tno-buy-row tno-buy-row--off"><span>مجموع تخفیف کالاها (' . esc_html( tno_fa_digits( (string) $sum['discount_percent'] ) ) . '٪)</span>' . tno_purchase_money( $sum['discount_total'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Render the shipping method options (also refreshed by WooCommerce over AJAX).
 */
function tno_render_shipping_methods_html(): string {
	$packages = WC()->shipping()->get_packages();
	if ( ! $packages ) {
		WC()->cart->calculate_shipping();
		$packages = WC()->shipping()->get_packages();
	}
	$chosen_methods = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', [] ) : [];
	$printed        = 0;

	ob_start();
	?>
	<div id="tno-chk-shipping-methods">
		<?php foreach ( $packages as $i => $package ) :
			$rates = $package['rates'] ?? [];
			if ( ! $rates ) {
				continue;
			}
			$printed++;
			$chosen = isset( $chosen_methods[ $i ], $rates[ $chosen_methods[ $i ] ] ) ? $chosen_methods[ $i ] : array_key_first( $rates );
			?>
			<div class="tno-buy-options tno-buy-options--3" role="radiogroup" aria-label="روش ارسال">
				<?php foreach ( $rates as $rate ) : ?>
					<label class="tno-buy-option">
						<input type="radio" name="shipping_method[<?php echo esc_attr( (string) $i ); ?>]" data-index="<?php echo esc_attr( (string) $i ); ?>" value="<?php echo esc_attr( $rate->get_id() ); ?>" class="shipping_method" <?php checked( $chosen, $rate->get_id() ); ?>>
						<span><?php echo esc_html( $rate->get_label() ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
		<?php if ( ! $printed ) : ?>
			<p class="tno-buy-muted"><?php echo WC()->customer && WC()->customer->has_calculated_shipping() ? 'برای این آدرس روش ارسالی تعریف نشده است.' : 'پس از انتخاب استان و شهر، روش‌های ارسال نمایش داده می‌شود.'; ?></p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Render the payment gateways (also refreshed by WooCommerce over AJAX, for the instalment amount).
 */
function tno_render_payment_gateways_html( ?WC_Order $order = null ): string {
	$total        = $order ? (float) $order->get_total() : (float) WC()->cart->get_total( 'edit' );
	$needs_paying = $order ? $order->needs_payment() : WC()->cart->needs_payment();
	$gateways     = $needs_paying ? WC()->payment_gateways()->get_available_payment_gateways() : [];
	$installment  = strtolower( trim( (string) tno_get_checkout_option( 'installment_gateway_id', 'snapppay' ) ) );
	$parts        = max( 2, (int) tno_get_checkout_option( 'installment_count', 4 ) );

	$chosen = WC()->session ? (string) WC()->session->get( 'chosen_payment_method', '' ) : '';
	if ( ! isset( $gateways[ $chosen ] ) ) {
		$chosen = (string) array_key_first( $gateways );
	}

	ob_start();
	?>
	<div class="tno-buy-gateways" id="tno-chk-payment-methods">
		<?php foreach ( $gateways as $gateway ) :
			$is_split = $installment !== '' && stripos( $gateway->id . ' ' . $gateway->get_title(), $installment ) !== false;
			$icon     = trim( (string) $gateway->get_icon() );
			$text     = trim( wp_strip_all_tags( (string) $gateway->get_description() ) );
			?>
			<div class="tno-buy-gateway-wrap">
				<label class="tno-buy-gateway wc_payment_method payment_method_<?php echo esc_attr( $gateway->id ); ?>">
					<input type="radio" class="input-radio" id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" <?php checked( $chosen, $gateway->id ); ?> data-order_button_text="<?php echo esc_attr( (string) $gateway->order_button_text ); ?>">
					<span class="tno-buy-gateway__icon<?php echo $is_split ? ' is-split' : ''; ?>">
						<?php echo $icon !== '' ? wp_kses_post( $icon ) : tno_purchase_icon( $is_split ? 'card' : 'bank', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<span class="tno-buy-gateway__text">
						<strong><?php echo esc_html( wp_strip_all_tags( $gateway->get_title() ) ); ?></strong>
						<?php if ( $is_split && $total > 0 ) : ?>
							<span>پرداخت در <?php echo esc_html( tno_fa_digits( (string) $parts ) ); ?> قسط <?php echo tno_purchase_money( $total / $parts, 'tno-buy-pill' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<?php elseif ( $text !== '' && ! $gateway->has_fields() ) : ?>
							<span><?php echo esc_html( $text ); ?></span>
						<?php endif; ?>
					</span>
				</label>
				<?php if ( $gateway->has_fields() ) : ?>
					<div class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?>"<?php echo $chosen === $gateway->id ? '' : ' style="display:none"'; ?>><?php $gateway->payment_fields(); ?></div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<?php if ( ! $gateways ) : ?>
			<p class="tno-buy-muted"><?php echo $needs_paying ? 'در حال حاضر درگاه پرداختی فعال نیست. لطفاً با پشتیبانی فروشگاه تماس بگیرید.' : 'این سفارش به پرداخت نیاز ندارد.'; ?></p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Hook custom checkout blocks into WooCommerce native `update_order_review` fragments.
 */
add_filter( 'woocommerce_update_order_review_fragments', function ( array $fragments ): array {
	$fragments['#tno-chk-summary']          = tno_render_checkout_summary_html();
	$fragments['#tno-chk-shipping-methods'] = tno_render_shipping_methods_html();
	$fragments['#tno-chk-payment-methods']  = tno_render_payment_gateways_html();
	return $fragments;
} );

/**
 * AJAX: Apply or remove coupon cleanly from Step 3.
 */
function tno_ajax_checkout_coupon(): void {
	check_ajax_referer( 'tno_checkout_nonce', 'nonce' );

	$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'apply';
	$code = isset( $_POST['coupon_code'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) ) : '';

	if ( $code === '' ) {
		wp_send_json_error( [ 'message' => 'لطفاً کد تخفیف را وارد کنید.' ], 400 );
	}

	wc_clear_notices();

	if ( $mode === 'remove' ) {
		WC()->cart->remove_coupon( $code );
		WC()->cart->calculate_totals();
		wp_send_json_success( [
			'message' => 'کد تخفیف حذف شد.',
			'coupons' => WC()->cart->get_applied_coupons(),
		] );
	}

	$applied = WC()->cart->apply_coupon( $code );
	WC()->cart->calculate_totals();

	if ( ! $applied ) {
		$errors  = wc_get_notices( 'error' );
		$message = ! empty( $errors[0]['notice'] ) ? html_entity_decode( wp_strip_all_tags( (string) $errors[0]['notice'] ), ENT_QUOTES, 'UTF-8' ) : 'کد تخفیف نامعتبر است.';
		wc_clear_notices();
		wp_send_json_error( [ 'message' => $message ], 400 );
	}

	wc_clear_notices();
	wp_send_json_success( [
		'message' => 'کد تخفیف با موفقیت اعمال شد.',
		'coupons' => WC()->cart->get_applied_coupons(),
	] );
}
add_action( 'wp_ajax_tno_checkout_coupon', 'tno_ajax_checkout_coupon' );
add_action( 'wp_ajax_nopriv_tno_checkout_coupon', 'tno_ajax_checkout_coupon' );

/**
 * Persist delivery schedule meta (HPOS-compatible) and save newly added address to user profile.
 */
add_action( 'woocommerce_checkout_create_order', function ( WC_Order $order ): void {
	$has_schedule = tno_checkout_has_schedule();
	if ( $has_schedule && isset( $_POST['tno_delivery_date'] ) ) {
		$raw_date = sanitize_text_field( wp_unslash( $_POST['tno_delivery_date'] ) );
		if ( $raw_date !== '' ) {
			$parts = explode( '|', $raw_date );
			$order->update_meta_data( '_tno_delivery_date', $parts[1] ?? $parts[0] );
		}
	}

	if ( $has_schedule && isset( $_POST['tno_delivery_slot'] ) ) {
		$slot = sanitize_text_field( wp_unslash( $_POST['tno_delivery_slot'] ) );
		if ( $slot !== '' ) {
			$order->update_meta_data( '_tno_delivery_slot', $slot );
		}
	}

	// Store new address into user saved address book when logged in
	$user_id = $order->get_user_id();
	if ( $user_id > 0 && $order->get_billing_address_1() !== '' ) {
		$saved = get_user_meta( $user_id, '_tno_saved_addresses', true );
		$saved = is_array( $saved ) ? $saved : [];

		$state      = $order->get_billing_state();
		$city       = $order->get_billing_city();
		$postcode   = $order->get_billing_postcode();
		$addr1      = $order->get_billing_address_1();
		$states     = tno_iran_states();
		$state_name = $states[ $state ] ?? $state;
		$display    = implode( '، ', array_filter( [ $state_name, $city, $addr1 ] ) );
		$hash       = md5( $state . '|' . $city . '|' . $postcode . '|' . $addr1 );

		$exists = false;
		foreach ( $saved as $item ) {
			if ( ( $item['id'] ?? '' ) === $hash ) {
				$exists = true;
				break;
			}
		}

		if ( ! $exists ) {
			$saved[] = [
				'id'        => $hash,
				'state'     => $state,
				'city'      => $city,
				'postcode'  => $postcode,
				'address_1' => $addr1,
				'display'   => $display,
			];
			update_user_meta( $user_id, '_tno_saved_addresses', array_slice( $saved, -5 ) );
		}
	}
}, 10, 1 );

/**
 * Display delivery schedule inside WooCommerce Admin Order screen (HPOS & legacy compatible).
 */
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( WC_Order $order ): void {
	$date = (string) $order->get_meta( '_tno_delivery_date' );
	$slot = (string) $order->get_meta( '_tno_delivery_slot' );

	if ( $date !== '' || $slot !== '' ) {
		echo '<div class="tno-admin-delivery-meta"><p><strong>زمان ارسال انتخابی مشتری:</strong><br>';
		echo esc_html( trim( $date . ' — ' . $slot, ' —' ) );
		echo '</p></div>';
	}
} );

/**
 * Resolve next-purchase coupon ticket data (WC Coupon binding or manual Theme Settings).
 *
 * @return array{enabled: bool, is_real: bool, percent: string, label: string, code: string}
 */
function tno_get_thankyou_coupon_ticket(): array {
	$enabled = (bool) tno_get_checkout_option( 'coupon_ticket_enabled', 1 );
	$wc_id   = (int) tno_get_checkout_option( 'coupon_ticket_wc_id', 0 );

	$percent = (string) tno_get_checkout_option( 'coupon_ticket_percent', '۴۰%' );
	$label   = (string) tno_get_checkout_option( 'coupon_ticket_label', 'کوپن تخفیف خرید بعدی شما' );
	$code    = (string) tno_get_checkout_option( 'coupon_ticket_code', '@Discount' );

	if ( $wc_id > 0 && class_exists( 'WC_Coupon' ) ) {
		$coupon = new WC_Coupon( $wc_id );
		if ( $coupon->get_id() > 0 ) {
			$code = $coupon->get_code();
			$amt  = (float) $coupon->get_amount();
			if ( $coupon->is_type( 'percent' ) ) {
				$percent = tno_fa_digits( (string) round( $amt ) ) . '%';
			} else {
				$percent = tno_format_toman( $amt ) . ' تومان';
			}
		}
	}

	$is_real = function_exists( 'wc_get_coupon_id_by_code' ) && wc_get_coupon_id_by_code( $code ) > 0;

	return [
		// A customer must not get a code the shop would refuse; managers still see the ticket, to review its look.
		'enabled' => $enabled && $code !== '' && ( $is_real || current_user_can( 'manage_woocommerce' ) ),
		'is_real' => $is_real,
		'percent' => $percent,
		'label'   => $label,
		'code'    => $code,
	];
}
