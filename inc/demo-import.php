<?php
/**
 * Finishes what the WordPress importer leaves open when it reads demo/trendino-demo.xml.
 *
 * Loaded on `import_start` only. The importer gives every item a new ID and does not follow the IDs inside product
 * galleries, category pictures, article blocks and links, so those are connected here. Everything is marked with
 * `_tno_demo*` meta: other import files stay untouched, and importing the demo again repairs an unfinished import, or
 * one that was done before this file was part of the theme.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Address of the demo pictures in the file. They ship with the theme, so nothing has to be downloaded. */
const TNO_DEMO_IMAGES = 'https://raw.githubusercontent.com/mojtabagh0098/trendino/main/demo/images/';

final class TNO_Demo_Import {
	/** @var array<int, int> ID in the file => ID on this site */
	private array $ids = [];

	public function register(): void {
		add_filter( 'wp_import_terms', [ $this, 'create_attributes' ] );
		add_filter( 'wp_import_term_meta', [ $this, 'term_meta' ], 10, 2 );
		add_filter( 'wp_import_existing_post', [ $this, 'existing_post' ], 10, 2 );
		add_filter( 'wp_import_post_data_processed', [ $this, 'post_data' ], 10, 2 );
		add_filter( 'wp_import_post_meta', [ $this, 'post_meta' ], 10, 3 );
		add_filter( 'pre_http_request', [ $this, 'local_image' ], 10, 3 );
		add_action( 'import_end', [ $this, 'finish' ] );
	}

	/**
	 * Product attributes must exist before their terms are read. Their names are in the file as term meta.
	 *
	 * @param array<int, array<string, mixed>> $terms
	 */
	public function create_attributes( $terms ) {
		if ( ! function_exists( 'wc_create_attribute' ) ) {
			return $terms;
		}
		foreach ( (array) $terms as $term ) {
			$label = $this->meta_value( $term['termmeta'] ?? [], '_tno_demo_attribute' );
			$taxonomy = (string) $term['term_taxonomy'];
			if ( taxonomy_exists( $taxonomy ) ) {
				$this->repair_term( $taxonomy, $term, $label );
				continue;
			}
			if ( $label === null ) {
				continue;
			}
			wc_create_attribute( [
				'name'         => (string) $label,
				'slug'         => substr( $taxonomy, 3 ),
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			] );
			register_taxonomy( $taxonomy, [ 'product' ], [ 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ] );
		}
		return $terms;
	}

	/**
	 * Without this file the importer creates attributes that are named after their slug and terms without their colour.
	 *
	 * @param array<string, mixed> $term
	 */
	private function repair_term( string $taxonomy, array $term, ?string $label ): void {
		$attribute = $label !== null ? wc_get_attribute( wc_attribute_taxonomy_id_by_name( $taxonomy ) ) : null;
		if ( $attribute && $attribute->name === substr( $taxonomy, 3 ) ) {
			wc_update_attribute( $attribute->id, [ 'name' => $label ] );
		}
		$existing = get_term_by( 'slug', $term['slug'], $taxonomy );
		foreach ( $existing ? $this->term_meta( $term['termmeta'] ?? [], $existing->term_id ) : [] as $row ) {
			add_term_meta( $existing->term_id, $row['key'], wp_slash( $row['value'] ), true );
		}
	}

	/** The attribute name has done its work, and a second import must not add the same meta twice. */
	public function term_meta( $meta, $term_id ) {
		return array_values( array_filter(
			(array) $meta,
			static fn( $row ): bool => $row['key'] !== '_tno_demo_attribute' && ! metadata_exists( 'term', (int) $term_id, $row['key'] )
		) );
	}

	/** WooCommerce rewrites the titles of variations and owners rename items, so earlier imports are found by their ID in the file. */
	public function existing_post( $existing, $post ) {
		$ref = $this->meta_value( $post['postmeta'] ?? [], '_tno_demo_id' );
		if ( $ref === null ) {
			return $existing;
		}
		$found = get_posts( [
			'post_type'        => $post['post_type'],
			'post_status'      => 'any',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
			'meta_key'         => '_tno_demo_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => (string) $ref, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		] );
		return $found[0] ?? 0;
	}

	/** The IDs in the file are high on purpose; the site should go on counting from its own. */
	public function post_data( $data, $post ) {
		if ( $this->meta_value( $post['postmeta'] ?? [], '_tno_demo_id' ) !== null ) {
			unset( $data['import_id'] );
		}
		return $data;
	}

	public function post_meta( $meta, $post_id, $post ) {
		if ( $this->meta_value( (array) $meta, '_tno_demo_id' ) === null ) {
			return $meta;
		}
		$this->ids[ (int) $post['post_id'] ] = (int) $post_id;

		// The importer adds all meta again to items that exist already. Prices of variable products are rebuilt later.
		foreach ( get_post_meta( (int) $post_id ) as $key => $values ) {
			if ( $key !== '_price' && count( $values ) > 1 && count( array_unique( $values ) ) === 1 ) {
				delete_post_meta( (int) $post_id, $key );
				add_post_meta( (int) $post_id, $key, wp_slash( maybe_unserialize( $values[0] ) ), true );
			}
		}

		// Meta of an earlier import stays as it is.
		$meta = array_values( array_filter( (array) $meta, static fn( $row ): bool => ! metadata_exists( 'post', (int) $post_id, $row['key'] ) ) );
		if ( ! function_exists( 'get_woocommerce_currency' ) || ! in_array( $post['post_type'], [ 'product', 'product_variation' ], true ) ) {
			return $meta;
		}

		// The prices in the file are in Toman.
		$currency = get_woocommerce_currency();
		$rial     = $currency === 'IRR';
		foreach ( $meta as &$row ) {
			if ( in_array( $row['key'], [ '_price', '_regular_price', '_sale_price' ], true ) && $rial && $row['value'] !== '' ) {
				$row['value'] = (string) ( 10 * (int) $row['value'] );
			}
			if ( $row['key'] === '_tno_price_history' ) {
				$history = maybe_unserialize( $row['value'] );
				foreach ( is_array( $history ) ? $history : [] as $i => $entry ) {
					$history[ $i ]['currency'] = $currency;
					if ( $rial ) {
						$history[ $i ]['price']   = (string) ( 10 * (int) $entry['price'] );
						$history[ $i ]['regular'] = (string) ( 10 * (int) $entry['regular'] );
					}
				}
				$row['value'] = maybe_serialize( $history );
			}
		}
		unset( $row );
		return $meta;
	}

	/** Reads a demo picture from the theme folder instead of downloading it. */
	public function local_image( $response, $args, $url ) {
		if ( $response !== false || empty( $args['filename'] ) || ! str_starts_with( (string) $url, TNO_DEMO_IMAGES ) ) {
			return $response;
		}
		$file = get_template_directory() . '/demo/images/' . sanitize_file_name( basename( (string) $url ) );
		if ( ! is_readable( $file ) || ! copy( $file, $args['filename'] ) ) {
			return $response;
		}
		return [
			'headers'  => new WpOrg\Requests\Utility\CaseInsensitiveDictionary( [ 'content-length' => (string) filesize( $file ), 'content-type' => 'image/webp' ] ),
			'body'     => '',
			'response' => [ 'code' => 200, 'message' => 'OK' ],
			'cookies'  => [],
			'filename' => $args['filename'],
		];
	}

	public function finish(): void {
		if ( ! $this->ids ) {
			return;
		}
		$this->connect_terms();
		$this->connect_comments();
		if ( function_exists( 'wc_get_product' ) ) {
			// Parents read the stock of their variations, so these come first.
			foreach ( $this->ids as $post_id ) {
				if ( get_post_type( $post_id ) === 'product_variation' ) {
					$this->connect_variation( $post_id );
				}
			}
		}
		foreach ( $this->ids as $post_id ) {
			$type = get_post_type( $post_id );
			if ( $type === 'post' || $type === 'product' ) {
				$this->connect_content( $post_id );
			}
			if ( $type === 'product' && function_exists( 'wc_get_product' ) ) {
				$this->connect_product( $post_id );
			}
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
			wc_recount_all_terms();
		}
		$this->ids = [];
	}

	private function connect_terms(): void {
		$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'meta_key' => '_tno_demo_thumb' ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		foreach ( is_array( $terms ) ? $terms : [] as $term ) {
			$image = $this->ids[ (int) get_term_meta( $term->term_id, '_tno_demo_thumb', true ) ] ?? 0;
			if ( $image && ! get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
				update_term_meta( $term->term_id, 'thumbnail_id', $image );
			}
		}
	}

	private function connect_comments(): void {
		$user_id = current_user_can( 'edit_products' ) ? get_current_user_id() : 0;
		$find    = static fn( string $key ): array => get_comments( [ 'meta_key' => $key, 'type' => 'all', 'status' => 'all', 'fields' => 'ids' ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key

		// Answers of the shop get the user who runs the import, which shows them as «فروشگاه».
		foreach ( $user_id ? $find( '_tno_demo_shop' ) : [] as $comment_id ) {
			if ( ! (int) get_comment( $comment_id )->user_id ) {
				wp_update_comment( [ 'comment_ID' => $comment_id, 'user_id' => $user_id ] );
			}
		}
		foreach ( $find( '_tno_demo_photos' ) as $comment_id ) {
			$photos = wp_parse_id_list( get_comment_meta( (int) $comment_id, '_tno_demo_photos', true ) );
			$urls   = array_filter( array_map( fn( int $id ) => wp_get_attachment_image_url( $this->ids[ $id ] ?? 0, 'large' ), $photos ) );
			if ( $urls ) {
				update_comment_meta( (int) $comment_id, '_tno_review_images', array_values( $urls ) );
				delete_comment_meta( (int) $comment_id, '_tno_demo_photos' );
			}
		}
	}

	/** Pictures of blocks and links to other demo items. */
	private function connect_content( int $post_id ): void {
		$old  = (string) get_post_field( 'post_content', $post_id, 'raw' );
		$id   = fn( string $number ): int => $this->ids[ (int) $number ] ?? 0;
		$text = preg_replace_callback(
			'~(wp-image-|<!-- wp:image \{"id":)(\d+)~',
			static fn( array $m ): string => $m[1] . ( $id( $m[2] ) ?: $m[2] ),
			$old
		);
		$text = preg_replace_callback(
			'~https?://[^\s"\'<>]*/\?p=(\d+)~',
			static fn( array $m ): string => $id( $m[1] ) ? (string) get_permalink( $id( $m[1] ) ) : $m[0],
			(string) $text
		);
		if ( $text && $text !== $old ) {
			wp_update_post( wp_slash( [ 'ID' => $post_id, 'post_content' => $text ] ) );
		}
	}

	/** Setting the stock is a real change, which makes WooCommerce fill its lookup table. */
	private function connect_variation( int $post_id ): void {
		$demo      = get_post_meta( $post_id, '_tno_demo', true );
		$variation = wc_get_product( $post_id );
		if ( is_array( $demo ) && isset( $demo['stock'] ) && $variation && null === $variation->get_stock_quantity( 'edit' ) ) {
			$variation->set_stock_quantity( (int) $demo['stock'] );
			$variation->save();
		}
	}

	private function connect_product( int $post_id ): void {
		$demo = get_post_meta( $post_id, '_tno_demo', true );
		$map  = fn( $list ): array => array_values( array_filter( array_map( fn( $id ) => $this->ids[ (int) $id ] ?? 0, (array) $list ) ) );
		if ( ! is_array( $demo ) ) {
			return;
		}
		if ( get_term_by( 'slug', 'variable', 'product_type' ) && has_term( 'variable', 'product_type', $post_id ) ) {
			WC_Product_Variable::sync( $post_id );
		}
		clean_post_cache( $post_id );
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		// A changed prop also makes WooCommerce fill its lookup table, which sorting and filters read.
		$product->set_gallery_image_ids( $map( $demo['gallery'] ?? [] ) );
		$product->set_upsell_ids( $map( $demo['up'] ?? [] ) );
		$product->set_cross_sell_ids( $map( $demo['cross'] ?? [] ) );
		if ( ! $product->get_total_sales() ) {
			$product->set_total_sales( (int) ( $demo['sales'] ?? 0 ) );
		}
		$product->save();

		if ( ! empty( $demo['views'] ) && ! metadata_exists( 'post', $post_id, '_tno_daily_views' ) ) {
			$views = [];
			for ( $day = 6; $day >= 0; $day-- ) {
				$views[ tno_local_date( 'Y-m-d', time() - $day * DAY_IN_SECONDS ) ] = (int) ceil( $demo['views'] / 7 );
			}
			update_post_meta( $post_id, '_tno_daily_views', $views );
		}
		delete_transient( 'tno_criteria_avg_' . $post_id );
	}

	/** @return mixed Value of a meta row in the file, or null. */
	private function meta_value( $rows, string $key ) {
		foreach ( (array) $rows as $row ) {
			if ( ( $row['key'] ?? '' ) === $key ) {
				return $row['value'];
			}
		}
		return null;
	}
}

( new TNO_Demo_Import() )->register();
