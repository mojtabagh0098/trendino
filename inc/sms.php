<?php
/**
 * SMS of the shop: accounts of the services, the messages, sending with a backup service, checks and the log.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNO_SMS_LOG_SIZE = 40;

/**
 * Messages the theme sends. Each one has its own pattern in every service.
 *
 * - param:  default name of the variable.
 * - sample: text of the pattern to build in the panel; {var}: the variable, {site}: name of the shop.
 * - text:   plain text for services that send without a pattern; {code}: the value.
 *
 * @return array<string, array<string, mixed>>
 */
function tno_sms_messages(): array {
	return (array) apply_filters( 'tno_sms_messages', array(
		'login' => array(
			'label'    => 'کد ورود و ثبت‌نام',
			'help'     => 'برای ثبت‌نام، ورود با کد و بازیابی رمز. بدون این الگو، مشتری تازه نمی‌تواند ثبت‌نام کند.',
			'required' => true,
			'param'    => 'code',
			'value'    => 'کد',
			'sample'   => "کد ورود شما: {var}\n{site}",
			'text'     => 'کد ورود شما: {code}',
		),
		'stock' => array(
			'label'    => 'خبرم کن: کالا موجود شد',
			'help'     => 'برای مشتری‌هایی که روی یک کالای ناموجود «خبرم کن» زده‌اند. تا وقتی خالی است، مشتری فقط گزینه ایمیل را می‌بیند.',
			'required' => false,
			'param'    => 'product',
			'value'    => 'نام محصول',
			'sample'   => "«{var}» دوباره موجود شد.\n{site}",
			'text'     => "«{code}» دوباره موجود شد.\n" . tno_sms_site_name(),
		),
	) );
}

function tno_sms_site_name(): string {
	return trim( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );
}

/* ==========================================================================
   Accounts
   ========================================================================== */

/** Service id => label. */
function tno_sms_providers(): array {
	return array_map( static fn( array $gateway ): string => (string) $gateway['label'], tno_sms_gateways() );
}

/** The chosen service. */
function tno_sms_provider( ?array $settings = null ): string {
	$settings = $settings ?? tno_auth_settings();
	$provider = sanitize_key( (string) ( $settings['sms_provider'] ?? '' ) );
	return isset( tno_sms_gateways()[ $provider ] ) ? $provider : 'kavenegar';
}

/** The service that takes over when the chosen one fails, or an empty string. */
function tno_sms_backup(): string {
	$backup = sanitize_key( (string) ( tno_auth_settings()['sms_backup'] ?? '' ) );
	return isset( tno_sms_gateways()[ $backup ] ) && $backup !== tno_sms_provider() ? $backup : '';
}

/** Saved accounts by service. Sites from before accounts were kept per service have one set of values. */
function tno_sms_accounts(): array {
	$accounts = get_option( 'tno_sms_accounts' );
	if ( is_array( $accounts ) ) {
		return $accounts;
	}
	$old = tno_auth_settings();
	return array(
		tno_sms_provider( $old ) => array(
			'key'      => (string) get_option( 'tno_sms_api_key', '' ),
			'username' => (string) $old['sms_username'],
			'from'     => (string) $old['sms_from'],
			'messages' => array(
				'login' => array( 'template' => (string) $old['sms_template'], 'param' => (string) $old['sms_code_param'], 'text' => (string) $old['sms_text'] ),
				'stock' => array( 'template' => (string) get_theme_mod( 'tno_stock_sms_template', '' ), 'param' => (string) get_theme_mod( 'tno_stock_sms_param', '' ) ),
			),
		),
	);
}

/** Values from wp-config.php win over the settings page. */
function tno_sms_constant( string $provider, string $field ): string {
	$names = array( 'key' => 'TNO_KAVENEGAR_API_KEY', 'template' => 'TNO_KAVENEGAR_TEMPLATE' );
	return 'kavenegar' === $provider && isset( $names[ $field ] ) && defined( $names[ $field ] ) ? trim( (string) constant( $names[ $field ] ) ) : '';
}

/**
 * All that is needed to send one message through one service.
 *
 * @param array|null $account Values that are not saved yet, for a test.
 * @return array{provider: string, label: string, message: string, key: string, username: string, from: string, template: string, code_param: string, text: string}
 */
function tno_sms_config( string $message = 'login', string $provider = '', ?array $account = null ): array {
	$provider = $provider ?: tno_sms_provider();
	$account  = $account ?? ( tno_sms_accounts()[ $provider ] ?? array() );
	$default  = tno_sms_messages()[ $message ] ?? array( 'param' => 'code', 'text' => '{code}' );
	$own      = is_array( $account['messages'][ $message ] ?? null ) ? $account['messages'][ $message ] : array();
	$filled   = static fn( $value, string $fallback = '' ): string => '' !== trim( (string) $value ) ? trim( (string) $value ) : $fallback;

	return array(
		'provider'   => $provider,
		'label'      => tno_sms_providers()[ $provider ] ?? $provider,
		'message'    => $message,
		'key'        => tno_sms_constant( $provider, 'key' ) ?: $filled( $account['key'] ?? '' ),
		'username'   => $filled( $account['username'] ?? '' ),
		'from'       => $filled( $account['from'] ?? '' ),
		'template'   => ( 'login' === $message ? tno_sms_constant( $provider, 'template' ) : '' ) ?: $filled( $own['template'] ?? '' ),
		'code_param' => $filled( $own['param'] ?? '', $default['param'] ),
		'text'       => $filled( $own['text'] ?? '', $default['text'] ),
	);
}

/** Settings of the login code with the chosen service. */
function tno_sms_settings(): array {
	return tno_sms_config();
}

/**
 * Labels of what is still empty.
 *
 * @return string[]
 */
function tno_sms_missing( array $config ): array {
	$gateway = tno_sms_gateways()[ $config['provider'] ] ?? null;
	if ( ! $gateway ) {
		return array( 'سرویس‌دهنده' );
	}
	$missing = array();
	foreach ( $gateway['fields'] as $name => $field ) {
		if ( empty( $field['optional'] ) && '' === (string) ( $config[ $name ] ?? '' ) ) {
			$missing[] = $field['label'];
		}
	}
	if ( '' === (string) ( $config['template'] ?? '' ) && ( empty( $gateway['plain'] ) || '' === (string) ( $config['from'] ?? '' ) ) ) {
		$missing[] = $gateway['pattern']['label'] . ( empty( $gateway['plain'] ) ? '' : ' یا شماره خط فرستنده' );
	}
	return $missing;
}

/** Whether a message can be sent with these settings. */
function tno_sms_is_configured( ?array $config = null ): bool {
	return ! tno_sms_missing( $config ?? tno_sms_settings() );
}

/** Whether a message can be sent through the chosen service or its backup. */
function tno_sms_ready( string $message = 'login' ): bool {
	foreach ( array_filter( array( tno_sms_provider(), tno_sms_backup() ) ) as $provider ) {
		if ( tno_sms_is_configured( tno_sms_config( $message, $provider ) ) ) {
			return true;
		}
	}
	return false;
}

/** Plain text with the value in it. */
function tno_sms_message( string $value, array $config ): string {
	return str_replace( '{code}', $value, (string) $config['text'] );
}

/* ==========================================================================
   Sending
   ========================================================================== */

/**
 * Send a message: first through the chosen service, then through the backup.
 *
 * @param string $value    What goes in the variable: the code, or the name of a product.
 * @param array  $override `message` (default: login), or single values such as `template`, `code_param`, `text` and `extra`.
 * @return true|WP_Error
 */
function tno_sms_send( $phone, $value, array $override = array() ) {
	$message = (string) ( $override['message'] ?? 'login' );
	unset( $override['message'] );

	$first_error = null;
	// Own values belong to the chosen service only.
	foreach ( array_filter( array( tno_sms_provider(), $override ? '' : tno_sms_backup() ) ) as $provider ) {
		$config = array_merge( tno_sms_config( $message, $provider ), $override );
		if ( ! tno_sms_is_configured( $config ) ) {
			$first_error = $first_error ?? tno_sms_error( 'config' );
			continue;
		}
		$result = tno_sms_deliver( (string) $phone, (string) $value, $config );
		if ( ! is_wp_error( $result ) ) {
			return true;
		}
		$first_error = $first_error ?? $result;
		if ( 'sms_recipient' === $result->get_error_code() ) {
			break;
		}
	}
	return $first_error;
}

/**
 * Send through one service and write it in the log.
 *
 * @return array{id: string, note: string, ms: int, value: string}|WP_Error
 */
function tno_sms_deliver( string $phone, string $value, array $config, bool $is_test = false ) {
	$gateway = tno_sms_gateways()[ $config['provider'] ];
	$phone   = tno_phone( $phone );
	$value   = tno_sms_fit( $value, (int) ( $gateway['max'] ?? 0 ) );
	$start   = microtime( true );
	$result  = '' === $phone ? tno_sms_error( 'recipient' ) : call_user_func( $gateway['send'], $phone, $value, $config );
	$ms      = (int) round( ( microtime( true ) - $start ) * 1000 );

	if ( is_wp_error( $result ) ) {
		$result = tno_sms_clean_error( $result, $config, $value );
	} else {
		$result = array( 'id' => (string) ( $result['id'] ?? '' ), 'note' => (string) ( $result['note'] ?? '' ), 'ms' => $ms, 'value' => $value );
	}
	tno_sms_log_add( $phone, $config, $result, $ms, $is_test );
	return $result;
}

/** One line, cut between two words when a service takes only short values. */
function tno_sms_fit( string $value, int $max ): string {
	$value = trim( preg_replace( '/\s+/u', ' ', $value ) );
	if ( ! $max || mb_strlen( $value ) <= $max ) {
		return $value;
	}
	$cut   = mb_substr( $value, 0, $max + 1 );
	$space = mb_strrpos( $cut, ' ' );
	return $space ? mb_substr( $cut, 0, $space ) : mb_substr( $value, 0, $max );
}

/** What a service answered may hold the key or the code; neither may reach the log or the page. */
function tno_sms_clean_error( WP_Error $error, array $config, string $value = '' ): WP_Error {
	$data    = (array) $error->get_error_data();
	$secrets = array_filter( array( $config['key'], rawurlencode( $config['key'] ), $value ), static fn( string $secret ): bool => mb_strlen( $secret ) > 3 );
	$detail  = str_replace( $secrets, '***', wp_strip_all_tags( (string) ( $data['detail'] ?? '' ) ) );
	return new WP_Error( $error->get_error_code(), $error->get_error_message(), array( 'detail' => mb_substr( trim( $detail ), 0, 220 ) ) );
}

/* ==========================================================================
   Log and state
   ========================================================================== */

/** @return array{rows: array<int, array<string, mixed>>, health: array<string, array<string, mixed>>} */
function tno_sms_log(): array {
	$log = get_option( 'tno_sms_log' );
	return array( 'rows' => (array) ( $log['rows'] ?? array() ), 'health' => (array) ( $log['health'] ?? array() ) );
}

/** Changes with every value a message depends on, so the result of a test ends with the settings it was for. */
function tno_sms_fingerprint( array $config ): string {
	return substr( wp_hash( (string) wp_json_encode( array_intersect_key( $config, array_flip( array( 'provider', 'message', 'key', 'username', 'from', 'template', 'code_param' ) ) ) ) ), 0, 16 );
}

function tno_sms_log_add( string $phone, array $config, $result, int $ms, bool $is_test ): void {
	$log      = tno_sms_log();
	$is_error = is_wp_error( $result );
	$row      = array(
		'time'     => time(),
		'provider' => $config['provider'],
		'message'  => $config['message'],
		'phone'    => $phone ? substr( $phone, 0, 4 ) . '***' . substr( $phone, -4 ) : '-',
		'ok'       => ! $is_error,
		'test'     => $is_test,
		'reason'   => $is_error ? $result->get_error_code() : '',
		'text'     => $is_error ? $result->get_error_message() : $result['note'],
		'detail'   => $is_error ? $result->get_error_data()['detail'] : ( $result['id'] ? 'شناسه ' . $result['id'] : '' ),
		'ms'       => $ms,
	);
	array_unshift( $log['rows'], $row );
	$log['rows'] = array_slice( $log['rows'], 0, TNO_SMS_LOG_SIZE );

	// A wrong or blocked number says nothing about the service.
	if ( ! in_array( $row['reason'], array( 'sms_recipient', 'sms_blocked' ), true ) ) {
		$log['health'][ $config['provider'] . ':' . $config['message'] ] = array( 'fp' => tno_sms_fingerprint( $config ) ) + $row;
	}
	update_option( 'tno_sms_log', $log, false );
}

/** Last result of a message with the saved settings of a service, or null. */
function tno_sms_health( string $message = 'login', string $provider = '' ): ?array {
	$config = tno_sms_config( $message, $provider );
	$health = tno_sms_log()['health'][ $config['provider'] . ':' . $message ] ?? null;
	return is_array( $health ) && hash_equals( (string) $health['fp'], tno_sms_fingerprint( $config ) ) ? $health : null;
}

function tno_sms_time_label( int $time ): string {
	return tno_jalali_label( $time ) . '، ' . tno_fa_digits( tno_local_date( 'H:i', $time ) );
}

/**
 * Whether login codes go out, in words for the shop owner.
 *
 * @return array{state: string, title: string, text: string} state: ok, untested, missing, error or custom.
 */
function tno_sms_status(): array {
	if ( has_filter( 'tno_auth_send_sms' ) ) {
		return array( 'state' => 'custom', 'title' => 'پیامک ورود را یک افزونه دیگر می‌فرستد', 'text' => 'یک افزونه یا کد اختصاصی ارسال کد ورود را به عهده گرفته است؛ تنظیمات این صفحه فقط وقتی به کار می‌آید که آن افزونه کنار برود.' );
	}
	$config  = tno_sms_settings();
	$missing = tno_sms_missing( $config );
	if ( $missing ) {
		return array( 'state' => 'missing', 'title' => 'پیامک هنوز راه‌اندازی نشده است', 'text' => sprintf( 'برای %s این موارد خالی است: %s.', $config['label'], implode( '، ', $missing ) ) . ( tno_sms_ready() ? ' فعلاً سرویس پشتیبان پیامک‌ها را می‌فرستد.' : ' تا آن زمان ثبت‌نام و بازیابی رمز کار نمی‌کند.' ) );
	}
	$health = tno_sms_health();
	if ( ! $health ) {
		return array( 'state' => 'untested', 'title' => 'اطلاعات کامل است اما هنوز امتحان نشده', 'text' => sprintf( 'یک پیامک تست با %s بفرستید تا مطمئن شوید کد ورود به دست مشتری می‌رسد.', $config['label'] ) );
	}
	if ( ! $health['ok'] ) {
		return array( 'state' => 'error', 'title' => 'آخرین پیامک ورود فرستاده نشد', 'text' => sprintf( '%s، %s: %s', $config['label'], tno_sms_time_label( (int) $health['time'] ), $health['text'] ) );
	}
	return array( 'state' => 'ok', 'title' => 'پیامک ورود کار می‌کند', 'text' => sprintf( '%s آخرین پیامک را در %s پذیرفت.', $config['label'], tno_sms_time_label( (int) $health['time'] ) ) );
}

/* ==========================================================================
   Checks without sending
   ========================================================================== */

/**
 * Check the account and the patterns of a service. Sends nothing and costs nothing.
 *
 * @return array<int, array{state: string, label: string, text: string, detail: string}> state: ok, info, warn or fail.
 */
function tno_sms_check( string $provider, ?array $account = null ): array {
	$gateway = tno_sms_gateways()[ $provider ];
	$config  = tno_sms_config( 'login', $provider, $account );
	$rows    = array();
	$add     = static function ( string $state, string $label, string $text, string $detail = '' ) use ( &$rows ): void {
		$rows[] = compact( 'state', 'label', 'text', 'detail' );
	};
	$fail    = static function ( string $label, WP_Error $error, array $config ) use ( $add ): void {
		$error = tno_sms_clean_error( $error, $config );
		$text  = $error->get_error_message();
		if ( 'sms_ip' === $error->get_error_code() && ! empty( $_SERVER['SERVER_ADDR'] ) ) {
			$text .= sprintf( ' آی‌پی این سرور معمولاً %s است.', sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) ) );
		}
		$add( 'fail', $label, $text, (string) ( $error->get_error_data()['detail'] ?? '' ) );
	};

	$empty = array_filter( array_keys( $gateway['fields'] ), static fn( string $name ): bool => empty( $gateway['fields'][ $name ]['optional'] ) && '' === $config[ $name ] );
	if ( $empty ) {
		$add( 'fail', 'اطلاعات اتصال', sprintf( 'خالی است: %s.', implode( '، ', array_map( static fn( string $name ): string => $gateway['fields'][ $name ]['label'], $empty ) ) ) );
		return $rows;
	}

	$info = call_user_func( $gateway['account'], $config );
	if ( is_wp_error( $info ) ) {
		$fail( 'اتصال به پنل', $info, $config );
		return $rows;
	}
	$add( 'ok', 'اتصال به پنل', 'برقرار است و کلید پذیرفته شد.' );
	if ( null !== $info['credit'] ) {
		$credit = $info['credit'];
		$amount = tno_fa_digits( number_format( $credit, $credit < 1000 && floor( $credit ) !== $credit ? 1 : 0 ) );
		$text   = trim( $amount . ' ' . ( $info['unit'] ?? '' ) ) . ( empty( $info['note'] ) ? '' : ' (' . $info['note'] . ')' );
		$add( $credit > 0 ? 'ok' : 'fail', 'اعتبار پنل', $credit > 0 ? $text : 'اعتبار پنل تمام شده است. پیامکی فرستاده نمی‌شود.' );
	}

	foreach ( tno_sms_messages() as $id => $message ) {
		$config = tno_sms_config( $id, $provider, $account );
		$label  = 'الگوی «' . $message['label'] . '»';
		if ( '' === $config['template'] ) {
			if ( ! empty( $gateway['plain'] ) && '' !== $config['from'] ) {
				$add( 'info', $label, 'خالی است؛ پیامک با متن ساده از خط ' . $config['from'] . ' فرستاده می‌شود.' );
			} else {
				$add( $message['required'] ? 'fail' : 'info', $label, $message['required'] ? 'خالی است.' : 'خالی است؛ این پیامک خاموش می‌ماند.' );
			}
			continue;
		}
		if ( empty( $gateway['lookup'] ) ) {
			$add( 'info', $label, 'این سرویس راهی برای بررسی الگو بدون ارسال ندارد. با «ارسال پیامک تست» امتحانش کنید.' );
			continue;
		}
		$pattern = call_user_func( $gateway['lookup'], $config );
		if ( is_wp_error( $pattern ) ) {
			$fail( $label, $pattern, $config );
		} elseif ( false === $pattern['active'] ) {
			$add( 'fail', $label, 'در پنل هست اما هنوز فعال یا تأیید نشده است.', $pattern['text'] );
		} elseif ( is_array( $pattern['vars'] ) && ! in_array( $config['code_param'], $pattern['vars'], true ) ) {
			$add( 'fail', $label, $pattern['vars'] ? sprintf( 'متغیر «%s» در الگو نیست. متغیرهای الگو: %s.', $config['code_param'], implode( '، ', $pattern['vars'] ) ) : 'الگو هیچ متغیری ندارد.', $pattern['text'] );
		} elseif ( is_array( $pattern['vars'] ) && count( $pattern['vars'] ) > 1 ) {
			$add( 'fail', $label, sprintf( 'الگو بیش از یک متغیر دارد (%s)، ولی قالب فقط «%s» را می‌فرستد.', implode( '، ', $pattern['vars'] ), $config['code_param'] ), $pattern['text'] );
		} else {
			$add( 'ok', $label, 'تأیید شده و متغیر آن درست است.', $pattern['text'] );
		}
	}
	return $rows;
}
