<?php
/**
 * Purchase box of a product without a price: the last recorded price and a phone number.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$history = $args['history'];
$phone   = tno_pdp_call_phone();
$last    = $history ? end( $history ) : null;
?>
<div class="tno-pdp-buybox is-call">
	<?php if ( $last ) :
		$date = tno_gregorian_to_jalali( (int) $last['time'] );
		?>
	<div class="tno-pdp-buybox__card">
		<div class="tno-pdp-call__head">
			<strong>آخرین قیمت ثبت شده<br><?php echo esc_html( tno_fa_num( sprintf( '%d/%02d/%02d', $date['year'], $date['month'], $date['day'] ) ) ); ?></strong>
			<div class="tno-pdp-price"><ins><?php if ( tno_is_free( $last['price'] ) ) : ?><b><?php echo esc_html( tno_free_label() ); ?></b><?php else : ?><b><?php echo esc_html( tno_pdp_price( $last['price'] ) ); ?></b> <small><?php echo esc_html( tno_pdp_currency() ); ?></small><?php endif; ?></ins></div>
		</div>
		<?php echo tno_pdp_price_chart( $history ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<?php endif; ?>
	<div class="tno-pdp-buybox__buy">
		<p>برای استعلام قیمت و موجودی تماس بگیرید</p>
		<?php if ( '' !== $phone ) : ?>
		<p>تماس با کارشناسان <bdi dir="ltr"><?php echo esc_html( tno_fa_num( $phone ) ); ?></bdi></p>
		<a class="tno-btn-add-to-cart" href="<?php echo esc_url( tno_pdp_tel( $phone ), array( 'tel' ) ); ?>">تماس بگیرید</a>
		<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
		<p><small>فقط برای مدیر: شماره تماس را در <a href="<?php echo esc_url( admin_url( 'admin.php?page=tno-settings&tab=product' ) ); ?>">تنظیمات قالب</a> وارد کنید.</small></p>
		<?php endif; ?>
	</div>
</div>
