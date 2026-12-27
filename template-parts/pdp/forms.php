<?php
/**
 * "Better price" and "report" dialogs.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="tno-modal-backdrop" id="tno-price-modal" role="dialog" aria-modal="true" aria-labelledby="tno-price-title" hidden>
	<div class="tno-modal-dialog is-compact">
		<header class="tno-modal-head"><h3 id="tno-price-title">گزارش قیمت مناسب‌تر</h3><button type="button" class="tno-modal-close js-close-modal" aria-label="بستن">&times;</button></header>
		<form class="js-pdp-form" data-action="tno_price_report">
			<label>این کالا را با چه قیمتی (<?php echo esc_html( tno_pdp_currency() ); ?>) دیده‌اید؟<input type="text" name="found_price" inputmode="numeric" placeholder="مثلا ۲۵,۵۰۰,۰۰۰" required></label>
			<label>نام فروشگاه یا آدرس اینترنتی<input type="text" name="store_name" maxlength="100"></label>
			<p class="tno-pdp-form__error" role="alert" hidden></p>
			<button type="submit" class="tno-btn-add-to-cart">ثبت گزارش</button>
		</form>
	</div>
</div>
<div class="tno-modal-backdrop" id="tno-report-modal" role="dialog" aria-modal="true" aria-labelledby="tno-report-title" hidden>
	<div class="tno-modal-dialog is-compact">
		<header class="tno-modal-head"><h3 id="tno-report-title">گزارش مشخصات کالا یا موارد قانونی</h3><button type="button" class="tno-modal-close js-close-modal" aria-label="بستن">&times;</button></header>
		<form class="js-pdp-form" data-action="tno_product_report">
			<label>موضوع
				<select name="report_type">
					<?php foreach ( TNO_PDP_Manager::get_report_types() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>توضیحات<textarea name="report_text" rows="4" minlength="5" maxlength="1000" required></textarea></label>
			<p class="tno-pdp-form__error" role="alert" hidden></p>
			<button type="submit" class="tno-btn-add-to-cart">ثبت گزارش</button>
		</form>
	</div>
</div>
