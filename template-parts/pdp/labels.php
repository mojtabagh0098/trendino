<?php
/**
 * Labels above the product.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$html  = tno_get_product_labels_html( $args['product_id'] );
$badge = trim( (string) get_post_meta( $args['product_id'], '_tno_badge_text', true ) );
if ( TNO_PDP_Manager::DEFAULT_BADGE === $badge ) {
	$badge = ''; // Saved by older versions of the edit screen without the shop asking for it.
}
if ( ! $html && ! $badge ) {
	return;
}
?>
<div class="tno-pdp-labels">
	<?php if ( $badge ) : ?>
	<span class="tno-product-label" style="--tno-label-bg:#fde3e6;--tno-label-color:#212121;--tno-label-icon-color:#ea1123"><span class="tno-label-icon tno-label-icon--dot" aria-hidden="true"></span><span><?php echo esc_html( $badge ); ?></span></span>
	<?php endif; ?>
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tno_get_product_labels_html(). ?>
</div>
