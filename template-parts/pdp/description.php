<?php
/**
 * Product description.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['product']->get_description() ) {
	return;
}
// A description that opens with its own heading does not get a second one.
$has_heading = (bool) preg_match( '/^\s*(<!--.*?-->\s*)*<h[1-6]/is', get_the_content() );
?>
<section id="tno-sec-review-content" class="tno-pdp-section tno-pdp-content">
	<?php if ( ! $has_heading ) : ?><h2>نقد و بررسی</h2><?php endif; ?>
	<?php the_content(); ?>
</section>
