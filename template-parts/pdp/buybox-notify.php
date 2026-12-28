<?php
/**
 * Purchase box of a sold-out product: "tell me when it is back".
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product_id = $args['product_id'];
$user_id    = get_current_user_id();
$is_done    = tno_stock_alert_exists( $product_id, $user_id );
$contacts   = tno_stock_alert_contacts( $user_id );
$labels     = array(
	'email' => $user_id ? 'ارسال ایمیل به' : 'ارسال ایمیل به ایمیل شما',
	'sms'   => $user_id ? 'ارسال پیامک به شماره' : 'ارسال پیامک به تلفن همراه شما',
);
$channels   = $user_id ? array_intersect_key( $labels, $contacts ) : $labels;
?>
<form class="tno-pdp-buybox is-out js-stock-alert<?php echo $is_done ? ' is-done' : ''; ?><?php echo $user_id ? '' : ' is-guest'; ?>" method="post">
	<div class="tno-pdp-buybox__card">
		<div class="tno-pdp-notify__head">
			<p>این کالا فعلا موجود نیست اما می‌توانیم به محض موجود شدن، به شما خبر دهیم.</p>
			<svg width="54" height="54" viewBox="22.5 22.5 54 54" fill="none" stroke="#e6eaf0" stroke-width="3.5" aria-hidden="true"><path stroke="#e80645" stroke-width="4.5" stroke-linecap="round" d="M40.9 63.64a8.6 8.6 0 0 1 17.2 0"/><path stroke-linecap="round" d="m41.66 24.92-8.9 8.92M57.34 24.92l8.9 8.92"/><path d="M24.92 39.3c0-4.55 2.43-4.92 5.45-4.92h38.26c3.02 0 5.45.37 5.45 4.92 0 5.28-2.43 4.91-5.45 4.91H30.37c-3.02 0-5.45.37-5.45-4.91Z"/><path stroke-linecap="round" d="m28.6 44.58 3.47 21.24c.79 4.77 2.68 8.26 9.71 8.26H56.6c7.65 0 8.78-3.34 9.67-7.96l4.13-21.54"/></svg>
		</div>
		<fieldset<?php echo $user_id ? '' : ' inert aria-hidden="true"'; ?>>
			<legend>اگر کالا موجود شد چطور به شما اطلاع دهیم؟</legend>
			<div class="tno-pdp-notify__ways">
				<?php foreach ( $channels as $channel => $label ) : ?>
				<label><input type="radio" name="channel" value="<?php echo esc_attr( $channel ); ?>"<?php checked( $user_id && array_key_first( $channels ) === $channel ); ?>><span><?php echo esc_html( $label ); ?><?php if ( $user_id ) : ?> <bdi><?php echo esc_html( 'sms' === $channel ? tno_fa_num( $contacts['sms'] ) : $contacts['email'] ); ?></bdi><?php endif; ?></span></label>
				<?php endforeach; ?>
				<?php if ( $user_id && ! isset( $contacts['sms'] ) && ! tno_stock_sms_ready() && current_user_can( 'manage_options' ) ) : ?>
				<small>فقط برای مدیر: برای نمایش گزینه پیامک، الگوی آن را در <a href="<?php echo esc_url( admin_url( 'admin.php?page=tno-settings&tab=product' ) ); ?>">تنظیمات قالب</a> وارد کنید.</small>
				<?php endif; ?>
			</div>
		</fieldset>
	</div>
	<div class="tno-pdp-buybox__buy">
		<p class="tno-pdp-notify__done" role="status"<?php echo $is_done ? '' : ' hidden'; ?>>درخواست اطلاع رسانی شما با موفقیت ثبت شد. به محض موجود شدن محصول به شما اطلاع خواهیم داد</p>
		<?php if ( ! $user_id ) : ?>
		<a class="tno-btn-add-to-cart" rel="nofollow" href="<?php echo esc_url( tno_auth_url( get_permalink( $product_id ) ) ); ?>">ابتدا وارد حساب کاربری شوید</a>
		<?php elseif ( ! $channels ) : ?>
		<a class="tno-btn-add-to-cart" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>">ایمیل خود را در حساب کاربری ثبت کنید</a>
		<?php else : ?>
		<button type="submit" class="tno-btn-add-to-cart"<?php echo $is_done ? ' hidden' : ''; ?>>ثبت</button>
		<p class="tno-cart-error" role="alert" hidden></p>
		<?php endif; ?>
	</div>
</form>
