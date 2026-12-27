<?php
/**
 * Title, rating, highlights and shop offers.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product    = $args['product'];
$product_id = $args['product_id'];
$count      = (int) $product->get_rating_count();
$average    = number_format( (float) $product->get_average_rating(), 1 );
$en_title   = get_post_meta( $product_id, '_tno_en_title', true );
$left       = tno_pdp_icon( 'left' );

// Instalment banner. {amount} in the title becomes the price of one instalment.
$parts  = max( 1, (int) apply_filters( 'tno_pdp_installments', 4, $product ) );
$title  = trim( (string) get_post_meta( $product_id, '_tno_installment_title', true ) );
$title  = '' === $title || TNO_PDP_Manager::DEFAULT_INSTALLMENT === $title ? sprintf( 'پرداخت در %s قسط {amount}', tno_fa_num( $parts ) ) : $title;
$amount = '<b>' . esc_html( tno_pdp_price( ceil( (float) $args['price']['price'] / $parts ) ) ) . '</b> <small>' . esc_html( tno_pdp_currency() ) . '</small>';
$sub    = get_post_meta( $product_id, '_tno_installment_sub', true ) ?: 'با اسنپ‌پی، راحت و بدون دغدغه خرید کنید!';
$link   = get_post_meta( $product_id, '_tno_installment_link', true );
$link   = ! $link || '#' === $link ? 'https://snapppay.ir/' : $link;
$ship   = get_post_meta( $product_id, '_tno_free_ship_title', true ) ?: 'ارسال رایگان برای این کالا';
$return = get_post_meta( $product_id, '_tno_return_alert', true ) ?: TNO_PDP_Manager::DEFAULT_RETURN;
?>
<div class="tno-pdp-summary">
	<h1 class="tno-pdp-title"><?php the_title(); ?></h1>
	<?php if ( $en_title ) : ?>
	<p class="tno-pdp-entitle" dir="ltr"><?php echo esc_html( $en_title ); ?></p>
	<?php endif; ?>
	<div class="tno-pdp-rating">
		<?php if ( $count ) : ?>
		<span class="tno-pdp-rating__score"><b><?php echo esc_html( $average ); ?></b><?php echo tno_pdp_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><small>(امتیاز <?php echo (int) $count; ?> خریدار )</small></span>
		<?php endif; ?>
		<span class="tno-pdp-chips">
			<?php if ( $args['summary'] ) : ?>
			<a class="tno-pdp-chip tno-pdp-chip--blue" href="#tno-sec-ai-summary">خلاصه‌دیدگاه‌ها خریداران</a>
			<?php endif; ?>
			<a class="tno-pdp-chip" href="#tno-sec-reviews"><?php echo esc_html( tno_fa_num( $args['reviews']['total'] ) ); ?> دیدگاه<?php echo $left; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<a class="tno-pdp-chip" href="#tno-sec-qa"><?php echo esc_html( tno_fa_num( count( $args['questions'] ) ) ); ?> پرسش<?php echo $left; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</span>
	</div>
	<?php if ( $args['key_features'] || $count ) : ?>
	<ul class="tno-pdp-features">
		<?php
		$features = array_slice( $args['key_features'], 0, 9 );
		$rated    = array_filter( $features, static function ( $row ) { return 'rating' === $row['value']; } );
		if ( $count && ! $rated ) {
			// The first box shows the buyers' rating; write "rating" as a feature's value to place it elsewhere.
			array_unshift( $features, array( 'label' => '', 'value' => 'rating' ) );
			$features = array_slice( $features, 0, 9 );
		}
		foreach ( $features as $row ) :
			if ( 'rating' === $row['value'] ) :
				if ( $count ) :
					?>
				<li class="is-rating"><span>امتیاز <?php echo (int) $count; ?> خریدار</span><b><?php echo tno_pdp_icon( 'star' ) . esc_html( $average ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></b></li>
					<?php
				endif;
				continue;
			endif;
			?>
		<li><span><?php echo esc_html( $row['label'] ); ?></span><b title="<?php echo esc_attr( wp_strip_all_tags( $row['value'] ) ); ?>"><?php echo esc_html( wp_strip_all_tags( $row['value'] ) ); ?></b></li>
		<?php endforeach; ?>
	</ul>
	<?php endif; ?>
	<?php if ( $args['spec_groups'] ) : ?>
	<a class="tno-pdp-more tno-pdp-more--specs" href="#tno-sec-specs"><i></i>مشاهده ویژگی‌های محصول<?php echo $left; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
	<?php endif; ?>
	<?php if ( $product->get_short_description() ) : ?>
	<div class="tno-pdp-short"><?php echo wp_kses_post( apply_filters( 'woocommerce_short_description', $product->get_short_description() ) ); ?></div>
	<?php endif; ?>
	<?php if ( $product->get_description() ) : ?>
	<a class="tno-pdp-more tno-pdp-more--desc" href="#tno-sec-review-content"><i></i>مشاهده توضیحات محصول<?php echo $left; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
	<?php endif; ?>
	<?php if ( $args['price']['price'] && '-' !== $title ) : ?>
	<div class="tno-pdp-snapp">
		<div>
			<p><?php echo str_replace( '{amount}', $amount, esc_html( $title ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both parts are escaped. ?></p>
			<p class="tno-pdp-snapp__text"><?php echo esc_html( $sub ); ?></p>
			<a href="<?php echo esc_url( $link ); ?>" rel="noopener">نحوه خرید اقساطی</a>
		</div>
		<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/SnappPayLogo.png' ); ?>" width="82" height="54" loading="lazy" alt="اسنپ‌پی">
	</div>
	<?php endif; ?>
	<?php if ( '-' !== $ship ) : ?>
	<div class="tno-pdp-freeship"><b><?php echo esc_html( $ship ); ?></b><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/shipping.webp' ); ?>" width="182" height="85" loading="lazy" alt=""></div>
	<?php endif; ?>
	<?php if ( '-' !== trim( $return ) ) : ?>
	<div class="tno-pdp-note"><?php echo tno_pdp_icon( 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><p><?php echo wp_kses( $return, array( 'strong' => array(), 'b' => array(), 'span' => array( 'class' => true ) ) ); ?></p></div>
	<?php endif; ?>
</div>
