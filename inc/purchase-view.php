<?php
/**
 * Shared parts of the purchase pages: cart, checkout, pay page and order result.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which purchase page is being shown: cart, checkout, pay, result, or an empty string.
 */
function tno_purchase_view(): string {
	if ( ! function_exists( 'is_cart' ) ) {
		return '';
	}
	if ( is_cart() ) {
		return 'cart';
	}
	if ( is_order_received_page() ) {
		return 'result';
	}
	if ( is_checkout_pay_page() ) {
		return 'pay';
	}
	return is_checkout() ? 'checkout' : '';
}

/**
 * New WooCommerce shops build the cart and the checkout from blocks, which never load the theme's templates.
 * Print the classic cart and checkout in their place, so the design shows without any set-up.
 */
add_filter( 'pre_render_block', function ( $html, array $block ) {
	$shortcodes = [
		'woocommerce/cart'     => '[woocommerce_cart]',
		'woocommerce/checkout' => '[woocommerce_checkout]',
	];
	$name = (string) ( $block['blockName'] ?? '' );

	if ( $html !== null || ! isset( $shortcodes[ $name ] ) || is_admin() || wp_is_json_request() ) {
		return $html;
	}

	/**
	 * Filters whether the theme's cart and checkout replace the WooCommerce blocks.
	 */
	return apply_filters( 'tno_replace_purchase_blocks', true, $name ) ? do_shortcode( $shortcodes[ $name ] ) : $html;
}, 10, 2 );

// The replaced blocks never run, so no page has to download their 1 MB of scripts ahead of time.
add_filter( 'wp_resource_hints', function ( array $urls, string $relation ): array {
	if ( $relation === 'dns-prefetch' || $relation === 'preconnect' || ! apply_filters( 'tno_replace_purchase_blocks', true, 'woocommerce/cart' ) ) {
		return $urls;
	}
	return array_filter( $urls, static function ( $url ): bool {
		$href = is_array( $url ) ? (string) ( $url['href'] ?? '' ) : (string) $url;
		return ! str_contains( $href, '/client/blocks/' ) && ! str_contains( $href, '/wp-includes/js/dist/' );
	} );
}, 100, 2 );

// An order of a member opened by a signed-out visitor: use the theme's login page and come back.
add_action( 'template_redirect', static function (): void {
	if ( tno_purchase_view() !== 'result' || is_user_logged_in() ) {
		return;
	}
	$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
	$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $order instanceof WC_Order && $order->get_customer_id() > 0 && hash_equals( $order->get_order_key(), $key )
		&& apply_filters( 'woocommerce_order_received_verify_known_shoppers', true ) ) {
		wp_safe_redirect( tno_auth_url( $order->get_checkout_order_received_url() ) );
		exit;
	}
} );

// WooCommerce prints the checkout messages above the template, outside the design; the templates print them.
add_action( 'template_redirect', static function (): void {
	remove_action( 'woocommerce_before_checkout_form_cart_notices', 'woocommerce_output_all_notices', 10 );
} );

add_filter( 'body_class', function ( array $classes ): array {
	$view = tno_purchase_view();
	return $view === '' ? $classes : array_merge( $classes, [ 'tno-buy-view', 'tno-buy-view--' . $view ] );
} );

add_action( 'wp_enqueue_scripts', function (): void {
	$view = tno_purchase_view();
	if ( $view === '' ) {
		return;
	}

	$uri  = get_template_directory_uri();
	$path = get_template_directory();
	$ver  = static fn( string $file ): string => (string) filemtime( $path . $file );

	wp_enqueue_style( 'tno-purchase', $uri . '/assets/css/purchase.css', [ 'style' ], $ver( '/assets/css/purchase.css' ) );

	if ( $view === 'cart' ) {
		wp_enqueue_script( 'tno-cart', $uri . '/assets/js/cart.js', [], $ver( '/assets/js/cart.js' ), true );
		return;
	}

	wp_enqueue_script( 'tno-checkout', $uri . '/assets/js/checkout.js', $view === 'checkout' ? [ 'wc-checkout', 'selectWoo' ] : [], $ver( '/assets/js/checkout.js' ), true );
	wp_localize_script( 'tno-checkout', 'tnoCheckoutConfig', [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'tno_checkout_nonce' ),
		'cities'  => $view === 'checkout' ? tno_iran_cities() : [],
		'i18n'    => [
			'required'     => 'این فیلد را پر کنید.',
			'phone'        => 'شماره تماس را کامل وارد کنید. مثال: ۰۹۱۲۳۴۵۶۷۸۹',
			'couponEmpty'  => 'لطفاً کد تخفیف را وارد کنید.',
			'copied'       => 'کد تخفیف کپی شد!',
			'errorGeneric' => 'خطایی رخ داد، لطفاً مجدداً تلاش کنید.',
		],
	] );
}, 20 );

/**
 * City names by province code.
 *
 * @return array<string, string[]>
 */
function tno_iran_cities(): array {
	static $cities = null;
	/**
	 * Filters the city names offered in the checkout.
	 */
	return $cities ??= (array) apply_filters( 'tno_iran_cities', require get_template_directory() . '/inc/iran-cities.php' );
}

/**
 * The cart shows its quantities in Persian digits; WooCommerce reads Latin ones.
 */
add_action( 'wp_loaded', function (): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce when it reads the cart.
	if ( ! isset( $_POST['update_cart'], $_POST['cart'] ) || ! is_array( $_POST['cart'] ) ) {
		return;
	}
	foreach ( $_POST['cart'] as $key => $row ) {
		if ( isset( $row['qty'] ) && is_string( $row['qty'] ) ) {
			$_POST['cart'][ $key ]['qty'] = tno_account_to_latin_digits( $row['qty'] );
		}
	}
	// phpcs:enable
}, 5 );

/**
 * Drop files these pages never use. The theme's cart updates itself without WooCommerce's cart script.
 */
add_action( 'wp_enqueue_scripts', function (): void {
	$view = tno_purchase_view();
	if ( $view === '' ) {
		return;
	}
	wp_dequeue_style( 'tno-plp-style' );
	wp_dequeue_script( 'tno-plp-script' );
	wp_dequeue_style( 'select2' );
	foreach ( $view === 'checkout' ? [ 'wc-add-to-cart' ] : [ 'wc-cart', 'selectWoo', 'wc-add-to-cart' ] as $handle ) {
		wp_dequeue_script( $handle );
	}
}, 100 );

add_action( 'wp_head', function (): void {
	if ( tno_purchase_view() === '' ) {
		return;
	}
	foreach ( [ 'YekanBakhFa-500', 'YekanBakhFa-700' ] as $font ) {
		echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/yekanbakh/webfonts/' . $font . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}, 2 );

/**
 * Print the phone title bar and the three steps of a purchase.
 *
 * @param string $current cart, address or payment.
 */
function tno_purchase_steps( string $current ): void {
	$steps    = [
		'cart'    => 'سبد خرید',
		'address' => $current === 'cart' ? 'آدرس و زمان ارسال' : 'آدرس و <span class="tno-buy-phone">زمان </span>ارسال',
		'payment' => 'پرداخت',
	];
	$in_order = array_keys( $steps );
	$is_form  = $current !== 'cart' && tno_purchase_view() === 'checkout';
	$back     = $current === 'cart' ? wc_get_page_permalink( 'shop' ) : wc_get_cart_url();
	?>
	<div class="tno-buy-topbar">
		<a href="<?php echo esc_url( (string) $back ); ?>" aria-label="بازگشت"<?php echo $is_form ? ' data-step-back' : ''; ?>><?php echo tno_purchase_icon( 'back', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<span>سبد خرید</span>
	</div>
	<nav class="tno-buy-steps" aria-label="مراحل خرید">
		<ol>
			<?php foreach ( $steps as $step => $label ) :
				$place = array_search( $step, $in_order, true );
				?>
				<li data-step-nav="<?php echo esc_attr( $step ); ?>"<?php echo $step === $current ? ' aria-current="step"' : ''; ?>>
					<?php if ( $step === 'cart' && $current !== 'cart' ) : ?>
						<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo wp_kses_post( $label ); ?></a>
					<?php elseif ( $is_form && $step !== 'cart' ) : ?>
						<button type="button" data-goto-step="<?php echo esc_attr( $step ); ?>"><?php echo wp_kses_post( $label ); ?></button>
					<?php else : ?>
						<span><?php echo wp_kses_post( $label ); ?></span>
					<?php endif; ?>
				</li>
				<?php if ( $place < 2 ) : ?>
					<li class="tno-buy-steps__line" aria-hidden="true"></li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}

/**
 * An amount with its currency, as escaped HTML.
 */
function tno_purchase_money( float $amount, string $class = '' ): string {
	if ( tno_is_free( $amount ) ) {
		return '<b class="tno-buy-money ' . esc_attr( $class ) . '">' . tno_free_label() . '</b>';
	}
	$decimals = wc_get_price_decimals();
	$text     = number_format( $amount, $decimals );
	if ( $decimals > 0 ) {
		$text = rtrim( rtrim( $text, '0' ), '.' );
	}
	return '<b class="tno-buy-money ' . esc_attr( $class ) . '">' . esc_html( tno_fa_digits( $text ) ) . ' <small>' . esc_html( tno_pdp_currency() ) . '</small></b>';
}

/**
 * Attributes chosen for a cart item, with the swatch of a colour.
 *
 * @param array<string, mixed> $item Cart item.
 * @return array<int, array{label: string, value: string, color: string}>
 */
function tno_purchase_item_attributes( array $item ): array {
	$rows = [];
	foreach ( (array) ( $item['variation'] ?? [] ) as $name => $value ) {
		if ( ! is_string( $value ) || $value === '' ) {
			continue;
		}
		$taxonomy = wc_attribute_taxonomy_name( str_replace( [ 'attribute_pa_', 'attribute_' ], '', urldecode( (string) $name ) ) );
		$color    = '';
		if ( taxonomy_exists( $taxonomy ) ) {
			$term  = get_term_by( 'slug', $value, $taxonomy );
			$label = wc_attribute_label( $taxonomy );
			if ( $term instanceof WP_Term ) {
				$value = $term->name;
				$color = (string) get_term_meta( $term->term_id, '_tno_color_hex', true );
			}
		} else {
			$label = wc_attribute_label( str_replace( 'attribute_', '', urldecode( (string) $name ) ), $item['data'] );
			$value = (string) apply_filters( 'woocommerce_variation_option_name', $value, null, $taxonomy, $item['data'] );
		}
		$rows[] = [
			'label' => $label,
			'value' => $value,
			'color' => (string) sanitize_hex_color( $color !== '' ? $color : (string) tno_account_resolve_color_hex( $label, $value ) ),
		];
	}

	foreach ( (array) apply_filters( 'woocommerce_get_item_data', [], $item ) as $data ) {
		if ( ! empty( $data['hidden'] ) ) {
			continue;
		}
		$rows[] = [
			'label' => wp_strip_all_tags( (string) ( $data['key'] ?? $data['name'] ?? '' ) ),
			'value' => wp_strip_all_tags( (string) ( ( $data['display'] ?? '' ) !== '' ? $data['display'] : ( $data['value'] ?? '' ) ) ),
			'color' => '',
		];
	}
	return $rows;
}

/**
 * Whether the order on the result page still has to be paid.
 */
function tno_order_payment_failed( WC_Order $order ): bool {
	/**
	 * Filters whether the result page tells the customer that the purchase failed.
	 */
	return (bool) apply_filters( 'tno_order_payment_failed', $order->has_status( [ 'failed', 'cancelled' ] ) || $order->needs_payment(), $order );
}

/**
 * Icons of the purchase pages (Phosphor, as in the design).
 */
function tno_purchase_icon( string $name, int $size ): string {
	static $icons = [
		'trash' => '<path d="M216,48H176V40a24,24,0,0,0-24-24H104A24,24,0,0,0,80,40v8H40a8,8,0,0,0,0,16h8V208a16,16,0,0,0,16,16H192a16,16,0,0,0,16-16V64h8a8,8,0,0,0,0-16ZM96,40a8,8,0,0,1,8-8h48a8,8,0,0,1,8,8v8H96Zm96,168H64V64H192ZM112,104v64a8,8,0,0,1-16,0V104a8,8,0,0,1,16,0Zm48,0v64a8,8,0,0,1-16,0V104a8,8,0,0,1,16,0Z"/>',
		'plus' => '<path d="M224,128a8,8,0,0,1-8,8H136v80a8,8,0,0,1-16,0V136H40a8,8,0,0,1,0-16h80V40a8,8,0,0,1,16,0v80h80A8,8,0,0,1,224,128Z"/>',
		'minus' => '<path d="M224,128a8,8,0,0,1-8,8H40a8,8,0,0,1,0-16H216A8,8,0,0,1,224,128Z"/>',
		'caret' => '<path d="M213.66,101.66l-80,80a8,8,0,0,1-11.32,0l-80-80A8,8,0,0,1,53.66,90.34L128,164.69l74.34-74.35a8,8,0,0,1,11.32,11.32Z"/>',
		'back' => '<path d="M221.66,133.66l-72,72a8,8,0,0,1-11.32-11.32L196.69,136H40a8,8,0,0,1,0-16H196.69L138.34,61.66a8,8,0,0,1,11.32-11.32l72,72A8,8,0,0,1,221.66,133.66Z"/>',
		'next' => '<path d="M224,128a8,8,0,0,1-8,8H59.31l58.35,58.34a8,8,0,0,1-11.32,11.32l-72-72a8,8,0,0,1,0-11.32l72-72a8,8,0,0,1,11.32,11.32L59.31,120H216A8,8,0,0,1,224,128Z"/>',
		'bank' => '<path d="M24,104H48v64H32a8,8,0,0,0,0,16H224a8,8,0,0,0,0-16H208V104h24a8,8,0,0,0,4.19-14.81l-104-64a8,8,0,0,0-8.38,0l-104,64A8,8,0,0,0,24,104Zm40,0H96v64H64Zm80,0v64H112V104Zm48,64H160V104h32ZM128,41.39,203.74,88H52.26ZM248,208a8,8,0,0,1-8,8H16a8,8,0,0,1,0-16H240A8,8,0,0,1,248,208Z"/>',
		'info' => '<path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm0,192a88,88,0,1,1,88-88A88.1,88.1,0,0,1,128,216Zm16-40a8,8,0,0,1-8,8,16,16,0,0,1-16-16V128a8,8,0,0,1,0-16,16,16,0,0,1,16,16v40A8,8,0,0,1,144,176ZM112,84a12,12,0,1,1,12,12A12,12,0,0,1,112,84Z"/>',
		'success' => '<path d="M225.86,102.82c-3.77-3.94-7.67-8-9.14-11.57-1.36-3.27-1.44-8.69-1.52-13.94-.15-9.76-.31-20.82-8-28.51s-18.75-7.85-28.51-8c-5.25-.08-10.67-.16-13.94-1.52-3.56-1.47-7.63-5.37-11.57-9.14C146.28,23.51,138.44,16,128,16s-18.27,7.51-25.18,14.14c-3.94,3.77-8,7.67-11.57,9.14C88,40.64,82.56,40.72,77.31,40.8c-9.76.15-20.82.31-28.51,8S41,67.55,40.8,77.31c-.08,5.25-.16,10.67-1.52,13.94-1.47,3.56-5.37,7.63-9.14,11.57C23.51,109.72,16,117.56,16,128s7.51,18.27,14.14,25.18c3.77,3.94,7.67,8,9.14,11.57,1.36,3.27,1.44,8.69,1.52,13.94.15,9.76.31,20.82,8,28.51s18.75,7.85,28.51,8c5.25.08,10.67.16,13.94,1.52,3.56,1.47,7.63,5.37,11.57,9.14C109.72,232.49,117.56,240,128,240s18.27-7.51,25.18-14.14c3.94-3.77,8-7.67,11.57-9.14,3.27-1.36,8.69-1.44,13.94-1.52,9.76-.15,20.82-.31,28.51-8s7.85-18.75,8-28.51c.08-5.25.16-10.67,1.52-13.94,1.47-3.56,5.37-7.63,9.14-11.57C232.49,146.28,240,138.44,240,128S232.49,109.73,225.86,102.82Zm-52.2,6.84-56,56a8,8,0,0,1-11.32,0l-24-24a8,8,0,0,1,11.32-11.32L112,148.69l50.34-50.35a8,8,0,0,1,11.32,11.32Z"/>',
		'failed' => '<path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm37.66,130.34a8,8,0,0,1-11.32,11.32L128,139.31l-26.34,26.35a8,8,0,0,1-11.32-11.32L116.69,128,90.34,101.66a8,8,0,0,1,11.32-11.32L128,116.69l26.34-26.35a8,8,0,0,1,11.32,11.32L139.31,128Z"/>',
		'bag' => '<path d="M216,40H40A16,16,0,0,0,24,56V200a16,16,0,0,0,16,16H216a16,16,0,0,0,16-16V56A16,16,0,0,0,216,40Zm0,160H40V56H216V200ZM176,88a48,48,0,0,1-96,0,8,8,0,0,1,16,0,32,32,0,0,0,64,0,8,8,0,0,1,16,0Z"/>',
		'telegram' => '<path d="M228.88,26.19a9,9,0,0,0-9.16-1.57L17.06,103.93a14.22,14.22,0,0,0,2.43,27.21L72,141.45V200a15.92,15.92,0,0,0,10,14.83,15.91,15.91,0,0,0,17.51-3.73l25.32-26.26L165,220a15.88,15.88,0,0,0,10.51,4,16.3,16.3,0,0,0,5-.79,15.85,15.85,0,0,0,10.67-11.63L231.77,35A9,9,0,0,0,228.88,26.19Zm-61.14,36L78.15,126.35l-49.6-9.73ZM88,200V152.52l24.79,21.74Zm87.53,8L92.85,135.5l119-85.29Z"/>',
		'instagram' => '<path d="M128,80a48,48,0,1,0,48,48A48.05,48.05,0,0,0,128,80Zm0,80a32,32,0,1,1,32-32A32,32,0,0,1,128,160ZM176,24H80A56.06,56.06,0,0,0,24,80v96a56.06,56.06,0,0,0,56,56h96a56.06,56.06,0,0,0,56-56V80A56.06,56.06,0,0,0,176,24Zm40,152a40,40,0,0,1-40,40H80a40,40,0,0,1-40-40V80A40,40,0,0,1,80,40h96a40,40,0,0,1,40,40ZM192,76a12,12,0,1,1-12-12A12,12,0,0,1,192,76Z"/>',
		'card' => '<path d="M224,48H32A16,16,0,0,0,16,64V192a16,16,0,0,0,16,16H224a16,16,0,0,0,16-16V64A16,16,0,0,0,224,48Zm0,16V88H32V64Zm0,128H32V104H224v88Zm-16-24a8,8,0,0,1-8,8H168a8,8,0,0,1,0-16h32A8,8,0,0,1,208,168Zm-64,0a8,8,0,0,1-8,8H120a8,8,0,0,1,0-16h16A8,8,0,0,1,144,168Z"/>',
	];
	return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">' . ( $icons[ $name ] ?? '' ) . '</svg>';
}
