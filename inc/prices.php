<?php
/**
 * A price of zero is written as «رایگان» everywhere in the shop, never as «0 تومان».
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

/** Whether an amount would be printed as zero. An empty value is a missing price, not a free one. */
function tno_is_free( $amount ): bool {
	return is_numeric( $amount ) && 0.0 === round( abs( (float) $amount ), wc_get_price_decimals() );
}

/** The word shown for a price of zero; $from is for products whose other options cost money. */
function tno_free_label( bool $from = false ): string {
	return $from ? 'از رایگان' : 'رایگان';
}

/**
 * Prices printed by WooCommerce itself and by plugins, also in e-mails. The admin screens keep their numbers.
 */
add_filter( 'wc_price', function ( $html, $price, $args, $unformatted, $original = null ) {
	if ( ! tno_is_free( $original ?? $unformatted ) ) {
		return $html;
	}

	$is_admin = is_admin() && ( ! wp_doing_ajax() || 0 === strpos( (string) wp_get_raw_referer(), admin_url() ) );
	if ( $is_admin && ! doing_action( 'woocommerce_email_order_details' ) ) {
		return $html;
	}

	return empty( $args['in_span'] ) ? tno_free_label() : '<span class="woocommerce-Price-amount amount"><bdi>' . tno_free_label() . '</bdi></span>';
}, 10, 5 );
