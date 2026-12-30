<?php
/**
 * Pictures of the Elementor widgets.
 *
 * A widget knows how wide it shows a picture. tno_image() passes that on, so that a phone loads a small copy instead
 * of the uploaded original, and it marks the first big picture of a page as the one to load before everything else.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A width between the ones of WordPress (300 and 768): two cards beside each other on a phone. */
add_action( 'after_setup_theme', function (): void {
	add_image_size( 'tno-480', 480, 0 );
}, 20 );

/** Address of a file of this site in the scheme of the site. Old Elementor pages still carry http:// addresses. */
function tno_own_url( string $url ): string {
	if ( 0 === strpos( $url, 'http://' ) && 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) && 0 === stripos( $url, 'http://' . wp_parse_url( home_url(), PHP_URL_HOST ) . '/' ) ) {
		return 'https://' . substr( $url, 7 );
	}
	return $url;
}

/**
 * Attachment behind the value of an Elementor picture field, or 0.
 *
 * The id alone is not enough: in a page that came from another site it can belong to a different picture here.
 *
 * @param array|string $media
 */
function tno_media_id( $media ): int {
	$url  = is_array( $media ) ? (string) ( $media['url'] ?? '' ) : (string) $media;
	$id   = is_array( $media ) ? (int) ( $media['id'] ?? 0 ) : 0;
	$base = static fn( string $address ): string => (string) preg_replace( '~(-\d+x\d+|-scaled)?\.\w+$~', '', wp_basename( (string) strtok( $address, '?' ) ) );

	if ( $id && wp_attachment_is_image( $id ) && ( '' === $url || $base( $url ) === $base( (string) wp_get_attachment_url( $id ) ) ) ) {
		return $id;
	}
	if ( '' === $url || false === strpos( $url, (string) wp_parse_url( content_url( '/uploads/' ), PHP_URL_PATH ) ) ) {
		return 0;
	}
	$key   = 'tno_media_' . md5( $url );
	$found = get_transient( $key );
	if ( false === $found ) {
		$found = attachment_url_to_postid( $url ) ?: attachment_url_to_postid( (string) preg_replace( '~-\d+x\d+(\.\w+)$~', '$1', $url ) );
		set_transient( $key, $found, WEEK_IN_SECONDS );
	}
	return (int) $found;
}

/**
 * <img> of a picture chosen in a widget.
 *
 * @param array|string $media Value of the field.
 * @param array        $args  sizes:   width on screen, one CSS length or [ phone, tablet, desktop ]
 *                            alt, class
 *                            lead:    the picture people see first; loaded before all others
 *                            eager:   visible at once, but not the first
 *                            natural: the CSS leaves the width to the picture (width: auto)
 */
function tno_image( $media, array $args = array() ): string {
	$url = tno_own_url( is_array( $media ) ? (string) ( $media['url'] ?? '' ) : (string) $media );
	$id  = tno_media_id( $media );
	if ( '' === $url && ! $id ) {
		return '';
	}
	$lead = ! empty( $args['lead'] );
	$attr = array(
		'src'      => $url,
		'alt'      => (string) ( $args['alt'] ?? '' ),
		'class'    => trim( (string) ( $args['class'] ?? '' ) . ( empty( $args['natural'] ) ? '' : ' tno-natural' ) ),
		'loading'  => $lead || ! empty( $args['eager'] ) ? 'eager' : 'lazy',
		'decoding' => 'async',
	);
	if ( 'eager' === $attr['loading'] ) {
		// «auto» also tells Elementor not to pick this one as the most important picture.
		$attr['fetchpriority'] = $lead ? 'high' : 'auto';
	}

	$source = $id ? wp_get_attachment_image_src( $id, 'large' ) : false;
	if ( $source && $source[1] > 1 ) {
		$attr['src']    = tno_own_url( $source[0] );
		$attr['width']  = $source[1];
		$attr['height'] = $source[2];
		$set            = wp_get_attachment_image_srcset( $id, 'large' );
		if ( $set ) {
			$full           = (int) ( wp_get_attachment_metadata( $id )['width'] ?? $source[1] );
			$widths         = array_values( (array) ( $args['sizes'] ?? '100vw' ) );
			$media_queries  = 3 === count( $widths ) ? array( '(max-width: 767px) ', '(max-width: 1024px) ', '' ) : array( '' );
			$attr['srcset'] = $set;
			// Never wider than the picture itself, or a small one would be blown up.
			$attr['sizes']  = implode( ', ', array_map( static fn( string $query, string $width ): string => $query . 'min(' . $width . ', ' . $full . 'px)', $media_queries, array_slice( $widths, 0, count( $media_queries ) ) ) );
		}
	} elseif ( '' !== $url ) {
		$size = tno_local_image_size( $url );
		if ( $size ) {
			list( $attr['width'], $attr['height'] ) = $size;
		}
	}

	$html = '<img';
	foreach ( $attr as $name => $value ) {
		if ( '' !== (string) $value || 'alt' === $name ) {
			$html .= ' ' . $name . '="' . ( 'src' === $name ? esc_url( $value ) : esc_attr( (string) $value ) ) . '"';
		}
	}
	return $html . '>';
}

/** Width and height of a picture inside wp-content that is not in the media library. */
function tno_local_image_size( string $url ): array {
	static $known = array();
	if ( ! isset( $known[ $url ] ) ) {
		$base = content_url( '/' );
		$file = 0 === strpos( set_url_scheme( $url, 'https' ), set_url_scheme( $base, 'https' ) )
			? WP_CONTENT_DIR . '/' . rawurldecode( (string) strtok( substr( set_url_scheme( $url, 'https' ), strlen( set_url_scheme( $base, 'https' ) ) ), '?' ) )
			: '';
		$size = $file && false === strpos( $file, '..' ) && is_file( $file ) ? wp_getimagesize( $file ) : false;

		$known[ $url ] = $size && $size[0] ? array( $size[0], $size[1] ) : array();
	}
	return $known[ $url ];
}

/** Is this the first widget with a big picture on the page? Its picture is most likely what people wait for. */
function tno_is_lead_widget( \Elementor\Widget_Base $widget ): bool {
	static $first = null;
	$first = $first ?? $widget->get_id();
	return $first === $widget->get_id();
}

/**
 * WordPress puts «auto» in front of the sizes of lazy pictures. That only works where the CSS sets the width; one with
 * width: auto would be drawn at a made-up size.
 */
add_filter( 'the_content', function ( $content ) {
	return false === strpos( (string) $content, 'tno-natural' ) ? $content : preg_replace_callback(
		'~<img\b[^>]*\btno-natural\b[^>]*>~',
		static fn( array $tag ): string => (string) preg_replace( '~\bsizes=(["\'])auto,\s*~', 'sizes=$1', $tag[0] ),
		$content
	);
}, 13 );
