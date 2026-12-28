<?php
/**
 * Product page helpers: assets, prices, labels, weekly views, summary and review data.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

const TNO_PDP_REVIEWS_STEP = 3;
const TNO_PDP_REVIEWS_MORE = 10;

/** Price in Persian digits, following WooCommerce's decimals setting. */
function tno_pdp_price( $amount ): string {
	$text = number_format( (float) $amount, wc_get_price_decimals(), '.', ',' );
	return tno_fa_num( false !== strpos( $text, '.' ) ? rtrim( rtrim( $text, '0' ), '.' ) : $text );
}

function tno_pdp_currency(): string {
	return html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
}

/**
 * Prices shown for a product.
 *
 * @return array{price: ?float, regular: float, off: int, from: bool}
 */
function tno_pdp_price_data( WC_Product $product ): array {
	$from = false;
	if ( $product->is_type( 'variable' ) ) {
		$price   = '' === $product->get_price() ? null : (float) $product->get_variation_price( 'min', true );
		$regular = (float) $product->get_variation_regular_price( 'min', true );
		$from    = null !== $price && (float) $product->get_variation_price( 'max', true ) > $price;
	} else {
		$price   = '' === $product->get_price() ? null : (float) wc_get_price_to_display( $product );
		$regular = '' === (string) $product->get_regular_price() ? (float) $price : (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
	}
	$off = null !== $price && $regular > $price ? max( 1, (int) round( ( 1 - $price / $regular ) * 100 ) ) : 0;
	return compact( 'price', 'regular', 'off', 'from' );
}

/** Jalali date. short: ۱۴۰۴.۱.۰۹ , long: ۲۲ خرداد ۱۴۰۵ */
function tno_pdp_date( int $timestamp, string $style = 'short' ): string {
	$j = tno_gregorian_to_jalali( $timestamp );
	return tno_fa_num( 'long' === $style ? $j['day'] . ' ' . $j['month_name'] . ' ' . $j['year'] : sprintf( '%d.%d.%02d', $j['year'], $j['month'], $j['day'] ) );
}

/** Five stars; the filled ones sit on the left, as in the design. */
function tno_pdp_stars( float $rating, string $class = '' ): string {
	$html = '<span class="tno-pdp-stars ' . esc_attr( $class ) . '" role="img" aria-label="' . esc_attr( tno_fa_num( $rating ) . ' از ۵ ستاره' ) . '">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$html .= tno_pdp_icon( 'star', $i <= floor( $rating ) ? 'is-on' : '' );
	}
	return $html . '</span>';
}

/** Club points a buyer gets for one item, by the club's own rules (see tno_club_calculate_order_points). */
function tno_pdp_club_points( WC_Product $product, ?float $price ): int {
	$opts = tno_get_club_settings();
	if ( empty( $opts['enabled'] ) ) {
		return 0;
	}
	$own    = (int) preg_replace( '/\D+/', '', tno_account_to_latin_digits( (string) get_post_meta( $product->get_id(), '_tno_club_points', true ) ) );
	$amount = (int) floor( (float) $price / max( 1000, (int) ( $opts['amount_step'] ?? 100000 ) ) ) * max( 1, (int) ( $opts['points_per_step'] ?? 1 ) );
	$mode   = (string) ( $opts['points_mode'] ?? 'amount' );
	if ( 'product' === $mode ) {
		return $own;
	}
	return 'hybrid' === $mode && $own > 0 ? $own : $amount;
}

/** Review summary paragraphs: free text plus the numbered pros and cons lists. */
function tno_pdp_summary( int $product_id ): array {
	$out  = array_filter( array_map( 'trim', preg_split( '/\R{2,}/u', (string) get_post_meta( $product_id, '_tno_ai_summary', true ) ) ) );
	$sets = array(
		'_tno_ai_pros' => 'نقاط قوت بر اساس دیدگاه‌ها:',
		'_tno_ai_cons' => 'نقاط ضعف بر اساس دیدگاه‌ها:',
	);
	foreach ( $sets as $key => $title ) {
		$items = array_values( array_filter( array_map( 'trim', preg_split( '/[,،]/u', (string) get_post_meta( $product_id, $key, true ) ) ) ) );
		foreach ( $items as $i => $item ) {
			$title .= ' ' . ( $i + 1 ) . '. ' . $item;
		}
		if ( $items ) {
			$out[] = $title;
		}
	}
	return array_values( $out );
}

/** Views of the last seven days. */
function tno_pdp_week_views( int $product_id ): int {
	$views = get_post_meta( $product_id, '_tno_daily_views', true );
	$from  = tno_local_date( 'Y-m-d', time() - 6 * DAY_IN_SECONDS );
	$total = 0;
	foreach ( is_array( $views ) ? $views : array() as $day => $count ) {
		$total += $day >= $from ? (int) $count : 0;
	}
	return $total;
}

/** Items of a product sold in the last seven days, from WooCommerce's own report tables. */
function tno_pdp_week_sales( int $product_id ): int {
	$key  = 'tno_week_sales_' . $product_id;
	$sold = get_transient( $key );
	if ( false === $sold ) {
		global $wpdb;
		$is_silent = $wpdb->suppress_errors();
		$sold      = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT SUM( p.product_qty ) FROM {$wpdb->prefix}wc_order_product_lookup p INNER JOIN {$wpdb->prefix}wc_order_stats o ON o.order_id = p.order_id
			WHERE p.product_id = %d AND p.date_created >= %s AND o.status IN ( 'wc-processing', 'wc-completed' )",
			$product_id,
			tno_local_date( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS )
		) );
		$wpdb->suppress_errors( $is_silent );
		set_transient( $key, $sold, HOUR_IN_SECONDS );
	}
	return (int) $sold;
}

/**
 * Which purchase box a product gets: call (no price), out (sold out), options (variable), free or buy.
 */
function tno_pdp_state( WC_Product $product, array $price ): string {
	if ( null === $price['price'] && ! $product->is_type( array( 'external', 'grouped' ) ) ) {
		return 'call';
	}
	if ( ! $product->is_in_stock() ) {
		return 'out';
	}
	if ( $product->is_type( 'variable' ) ) {
		return 'options';
	}
	return 0.0 === $price['price'] ? 'free' : 'buy';
}

/** Phone number of the shop's experts, for products without a price. */
function tno_pdp_call_phone(): string {
	return trim( (string) get_theme_mod( 'tno_pdp_call_phone', '' ) ) ?: trim( (string) get_theme_mod( 'footer_phone_1', '' ) );
}

/** A number as the target of a tel: link. */
function tno_pdp_tel( string $phone ): string {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', tno_account_to_latin_digits( $phone ) );
}

/**
 * Hex values of a colour attribute's options: option value => hex. Empty for other attributes, and when a colour
 * is unknown, because a wrong swatch is worse than a name.
 *
 * @return array<string, string>
 */
function tno_pdp_swatches( string $attribute, array $options ): array {
	$label    = wc_attribute_label( $attribute );
	$is_color = get_theme_mod( 'tno_plp_color_tax', 'pa_color' ) === $attribute || false !== mb_strpos( $label, 'رنگ' ) || false !== stripos( $label, 'color' );
	$swatches = array();
	foreach ( $is_color ? $options : array() as $option ) {
		$term = taxonomy_exists( $attribute ) ? get_term_by( 'slug', $option, $attribute ) : null;
		$hex  = $term ? sanitize_hex_color( (string) get_term_meta( $term->term_id, '_tno_color_hex', true ) ) : '';
		$hex  = $hex ?: tno_color_name_hex( $term ? $term->name : (string) $option );
		if ( ! $hex ) {
			return array();
		}
		$swatches[ (string) $option ] = $hex;
	}
	return $swatches;
}

/** The recorded prices as the dashed line of the design, oldest first. */
function tno_pdp_price_chart( array $history ): string {
	$prices = array_map( static fn( array $entry ): float => (float) $entry['price'], array_slice( $history, -10 ) );
	if ( 1 === count( $prices ) ) {
		$prices[] = $prices[0];
	}
	$low    = min( $prices );
	$range  = max( $prices ) - $low;
	$points = array();
	foreach ( $prices as $i => $value ) {
		$points[] = round( 64 + $i * 251 / ( count( $prices ) - 1 ), 1 ) . ',' . round( $range > 0 ? 229 - ( $value - $low ) / $range * 100 : 189.6, 1 );
	}
	$last = explode( ',', end( $points ) );
	$grid = '';
	foreach ( array( 120.3, 135.1, 149.2, 164, 179, 194, 209, 224, 239 ) as $y ) {
		$grid .= '<path d="M42 ' . $y . 'h320.3v.01"/>';
	}
	return '<svg class="tno-pdp-chart" viewBox="4 104 396 151" role="img" aria-label="نمودار تغییر قیمت"><defs><linearGradient id="tno-chart-grid" gradientUnits="userSpaceOnUse" x1="42" x2="362"><stop stop-color="#fff"/><stop offset=".52" stop-color="#edf1f8"/><stop offset="1" stop-color="#fff"/></linearGradient></defs>'
		. '<g stroke="url(#tno-chart-grid)" stroke-width=".75">' . $grid . '</g>'
		. '<polyline points="' . esc_attr( implode( ' ', $points ) ) . '" fill="none" stroke="#e80645" stroke-width="2.24" stroke-linecap="round" stroke-dasharray="7.4 7.4"/>'
		. '<circle cx="' . esc_attr( $last[0] ) . '" cy="' . esc_attr( $last[1] ) . '" r="6" fill="#e80645"/></svg>';
}

/** Counted by AJAX, so a page cache does not freeze the number. */
function tno_pdp_ajax_view(): void {
	check_ajax_referer( 'tno_pdp_nonce', 'nonce' );
	$id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	if ( 'product' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! tno_rate_limit_hit( 'pdp_view_' . $id, 1, HOUR_IN_SECONDS ) ) {
		wp_send_json_success();
	}
	$views = get_post_meta( $id, '_tno_daily_views', true );
	$views = is_array( $views ) ? $views : array();
	$today = tno_local_date( 'Y-m-d' );

	$views[ $today ] = (int) ( $views[ $today ] ?? 0 ) + 1;
	ksort( $views );
	update_post_meta( $id, '_tno_daily_views', array_slice( $views, -8, null, true ) );
	wp_send_json_success();
}
add_action( 'wp_ajax_tno_pdp_view', 'tno_pdp_ajax_view' );
add_action( 'wp_ajax_nopriv_tno_pdp_view', 'tno_pdp_ajax_view' );

/** Label next to a commenter's name. */
function tno_pdp_author_role( WP_Comment $comment ): string {
	if ( $comment->user_id && user_can( (int) $comment->user_id, 'edit_products' ) ) {
		return 'فروشگاه';
	}
	$verified = get_comment_meta( $comment->comment_ID, 'verified', true );
	if ( '' === $verified && $comment->user_id ) {
		$verified = wc_customer_bought_product( $comment->comment_author_email, (int) $comment->user_id, (int) $comment->comment_post_ID );
	}
	return $verified ? 'خریدار' : 'کاربر ناشناس';
}

/** Reviewer's picture. Gravatar is skipped: it adds a slow request to another server for every review. */
function tno_pdp_avatar( WP_Comment $comment ): string {
	$url = get_option( 'show_avatars' ) ? (string) get_avatar_url( $comment, array( 'size' => 66 ) ) : '';
	if ( $url && wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return '<img class="tno-pdp-avatar" src="' . esc_url( $url ) . '" width="33" height="31" loading="lazy" alt="">';
	}
	return '<span class="tno-pdp-avatar">' . tno_pdp_icon( 'user' ) . '</span>';
}

/** Dislike and like buttons. Target: a comment id, or "summary" for the product's review summary. */
function tno_pdp_votes( $target, int $likes, int $dislikes, string $class = '' ): string {
	$html = '<div class="tno-helpful-box tno-pdp-votes ' . esc_attr( $class ) . '">';
	foreach ( array( 'dislike' => array( 'thumbdown', 'مفید نبود', $dislikes ), 'like' => array( 'up', 'مفید بود', $likes ) ) as $type => $vote ) {
		$html .= '<button type="button" class="tno-pdp-vote js-vote-comment" data-id="' . esc_attr( $target ) . '" data-type="' . $type . '" aria-label="' . esc_attr( $vote[1] ) . '">' . tno_pdp_icon( $vote[0] ) . '<span class="tno-vote-count">' . (int) $vote[2] . '</span></button>';
	}
	return $html . '</div>';
}

/**
 * Reviews of a product for one sort option.
 *
 * @return array{items: WP_Comment[], total: int}
 */
function tno_pdp_get_reviews( int $product_id, string $sort, int $offset, int $limit ): array {
	$args = array(
		'post_id' => $product_id,
		'status'  => 'approve',
		'type'    => 'review',
		'parent'  => 0,
		'orderby' => 'comment_date_gmt',
		'order'   => 'DESC',
	);
	if ( 'buyers' === $sort ) {
		$args['meta_query'] = array( array( 'key' => 'verified', 'value' => 1 ) );
	} elseif ( 'photos' === $sort ) {
		$args['meta_query'] = array( array( 'key' => '_tno_review_images', 'compare' => 'EXISTS' ) );
	}
	if ( 'helpful' === $sort ) {
		$all = get_comments( $args );
		usort(
			$all,
			static function ( $a, $b ) {
				$difference = (int) get_comment_meta( $b->comment_ID, '_tno_likes', true ) <=> (int) get_comment_meta( $a->comment_ID, '_tno_likes', true );
				return $difference ?: strcmp( $b->comment_date_gmt, $a->comment_date_gmt );
			}
		);
		return array( 'items' => array_slice( $all, $offset, $limit ), 'total' => count( $all ) );
	}
	return array(
		'items' => get_comments( $args + array( 'number' => $limit, 'offset' => $offset ) ),
		'total' => (int) get_comments( $args + array( 'count' => true ) ),
	);
}

/** Text of the "show more" button. */
function tno_pdp_more_text( int $rest, string $noun ): string {
	return sprintf( 'مشاهده %s %s دیگر', tno_fa_num( $rest ), $noun );
}

/** Keeps a model number such as KD-49X7500H on one line. */
function tno_pdp_keep_model( string $name ): string {
	return preg_replace( '/(?<=[A-Za-z0-9])-(?=[A-Za-z0-9])/', "-\u{2060}", $name );
}

/** The theme has its own gallery, so WooCommerce's zoom, slider and lightbox scripts are not loaded with it. */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( ! is_product() ) {
			return;
		}
		foreach ( array( 'zoom', 'flexslider', 'photoswipe', 'photoswipe-ui-default', 'single-product' ) as $handle ) {
			wp_dequeue_script( $handle );
			wp_dequeue_script( 'wc-' . $handle );
		}
		wp_dequeue_style( 'photoswipe' );
		wp_dequeue_style( 'photoswipe-default-skin' );
		wp_dequeue_script( 'comment-reply' );
		// Used only by product lists.
		wp_dequeue_style( 'tno-plp-style' );
		wp_dequeue_script( 'tno-plp-script' );
		remove_action( 'wp_footer', 'woocommerce_photoswipe' );
	},
	99
);

/** The two weights of the title and most of the text above the fold. More preloads would delay the main image. */
add_action(
	'wp_head',
	static function (): void {
		if ( ! is_product() ) {
			return;
		}
		foreach ( array( 'YekanBakhFa-500', 'YekanBakhFa-800' ) as $font ) {
			echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/yekanbakh/webfonts/' . $font . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	},
	2
);
