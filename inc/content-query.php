<?php
/**
 * Which products or articles an Elementor widget shows: by category, tag, price, date and so on, or picked one by one.
 *
 * The controls are in inc/elementor/trait-tno-query.php; this file turns their values into a query and answers the
 * searches of the picker in the editor.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

/** Positive IDs from an array or a single value, in their order. */
function tno_query_ids( $value ): array {
	return array_values( array_unique( array_filter( array_map( 'absint', is_array( $value ) ? $value : array( $value ) ) ) ) );
}

/**
 * Query arguments of a choice.
 *
 * @param array $choice type (product|post), source (filter|pick), ids, cats, tags, brands, labels, attrs, relation,
 *                      not_cats, not_ids, on_sale, featured, in_stock, min_price, max_price, authors, date, from, to, order.
 */
function tno_query_args( array $choice ): array {
	$is_product = 'post' !== ( $choice['type'] ?? 'product' );
	$get        = static fn( string $key ) => $choice[ $key ] ?? '';
	$ids        = static fn( string $key ): array => tno_query_ids( $choice[ $key ] ?? array() );
	$args       = array(
		'post_type'           => $is_product ? 'product' : 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
	);

	if ( 'pick' === $get( 'source' ) ) {
		// Post 0 does not exist: an empty choice shows nothing instead of everything.
		return $args + array( 'post__in' => $ids( 'ids' ) ?: array( 0 ), 'orderby' => 'post__in' );
	}

	$cat_tax = $is_product ? 'product_cat' : 'category';
	$groups  = array( $cat_tax => $ids( 'cats' ), ( $is_product ? 'product_tag' : 'post_tag' ) => $ids( 'tags' ) );
	if ( $is_product ) {
		$groups['tno_product_label'] = $ids( 'labels' );
		// Brands and attributes can come from several taxonomies.
		foreach ( array_merge( $ids( 'brands' ), $ids( 'attrs' ) ) as $term_id ) {
			$term = get_term( $term_id );
			if ( $term instanceof WP_Term ) {
				$groups[ $term->taxonomy ][] = $term_id;
			}
		}
	}

	$include = array();
	foreach ( array_filter( $groups ) as $taxonomy => $terms ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			$include[] = array( 'taxonomy' => $taxonomy, 'terms' => $terms );
		}
	}
	$tax_query = array();
	if ( $include ) {
		$tax_query[] = array( 'relation' => 'any' === $get( 'relation' ) ? 'OR' : 'AND' ) + $include;
	}
	if ( $ids( 'not_cats' ) ) {
		$tax_query[] = array( 'taxonomy' => $cat_tax, 'terms' => $ids( 'not_cats' ), 'operator' => 'NOT IN' );
	}

	if ( $is_product ) {
		$visibility = wc_get_product_visibility_term_ids();
		$hidden     = array( $visibility['exclude-from-catalog'] ?? 0 );
		if ( 'yes' === $get( 'in_stock' ) || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hidden[] = $visibility['outofstock'] ?? 0;
		}
		if ( array_filter( $hidden ) ) {
			$tax_query[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array_filter( $hidden ), 'operator' => 'NOT IN' );
		}
		if ( 'yes' === $get( 'featured' ) ) {
			$tax_query[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array( $visibility['featured'] ?? 0 ) );
		}
		if ( 'yes' === $get( 'on_sale' ) ) {
			$args['post__in'] = array_values( array_diff( tno_query_ids( wc_get_product_ids_on_sale() ), $ids( 'not_ids' ) ) ) ?: array( 0 );
		}

		foreach ( array( 'min_price' => '>=', 'max_price' => '<=' ) as $key => $compare ) {
			if ( is_numeric( $get( $key ) ) ) {
				$args['meta_query'][] = array( 'key' => '_price', 'value' => (float) $get( $key ), 'compare' => $compare, 'type' => 'DECIMAL(20,2)' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			}
		}
		if ( count( $args['meta_query'] ?? array() ) > 1 ) {
			// One condition, so that a single price of a variable product has to be inside the range.
			$args['meta_query'] = array( array( 'key' => '_price', 'value' => array( (float) $get( 'min_price' ), (float) $get( 'max_price' ) ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(20,2)' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
	} elseif ( $ids( 'authors' ) ) {
		$args['author__in'] = $ids( 'authors' );
	}

	if ( $tax_query ) {
		$args['tax_query'] = array( 'relation' => 'AND' ) + $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
	if ( $ids( 'not_ids' ) && ! isset( $args['post__in'] ) ) {
		$args['post__not_in'] = $ids( 'not_ids' ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
	}

	$date = (string) $get( 'date' );
	if ( 'custom' === $date ) {
		$range = array_filter( array(
			'after'  => tno_jalali_to_gregorian( (string) $get( 'from' ) ),
			'before' => tno_jalali_to_gregorian( (string) $get( 'to' ) ),
		) );
		if ( $range ) {
			$args['date_query'] = array( $range + array( 'inclusive' => true ) );
		}
	} elseif ( (int) $date > 0 ) {
		$args['date_query'] = array( array( 'after' => tno_local_date( 'Y-m-d', time() - (int) $date * DAY_IN_SECONDS ), 'inclusive' => true ) );
	}

	$orders = array(
		'oldest'   => array( 'date' => 'ASC' ),
		'modified' => array( 'modified' => 'DESC' ),
		'comments' => array( 'comment_count' => 'DESC', 'date' => 'DESC' ),
		'title'    => array( 'title' => 'ASC' ),
		'random'   => 'rand',
	);
	$args['orderby'] = $orders[ $get( 'order' ) ] ?? array( 'date' => 'DESC', 'ID' => 'DESC' );

	return $args;
}

/** Run the query of a choice; $count is ignored for items picked one by one. */
function tno_content_query( array $choice, int $count ): WP_Query {
	$args = tno_query_args( $choice ) + array(
		'posts_per_page' => 'pick' === ( $choice['source'] ?? '' ) ? -1 : max( 1, $count ),
		'no_found_rows'  => true,
	);

	// WooCommerce sorts by these through its own product table.
	$sorts = array( 'sales' => array( 'popularity', 'DESC' ), 'rating' => array( 'rating', 'DESC' ), 'price_asc' => array( 'price', 'ASC' ), 'price_desc' => array( 'price', 'DESC' ) );
	$sort  = 'product' === $args['post_type'] && 'pick' !== ( $choice['source'] ?? '' ) ? ( $sorts[ $choice['order'] ?? '' ] ?? null ) : null;
	if ( $sort ) {
		$args = array_merge( $args, WC()->query->get_catalog_ordering_args( ...$sort ) );
	}
	$query = new WP_Query( $args );
	if ( $sort ) {
		WC()->query->remove_ordering_args();
	}
	return $query;
}

/** Limit other query arguments (such as the filters of the shop page) to the products of a choice. */
function tno_query_limit( array $args, array $choice ): array {
	$limit = tno_query_args( $choice );
	foreach ( array( 'tax_query', 'meta_query' ) as $key ) {
		if ( ! empty( $limit[ $key ] ) ) {
			$args[ $key ] = empty( $args[ $key ] ) ? $limit[ $key ] : array( 'relation' => 'AND', $limit[ $key ], $args[ $key ] );
		}
	}
	if ( isset( $limit['post__in'] ) ) {
		$args['post__in'] = isset( $args['post__in'] ) ? ( array_values( array_intersect( $limit['post__in'], $args['post__in'] ) ) ?: array( 0 ) ) : $limit['post__in'];
	} elseif ( isset( $limit['post__not_in'], $args['post__in'] ) ) {
		$args['post__in'] = array_values( array_diff( $args['post__in'], $limit['post__not_in'] ) ) ?: array( 0 );
	} elseif ( isset( $limit['post__not_in'] ) ) {
		$args['post__not_in'] = $limit['post__not_in'];
	}
	if ( isset( $limit['date_query'] ) ) {
		$args['date_query'] = $limit['date_query'];
	}
	return $args;
}

/** A choice as signed text, so that the browser can send it back with its AJAX filters but cannot change it. */
function tno_query_sign( array $choice ): string {
	$text = base64_encode( (string) wp_json_encode( $choice ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	return $text . '.' . wp_hash( 'tno_query|' . $text );
}

function tno_query_unsign( string $signed ): array {
	list( $text, $hash ) = array_pad( explode( '.', $signed, 2 ), 2, '' );
	if ( '' === $text || ! hash_equals( wp_hash( 'tno_query|' . $text ), $hash ) ) {
		return array();
	}
	return (array) json_decode( (string) base64_decode( $text, true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
}

/* ==========================================================================
   The picker in the Elementor editor
   ========================================================================== */

/** Taxonomies behind a kind of picker, such as «attribute» or «term:product_cat». */
function tno_query_taxonomies( string $kind ): array {
	if ( 0 === strpos( $kind, 'term:' ) ) {
		$names = array( substr( $kind, 5 ) );
	} elseif ( 'brand' === $kind ) {
		$names = array( 'product_brand', (string) get_theme_mod( 'tno_plp_brand_tax', 'pa_brand' ) );
	} elseif ( 'attribute' === $kind && function_exists( 'wc_get_attribute_taxonomy_names' ) ) {
		$names = wc_get_attribute_taxonomy_names();
	} else {
		return array();
	}
	return array_values( array_unique( array_filter( $names, 'taxonomy_exists' ) ) );
}

/** The name of a term with its parents, or with its attribute. */
function tno_query_term_label( WP_Term $term, string $kind ): string {
	if ( 'attribute' === $kind ) {
		return wc_attribute_label( $term->taxonomy ) . ': ' . $term->name;
	}
	$path = array( $term->name );
	foreach ( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) as $parent_id ) {
		$parent = get_term( $parent_id, $term->taxonomy );
		if ( $parent instanceof WP_Term ) {
			array_unshift( $path, $parent->name );
		}
	}
	return implode( ' ← ', $path );
}

/**
 * Items for the picker: the ones with these IDs, or a page of search results.
 *
 * @return array<int, array{id: string, text: string}>
 */
function tno_query_items( string $kind, string $search, array $ids, int $page ): array {
	$per_page = 30;
	$items    = array();

	if ( 'user' === $kind ) {
		$args = array( 'capability' => array( 'edit_posts' ), 'fields' => array( 'ID', 'display_name' ), 'number' => $per_page, 'paged' => $page, 'orderby' => 'display_name' );
		if ( $ids ) {
			$args = array( 'include' => $ids, 'fields' => array( 'ID', 'display_name' ) );
		} elseif ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'display_name', 'user_login', 'user_nicename' );
		}
		foreach ( get_users( $args ) as $user ) {
			$items[] = array( 'id' => (string) $user->ID, 'text' => $user->display_name );
		}
		return $items;
	}

	if ( 'product' === $kind || 'post' === $kind ) {
		$args = array( 'post_type' => $kind, 'post_status' => 'publish', 'posts_per_page' => $per_page, 'paged' => $page, 'ignore_sticky_posts' => true, 'no_found_rows' => true );
		if ( $ids ) {
			$args = array( 'post__in' => $ids, 'posts_per_page' => -1, 'post_status' => 'any', 'paged' => 1 ) + $args;
		} elseif ( 'product' === $kind && '' !== $search ) {
			// WooCommerce's own search also finds SKUs and IDs.
			$found            = tno_query_ids( WC_Data_Store::load( 'product' )->search_products( $search, '', false, false, 300 ) );
			$args['post__in'] = $found ?: array( 0 );
		} elseif ( ctype_digit( $search ) ) {
			$args['post__in'] = array( (int) $search );
		} elseif ( '' !== $search ) {
			$args['s'] = $search;
		}
		foreach ( ( new WP_Query( $args ) )->posts as $post ) {
			$sku     = 'product' === $kind ? (string) get_post_meta( $post->ID, '_sku', true ) : '';
			$items[] = array( 'id' => (string) $post->ID, 'text' => ( get_the_title( $post ) ?: 'بدون عنوان' ) . ( '' !== $sku ? " ($sku)" : '' ) . ( 'publish' === $post->post_status ? '' : ' — منتشر نشده' ) );
		}
		return $items;
	}

	$taxonomies = tno_query_taxonomies( $kind );
	if ( ! $taxonomies ) {
		return array();
	}
	$args = array( 'taxonomy' => $taxonomies, 'hide_empty' => false );
	$args += $ids ? array( 'include' => $ids ) : array( 'search' => $search, 'number' => $per_page, 'offset' => ( $page - 1 ) * $per_page );
	foreach ( (array) get_terms( $args ) as $term ) {
		if ( $term instanceof WP_Term ) {
			$items[] = array( 'id' => (string) $term->term_id, 'text' => tno_query_term_label( $term, $kind ) );
		}
	}
	return $items;
}

add_action( 'wp_ajax_tno_query_items', function (): void {
	check_ajax_referer( 'tno_query_items', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( null, 403 );
	}

	$text  = static fn( string $key ): string => isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	$kind  = $text( 'kind' );
	$ids   = tno_query_ids( array_slice( explode( ',', $text( 'ids' ) ), 0, 500 ) );
	$items = tno_query_items( $kind, $text( 'search' ), $ids, max( 1, (int) $text( 'page' ) ) );
	foreach ( $items as &$item ) {
		$item['text'] = html_entity_decode( wp_strip_all_tags( $item['text'] ), ENT_QUOTES, 'UTF-8' );
	}
	wp_send_json_success( array( 'results' => $items, 'more' => ! $ids && count( $items ) >= 30 ) );
} );
