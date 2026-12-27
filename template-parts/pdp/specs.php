<?php
/**
 * Specifications.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['spec_groups'] ) {
	return;
}
?>
<section id="tno-sec-specs" class="tno-pdp-section tno-pdp-specs">
	<h2 class="tno-pdp-heading">توضیحات تکمیلی</h2>
	<?php foreach ( $args['spec_groups'] as $group ) : ?>
		<?php if ( empty( $group['items'] ) || ! is_array( $group['items'] ) ) { continue; } ?>
	<h3><?php echo esc_html( $group['group_title'] ?? '' ); ?></h3>
	<dl>
		<?php foreach ( $group['items'] as $item ) : ?>
		<div><dt><?php echo esc_html( $item['key'] ?? '' ); ?></dt><dd><?php echo nl2br( esc_html( wp_strip_all_tags( $item['val'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
		<?php endforeach; ?>
	</dl>
	<?php endforeach; ?>
</section>
