<?php
/**
 * Options of a variable product: colour swatches, and a list for every other attribute.
 *
 * WooCommerce's script works with the lists; a swatch sets the hidden list beside it.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
?>
<div class="variations tno-pdp-options">
	<?php foreach ( $product->get_variation_attributes() as $attribute => $options ) :
		$swatches = tno_pdp_swatches( $attribute, $options );
		$id       = sanitize_title( $attribute );
		?>
		<div class="tno-pdp-option<?php echo $swatches ? ' is-color' : ''; ?>">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( wc_attribute_label( $attribute, $product ) ); ?>:<?php echo $swatches ? ' <span class="js-option-name"></span>' : ''; ?></label>
			<?php if ( $swatches ) : ?>
			<div class="tno-pdp-swatches" role="radiogroup" aria-label="<?php echo esc_attr( wc_attribute_label( $attribute, $product ) ); ?>">
				<?php foreach ( $swatches as $value => $hex ) :
					$term = taxonomy_exists( $attribute ) ? get_term_by( 'slug', $value, $attribute ) : null;
					$name = $term ? $term->name : $value;
					?>
				<button type="button" role="radio" aria-checked="false" data-value="<?php echo esc_attr( (string) $value ); ?>" title="<?php echo esc_attr( (string) $name ); ?>" aria-label="<?php echo esc_attr( (string) $name ); ?>" style="--swatch:<?php echo esc_attr( $hex ); ?>"></button>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<div class="tno-pdp-select"<?php echo $swatches ? ' hidden' : ''; ?>>
				<?php
				wc_dropdown_variation_attribute_options( array(
					'options'          => $options,
					'attribute'        => $attribute,
					'product'          => $product,
					'show_option_none' => 'انتخاب کنید',
				) );
				echo tno_pdp_icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>
		</div>
	<?php endforeach; ?>
	<a class="reset_variations" href="#" style="visibility:hidden">پاک کردن انتخاب‌ها</a>
</div>
<?php do_action( 'woocommerce_after_variations_table' ); ?>
