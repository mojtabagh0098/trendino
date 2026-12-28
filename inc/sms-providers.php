<?php
/**
 * SMS gateway integrations for the phone (OTP) login.
 *
 * One provider is selected in «تنظیمات قالب ← سامانه پیامکی». Each provider
 * sends the login code through its own pattern / verify endpoint:
 *   - Kavenegar    : verify/lookup (API key + template name)
 *   - MeliPayamak  : BaseServiceNumber (username + password + bodyId) or SendSMS fallback
 *   - FarazSMS     : /ws/v1/sms/pattern (Api-Key header + pattern code + line number)
 *   - SMS.ir       : /v1/send/verify (X-API-KEY header + numeric templateId)
 *   - IPPanel      : /v1/api/send (Authorization token + pattern code + line number)
 *
 * Site owners who prefer a different gateway can still short-circuit sending
 * with the `tno_auth_send_sms` filter (return true or WP_Error).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provider id => label shown in the settings select.
 *
 * @return array<string,string>
 */
function tno_sms_providers() {
	return array(
		'kavenegar'   => 'کاوه‌نگار (Kavenegar)',
		'melipayamak' => 'ملی پیامک (MeliPayamak)',
		'farazsms'    => 'فراز اس‌ام‌اس (FarazSMS)',
		'smsir'       => 'SMS.ir',
		'ippanel'     => 'IPPanel',
	);
}

/**
 * Selected provider id (falls back to Kavenegar for sites configured before
 * the provider selector existed).
 */
function tno_sms_provider( ?array $settings = null ) {
	if ( null === $settings ) {
		$settings = function_exists( 'tno_auth_settings' ) ? tno_auth_settings() : array();
	}
	$provider = isset( $settings['sms_provider'] ) ? sanitize_key( (string) $settings['sms_provider'] ) : 'kavenegar';
	if ( ! array_key_exists( $provider, tno_sms_providers() ) ) {
		$provider = 'kavenegar';
	}
	return $provider;
}

/**
 * Normalized SMS configuration for the selected provider.
 *
 * The API key / web-service password is stored in the existing
 * `tno_sms_api_key` option so existing Kavenegar installs keep working.
 *
 * @return array{provider:string,label:string,key:string,username:string,template:string,code_param:string,from:string,text:string}
 */
function tno_sms_settings() {
	$settings = function_exists( 'tno_auth_settings' ) ? tno_auth_settings() : array();
	$provider = tno_sms_provider( $settings );

	$key      = (string) get_option( 'tno_sms_api_key', '' );
	$template = isset( $settings['sms_template'] ) ? (string) $settings['sms_template'] : '';

	// Legacy wp-config.php constants still win for Kavenegar.
	if ( 'kavenegar' === $provider ) {
		if ( defined( 'TNO_KAVENEGAR_API_KEY' ) && TNO_KAVENEGAR_API_KEY ) {
			$key = (string) TNO_KAVENEGAR_API_KEY;
		}
		if ( defined( 'TNO_KAVENEGAR_TEMPLATE' ) && TNO_KAVENEGAR_TEMPLATE ) {
			$template = (string) TNO_KAVENEGAR_TEMPLATE;
		}
	}

	$code_param = isset( $settings['sms_code_param'] ) ? trim( (string) $settings['sms_code_param'] ) : '';
	$text       = isset( $settings['sms_text'] ) ? trim( (string) $settings['sms_text'] ) : '';

	return array(
		'provider'   => $provider,
		'label'      => tno_sms_providers()[ $provider ] ?? $provider,
		'key'        => trim( $key ),
		'username'   => isset( $settings['sms_username'] ) ? trim( (string) $settings['sms_username'] ) : '',
		'template'   => trim( $template ),
		'code_param' => '' !== $code_param ? $code_param : 'code',
		'from'       => isset( $settings['sms_from'] ) ? trim( (string) $settings['sms_from'] ) : '',
		'text'       => '' !== $text ? $text : 'کد ورود شما: {code}',
	);
}

/**
 * Whether the selected provider has the minimum data it needs to send.
 */
function tno_sms_is_configured( ?array $settings = null ) {
	if ( null === $settings ) {
		$settings = tno_sms_settings();
	}
	$key      = (string) ( $settings['key'] ?? '' );
	$username = (string) ( $settings['username'] ?? '' );
	$template = (string) ( $settings['template'] ?? '' );
	$from     = (string) ( $settings['from'] ?? '' );

	switch ( $settings['provider'] ?? 'kavenegar' ) {
		case 'melipayamak':
			if ( '' === $key || '' === $username ) {
				return false;
			}
			// Either an approved pattern (bodyId) or plain text from a sender line.
			return '' !== $template || '' !== $from;

		case 'farazsms':
		case 'ippanel':
			return '' !== $key && '' !== $template && '' !== $from;

		case 'smsir':
			return '' !== $key && '' !== $template;

		case 'kavenegar':
		default:
			return '' !== $key && '' !== $template;
	}
}

/**
 * Replace the placeholder in the plain-text fallback message.
 */
function tno_sms_message( $code, array $config ) {
	$text = isset( $config['text'] ) ? (string) $config['text'] : '';
	if ( '' === trim( $text ) ) {
		$text = 'کد ورود شما: {code}';
	}
	return str_replace( '{code}', (string) $code, $text );
}

/**
 * POST helper returning status/body/decoded JSON or WP_Error on transport errors.
 */
function tno_sms_http_post( $url, array $args ) {
	$response = wp_remote_post( $url, array_merge( array( 'timeout' => 15 ), $args ) );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$body = (string) wp_remote_retrieve_body( $response );
	return array(
		'code' => (int) wp_remote_retrieve_response_code( $response ),
		'body' => $body,
		'json' => json_decode( $body, true ),
	);
}

function tno_sms_error() {
	return new WP_Error( 'sms_failed', 'ارسال پیامک ناموفق بود. لطفاً دوباره تلاش کنید.' );
}

/** Kavenegar — verify/lookup (previous behaviour, now optional). */
function tno_sms_send_kavenegar( $phone, $code, array $config ) {
	$url      = 'https://api.kavenegar.com/v1/' . rawurlencode( $config['key'] ) . '/verify/lookup.json';
	$response = wp_remote_post( $url, array(
		'timeout' => 15,
		'body'    => array(
			'receptor' => $phone,
			'token'    => $code,
			'template' => $config['template'],
		) + ( $config['extra'] ?? array() ),
	) );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	return 200 === wp_remote_retrieve_response_code( $response )
		&& isset( $body['return']['status'] )
		&& 200 === (int) $body['return']['status']
		? true
		: tno_sms_error();
}

/** Meli Payamak — pattern (BaseServiceNumber) with username/password, or plain SendSMS. */
function tno_sms_send_melipayamak( $phone, $code, array $config ) {
	$base = array(
		'username' => $config['username'],
		'password' => $config['key'],
		'to'       => $phone,
	);

	if ( '' !== $config['template'] ) {
		$url  = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';
		$body = $base + array(
			'bodyId' => $config['template'],
			'text'   => (string) $code,
		);
	} else {
		$url  = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';
		$body = $base + array(
			'from'    => $config['from'],
			'text'    => tno_sms_message( $code, $config ),
			'isflash' => 'false',
		);
	}

	$result = tno_sms_http_post( $url, array(
		'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8' ),
		'body'    => $body,
	) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	// Failures also carry a non-empty Value (an error code), so only RetStatus or a
	// recId longer than 15 digits count as delivery.
	$json  = is_array( $result['json'] ) ? $result['json'] : array();
	$value = is_array( $result['json'] )
		? (string) ( $result['json']['Value'] ?? '' )
		: trim( $result['body'], "\" \t\n\r\0\x0B" );

	if ( ( is_array( $result['json'] ) && 1 === (int) ( $json['RetStatus'] ?? 0 ) )
		|| ( ctype_digit( $value ) && strlen( $value ) > 15 ) ) {
		return true;
	}
	return tno_sms_error();
}

/** Faraz SMS / IranPayamak — /ws/v1/sms/pattern with the Api-Key header. */
function tno_sms_send_farazsms( $phone, $code, array $config ) {
	$result = tno_sms_http_post( 'https://api.iranpayamak.com/ws/v1/sms/pattern', array(
		'headers' => array(
			'Api-Key'      => $config['key'],
			'Content-Type' => 'application/json',
		),
		'body'    => wp_json_encode( array(
			'code'          => $config['template'],
			'attributes'    => (object) array( $config['code_param'] => (string) $code ),
			'recipient'     => $phone,
			'line_number'   => $config['from'],
			'number_format' => 'english',
		), JSON_UNESCAPED_UNICODE ),
	) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$json = is_array( $result['json'] ) ? $result['json'] : array();
	if ( 'success' === ( $json['status'] ?? null ) && is_numeric( $json['data'] ?? null ) && (int) $json['data'] > 0 ) {
		return true;
	}
	return tno_sms_error();
}

/** SMS.ir — /v1/send/verify with the X-API-KEY header. */
function tno_sms_send_smsir( $phone, $code, array $config ) {
	$template_id = preg_replace( '/[^0-9]/', '', (string) $config['template'] );

	$result = tno_sms_http_post( 'https://api.sms.ir/v1/send/verify', array(
		'headers' => array(
			'Content-Type' => 'application/json; charset=utf-8',
			'X-API-KEY'    => $config['key'],
		),
		'body'    => wp_json_encode( array(
			'mobile'     => $phone,
			'templateId' => absint( $template_id ),
			'parameters' => array(
				array(
					'name'  => $config['code_param'],
					'value' => (string) $code,
				),
			),
		), JSON_UNESCAPED_UNICODE ),
	) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$json = is_array( $result['json'] ) ? $result['json'] : array();
	if ( 1 === (int) ( $json['status'] ?? 0 ) || ! empty( $json['data']['messageId'] ) ) {
		return true;
	}
	return tno_sms_error();
}

/** IPPanel (Edge) — /v1/api/send with the Authorization token. */
function tno_sms_send_ippanel( $phone, $code, array $config ) {
	$result = tno_sms_http_post( 'https://edge.ippanel.com/v1/api/send', array(
		'headers' => array(
			'Authorization' => $config['key'],
			'Content-Type'  => 'application/json; charset=utf-8',
		),
		'body'    => wp_json_encode( array(
			'sending_type' => 'pattern',
			'from_number'  => $config['from'],
			'code'         => $config['template'],
			'recipients'   => array( $phone ),
			'params'       => (object) array( $config['code_param'] => (string) $code ),
		), JSON_UNESCAPED_UNICODE ),
	) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$json = is_array( $result['json'] ) ? $result['json'] : array();
	if ( true === ( $json['meta']['status'] ?? false ) && ! empty( $json['data']['message_outbox_ids'] ) ) {
		return true;
	}
	return tno_sms_error();
}

/**
 * Send the one-time login code through the selected provider.
 *
 * @param array $override Settings of another message: `template`, `code_param`, `text` and, for Kavenegar, `extra` tokens.
 * @return true|WP_Error
 */
function tno_sms_send( $phone, $code, array $override = array() ) {
	$config = array_merge( tno_sms_settings(), $override );
	if ( ! tno_sms_is_configured( $config ) ) {
		return new WP_Error( 'sms_config', 'سامانه پیامک تنظیم نشده است.' );
	}

	$phone = function_exists( 'tno_phone' ) ? ( tno_phone( $phone ) ?: $phone ) : $phone;

	switch ( $config['provider'] ) {
		case 'melipayamak':
			return tno_sms_send_melipayamak( $phone, $code, $config );
		case 'farazsms':
			return tno_sms_send_farazsms( $phone, $code, $config );
		case 'smsir':
			return tno_sms_send_smsir( $phone, $code, $config );
		case 'ippanel':
			return tno_sms_send_ippanel( $phone, $code, $config );
		case 'kavenegar':
		default:
			return tno_sms_send_kavenegar( $phone, $code, $config );
	}
}
