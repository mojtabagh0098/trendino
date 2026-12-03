<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Stories CSS & JS assets so Elementor can load them on demand.
 */
add_action( 'wp_enqueue_scripts', function (): void {
	$theme_uri  = get_template_directory_uri();
	$theme_path = get_template_directory();

	$css_path = $theme_path . '/assets/css/tno-stories.css';
	$js_path  = $theme_path . '/assets/js/tno-stories.js';

	wp_register_style(
		'tno-stories-style',
		$theme_uri . '/assets/css/tno-stories.css',
		array( 'style' ),
		file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0.0'
	);

	wp_register_script(
		'tno-stories-script',
		$theme_uri . '/assets/js/tno-stories.js',
		array(),
		file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0',
		true
	);

	wp_localize_script( 'tno-stories-script', 'tnoStoriesConfig', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'tno_stories_nonce' ),
		'i18n'    => array(
			'commentPlaceholder' => 'نظر خود را بنویسید...',
			'submitBtn'          => 'ثبت',
			'submitting'         => '...',
			'commentSaved'       => 'نظر شما ثبت شد',
			'linkCopied'         => 'لینک کپی شد',
			'emptyComments'      => 'هنوز دیدگاهی برای این استوری ثبت نشده است.',
		),
	) );
}, 20 );

/**
 * Retrieve saved engagement state (likes/shares deltas & comments) for a story key.
 *
 * @return array{likes_delta: int, shares_delta: int, comments: list<array{author: string, date: string, text: string}>}
 */
function tno_stories_get_saved_state( string $story_key ): array {
	$all = get_option( 'tno_stories_engagement', array() );
	if ( ! is_array( $all ) || empty( $all[ $story_key ] ) || ! is_array( $all[ $story_key ] ) ) {
		return array(
			'likes_delta'  => 0,
			'shares_delta' => 0,
			'comments'     => array(),
		);
	}

	$entry = $all[ $story_key ];
	return array(
		'likes_delta'  => (int) ( $entry['likes_delta'] ?? 0 ),
		'shares_delta' => (int) ( $entry['shares_delta'] ?? 0 ),
		'comments'     => is_array( $entry['comments'] ?? null ) ? array_values( $entry['comments'] ) : array(),
	);
}

/**
 * Parse optional seed comments text lines ("Author | Date | Comment" or plain comment text).
 *
 * @return list<array{author: string, date: string, text: string}>
 */
function tno_stories_parse_seed_comments( string $raw ): array {
	$raw = trim( $raw );
	if ( $raw === '' ) {
		return array();
	}

	$lines = preg_split( '/\r\n|\r|\n/', $raw ) ?: array();
	$out   = array();

	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( $line === '' ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line, 3 ) );
		if ( count( $parts ) === 3 ) {
			$out[] = array(
				'author' => $parts[0] !== '' ? $parts[0] : 'کاربر ترندینو',
				'date'   => $parts[1],
				'text'   => $parts[2],
			);
		} elseif ( count( $parts ) === 2 ) {
			$out[] = array(
				'author' => $parts[0] !== '' ? $parts[0] : 'کاربر ترندینو',
				'date'   => '',
				'text'   => $parts[1],
			);
		} else {
			$out[] = array(
				'author' => 'کاربر ترندینو',
				'date'   => '',
				'text'   => $line,
			);
		}
	}

	return $out;
}

/**
 * AJAX: Handle Story Like, Share & Comment submissions.
 */
function tno_ajax_story_interact(): void {
	check_ajax_referer( 'tno_stories_nonce', 'nonce' );

	if ( ! tno_rate_limit_hit( 'story_interact', 60, 10 * MINUTE_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.' ), 429 );
	}

	$story_key = sanitize_key( wp_unslash( $_POST['story_key'] ?? '' ) );
	$op        = sanitize_key( wp_unslash( $_POST['op'] ?? '' ) );

	if ( $story_key === '' || strlen( $story_key ) > 100 ) {
		wp_send_json_error( array( 'message' => 'شناسه استوری نامعتبر است.' ), 400 );
	}

	if ( ! in_array( $op, array( 'like', 'share', 'comment' ), true ) ) {
		wp_send_json_error( array( 'message' => 'عملیات نامعتبر.' ), 400 );
	}

	if ( 'comment' === $op && ! tno_rate_limit_hit( 'story_comment', 5, 10 * MINUTE_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'تعداد نظرات ارسالی بیش از حد مجاز است.' ), 429 );
	}

	$all = get_option( 'tno_stories_engagement', array() );
	if ( ! is_array( $all ) ) {
		$all = array();
	}

	if ( ! isset( $all[ $story_key ] ) || ! is_array( $all[ $story_key ] ) ) {
		// Prevent unbounded growth of the option value from arbitrary story keys.
		if ( count( $all ) >= 500 ) {
			wp_send_json_error( array( 'message' => 'ظرفیت ثبت استوری‌ها تکمیل شده است.' ), 429 );
		}
		$all[ $story_key ] = array(
			'likes_delta'  => 0,
			'shares_delta' => 0,
			'comments'     => array(),
		);
	}

	if ( $op === 'like' ) {
		$delta = (int) ( $_POST['delta'] ?? 1 ) >= 0 ? 1 : -1;
		$all[ $story_key ]['likes_delta'] = (int) ( $all[ $story_key ]['likes_delta'] ?? 0 ) + $delta;
		update_option( 'tno_stories_engagement', $all, false );

		wp_send_json_success( array(
			'likes_delta' => $all[ $story_key ]['likes_delta'],
		) );
	}

	if ( $op === 'share' ) {
		$all[ $story_key ]['shares_delta'] = (int) ( $all[ $story_key ]['shares_delta'] ?? 0 ) + 1;
		update_option( 'tno_stories_engagement', $all, false );

		wp_send_json_success( array(
			'shares_delta' => $all[ $story_key ]['shares_delta'],
		) );
	}

	if ( $op === 'comment' ) {
		$text = sanitize_textarea_field( wp_unslash( $_POST['comment'] ?? '' ) );
		if ( mb_strlen( trim( $text ) ) < 2 ) {
			wp_send_json_error( array( 'message' => 'متن نظر خیلی کوتاه است.' ), 400 );
		}
		if ( mb_strlen( $text ) > 1000 ) {
			wp_send_json_error( array( 'message' => 'متن نظر بیش از حد طولانی است.' ), 400 );
		}

		$author = 'کاربر مهمان';
		if ( is_user_logged_in() ) {
			$u      = wp_get_current_user();
			$author = trim( $u->first_name . ' ' . $u->last_name ) ?: $u->display_name;
		}

		if ( function_exists( 'tno_gregorian_to_jalali' ) && function_exists( 'tno_fa_digits' ) ) {
			$j    = tno_gregorian_to_jalali( current_time( 'timestamp' ) );
			$date = sprintf( '%s %s %s', tno_fa_digits( (string) $j['day'] ), $j['month_name'], tno_fa_digits( (string) $j['year'] ) );
		} else {
			$date = wp_date( 'Y/m/d' );
		}

		$new_comment = array(
			'author' => $author,
			'date'   => $date,
			'text'   => $text,
		);

		$existing = is_array( $all[ $story_key ]['comments'] ?? null ) ? $all[ $story_key ]['comments'] : array();
		array_unshift( $existing, $new_comment );
		$all[ $story_key ]['comments'] = array_slice( $existing, 0, 100 );
		update_option( 'tno_stories_engagement', $all, false );

		wp_send_json_success( array(
			'comment' => $new_comment,
		) );
	}

	wp_send_json_error( array( 'message' => 'عملیات نامعتبر.' ), 400 );
}
add_action( 'wp_ajax_tno_story_interact', 'tno_ajax_story_interact' );
add_action( 'wp_ajax_nopriv_tno_story_interact', 'tno_ajax_story_interact' );
