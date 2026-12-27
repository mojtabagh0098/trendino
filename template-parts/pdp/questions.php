<?php
/**
 * Questions and answers. Cards come from TNO_PDP_Manager::render_question_card(), here and in the AJAX list.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$total = count( $args['questions'] );
$shown = array_slice( $args['questions'], 0, TNO_PDP_REVIEWS_STEP );
$rest  = $total - count( $shown );
?>
<section id="tno-sec-qa" class="tno-pdp-section tno-pdp-questions">
	<h2 class="tno-pdp-heading">پرسش‌ها</h2>
	<div class="tno-pdp-split">
		<div class="tno-pdp-ratebox tno-pdp-askbox">
			<p class="tno-pdp-ratebox__count"><?php echo esc_html( $total ? tno_fa_num( $total ) . ' نفر راجب این محصول پرسش ثبت کردند' : 'اولین پرسش را شما ثبت کنید' ); ?></p>
			<p class="tno-pdp-ratebox__hint">شما هم درباره این کالا پرسش ثبت کنید</p>
			<button type="button" class="tno-pdp-outline" data-tno-modal="question">ثبت پرسش</button>
		</div>
		<div class="tno-pdp-reviews__main">
			<?php if ( $total ) : ?>
			<div class="tno-pdp-sort" role="group" aria-label="مرتب سازی پرسش‌ها">
				<b>مرتب سازی براساس</b>
				<button type="button" class="js-sort-questions is-active" data-sort="newest">جدیدترین</button>
				<button type="button" class="js-sort-questions" data-sort="answers">بیشترین پاسخ</button>
				<button type="button" class="js-sort-questions" data-sort="buyers">فقط خریداران</button>
			</div>
			<p class="tno-pdp-total"><?php echo esc_html( tno_fa_num( $total ) ); ?> پرسش</p>
			<div id="tno-qa-list-container" class="tno-pdp-items" aria-live="polite">
				<?php
				foreach ( $shown as $question ) {
					TNO_PDP_Manager::render_question_card( $question );
				}
				?>
			</div>
			<button type="button" class="tno-pdp-loadmore js-more-questions"<?php echo $rest > 0 ? '' : ' hidden'; ?>><span><?php echo esc_html( tno_pdp_more_text( max( 0, $rest ), 'پرسش' ) ); ?></span><?php echo tno_pdp_icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php else : ?>
			<p class="tno-pdp-empty">هنوز پرسشی درباره این کالا مطرح نشده است.</p>
			<?php endif; ?>
		</div>
	</div>
</section>
