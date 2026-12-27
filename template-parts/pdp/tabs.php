<?php
/**
 * In-page navigation.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$tabs = array_filter(
	array(
		'tno-sec-review-content' => $args['product']->get_description() ? 'توضیحات محصول' : '',
		'tno-sec-specs'          => $args['spec_groups'] ? 'مشخصات محصول' : '',
		'tno-sec-reviews'        => 'نظرات کاربران',
		'tno-sec-qa'             => 'پرسش ها',
	)
);
?>
<nav class="tno-pdp-tabs" aria-label="بخش‌های صفحه محصول">
	<?php foreach ( $tabs as $id => $label ) : ?>
	<a href="#<?php echo esc_attr( $id ); ?>" class="<?php echo array_key_first( $tabs ) === $id ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
</nav>
