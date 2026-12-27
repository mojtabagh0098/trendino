<?php
/**
 * Ratings and reviews. Cards come from TNO_PDP_Manager::render_review_card(), here and in the AJAX list.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product    = $args['product'];
$product_id = $args['product_id'];
$total      = $args['reviews']['total'];
$items      = $args['reviews']['items'];
$counts     = $product->get_rating_counts();
$rated      = array_sum( $counts );
$average    = (float) $product->get_average_rating();
$points     = (int) apply_filters( 'tno_pdp_review_points', tno_get_club_settings()['review_bonus_points'] ?? 0 );
$rest       = $total - count( $items );
?>
<section id="tno-sec-reviews" class="tno-pdp-section tno-pdp-reviews">
	<h2 class="tno-pdp-heading">امتیاز و دیدگاه کاربران</h2>
	<div class="tno-pdp-split">
		<div class="tno-pdp-ratebox">
			<div class="tno-pdp-ratebox__top">
				<b><?php echo esc_html( tno_fa_num( number_format( $average, 1 ) ) ); ?></b>
				<?php echo tno_pdp_stars( $average ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span>از مجموع ۵ امتیاز</span>
			</div>
			<ul class="tno-pdp-bars">
				<?php for ( $star = 5; $star >= 0; $star-- ) : ?>
					<?php $percent = $rated ? (int) round( 100 * (int) ( $counts[ $star ] ?? 0 ) / $rated ) : 0; ?>
				<li><span><?php echo esc_html( tno_fa_num( $star ) ); ?> امتیاز</span><i><u style="width:<?php echo (int) $percent; ?>%"></u></i><small><?php echo esc_html( tno_fa_num( $percent ) ); ?>%</small></li>
				<?php endfor; ?>
			</ul>
			<p class="tno-pdp-ratebox__count"><?php echo esc_html( $total ? tno_fa_num( $total ) . ' نفر راجب این محصول نظر ثبت کردند' : 'اولین دیدگاه را شما ثبت کنید' ); ?></p>
			<p class="tno-pdp-ratebox__hint"><?php echo esc_html( $points ? sprintf( 'شما هم درباره این کالا دیدگاه ثبت کنید، با ثبت‌دیدگاه بر روی کالاهای خریداری شده %s امتیاز دریافت کنید.', tno_fa_num( $points ) ) : 'شما هم درباره این کالا دیدگاه ثبت کنید.' ); ?></p>
			<button type="button" class="tno-pdp-outline" data-tno-modal="review">ثبت دیدگاه</button>
		</div>
		<div class="tno-pdp-reviews__main">
			<?php if ( $args['summary'] ) : ?>
			<div id="tno-sec-ai-summary" class="tno-pdp-ai">
				<div class="tno-pdp-ai__head">
					<svg viewBox="0 0 56 56" width="56" height="56" aria-hidden="true"><defs><linearGradient id="tno-ai-g" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#2FC3FB"/><stop offset=".45" stop-color="#3D51E8"/><stop offset="1" stop-color="#8A3DF3"/></linearGradient></defs><rect x="5" y="3" width="46" height="46" rx="19" fill="#F4A3F0" opacity=".75" transform="rotate(24 28 28) translate(3 1)"/><rect x="4" y="5" width="46" height="46" rx="19" fill="#8FD9FF" opacity=".8" transform="rotate(-14 28 28) translate(-2 -1)"/><rect x="5" y="5" width="46" height="46" rx="19" fill="url(#tno-ai-g)" transform="rotate(12 28 28)"/><path fill="#fff" fill-opacity=".92" d="M27 15c1.300 7.600 4 11 12 13-8 2-10.700 5.400-12 13-1.300-7.600-4-11-12-13 8-2 10.700-5.400 12-13zM39 12c.5 2.700 1.500 4 4.500 4.700-3 .7-4 2-4.500 4.700-.5-2.700-1.500-4-4.500-4.700 3-.7 4-2 4.500-4.700zM17.500 35c.5 2.700 1.500 4 4.500 4.700-3 .7-4 2-4.500 4.700-.5-2.700-1.500-4-4.500-4.700 3-.7 4-2 4.500-4.700z"/></svg>
					<div><h3>خلاصه دیدگاه‌های خریداران</h3><span>تولید شده با هوش مصنوعی</span></div>
				</div>
				<?php foreach ( $args['summary'] as $paragraph ) : ?>
				<p><?php echo nl2br( esc_html( $paragraph ) ); ?></p>
				<?php endforeach; ?>
			</div>
			<div class="tno-pdp-helpful"><span>آیا این خلاصه برایتان مفید بود؟</span><?php echo tno_pdp_votes( 'summary', (int) get_post_meta( $product_id, '_tno_ai_likes', true ), (int) get_post_meta( $product_id, '_tno_ai_dislikes', true ), 'tno-pdp-votes--pill' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>
			<?php if ( $total ) : ?>
			<div class="tno-pdp-sort" role="group" aria-label="مرتب سازی دیدگاه‌ها">
				<b>مرتب سازی براساس</b>
				<button type="button" class="js-sort-reviews is-active" data-sort="newest">جدیدترین</button>
				<button type="button" class="js-sort-reviews" data-sort="helpful">مفیدترین</button>
				<button type="button" class="js-sort-reviews" data-sort="buyers">فقط خریداران</button>
				<button type="button" class="js-sort-reviews" data-sort="photos">دارای عکس</button>
			</div>
			<p class="tno-pdp-total"><?php echo esc_html( tno_fa_num( $total ) ); ?> دیدگاه</p>
			<div id="tno-reviews-list-container" class="tno-pdp-items" aria-live="polite">
				<?php
				foreach ( $items as $review ) {
					TNO_PDP_Manager::render_review_card( $review );
				}
				?>
			</div>
			<button type="button" class="tno-pdp-loadmore js-more-reviews"<?php echo $rest > 0 ? '' : ' hidden'; ?>><span><?php echo esc_html( tno_pdp_more_text( max( 0, $rest ), 'دیدگاه' ) ); ?></span><?php echo tno_pdp_icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php else : ?>
			<p class="tno-pdp-empty">هنوز دیدگاهی برای این محصول ثبت نشده است. اولین نفر باشید!</p>
			<?php endif; ?>
		</div>
	</div>
</section>
