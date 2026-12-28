<?php
/**
 * Elementor control: a searchable list of products, articles, terms or authors.
 *
 * The list is searched on the server, so shops with thousands of products work too, and picked items keep their order.
 * Setting «kind»: product, post, user, brand, attribute or term:{taxonomy}.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

class TNO_Control_Query extends \Elementor\Control_Select2 {

	public function get_type() {
		return 'tno_query';
	}

	protected function get_default_settings() {
		return array_merge( parent::get_default_settings(), [ 'kind' => 'product', 'multiple' => true, 'label_block' => true ] );
	}

	public function enqueue() {
		$file = '/assets/js/elementor-query-control.js';
		wp_enqueue_script( 'tno-query-control', get_template_directory_uri() . $file, [ 'jquery' ], (string) filemtime( get_template_directory() . $file ), true );
		wp_localize_script( 'tno-query-control', 'tnoQueryControl', [
			'url'   => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'tno_query_items' ),
		] );
	}

	/** Saved items are printed by number; the script writes their names. */
	public function content_template() {
		?>
		<div class="elementor-control-field">
			<# if ( data.label ) { #>
				<label for="<?php $this->print_control_uid(); ?>" class="elementor-control-title">{{{ data.label }}}</label>
			<# } #>
			<div class="elementor-control-input-wrapper elementor-control-unit-5">
				<# var picked = _.compact( _.isArray( data.controlValue ) ? data.controlValue : [ data.controlValue ] ); #>
				<select id="<?php $this->print_control_uid(); ?>" class="elementor-select2" type="select2" {{ data.multiple ? 'multiple' : '' }} data-setting="{{ data.name }}">
					<# if ( ! data.multiple ) { #><option value=""></option><# } #>
					<# _.each( picked, function( id ) { #><option selected value="{{ id }}">#{{ id }}</option><# } ); #>
				</select>
			</div>
		</div>
		<# if ( data.description ) { #>
			<div class="elementor-control-field-description">{{{ data.description }}}</div>
		<# } #>
		<?php
	}
}
