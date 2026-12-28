<?php
/**
 * Printable A4 invoice of an order.
 *
 * Address: /?tno_invoice={order id}. Orders of a customer need that customer (or a shop manager) to be logged in;
 * orders of guests need the secret key of the order.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Address of the invoice of an order.
 */
function tno_invoice_url( WC_Order $order ): string {
	$args = [ 'tno_invoice' => $order->get_id() ];
	if ( ! $order->get_user_id() ) {
		$args['key'] = $order->get_order_key();
	}
	return add_query_arg( $args, home_url( '/' ) );
}

/**
 * Whether the visitor may see the invoice of an order.
 */
function tno_invoice_can_view( WC_Order $order, string $key ): bool {
	if ( current_user_can( 'edit_shop_orders' ) ) {
		return true;
	}
	if ( $order->get_user_id() ) {
		return is_user_logged_in() && (int) $order->get_user_id() === get_current_user_id();
	}
	return $key !== '' && hash_equals( $order->get_order_key(), $key );
}

add_action( 'template_redirect', function (): void {
	if ( ! isset( $_GET['tno_invoice'] ) || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order_id = is_scalar( $_GET['tno_invoice'] ) ? absint( $_GET['tno_invoice'] ) : 0;
	$key      = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
	$order    = $order_id ? wc_get_order( $order_id ) : false;

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Referrer-Policy: same-origin' );

	if ( ! $order instanceof WC_Order || $order->has_status( 'checkout-draft' ) || ! tno_invoice_can_view( $order, $key ) ) {
		if ( ! is_user_logged_in() && $key === '' ) {
			wp_safe_redirect( tno_auth_url( add_query_arg( 'tno_invoice', $order_id, home_url( '/' ) ) ) );
			exit;
		}
		// The same answer for a missing order and for the order of someone else.
		wp_die( 'فاکتور پیدا نشد یا به آن دسترسی ندارید.', 'فاکتور', [ 'response' => 404, 'back_link' => true ] );
	}

	status_header( 200 );
	get_template_part( 'template-parts/invoice', null, [ 'order' => $order ] );
	exit;
}, 1 );

/**
 * An amount with Persian digits and without its currency.
 */
function tno_invoice_amount( float $amount ): string {
	$decimals = wc_get_price_decimals();
	$text     = number_format( abs( $amount ), $decimals );
	if ( $decimals > 0 ) {
		$text = rtrim( rtrim( $text, '0' ), '.' );
	}
	return ( $amount < 0 && (float) $text !== 0.0 ? '-' : '' ) . tno_fa_digits( $text );
}

/**
 * The same for something the buyer pays for, where zero means free.
 */
function tno_invoice_price( float $amount ): string {
	return tno_is_free( $amount ) ? tno_free_label() : tno_invoice_amount( $amount );
}

/**
 * Province, city and street on one line.
 */
function tno_invoice_address( string $country, string $state, string $city, string ...$lines ): string {
	$states = in_array( $country, [ '', 'IR' ], true ) ? tno_iran_states() : ( WC()->countries->get_states( $country ) ?: [] );
	$parts  = array_filter( array_map( 'trim', [ $states[ $state ] ?? $state, $city, ...$lines ] ) );
	return tno_fa_digits( implode( '، ', array_unique( $parts ) ) );
}

/**
 * The seller, as filled in under Theme settings > Invoice. Empty fields are left out of the invoice.
 *
 * @return array{fields: array<string, string>, address: string}
 */
function tno_invoice_seller(): array {
	$mod  = static fn( string $key ): string => trim( (string) get_theme_mod( 'tno_invoice_' . $key, '' ) );
	$base = wc_get_base_location();

	return [
		'fields'  => [
			'فروشنده'       => $mod( 'seller' ) ?: wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'شماره اقتصادی' => tno_fa_digits( $mod( 'economic_no' ) ),
			'شناسه ملی'     => tno_fa_digits( $mod( 'national_id' ) ),
			'شماره ثبت'     => tno_fa_digits( $mod( 'register_no' ) ),
			'تلفن و فکس'    => tno_fa_digits( $mod( 'phone' ) ),
			'کدپستی'        => tno_fa_digits( $mod( 'postcode' ) ?: trim( (string) get_option( 'woocommerce_store_postcode', '' ) ) ),
		],
		'address' => tno_fa_digits( $mod( 'address' ) ) ?: tno_invoice_address(
			(string) $base['country'],
			trim( (string) get_option( 'woocommerce_store_address', '' ) ) !== '' ? (string) $base['state'] : '',
			(string) get_option( 'woocommerce_store_city', '' ),
			(string) get_option( 'woocommerce_store_address', '' ),
			(string) get_option( 'woocommerce_store_address_2', '' )
		),
	];
}

/**
 * The buyer of an order.
 *
 * @return array{fields: array<string, string>, address: string}
 */
function tno_invoice_buyer( WC_Order $order ): array {
	$national = '';
	foreach ( [ '_billing_national_code', 'billing_national_code' ] as $meta_key ) {
		$national = $national ?: trim( (string) $order->get_meta( $meta_key ) );
	}
	if ( $national === '' && $order->get_user_id() ) {
		$national = trim( (string) get_user_meta( $order->get_user_id(), '_tno_national_code', true ) )
			?: trim( (string) get_user_meta( $order->get_user_id(), 'billing_national_code', true ) );
	}

	$use = $order->get_billing_address_1() !== '' || $order->get_shipping_address_1() === '' ? 'billing' : 'shipping';
	$get = static fn( string $field ): string => (string) $order->{"get_{$use}_{$field}"}();

	return [
		'fields'  => [
			'خریدار'    => trim( $order->get_billing_company() ) ?: trim( $order->get_formatted_billing_full_name() ) ?: trim( $order->get_formatted_shipping_full_name() ),
			'شماره ملی' => tno_fa_digits( $national ),
			'کد پستی'   => tno_fa_digits( $get( 'postcode' ) ),
		],
		'address' => tno_invoice_address( $get( 'country' ), $get( 'state' ), $get( 'city' ), $get( 'address_1' ), $get( 'address_2' ) ),
	];
}

/**
 * Products of an order.
 *
 * @return array<int, array{name: string, image: string, qty: string, price: string, total: string}>
 */
function tno_invoice_items( WC_Order $order ): array {
	$with_tax = tno_invoice_prices_include_tax();
	$rows     = [];
	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}
		$name = $item->get_name();
		foreach ( $item->get_formatted_meta_data( '_' ) as $meta ) {
			$name .= '، ' . trim( wp_strip_all_tags( (string) $meta->display_key ) ) . ': ' . trim( wp_strip_all_tags( (string) $meta->display_value ) );
		}
		$product  = $item->get_product();
		$image_id = $product instanceof WC_Product ? (int) $product->get_image_id() : 0;
		$rows[]   = [
			'name'  => wp_strip_all_tags( $name ),
			'image' => (string) ( $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_gallery_thumbnail' ) : '' ) ?: wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ),
			'qty'   => tno_fa_digits( (string) $item->get_quantity() ),
			'price' => tno_invoice_price( (float) $order->get_item_subtotal( $item, $with_tax ) ),
			'total' => tno_invoice_price( (float) $order->get_line_subtotal( $item, $with_tax ) ),
		];
	}
	return $rows;
}

/**
 * Whether amounts are printed with their tax, as the shop does in the cart. Otherwise tax gets rows of its own.
 */
function tno_invoice_prices_include_tax(): bool {
	return get_option( 'woocommerce_tax_display_cart' ) === 'incl';
}

/**
 * Rows under the products; the last one is the amount to pay. Discount, fees, tax and refunds only appear when the
 * order has them, so that the rows always add up.
 *
 * @return array<int, array{label: string, value: string}>
 */
function tno_invoice_totals( WC_Order $order ): array {
	$with_tax = tno_invoice_prices_include_tax();
	$rows     = [];
	$subtotal = 0.0;
	foreach ( $order->get_items() as $item ) {
		$subtotal += (float) $order->get_line_subtotal( $item, $with_tax, false );
	}
	$rows[] = [ 'label' => 'مجموع', 'value' => tno_invoice_price( $subtotal ) ];

	$discount = (float) $order->get_total_discount( ! $with_tax );
	if ( $discount > 0 ) {
		$rows[] = [ 'label' => 'تخفیف', 'value' => tno_invoice_amount( -$discount ) ];
	}

	if ( $order->get_shipping_methods() ) {
		$shipping = (float) $order->get_shipping_total() + ( $with_tax ? (float) $order->get_shipping_tax() : 0.0 );
		$rows[]   = [
			'label' => 'حمل و نقل : ' . wp_strip_all_tags( $order->get_shipping_method() ),
			'value' => tno_invoice_price( $shipping ),
			'plain' => true,
		];
	}

	foreach ( $order->get_fees() as $fee ) {
		$rows[] = [
			'label' => wp_strip_all_tags( $fee->get_name() ),
			'value' => tno_invoice_amount( (float) $fee->get_total() + ( $with_tax ? (float) $fee->get_total_tax() : 0.0 ) ),
		];
	}

	if ( ! $with_tax ) {
		foreach ( $order->get_tax_totals() as $tax ) {
			$rows[] = [ 'label' => wp_strip_all_tags( (string) $tax->label ), 'value' => tno_invoice_amount( (float) $tax->amount ) ];
		}
	}

	$refunded = (float) $order->get_total_refunded();
	if ( $refunded > 0 ) {
		$rows[] = [ 'label' => 'مبلغ بازگشت داده شده', 'value' => tno_invoice_amount( -$refunded ) ];
	}

	$label = 'هزینه نهایی';
	if ( $with_tax && (float) $order->get_total_tax() > 0 ) {
		$label .= ' ( شامل ' . tno_invoice_amount( (float) $order->get_total_tax() ) . ' مالیات )';
	}
	$rows[] = [ 'label' => $label, 'value' => $refunded > 0 ? tno_invoice_amount( (float) $order->get_total() - $refunded ) : tno_invoice_price( (float) $order->get_total() ) ];

	/**
	 * Filters the rows under the products of an invoice.
	 */
	return array_map(
		static fn( array $row ): array => [ 'label' => $row['label'] . ( empty( $row['plain'] ) ? ' :' : '' ), 'value' => $row['value'] ],
		(array) apply_filters( 'tno_invoice_totals', $rows, $order )
	);
}

/**
 * Title of the invoice.
 */
function tno_invoice_title(): string {
	return trim( (string) get_theme_mod( 'tno_invoice_title', '' ) )
		?: 'صورتحساب فروشگاه ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}
