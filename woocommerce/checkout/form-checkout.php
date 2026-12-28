<?php
/**
 * Checkout: the address step and the payment step, in one form.
 *
 * @version 9.4.0
 *
 * @var WC_Checkout $checkout
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The design has its own login page and its own coupon box.
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

if ( ! is_user_logged_in() && $checkout->is_registration_required() ) :
	?>
	<main class="tno-buy" dir="rtl">
		<?php tno_purchase_steps( 'address' ); ?>
		<div class="tno-buy-container">
			<div class="tno-buy-empty">
				<span><?php echo tno_purchase_icon( 'bag', 48 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<h1>برای ادامه خرید وارد شوید</h1>
				<p>کالاهای سبد خرید شما بعد از ورود هم باقی می‌مانند.</p>
				<a class="tno-buy-btn" href="<?php echo esc_url( tno_auth_url( wc_get_checkout_url() ) ); ?>">ورود / ثبت نام</a>
			</div>
		</div>
	</main>
	<?php
	return;
endif;

$fields   = $checkout->get_checkout_fields( 'billing' );
$states   = tno_iran_states();
$saved    = tno_get_user_saved_addresses( get_current_user_id() );
$value    = static fn( string $key ): string => (string) $checkout->get_value( $key );
$required = static fn( string $key ): string => ! empty( $fields[ $key ]['required'] ) ? ' required' : '';
$known    = [ 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email', 'billing_country', 'billing_state', 'billing_city', 'billing_postcode', 'billing_address_1', 'billing_address_2', 'billing_company' ];
$extra    = array_diff_key( $fields, array_flip( $known ) );
$has_date = tno_checkout_has_schedule();
$days     = $has_date ? tno_get_delivery_days() : [];
$slots    = $has_date ? tno_get_delivery_time_slots() : [];

// Mark the saved address that the fields already hold; else the last one, which then fills them.
$picked = '';
foreach ( $saved as $address ) {
	if ( $address['address_1'] === $value( 'billing_address_1' ) && $address['city'] === $value( 'billing_city' ) ) {
		$picked = $address['id'];
	}
}
if ( $picked === '' && $saved && $value( 'billing_address_1' ) === '' ) {
	$picked = end( $saved )['id'];
}

// Cities of the province already chosen, with the customer's own town when the list lacks it.
$cities = $value( 'billing_state' ) !== '' ? ( tno_iran_cities()[ $value( 'billing_state' ) ] ?? [] ) : [];
if ( $value( 'billing_city' ) !== '' && ! in_array( $value( 'billing_city' ), $cities, true ) ) {
	$cities[] = $value( 'billing_city' );
}

$heading = static function ( string $text ): void {
	echo '<h2 class="tno-buy-subtitle"><i></i>' . esc_html( $text ) . '</h2>';
};
?>
<main class="tno-buy tno-chk" id="tno-checkout-app" data-step="address" dir="rtl">
	<?php tno_purchase_steps( 'address' ); ?>

	<div class="tno-buy-container">
		<div class="tno-buy-notices"><?php do_action( 'woocommerce_before_checkout_form', $checkout ); ?></div>

		<form name="checkout" method="post" class="checkout woocommerce-checkout tno-buy-layout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" novalidate>
			<input type="hidden" name="billing_country" id="billing_country" value="IR">
			<input type="hidden" name="billing_email" id="billing_email" value="<?php echo esc_attr( $value( 'billing_email' ) ); ?>">

			<div class="tno-buy-main">
				<div data-pane="address">
					<h1 class="tno-buy-title tno-buy-title--desktop"><i></i>اطلاعات گیرنده</h1>
					<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

					<section class="tno-buy-block">
						<?php $heading( 'اطلاعات تحویل گیرنده' ); ?>
						<div class="tno-buy-fields tno-buy-fields--3">
							<?php
							foreach ( [
								'billing_first_name' => [ 'نام', 'مثال : رضا', 'text', 'given-name' ],
								'billing_last_name'  => [ 'نام خانوادگی', 'مثال : جنیدی', 'text', 'family-name' ],
								'billing_phone'      => [ 'شماره تماس گیرنده', 'مثال : ۰۹۱۲۳۴۵۶۷۸۹', 'tel', 'tel' ],
							] as $key => [ $label, $hint, $type, $autocomplete ] ) :
								?>
								<p class="tno-buy-field" id="<?php echo esc_attr( $key ); ?>_field">
									<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
									<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value( $key ) ); ?>" placeholder="<?php echo esc_attr( $hint ); ?>" autocomplete="<?php echo esc_attr( $autocomplete ); ?>"<?php echo $required( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
								</p>
							<?php endforeach; ?>
							<?php
							foreach ( $extra as $key => $field ) {
								woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
							}
							?>
						</div>
					</section>

					<?php if ( $saved ) : ?>
						<section class="tno-buy-block tno-buy-block--saved">
							<?php $heading( 'ارسال به آدرس انتخاب شده' ); ?>
							<div class="tno-buy-options" role="radiogroup" aria-label="آدرس‌های ذخیره شده">
								<?php foreach ( $saved as $address ) : ?>
									<label class="tno-buy-option tno-buy-option--wide">
										<input type="radio" name="tno_saved_address" value="<?php echo esc_attr( $address['id'] ); ?>" data-state="<?php echo esc_attr( $address['state'] ); ?>" data-city="<?php echo esc_attr( $address['city'] ); ?>" data-postcode="<?php echo esc_attr( $address['postcode'] ); ?>" data-address="<?php echo esc_attr( $address['address_1'] ); ?>" <?php checked( $picked, $address['id'] ); ?>>
										<span title="<?php echo esc_attr( $address['display'] ); ?>"><?php echo esc_html( $address['display'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endif; ?>

					<section class="tno-buy-block">
						<?php $heading( 'افزودن آدرس جدید' ); ?>
						<div class="tno-buy-fields tno-buy-fields--2">
							<p class="tno-buy-field address-field update_totals_on_change" id="billing_state_field">
								<label for="billing_state">استان</label>
								<span class="tno-buy-select">
									<select id="billing_state" name="billing_state" data-placeholder="انتخاب کنید" autocomplete="address-level1"<?php echo $required( 'billing_state' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
										<option value="">انتخاب کنید</option>
										<?php foreach ( $states as $code => $name ) : ?>
											<option value="<?php echo esc_attr( (string) $code ); ?>" <?php selected( $value( 'billing_state' ), (string) $code ); ?>><?php echo esc_html( (string) $name ); ?></option>
										<?php endforeach; ?>
									</select>
									<?php echo tno_purchase_icon( 'caret', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</p>
							<p class="tno-buy-field address-field update_totals_on_change" id="billing_city_field">
								<label for="billing_city">شهر</label>
								<span class="tno-buy-select">
									<select id="billing_city" name="billing_city" data-placeholder="انتخاب کنید" autocomplete="address-level2"<?php echo $required( 'billing_city' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
										<option value="">انتخاب کنید</option>
										<?php foreach ( $cities as $name ) : ?>
											<option value="<?php echo esc_attr( $name ); ?>" <?php selected( $value( 'billing_city' ), $name ); ?>><?php echo esc_html( $name ); ?></option>
										<?php endforeach; ?>
									</select>
									<?php echo tno_purchase_icon( 'caret', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</p>
							<p class="tno-buy-field address-field update_totals_on_change" id="billing_postcode_field">
								<label for="billing_postcode">کدپستی</label>
								<input type="text" id="billing_postcode" name="billing_postcode" class="input-text" value="<?php echo esc_attr( $value( 'billing_postcode' ) ); ?>" placeholder="مثال : ۳۲۱۲۵۶۳۷۴۹" inputmode="numeric" autocomplete="postal-code"<?php echo $required( 'billing_postcode' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							</p>
							<p class="tno-buy-field address-field" id="billing_address_1_field">
								<label for="billing_address_1">نشانی پستی</label>
								<textarea id="billing_address_1" name="billing_address_1" rows="1" placeholder="مثال : تهران، خیابان ولیعصر، منطقه ۱۲، بلوار کاوه، کوچه ابوذر، پلاک ۱۵" autocomplete="street-address"<?php echo $required( 'billing_address_1' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_textarea( $value( 'billing_address_1' ) ); ?></textarea>
							</p>
						</div>
						<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
					</section>

					<?php if ( WC()->cart->needs_shipping() ) : ?>
						<section class="tno-buy-block tno-buy-block--shipping">
							<?php $heading( 'انتخاب روش ارسال' ); ?>
							<?php echo tno_render_shipping_methods_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</section>
					<?php endif; ?>

					<?php if ( $days ) : ?>
						<section class="tno-buy-block tno-buy-block--date">
							<?php $heading( 'انتخاب زمان ارسال' ); ?>
							<div class="tno-buy-options tno-buy-options--days" role="radiogroup" aria-label="روز ارسال">
								<?php foreach ( $days as $i => $day ) : ?>
									<label class="tno-buy-option">
										<input type="radio" name="tno_delivery_date" value="<?php echo esc_attr( $day['value'] ); ?>" <?php checked( $i, 0 ); ?>>
										<span><?php echo esc_html( $day['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</section>
						<?php if ( $slots ) : ?>
							<section class="tno-buy-block tno-buy-block--slots">
								<div class="tno-buy-phone"><?php $heading( 'انتخاب ساعت ارسال' ); ?></div>
								<div class="tno-buy-options tno-buy-options--slots" role="radiogroup" aria-label="ساعت ارسال">
									<?php foreach ( $slots as $i => $slot ) : ?>
										<label class="tno-buy-option">
											<input type="radio" name="tno_delivery_slot" value="<?php echo esc_attr( $slot ); ?>" <?php checked( $i, 0 ); ?>>
											<span><?php echo esc_html( $slot ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endif; ?>
					<?php endif; ?>

					<section class="tno-buy-block tno-buy-block--notes">
						<?php $heading( 'توضیحات تکمیلی' ); ?>
						<?php do_action( 'woocommerce_before_order_notes', $checkout ); ?>
						<p class="tno-buy-field">
							<textarea id="order_comments" name="order_comments" aria-label="توضیحات تکمیلی" placeholder="در صورت تمایل، توضیحات یا درخواست‌های ویژه مربوط به سفارش خود را وارد کنید (اختیاری)"><?php echo esc_textarea( $value( 'order_comments' ) ); ?></textarea>
						</p>
						<?php do_action( 'woocommerce_after_order_notes', $checkout ); ?>
					</section>

					<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
				</div>

				<div data-pane="payment" hidden>
					<h2 class="tno-buy-title" tabindex="-1"><i></i>انتخاب روش پرداخت</h2>
					<?php echo tno_render_payment_gateways_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<?php if ( wc_coupons_enabled() ) : ?>
						<section class="tno-chk-coupon">
							<div>
								<h3><?php echo esc_html( (string) tno_get_checkout_option( 'coupon_title', 'کد تخفیف' ) ); ?></h3>
								<p><?php echo esc_html( (string) tno_get_checkout_option( 'coupon_desc', '' ) ); ?></p>
							</div>
							<div class="tno-chk-coupon__form">
								<div>
									<input type="text" id="tno-chk-coupon-input" aria-label="کد تخفیف" placeholder="<?php echo esc_attr( (string) tno_get_checkout_option( 'coupon_placeholder', 'Discount 20%' ) ); ?>" autocomplete="off" dir="auto">
									<button type="button" id="tno-chk-coupon-apply">ثبت کد تخفیف</button>
								</div>
								<p id="tno-chk-coupon-feedback" aria-live="polite"></p>
								<div id="tno-chk-applied-coupons">
									<?php foreach ( WC()->cart->get_applied_coupons() as $code ) : ?>
										<span><?php echo esc_html( $code ); ?><button type="button" data-remove-coupon="<?php echo esc_attr( $code ); ?>" aria-label="حذف کد تخفیف">×</button></span>
									<?php endforeach; ?>
								</div>
							</div>
						</section>
					<?php endif; ?>
				</div>
			</div>

			<aside class="tno-buy-side">
				<h2 class="tno-buy-side__title">مجموع قابل پرداخت</h2>
				<?php echo tno_render_checkout_summary_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				<?php if ( wc_terms_and_conditions_checkbox_enabled() ) : ?>
					<div class="tno-buy-terms tno-buy-on-payment">
						<label>
							<input type="checkbox" name="terms" id="terms">
							<span><?php wc_terms_and_conditions_checkbox_text(); ?></span>
						</label>
						<input type="hidden" name="terms-field" value="1">
					</div>
				<?php endif; ?>

				<button type="button" class="tno-buy-btn tno-buy-on-address" id="tno-chk-go-payment">پرداخت و خرید محصول</button>
				<div class="tno-buy-on-payment">
					<?php do_action( 'woocommerce_review_order_before_submit' ); ?>
					<button type="submit" class="tno-buy-btn" name="woocommerce_checkout_place_order" id="place_order" value="پرداخت و خرید محصول" data-value="پرداخت و خرید محصول">پرداخت و خرید محصول</button>
					<?php do_action( 'woocommerce_review_order_after_submit' ); ?>
				</div>
				<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
			</aside>
		</form>

		<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
	</div>
</main>
