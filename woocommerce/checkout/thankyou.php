<?php
/**
 * Result of a purchase: paid, or failed.
 *
 * @version 8.1.0
 *
 * @var WC_Order|false $order
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$home_label = (string) tno_get_checkout_option( 'home_btn_label', 'بازگشت به صفحه اصلی' );

if ( ! $order instanceof WC_Order ) :
	?>
	<main class="tno-buy" dir="rtl">
		<div class="tno-buy-container">
			<div class="tno-buy-empty">
				<span><?php echo tno_purchase_icon( 'bag', 48 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<h1>سفارش پیدا نشد</h1>
				<p>اگر خرید خود را کامل کرده‌اید، وضعیت آن را در حساب کاربری ببینید.</p>
				<a class="tno-buy-btn" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">حساب کاربری</a>
			</div>
		</div>
	</main>
	<?php
	return;
endif;

$failed  = tno_order_payment_failed( $order );
$created = $order->get_date_created();
$date    = tno_gregorian_to_jalali( $created ? $created->getTimestamp() : time() );

$rows = [
	'شماره سفارش'   => '<bdi dir="ltr">#' . esc_html( tno_fa_digits( (string) $order->get_order_number() ) ) . '</bdi>',
	'تاریخ'         => esc_html( tno_fa_digits( (string) $date['day'] ) . ' ' . $date['month_name'] . ' ' . tno_fa_digits( (string) $date['year'] ) ),
	'تعداد سفارشات' => esc_html( tno_fa_digits( (string) $order->get_item_count() ) . ' سفارش' ),
];
if ( ! $failed ) {
	$rows['قیمت نهایی'] = tno_purchase_money( (float) $order->get_total() );
	$rows['روش پرداخت'] = '<span class="tno-done__gateway">' . tno_purchase_icon( 'bank', 24 ) . esc_html( $order->get_payment_method_title() ?: 'بدون پرداخت' ) . '</span>';
}

$ticket  = tno_get_thankyou_coupon_ticket();
$socials = [];
if ( ! $failed && tno_get_checkout_option( 'social_section_enabled', 1 ) ) {
	foreach ( [ 'bale' => 'بله', 'instagram' => 'اینستاگرام', 'telegram' => 'تلگرام' ] as $slug => $label ) {
		$url = (string) tno_get_checkout_option( "social_{$slug}_url", '#' );
		if ( tno_get_checkout_option( "social_{$slug}_enabled", 1 ) && $url !== '' ) {
			$socials[ $slug ] = [ (string) tno_get_checkout_option( "social_{$slug}_label", $label ), $url ];
		}
	}
}

$invoice_url = trim( (string) tno_get_checkout_option( 'invoice_btn_url', '' ) );
if ( $invoice_url !== '' ) {
	$invoice_url = str_replace( '{order_id}', (string) $order->get_id(), $invoice_url );
} elseif ( is_user_logged_in() && (int) $order->get_user_id() === get_current_user_id() ) {
	$invoice_url = $order->get_view_order_url();
}

// Bank details, tracking codes and the like that payment gateways and plugins print here.
remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
ob_start();
do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
do_action( 'woocommerce_thankyou', $order->get_id() );
$plugins = trim( (string) ob_get_clean() );
?>
<main class="tno-buy tno-done <?php echo $failed ? 'tno-done--failed' : 'tno-done--success'; ?>" dir="rtl">
	<div class="tno-done__body">
		<span class="tno-done__icon"><?php echo tno_purchase_icon( $failed ? 'failed' : 'success', 64 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>

		<?php if ( $failed ) : ?>
			<h1>خرید شما متاسفانه <em>ناموفق</em> بود !</h1>
			<p class="tno-done__sub"><?php echo esc_html( (string) tno_get_checkout_option( 'failed_subtitle', '' ) ); ?></p>
		<?php else : ?>
			<h1>خرید شما با <em>موفقیت</em> انجام شد</h1>
			<p class="tno-done__sub"><?php echo esc_html( (string) tno_get_checkout_option( 'success_subtitle', '' ) ); ?></p>
		<?php endif; ?>

		<?php if ( wc_notice_count() > 0 ) : ?>
			<div class="tno-buy-notices"><?php wc_print_notices(); ?></div>
		<?php endif; ?>

		<dl class="tno-done__rows">
			<?php foreach ( $rows as $label => $html ) : ?>
				<div<?php echo $label === 'قیمت نهایی' ? ' class="is-price"' : ''; ?>><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
			<?php endforeach; ?>
		</dl>

		<?php if ( ! $failed && $ticket['enabled'] ) : ?>
			<button type="button" class="tno-ticket" data-copy-coupon="<?php echo esc_attr( $ticket['code'] ); ?>" title="کپی کد تخفیف">
				<span class="tno-ticket__code" dir="ltr"><?php echo esc_html( $ticket['code'] ); ?></span>
				<span class="tno-ticket__text">
					<strong><?php echo esc_html( $ticket['percent'] ); ?></strong>
					<span><?php echo esc_html( $ticket['label'] ); ?></span>
				</span>
			</button>
			<p class="tno-ticket-status" id="tno-ticket-status" aria-live="polite"><?php echo $ticket['is_real'] ? '' : 'فقط برای مدیر: این کد در ووکامرس ساخته نشده و مشتری این بلیط را نمی‌بیند.'; ?></p>
		<?php endif; ?>

		<div class="tno-done__actions">
			<?php if ( ! $failed && tno_get_checkout_option( 'invoice_btn_enabled', 1 ) ) : ?>
				<?php if ( $invoice_url !== '' ) : ?>
					<a class="tno-buy-btn" href="<?php echo esc_url( $invoice_url ); ?>"><?php echo esc_html( (string) tno_get_checkout_option( 'invoice_btn_label', 'دریافت فاکتور' ) ); ?></a>
				<?php else : ?>
					<button type="button" class="tno-buy-btn" data-print><?php echo esc_html( (string) tno_get_checkout_option( 'invoice_btn_label', 'دریافت فاکتور' ) ); ?></button>
				<?php endif; ?>
			<?php endif; ?>
			<a class="tno-buy-btn<?php echo $failed ? '' : ' tno-buy-btn--line'; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $home_label ); ?></a>
			<?php if ( $failed && $order->needs_payment() && tno_get_checkout_option( 'retry_link_enabled', 1 ) ) : ?>
				<a class="tno-done__retry" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>">پرداخت دوباره همین سفارش</a>
			<?php endif; ?>
		</div>

		<?php if ( $socials ) : ?>
			<section class="tno-done__social">
				<h2><?php echo esc_html( (string) tno_get_checkout_option( 'social_section_title', '' ) ); ?></h2>
				<ul>
					<?php foreach ( $socials as $slug => [ $label, $url ] ) : ?>
						<li>
							<a class="is-<?php echo esc_attr( $slug ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
								<span class="tno-done__social-icon">
									<?php if ( $slug === 'bale' ) : ?>
										<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L4 5v6.1c0 5.1 3.4 9.8 8 10.9 4.6-1.1 8-5.8 8-10.9V5l-8-3zm-1.1 13.2l-3.1-3.1 1.4-1.4 1.7 1.7 4-4 1.4 1.4-5.4 5.4z"/></svg>
									<?php else : ?>
										<?php echo tno_purchase_icon( $slug, 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php endif; ?>
								</span>
								<span class="tno-done__social-name"><?php echo esc_html( $label ); ?></span>
								<?php echo tno_purchase_icon( 'next', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( $plugins !== '' ) : ?>
			<div class="tno-done__plugins"><?php echo $plugins; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
	</div>
</main>
