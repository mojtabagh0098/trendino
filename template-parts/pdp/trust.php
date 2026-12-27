<?php
/**
 * Four shop promises.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$items = apply_filters(
	'tno_pdp_trust_items',
	array(
		array( 'trust-truck', 'ارسال به سراسر کشور', 'تحویل در هر نقطه از ایران' ),
		array( 'shield', 'ضمانت اصالت کالا', 'تامین کالا از نمایندگی برند' ),
		array( 'money', 'خرید اقساطی با اسنپ‌پی', 'همین حالا بخرید' ),
		array( 'refresh', 'ضمانت بازگشت وجه', 'پولتان را پس می‌گیرید' ),
	)
);
?>
<ul class="tno-pdp-trust">
	<?php foreach ( $items as $item ) : ?>
	<li><?php echo tno_pdp_icon( $item[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php echo esc_html( $item[1] ); ?></b><?php echo esc_html( $item[2] ); ?></span></li>
	<?php endforeach; ?>
</ul>
