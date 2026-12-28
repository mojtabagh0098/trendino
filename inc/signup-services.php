<?php
/**
 * Hands signups over to a newsletter or SMS service, in the background and with new tries after a failure.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Services: what each one needs and what it can take.
 *
 * lists(): array of id => name, or WP_Error. add(): true, or WP_Error; the code «retry» asks for another try.
 *
 * @return array<string, array<string, mixed>>
 */
function tno_signup_services(): array {
	return (array) apply_filters( 'tno_signup_services', array(
		'pakat'      => array(
			'label'   => 'پاکت (Pakat)',
			'group'   => 'ایرانی',
			'takes'   => array( 'email' ),
			'fields'  => array( 'key' => 'کلید API' ),
			'help'    => 'در پنل پاکت از بخش API Keys یک کلید بسازید.',
			'lists'   => static fn( array $c ) => tno_signup_mailwizz_lists( 'https://new.pakat.net/api', $c ),
			'add'     => static fn( array $c, object $row, string $list ) => tno_signup_mailwizz_add( 'https://new.pakat.net/api', $c, $row, $list ),
		),
		'farazsms'   => array(
			'label'   => 'فراز اس‌ام‌اس - دفترچه تلفن',
			'group'   => 'ایرانی',
			'takes'   => array( 'phone' ),
			'fields'  => array( 'key' => 'کلید API' ),
			'help'    => 'شماره موبایل‌ها به دفترچه تلفن پنل پیامک اضافه می‌شوند تا بتوانید پیامک گروهی بفرستید.',
			'lists'   => 'tno_signup_faraz_lists',
			'add'     => 'tno_signup_faraz_add',
		),
		'mailwizz'   => array(
			'label'   => 'MailWizz',
			'group'   => 'ایرانی و خارجی',
			'takes'   => array( 'email' ),
			'fields'  => array( 'url' => 'آدرس API', 'key' => 'کلید API' ),
			'help'    => 'برای پنل‌های خبرنامه‌ای که با MailWizz ساخته شده‌اند. آدرس API را از پشتیبانی پنل بگیرید؛ معمولاً مثل https://panel.example.ir/api است.',
			'lists'   => static fn( array $c ) => tno_signup_mailwizz_lists( $c['url'] ?? '', $c ),
			'add'     => static fn( array $c, object $row, string $list ) => tno_signup_mailwizz_add( $c['url'] ?? '', $c, $row, $list ),
		),
		'mailchimp'  => array(
			'label'   => 'Mailchimp',
			'group'   => 'خارجی',
			'takes'   => array( 'email' ),
			'fields'  => array( 'key' => 'کلید API' ),
			'options' => array( 'confirm' => 'ایمیل تأیید عضویت فرستاده شود (Double opt-in)' ),
			'help'    => 'کلید باید با نام سرور تمام شود، مثل xxxx-us21.',
			'lists'   => 'tno_signup_mailchimp_lists',
			'add'     => 'tno_signup_mailchimp_add',
		),
		'brevo'      => array(
			'label'   => 'Brevo (Sendinblue)',
			'group'   => 'خارجی',
			'takes'   => array( 'email', 'phone' ),
			'fields'  => array( 'key' => 'کلید API نسخه ۳' ),
			'help'    => '',
			'lists'   => 'tno_signup_brevo_lists',
			'add'     => 'tno_signup_brevo_add',
		),
		'mailerlite' => array(
			'label'   => 'MailerLite',
			'group'   => 'خارجی',
			'takes'   => array( 'email' ),
			'fields'  => array( 'key' => 'توکن API' ),
			'help'    => 'برای نسخه جدید MailerLite. گروه‌ها به‌عنوان لیست نمایش داده می‌شوند.',
			'lists'   => 'tno_signup_mailerlite_lists',
			'add'     => 'tno_signup_mailerlite_add',
		),
		'webhook'    => array(
			'label'   => 'وب‌هوک (هر سرویس دیگر)',
			'group'   => 'عمومی',
			'takes'   => array( 'email', 'phone' ),
			'no_list' => true,
			'fields'  => array( 'url' => 'آدرس وب‌هوک', 'key' => 'رمز امضا (اختیاری)' ),
			'help'    => 'هر عضویت با روش POST و قالب JSON به این آدرس فرستاده می‌شود. برای n8n، Zapier، Make یا کد اختصاصی مناسب است.',
			'lists'   => 'tno_signup_webhook_test',
			'add'     => 'tno_signup_webhook_add',
		),
	) );
}

/** Saved data of a service. */
function tno_signup_service_config( string $service ): array {
	$all = get_option( 'tno_signup_services', array() );
	return is_array( $all[ $service ] ?? null ) ? $all[ $service ] : array();
}

function tno_signup_service_ready( string $service ): bool {
	$config = tno_signup_service_config( $service );
	$fields = tno_signup_services()[ $service ]['fields'] ?? array();
	if ( ! $fields ) {
		return false;
	}
	if ( 'webhook' === $service ) {
		unset( $fields['key'] );
	}
	return ! array_filter( array_keys( $fields ), static fn( string $name ): bool => empty( $config[ $name ] ) );
}

/**
 * Where the signups of a form go.
 *
 * @return array{service: string, list: string, notify: bool}
 */
function tno_signup_route( string $form ): array {
	$all   = get_option( 'tno_signup_routes', array() );
	$route = is_array( $all[ $form ] ?? null ) ? $all[ $form ] : array();
	return array(
		'service' => (string) ( $route['service'] ?? '' ),
		'list'    => (string) ( $route['list'] ?? '' ),
		// The footer form has always told the shop owner by mail.
		'notify'  => (bool) ( $route['notify'] ?? 'footer' === $form ),
	);
}

/** Whether a form has a service with all it needs. */
function tno_signup_route_ready( string $form ): bool {
	$route    = tno_signup_route( $form );
	$services = tno_signup_services();
	return isset( $services[ $route['service'] ] )
		&& tno_signup_service_ready( $route['service'] )
		&& ( '' !== $route['list'] || ! empty( $services[ $route['service'] ]['no_list'] ) );
}

/* ==========================================================================
   Queue
   ========================================================================== */

/**
 * Put rows in the queue when their form has a service. Returns how many went in.
 *
 * @param int[] $ids
 */
function tno_signup_enqueue( array $ids ): int {
	global $wpdb;
	$table = tno_signups_table();
	$forms = array_values( array_filter( array_keys( tno_signup_forms() ), 'tno_signup_route_ready' ) );
	$ids   = array_filter( array_map( 'absint', $ids ) );
	if ( ! $forms || ! $ids ) {
		return 0;
	}
	$count = (int) $wpdb->query( $wpdb->prepare(
		"UPDATE $table SET sync = 'pending', sync_note = '', attempts = 0, next_try = 0 WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND form IN (' . implode( ',', array_fill( 0, count( $forms ), '%s' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL
		array_merge( $ids, $forms )
	) );
	if ( $count ) {
		tno_signup_schedule( time() );
	}
	return $count;
}

function tno_signup_schedule( int $time ): void {
	$next = wp_next_scheduled( 'tno_signup_queue' );
	if ( $next && $next <= $time ) {
		return;
	}
	if ( $next ) {
		wp_unschedule_event( $next, 'tno_signup_queue' );
	}
	wp_schedule_single_event( $time, 'tno_signup_queue' );
}

/**
 * Send the rows whose turn it is. Returns how many were handled.
 */
function tno_signup_run_queue( int $limit = 20 ): int {
	global $wpdb;
	// One run at a time; add_option() is atomic, and an old lock of a broken run is dropped.
	$lock = (int) get_option( 'tno_signup_lock' );
	if ( $lock && $lock < time() - 5 * MINUTE_IN_SECONDS ) {
		delete_option( 'tno_signup_lock' );
	}
	if ( ! add_option( 'tno_signup_lock', time(), '', false ) ) {
		tno_signup_schedule( time() + MINUTE_IN_SECONDS );
		return 0;
	}

	$table = tno_signups_table();
	$end   = time() + 20;
	$done  = 0;
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE sync = 'pending' AND next_try <= %d ORDER BY next_try, id LIMIT %d", time(), $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( $rows as $row ) {
		$result = tno_signup_send( $row );
		$update = array( 'sync' => 'done', 'sync_note' => tno_signup_services()[ tno_signup_route( $row->form )['service'] ]['label'] ?? '' );
		if ( is_wp_error( $result ) ) {
			$delays   = array( 5 * MINUTE_IN_SECONDS, 30 * MINUTE_IN_SECONDS, 2 * HOUR_IN_SECONDS, 12 * HOUR_IN_SECONDS );
			$attempt  = (int) $row->attempts;
			$is_retry = 'retry' === $result->get_error_code() && isset( $delays[ $attempt ] );
			$update   = array(
				'sync'      => $is_retry ? 'pending' : ( 'skip' === $result->get_error_code() ? 'skip' : 'failed' ),
				'sync_note' => mb_substr( wp_strip_all_tags( $result->get_error_message() ), 0, 255 ),
				'attempts'  => $attempt + 1,
				'next_try'  => $is_retry ? time() + $delays[ $attempt ] : 0,
			);
		}
		$wpdb->update( $table, $update, array( 'id' => $row->id ) );
		++$done;
		if ( time() >= $end ) {
			break;
		}
	}
	delete_option( 'tno_signup_lock' );

	$next = $wpdb->get_var( "SELECT MIN(next_try) FROM $table WHERE sync = 'pending'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( null !== $next ) {
		tno_signup_schedule( max( time(), (int) $next ) );
	}
	return $done;
}
add_action( 'tno_signup_queue', 'tno_signup_run_queue', 10, 0 );

/**
 * Send one row to the service of its form.
 *
 * @return true|WP_Error
 */
function tno_signup_send( object $row ) {
	if ( ! tno_signup_route_ready( $row->form ) ) {
		return new WP_Error( 'final', 'سرویسی برای این فرم انتخاب نشده یا اطلاعات آن کامل نیست.' );
	}
	$route   = tno_signup_route( $row->form );
	$service = tno_signup_services()[ $route['service'] ];
	if ( ! array_filter( $service['takes'], static fn( string $field ): bool => '' !== (string) $row->$field ) ) {
		return new WP_Error( 'skip', in_array( 'email', $service['takes'], true ) ? 'ایمیل ندارد' : 'شماره موبایل ندارد' );
	}
	return call_user_func( $service['add'], tno_signup_service_config( $route['service'] ), $row, $route['list'] );
}

/* ==========================================================================
   HTTP
   ========================================================================== */

/**
 * Call an API. Returns the decoded answer, or WP_Error with the reason the service gave.
 *
 * @param array<string, string> $headers
 * @param array|string|null     $body A string is sent as it is, an array as form fields.
 * @return array|WP_Error
 */
function tno_signup_http( string $method, string $url, array $headers, $body = null ) {
	// The shop owner types these addresses; automation tools such as n8n often listen on their own port.
	$port  = (int) wp_parse_url( $url, PHP_URL_PORT );
	$ports = static fn( array $allowed ): array => $port ? array_merge( $allowed, array( $port ) ) : $allowed;
	add_filter( 'http_allowed_safe_ports', $ports );
	$response = wp_safe_remote_request( $url, array(
		'method'      => $method,
		'timeout'     => 15,
		'redirection' => 0,
		'headers'     => array( 'Accept' => 'application/json' ) + $headers,
		'body'        => $body,
	) );
	remove_filter( 'http_allowed_safe_ports', $ports );
	if ( is_wp_error( $response ) ) {
		if ( 'http_request_failed' !== $response->get_error_code() ) {
			return new WP_Error( 'final', 'آدرس سرویس معتبر نیست.' );
		}
		return new WP_Error( 'retry', 'اتصال به سرویس برقرار نشد: ' . $response->get_error_message() );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	$json = is_array( $json ) ? $json : array();
	if ( $code >= 200 && $code < 300 ) {
		return $json;
	}

	$reason = '';
	foreach ( array( 'detail', 'message', 'error', 'title' ) as $key ) {
		if ( ! empty( $json[ $key ] ) ) {
			$reason = is_string( $json[ $key ] ) ? $json[ $key ] : (string) wp_json_encode( $json[ $key ], JSON_UNESCAPED_UNICODE );
			break;
		}
	}
	if ( 401 === $code || 403 === $code ) {
		$reason = 'کلید پذیرفته نشد یا دسترسی از این سرور مجاز نیست. ' . $reason;
	}
	return new WP_Error( 429 === $code || 408 === $code || $code >= 500 ? 'retry' : 'final', trim( sprintf( 'خطای %d. %s', $code, $reason ) ), array( 'status' => $code ) );
}

function tno_signup_json( array $data ): string {
	return (string) wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

/** «id => name» from the records of an API answer. */
function tno_signup_pluck( $records, string $id = 'id', string $name = 'name' ): array {
	$lists = array();
	foreach ( is_array( $records ) ? $records : array() as $record ) {
		if ( is_array( $record ) && isset( $record[ $id ] ) && is_scalar( $record[ $id ] ) ) {
			$lists[ (string) $record[ $id ] ] = is_scalar( $record[ $name ] ?? null ) ? (string) $record[ $name ] : (string) $record[ $id ];
		}
	}
	return $lists;
}

/* ==========================================================================
   Pakat and MailWizz (Pakat speaks the MailWizz API)
   ========================================================================== */

function tno_signup_mailwizz_headers( array $config ): array {
	// Older MailWizz versions know only the second name.
	return array( 'X-API-KEY' => $config['key'], 'X-MW-PUBLIC-KEY' => $config['key'] );
}

function tno_signup_mailwizz_lists( string $base, array $config ) {
	$answer = tno_signup_http( 'GET', untrailingslashit( $base ) . '/lists?page=1&per_page=50', tno_signup_mailwizz_headers( $config ) );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$records = $answer['data']['records'] ?? null;
	return is_array( $records ) ? tno_signup_pluck( array_column( $records, 'general' ), 'list_uid' ) : new WP_Error( 'final', 'پاسخ سرویس شناخته نشد. آدرس API را بررسی کنید.' );
}

function tno_signup_mailwizz_add( string $base, array $config, object $row, string $list ) {
	$fields = array( 'EMAIL' => $row->email );
	if ( '' !== $row->name ) {
		$fields['FNAME'] = $row->name;
	}
	$answer = tno_signup_http( 'POST', untrailingslashit( $base ) . '/lists/' . rawurlencode( $list ) . '/subscribers', tno_signup_mailwizz_headers( $config ), $fields );
	if ( is_wp_error( $answer ) ) {
		// 409: the address is in the list already.
		return 409 === ( $answer->get_error_data()['status'] ?? 0 ) ? true : $answer;
	}
	if ( 'success' !== ( $answer['status'] ?? '' ) ) {
		return new WP_Error( 'final', is_scalar( $answer['error'] ?? null ) ? (string) $answer['error'] : 'سرویس عضویت را نپذیرفت.' );
	}
	return true;
}

/* ==========================================================================
   FarazSMS phone book
   ========================================================================== */

function tno_signup_faraz_lists( array $config ) {
	$answer = tno_signup_http( 'GET', 'https://api.iranpayamak.com/ws/v1/phone_book?page=1&limit=100', array( 'Api-Key' => $config['key'] ) );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	if ( 'success' !== ( $answer['status'] ?? 'success' ) ) {
		return new WP_Error( 'final', is_scalar( $answer['message'] ?? null ) ? (string) $answer['message'] : 'سرویس درخواست را نپذیرفت.' );
	}
	// The records sit directly in «data», or one level deeper when the answer has pages.
	$data = is_array( $answer['data'] ?? null ) ? $answer['data'] : array();
	foreach ( array_merge( array( $data ), array_values( $data ) ) as $records ) {
		$lists = tno_signup_pluck( $records, 'id', 'title' );
		if ( $lists ) {
			return $lists;
		}
	}
	return array();
}

function tno_signup_faraz_add( array $config, object $row, string $list ) {
	$answer = tno_signup_http( 'POST', 'https://api.iranpayamak.com/ws/v1/phone_book_data/bulk-upsert', array( 'Api-Key' => $config['key'], 'Content-Type' => 'application/json' ), tno_signup_json( array(
		'phone_book_id' => (int) $list,
		'items'         => array( array_filter( array( 'mobile' => $row->phone, 'name' => $row->name ) ) ),
	) ) );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	return 'success' === ( $answer['status'] ?? 'success' ) ? true : new WP_Error( 'final', is_scalar( $answer['message'] ?? null ) ? (string) $answer['message'] : 'سرویس شماره را نپذیرفت.' );
}

/* ==========================================================================
   Mailchimp
   ========================================================================== */

/** @return array{0: string, 1: array<string, string>}|WP_Error */
function tno_signup_mailchimp( array $config ) {
	if ( ! preg_match( '/-([a-z]{2,4}\d{1,3})$/', $config['key'], $m ) ) {
		return new WP_Error( 'final', 'کلید Mailchimp کامل نیست؛ باید با نام سرور تمام شود، مثل ‎-us21.' );
	}
	return array(
		'https://' . $m[1] . '.api.mailchimp.com/3.0',
		array( 'Authorization' => 'Basic ' . base64_encode( 'trendino:' . $config['key'] ), 'Content-Type' => 'application/json' ),
	);
}

function tno_signup_mailchimp_lists( array $config ) {
	$api = tno_signup_mailchimp( $config );
	if ( is_wp_error( $api ) ) {
		return $api;
	}
	$answer = tno_signup_http( 'GET', $api[0] . '/lists?count=100&fields=lists.id,lists.name', $api[1] );
	return is_wp_error( $answer ) ? $answer : tno_signup_pluck( $answer['lists'] ?? array() );
}

function tno_signup_mailchimp_add( array $config, object $row, string $list ) {
	$api = tno_signup_mailchimp( $config );
	if ( is_wp_error( $api ) ) {
		return $api;
	}
	// status_if_new leaves the choice of someone who has unsubscribed before untouched.
	$data = array( 'email_address' => $row->email, 'status_if_new' => empty( $config['confirm'] ) ? 'subscribed' : 'pending' );
	if ( '' !== $row->name ) {
		$data['merge_fields'] = array( 'FNAME' => $row->name );
	}
	$answer = tno_signup_http( 'PUT', $api[0] . '/lists/' . rawurlencode( $list ) . '/members/' . md5( strtolower( $row->email ) ), $api[1], tno_signup_json( $data ) );
	return is_wp_error( $answer ) ? $answer : true;
}

/* ==========================================================================
   Brevo
   ========================================================================== */

function tno_signup_brevo_lists( array $config ) {
	$answer = tno_signup_http( 'GET', 'https://api.brevo.com/v3/contacts/lists?limit=50&offset=0', array( 'api-key' => $config['key'] ) );
	return is_wp_error( $answer ) ? $answer : tno_signup_pluck( $answer['lists'] ?? array() );
}

function tno_signup_brevo_add( array $config, object $row, string $list ) {
	$data = array( 'listIds' => array( (int) $list ), 'updateEnabled' => true );
	if ( '' !== $row->email ) {
		$data['email'] = $row->email;
	} else {
		$data['attributes'] = array( 'SMS' => '+98' . substr( $row->phone, 1 ) );
	}
	$answer = tno_signup_http( 'POST', 'https://api.brevo.com/v3/contacts', array( 'api-key' => $config['key'], 'Content-Type' => 'application/json' ), tno_signup_json( $data ) );
	return is_wp_error( $answer ) ? $answer : true;
}

/* ==========================================================================
   MailerLite
   ========================================================================== */

function tno_signup_mailerlite_lists( array $config ) {
	$answer = tno_signup_http( 'GET', 'https://connect.mailerlite.com/api/groups?limit=100', array( 'Authorization' => 'Bearer ' . $config['key'] ) );
	return is_wp_error( $answer ) ? $answer : tno_signup_pluck( $answer['data'] ?? array() );
}

function tno_signup_mailerlite_add( array $config, object $row, string $list ) {
	$data = array( 'email' => $row->email, 'groups' => array( $list ) );
	if ( '' !== $row->name ) {
		$data['fields'] = array( 'name' => $row->name );
	}
	$answer = tno_signup_http( 'POST', 'https://connect.mailerlite.com/api/subscribers', array( 'Authorization' => 'Bearer ' . $config['key'], 'Content-Type' => 'application/json' ), tno_signup_json( $data ) );
	return is_wp_error( $answer ) ? $answer : true;
}

/* ==========================================================================
   Webhook
   ========================================================================== */

function tno_signup_webhook_post( array $config, array $data ) {
	$body    = tno_signup_json( $data + array( 'site' => home_url( '/' ) ) );
	$headers = array( 'Content-Type' => 'application/json; charset=utf-8' );
	if ( ! empty( $config['key'] ) ) {
		$headers['X-Trendino-Signature'] = 'sha256=' . hash_hmac( 'sha256', $body, $config['key'] );
	}
	$answer = tno_signup_http( 'POST', $config['url'], $headers, $body );
	return is_wp_error( $answer ) ? $answer : true;
}

function tno_signup_webhook_test( array $config ) {
	$answer = tno_signup_webhook_post( $config, array( 'event' => 'test' ) );
	return is_wp_error( $answer ) ? $answer : array();
}

function tno_signup_webhook_add( array $config, object $row ) {
	return tno_signup_webhook_post( $config, array(
		'event'      => 'signup',
		'id'         => (int) $row->id,
		'form'       => $row->form,
		'form_label' => tno_signup_forms()[ $row->form ] ?? $row->form,
		'email'      => $row->email,
		'phone'      => $row->phone,
		'name'       => $row->name,
		'page'       => $row->page,
		'date'       => $row->created_at ? gmdate( 'c', (int) $row->created_at ) : null,
	) );
}
