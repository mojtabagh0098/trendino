<?php
/** Parent of every Trendino widget. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class TNO_Widget_Base extends \Elementor\Widget_Base {
	/**
	 * Without a licence no new Trendino widget can be added. The ones already on a page stay registered: Elementor
	 * would otherwise drop them, with their content, at the next save.
	 */
	public function show_in_panel() {
		return tno_license_active() && parent::show_in_panel();
	}
}
