<?php
/**
 * SMS services the theme can send through: what each one needs, how it sends and how it is checked.
 *
 * The accounts, the messages and the log live in inc/sms.php; the settings page in inc/sms-settings.php.
 * Another service can be added with the `tno_sms_gateways` filter.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The services.
 *
 * - fields:  what the account needs. `key` is always the secret.
 * - pattern: words for the pattern field; `var` is how a variable is written in the text of a pattern ({p}: its name).
 * - param:   whether the pattern has named variables.
 * - plain:   can also send plain text from a line when no pattern is set.
 * - max:     longest value a variable takes.
 * - send:    fn( string $phone, string $value, array $config ): array{id: string, note?: string}|WP_Error
 * - account: fn( array $config ): array{credit: float|null, unit?: string, note?: string}|WP_Error. Costs nothing.
 * - lookup:  fn( array $config ): array{active: ?bool, vars: ?string[], text: string}|WP_Error, when the service can show a pattern.
 *
 * @return array<string, array<string, mixed>>
 */
function tno_sms_gateways(): array {
	$payamak_panel = array(
		'fields'  => array(
			'username' => array( 'label' => 'نام کاربری پنل', 'help' => 'همان نامی که با آن وارد پنل می‌شوید.' ),
			'key'      => array( 'label' => 'APIKey پنل', 'help' => 'در پنل از «تنظیمات»، بخش «APIKey جهت استفاده از وب‌سرویس» بردارید. رمز عبور پنل دیگر پذیرفته نمی‌شود.' ),
			'from'     => array( 'label' => 'شماره خط فرستنده', 'optional' => true, 'help' => 'فقط وقتی لازم است که بدون الگو و با متن ساده می‌فرستید.', 'example' => '50001234' ),
		),
		'pattern' => array( 'label' => 'کد متن (bodyId)', 'example' => '123456', 'var' => '{0}' ),
		'param'   => false,
		'plain'   => true,
		'steps'   => array( 'در پنل، بخش وب‌سرویس خدماتی، متن الگو را ثبت کنید و منتظر تأیید بمانید.', 'کد متن تأییدشده (bodyId) را در همین صفحه وارد کنید.', 'APIKey پنل را وارد کنید. اگر محدودیت آی‌پی فعال است، آی‌پی سرور سایت را مجاز کنید.' ),
		'send'    => 'tno_sms_send_payamak_panel',
		'account' => 'tno_sms_account_payamak_panel',
	);

	return (array) apply_filters( 'tno_sms_gateways', array(
		'kavenegar'   => array(
			'label'   => 'کاوه‌نگار',
			'site'    => 'kavenegar.com',
			'docs'    => 'https://kavenegar.com/rest.html',
			'fields'  => array(
				'key' => array( 'label' => 'کلید API', 'help' => 'در پنل کاوه‌نگار، بخش تنظیمات حساب.' ),
			),
			'pattern' => array( 'label' => 'نام الگو', 'example' => 'trendino-login', 'var' => '%token' ),
			'param'   => false,
			'max'     => 100,
			'steps'   => array( 'سرویس «اعتبارسنجی» را در پنل فعال کنید.', 'یک الگو با متن نمونه پایین بسازید و منتظر تأیید بمانید.', 'کلید API و نام الگو را در همین صفحه وارد کنید.' ),
			'send'    => 'tno_sms_send_kavenegar',
			'account' => 'tno_sms_account_kavenegar',
		),
		'melipayamak' => array( 'label' => 'ملی پیامک', 'site' => 'melipayamak.com', 'docs' => 'https://www.melipayamak.com/api/' ) + $payamak_panel,
		'farapayamak' => array( 'label' => 'فراپیامک', 'site' => 'farapayamak.ir', 'docs' => 'https://docs.farapayamak.ir/' ) + $payamak_panel,
		'farazsms'    => array(
			'label'   => 'فراز اس‌ام‌اس',
			'site'    => 'farazsms.com',
			'docs'    => 'https://docs.farazsms.com/fa',
			'fields'  => array(
				'key'  => array( 'label' => 'کلید دسترسی (Api-Key)', 'help' => 'در پنل: «خدمات و وب‌سرویس»، سپس «لیست کلیدهای دسترسی».' ),
				'from' => array( 'label' => 'شماره خط فرستنده', 'help' => 'خط خدماتی انتخاب کنید تا پیامک به شماره‌هایی که تبلیغات را بسته‌اند هم برسد. خط خدماتی عمومی این سرویس 90008361 است.', 'example' => '90008361' ),
			),
			'pattern' => array( 'label' => 'کد پترن', 'example' => 'SJ3FgPrE0C', 'var' => '%{p}%' ),
			'param'   => true,
			'steps'   => array( 'در پنل یک پترن با متن نمونه پایین بسازید و منتظر تأیید بمانید.', 'کلید دسترسی وب‌سرویس را بسازید.', 'کلید، شماره خط و کد پترن را در همین صفحه وارد کنید.' ),
			'send'    => 'tno_sms_send_farazsms',
			'account' => 'tno_sms_account_farazsms',
			'lookup'  => 'tno_sms_lookup_farazsms',
		),
		'smsir'       => array(
			'label'   => 'SMS.ir',
			'site'    => 'sms.ir',
			'docs'    => 'https://sms.ir/rest-api/',
			'fields'  => array(
				'key' => array( 'label' => 'کلید وب‌سرویس (API Key)', 'help' => 'در پنل، بخش برنامه‌نویسان. کلید Sandbox پیامک واقعی نمی‌فرستد.' ),
			),
			'pattern' => array( 'label' => 'شناسه قالب', 'example' => '100000', 'var' => '#{p}#' ),
			'param'   => true,
			'max'     => 25,
			'steps'   => array( 'در پنل، بخش ارسال سریع، یک قالب با متن نمونه پایین بسازید و منتظر تأیید بمانید.', 'از بخش برنامه‌نویسان یک کلید API تولیدی بسازید.', 'کلید و شناسه عددی قالب را در همین صفحه وارد کنید.' ),
			'send'    => 'tno_sms_send_smsir',
			'account' => 'tno_sms_account_smsir',
		),
		'ippanel'     => array(
			'label'   => 'IPPanel',
			'site'    => 'ippanel.com',
			'docs'    => 'https://ippanelcom.github.io/Edge-Document/docs/',
			'fields'  => array(
				'key'  => array( 'label' => 'کلید دسترسی (API Key)', 'help' => 'در پنل: «توسعه‌دهندگان»، سپس «کلیدهای دسترسی».' ),
				'from' => array( 'label' => 'شماره خط فرستنده', 'help' => 'خطی که در همین پنل فعال است.', 'example' => '3000505' ),
			),
			'pattern' => array( 'label' => 'کد پترن', 'example' => 'aibg4dsfertj5ht', 'var' => '%{p}%' ),
			'param'   => true,
			'steps'   => array( 'در پنل یک پترن با متن نمونه پایین بسازید و منتظر تأیید بمانید.', 'از بخش توسعه‌دهندگان یک کلید دسترسی بسازید.', 'کلید، شماره خط و کد پترن را در همین صفحه وارد کنید.' ),
			'send'    => 'tno_sms_send_ippanel',
			'account' => 'tno_sms_account_ippanel',
			'lookup'  => 'tno_sms_lookup_ippanel',
		),
		'ghasedak'    => array(
			'label'   => 'قاصدک',
			'site'    => 'ghasedak.me',
			'docs'    => 'https://github.com/ghasedakapi/ghasedaksms-php',
			'fields'  => array(
				'key' => array( 'label' => 'کلید API', 'help' => 'در پنل قاصدک، بخش کلیدهای API.' ),
			),
			'pattern' => array( 'label' => 'نام قالب', 'example' => 'trendinoLogin', 'var' => '%{p}%' ),
			'param'   => true,
			'steps'   => array( 'در پنل یک قالب پیامک اعتبارسنجی با متن نمونه پایین بسازید و منتظر تأیید بمانید.', 'کلید API را بسازید.', 'کلید، نام قالب و نام متغیر را درست مثل پنل در همین صفحه وارد کنید.' ),
			'send'    => 'tno_sms_send_ghasedak',
			'account' => 'tno_sms_account_ghasedak',
		),
	) );
}

/* ==========================================================================
   Errors
   ========================================================================== */

/**
 * An error the shop owner can act on.
 *
 * @param string $reason One of the reasons below.
 * @param string $detail What the service itself answered.
 */
function tno_sms_error( string $reason, string $detail = '' ): WP_Error {
	$texts = array(
		'config'    => 'اطلاعات این سرویس کامل نیست.',
		'auth'      => 'کلید یا نام کاربری پذیرفته نشد. مقدار را دوباره از پنل کپی کنید و مراقب فاصله اضافی باشید.',
		'password'  => 'این سرویس رمز عبور پنل را نمی‌پذیرد. به جای آن APIKey را از بخش تنظیمات پنل وارد کنید.',
		'ip'        => 'پنل اجازه اتصال از این سرور را نمی‌دهد. آی‌پی سرور سایت را در پنل به فهرست مجاز اضافه کنید.',
		'credit'    => 'اعتبار پنل کافی نیست. پنل پیامک را شارژ کنید.',
		'account'   => 'حساب پنل غیرفعال یا محدود است یا به این سرویس دسترسی ندارد. در پنل، وضعیت حساب و مدارک را بررسی کنید.',
		'trial'     => 'حساب آزمایشی فقط به شماره صاحب حساب پیامک می‌فرستد.',
		'template'  => 'الگو پیدا نشد یا هنوز تأیید نشده است. نام یا کد الگو را با پنل مقایسه کنید.',
		'param'     => 'متغیر الگو با تنظیمات این صفحه جور نیست. متن الگو در پنل را با متن نمونه مقایسه کنید.',
		'sender'    => 'شماره خط فرستنده درست نیست یا به این پنل تعلق ندارد.',
		'recipient' => 'شماره موبایل گیرنده درست نیست.',
		'blocked'   => 'این شماره دریافت پیامک را بسته است (فهرست سیاه مخابرات). با شماره دیگر یا خط خدماتی امتحان کنید.',
		'limit'     => 'تعداد ارسال از سقف مجاز پنل گذشته است. کمی بعد دوباره امتحان کنید.',
		'content'   => 'متن پیامک پذیرفته نشد. ممکن است لینک، کلمه فیلترشده یا نویسه غیرمجاز داشته باشد.',
		'busy'      => 'سرویس پیامک موقتاً پاسخ نمی‌دهد یا در حال بروزرسانی است.',
		'refused'   => 'سرویس پیامک درخواست این سرور را رد کرد. ممکن است دسترسی این سرور یا کشور آن بسته باشد.',
		'timeout'   => 'سرویس پیامک در زمان مناسب پاسخ نداد. اتصال سرور سایت به این سرویس را با میزبان بررسی کنید.',
		'network'   => 'سرور سایت نتوانست به سرویس پیامک وصل شود. از میزبان بخواهید اتصال خروجی به این سرویس را باز کند.',
		'failed'    => 'سرویس پیامک ارسال را نپذیرفت.',
	);
	$reason = isset( $texts[ $reason ] ) ? $reason : 'failed';
	return new WP_Error( 'sms_' . $reason, $texts[ $reason ], array( 'detail' => trim( $detail ) ) );
}

/** The reason behind a Persian or English message of a service that gives no code. */
function tno_sms_guess_reason( string $message ): string {
	$words = array(
		'credit'    => '/اعتبار(?!\s*سنجی)|موجودی|شارژ|credit|balance/iu',
		'auth'      => '/api.?key|کلید|توکن|token|unauthori/iu',
		'template'  => '/پترن|الگو|قالب|pattern|template/iu',
		'param'     => '/متغیر|پارامتر|attribute|param/iu',
		'sender'    => '/خط ارسال|شماره خط|خط فرستنده|\bline\b|line_number|from_number/iu',
		'recipient' => '/گیرنده|recipient|receptor|mobile/iu',
	);
	foreach ( $words as $reason => $pattern ) {
		if ( preg_match( $pattern, $message ) ) {
			return $reason;
		}
	}
	return 'failed';
}

/* ==========================================================================
   Requests
   ========================================================================== */

/**
 * Call a service.
 *
 * @param array|null $json Sent as JSON.
 * @param array|null $form Sent as form fields.
 * @return array{status: int, json: array}|WP_Error
 */
function tno_sms_request( string $method, string $url, array $headers = array(), ?array $json = null, ?array $form = null ) {
	$args = array(
		'method'      => $method,
		'timeout'     => 12,
		'redirection' => 0,
		'headers'     => array( 'Accept' => 'application/json' ) + $headers,
	);
	if ( null !== $json ) {
		$args['headers']['Content-Type'] = 'application/json; charset=utf-8';
		$args['body']                    = (string) wp_json_encode( $json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	} elseif ( null !== $form ) {
		$args['body'] = $form;
	}

	$response = wp_remote_request( $url, $args );
	if ( is_wp_error( $response ) ) {
		$message = $response->get_error_message();
		return tno_sms_error( preg_match( '/timed? ?out|error 28\b/i', $message ) ? 'timeout' : 'network', $message );
	}

	$status = (int) wp_remote_retrieve_response_code( $response );
	$body   = trim( (string) wp_remote_retrieve_body( $response ) );
	$answer = json_decode( $body, true );
	if ( ! is_array( $answer ) ) {
		// A bare number is an answer of older services; a web page is not.
		if ( $status < 300 && is_scalar( $answer ) ) {
			return array( 'status' => $status, 'json' => array( 'Value' => (string) $answer ) );
		}
		$detail = sprintf( 'HTTP %d', $status );
		return tno_sms_error( 401 === $status ? 'auth' : ( 429 === $status ? 'limit' : ( $status >= 500 ? 'busy' : ( 403 === $status ? 'refused' : 'failed' ) ) ), $detail );
	}
	return array( 'status' => $status, 'json' => $answer );
}

/** A message of a service as one line; some send lists of messages. */
function tno_sms_flatten( $message ): string {
	if ( is_array( $message ) ) {
		$parts = array();
		array_walk_recursive( $message, static function ( $part ) use ( &$parts ): void {
			$parts[] = is_scalar( $part ) ? (string) $part : '';
		} );
		return implode( ' - ', array_unique( array_filter( $parts ) ) );
	}
	return is_scalar( $message ) ? (string) $message : '';
}

/** +98… form of a mobile number or a sender line. */
function tno_sms_e164( string $number ): string {
	$number = preg_replace( '/[^0-9+]/', '', $number );
	if ( '' === $number || '+' === $number[0] ) {
		return $number;
	}
	return '+98' . preg_replace( '/^(?:0098|98(?=\d{6,})|0)/', '', $number );
}

/* ==========================================================================
   Kavenegar
   ========================================================================== */

function tno_sms_call_kavenegar( string $path, array $config, ?array $form = null ) {
	$answer = tno_sms_request( $form ? 'POST' : 'GET', 'https://api.kavenegar.com/v1/' . rawurlencode( $config['key'] ) . $path, array(), null, $form );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$code = (int) ( $answer['json']['return']['status'] ?? 0 );
	if ( 200 === $code ) {
		$entries = $answer['json']['entries'] ?? array();
		return is_array( $entries ) ? ( isset( $entries[0] ) && is_array( $entries[0] ) ? $entries[0] : $entries ) : array();
	}
	$reasons = array( 401 => 'account', 403 => 'auth', 407 => 'account', 409 => 'busy', 411 => 'recipient', 412 => 'sender', 418 => 'credit', 422 => 'content', 424 => 'template', 426 => 'account', 429 => 'ip', 431 => 'param', 432 => 'param', 451 => 'limit', 501 => 'trial' );
	return tno_sms_error( $reasons[ $code ] ?? 'failed', sprintf( 'کد %d: %s', $code, tno_sms_flatten( $answer['json']['return']['message'] ?? '' ) ) );
}

function tno_sms_send_kavenegar( string $phone, string $value, array $config ) {
	// `token` takes neither spaces nor underscores; `token20` takes spaces.
	$value  = str_replace( '_', ' ', $value );
	$fields = array(
		'receptor' => $phone,
		'template' => $config['template'],
		'token'    => preg_replace( '/\s+/u', "\u{200C}", $value ),
	);
	if ( false !== strpos( $value, ' ' ) ) {
		$fields['token20'] = $value;
	}
	$entry = tno_sms_call_kavenegar( '/verify/lookup.json', $config, (array) ( $config['extra'] ?? array() ) + $fields );
	return is_wp_error( $entry ) ? $entry : array( 'id' => tno_sms_flatten( $entry['messageid'] ?? '' ) );
}

function tno_sms_account_kavenegar( array $config ) {
	$entry = tno_sms_call_kavenegar( '/account/info.json', $config );
	return is_wp_error( $entry ) ? $entry : array( 'credit' => isset( $entry['remaincredit'] ) ? (float) $entry['remaincredit'] : null, 'unit' => 'ریال' );
}

/* ==========================================================================
   MeliPayamak and FaraPayamak (one web service)
   ========================================================================== */

/** Returns the value of the answer, or WP_Error. */
function tno_sms_call_payamak_panel( string $method, array $config, array $form = array() ) {
	$answer = tno_sms_request( 'POST', 'https://rest.payamak-panel.com/api/SendSMS/' . $method, array(), null, array( 'username' => $config['username'], 'password' => $config['key'] ) + $form );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$value  = trim( tno_sms_flatten( $answer['json']['Value'] ?? '' ) );
	$status = isset( $answer['json']['RetStatus'] ) ? (int) $answer['json']['RetStatus'] : null;

	// Failures arrive with HTTP 200, as a short number in Value or in RetStatus. A message id is much longer.
	if ( 'GetCredit' === $method ) {
		$is_ok = 1 === $status && is_numeric( $value ) && (float) $value >= 0;
	} else {
		$is_id = ctype_digit( $value ) && strlen( $value ) > 8;
		$is_ok = $is_id || ( 1 === $status && ! preg_match( '/^(?:-\d{1,4}|0|[2-9]|\d{2,3})$/', $value ) );
	}
	if ( $is_ok ) {
		return $value;
	}

	$code    = preg_match( '/^-?\d{1,4}$/', $value ) && ( '1' !== $value ) && ( '0' !== $value || null === $status || 1 === $status ) ? (int) $value : (int) $status;
	$reasons = array(
		-110 => 'password', -109 => 'ip', -108 => 'ip', -10 => 'content', -7 => 'sender', -6 => 'busy', -5 => 'param', -4 => 'template', -3 => 'sender', -2 => 'recipient', -1 => 'account',
		0 => 'auth', 2 => 'credit', 3 => 'limit', 4 => 'limit', 5 => 'sender', 6 => 'busy', 7 => 'content', 9 => 'sender', 10 => 'account', 11 => 'blocked', 12 => 'account', 16 => 'recipient', 17 => 'content', 18 => 'recipient', 35 => 'blocked',
	);
	return tno_sms_error( $reasons[ $code ] ?? 'failed', trim( sprintf( 'کد %d %s', $code, tno_sms_flatten( $answer['json']['StrRetStatus'] ?? '' ) ) ) );
}

function tno_sms_send_payamak_panel( string $phone, string $value, array $config ) {
	if ( '' !== $config['template'] ) {
		// «;» stands between two variables.
		$id = tno_sms_call_payamak_panel( 'BaseServiceNumber', $config, array( 'to' => $phone, 'bodyId' => $config['template'], 'text' => str_replace( ';', '،', $value ) ) );
	} else {
		$id = tno_sms_call_payamak_panel( 'SendSMS', $config, array( 'to' => $phone, 'from' => $config['from'], 'text' => tno_sms_message( $value, $config ), 'isflash' => 'false' ) );
	}
	return is_wp_error( $id ) ? $id : array( 'id' => $id );
}

function tno_sms_account_payamak_panel( array $config ) {
	$credit = tno_sms_call_payamak_panel( 'GetCredit', $config );
	return is_wp_error( $credit ) ? $credit : array( 'credit' => (float) $credit );
}

/* ==========================================================================
   Faraz SMS (IranPayamak web service)
   ========================================================================== */

function tno_sms_call_farazsms( string $method, string $path, array $config, ?array $json = null ) {
	$answer = tno_sms_request( $method, 'https://api.iranpayamak.com/ws/v1' . $path, array( 'Api-Key' => $config['key'] ), $json );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	if ( 'success' === ( $answer['json']['status'] ?? '' ) && $answer['status'] < 300 ) {
		return $answer['json'];
	}
	$message = tno_sms_flatten( $answer['json']['message'] ?? '' );
	$errors  = tno_sms_flatten( $answer['json']['errors'] ?? '' );
	$status  = $answer['status'];
	$reason  = 401 === $status ? 'auth' : ( 429 === $status ? 'limit' : ( $status >= 500 ? 'busy' : ( 404 === $status ? 'template' : tno_sms_guess_reason( $message . ' ' . $errors ) ) ) );
	return tno_sms_error( $reason, trim( sprintf( 'HTTP %d: %s %s', $status, $message, $errors ) ) );
}

function tno_sms_send_farazsms( string $phone, string $value, array $config ) {
	$answer = tno_sms_call_farazsms( 'POST', '/sms/pattern', $config, array(
		'code'          => $config['template'],
		'attributes'    => (object) array( $config['code_param'] => $value ),
		'recipient'     => $phone,
		'line_number'   => $config['from'],
		'number_format' => 'english',
	) );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	// `data` is the send request; older answers held only its number.
	$data = $answer['data'] ?? '';
	$id   = tno_sms_flatten( is_array( $data ) ? ( $data['id'] ?? '' ) : $data );
	if ( '' === $id || '0' === $id ) {
		return tno_sms_error( 'failed', tno_sms_flatten( $answer['message'] ?? '' ) );
	}
	$is_ad_line = in_array( 'service_pattern_on_non_service_line', array_column( array_filter( (array) ( $answer['warnings'] ?? array() ), 'is_array' ), 'code' ), true );
	return array( 'id' => $id, 'note' => $is_ad_line ? 'خط فرستنده خدماتی نیست؛ پیامک به شماره‌هایی که تبلیغات را بسته‌اند نمی‌رسد.' : '' );
}

function tno_sms_account_farazsms( array $config ) {
	$answer = tno_sms_call_farazsms( 'GET', '/account/balance', $config );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$count = $answer['data']['balanceCount'] ?? null;
	return array(
		'credit' => isset( $answer['data']['balanceAmount'] ) ? (float) $answer['data']['balanceAmount'] : null,
		'note'   => is_numeric( $count ) ? sprintf( 'حدود %s پیامک', tno_fa_digits( number_format( (float) $count ) ) ) : '',
	);
}

function tno_sms_lookup_farazsms( array $config ) {
	$answer = tno_sms_call_farazsms( 'GET', '/patterns/' . rawurlencode( $config['template'] ), $config );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$data = is_array( $answer['data'] ?? null ) ? $answer['data'] : array();
	return array(
		'active' => isset( $data['status'] ) ? 'active' === $data['status'] : null,
		'vars'   => is_array( $data['attributes'] ?? null ) ? array_column( $data['attributes'], 'var' ) : null,
		'text'   => tno_sms_flatten( $data['text'] ?? '' ),
	);
}

/* ==========================================================================
   SMS.ir
   ========================================================================== */

function tno_sms_call_smsir( string $method, string $path, array $config, ?array $json = null ) {
	$answer = tno_sms_request( $method, 'https://api.sms.ir/v1' . $path, array( 'X-API-KEY' => $config['key'] ), $json );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$code = (int) ( $answer['json']['status'] ?? -1 );
	if ( 1 === $code ) {
		return $answer['json'];
	}
	$reasons = array( 0 => 'busy', 10 => 'auth', 11 => 'auth', 12 => 'ip', 13 => 'account', 14 => 'account', 20 => 'limit', 101 => 'sender', 102 => 'credit', 104 => 'recipient', 113 => 'template', 114 => 'param', 115 => 'blocked', 116 => 'param', 117 => 'content', 118 => 'limit' );
	return tno_sms_error( $reasons[ $code ] ?? ( 401 === $answer['status'] ? 'auth' : 'failed' ), sprintf( 'کد %d: %s', $code, tno_sms_flatten( $answer['json']['message'] ?? '' ) ) );
}

function tno_sms_send_smsir( string $phone, string $value, array $config ) {
	$answer = tno_sms_call_smsir( 'POST', '/send/verify', $config, array(
		'mobile'     => $phone,
		'templateId' => (int) preg_replace( '/\D/', '', $config['template'] ),
		'parameters' => array( array( 'name' => $config['code_param'], 'value' => $value ) ),
	) );
	return is_wp_error( $answer ) ? $answer : array( 'id' => tno_sms_flatten( $answer['data']['messageId'] ?? '' ) );
}

function tno_sms_account_smsir( array $config ) {
	$answer = tno_sms_call_smsir( 'GET', '/credit', $config );
	return is_wp_error( $answer ) ? $answer : array( 'credit' => is_numeric( $answer['data'] ?? null ) ? (float) $answer['data'] : null );
}

/* ==========================================================================
   IPPanel (Edge)
   ========================================================================== */

function tno_sms_call_ippanel( string $method, string $path, array $config, ?array $json = null ) {
	$answer = tno_sms_request( $method, 'https://edge.ippanel.com/v1/api' . $path, array( 'Authorization' => $config['key'] ), $json );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$meta = is_array( $answer['json']['meta'] ?? null ) ? $answer['json']['meta'] : array();
	if ( true === ( $meta['status'] ?? false ) ) {
		return is_array( $answer['json']['data'] ?? null ) ? $answer['json']['data'] : array();
	}

	$message = tno_sms_flatten( $meta['message'] ?? '' );
	$errors  = is_array( $meta['errors'] ?? null ) ? $meta['errors'] : array();
	$reason  = 401 === $answer['status'] ? 'auth' : ( 404 === $answer['status'] ? 'template' : ( $answer['status'] >= 500 ? 'busy' : '' ) );
	foreach ( array( 'from_number' => 'sender', 'recipients' => 'recipient', 'code' => 'template', 'params' => 'param' ) as $field => $why ) {
		if ( ! $reason && preg_grep( '/^' . $field . '(\.|$)/', array_map( 'strval', array_keys( $errors ) ) ) ) {
			$reason = $why;
		}
	}
	return tno_sms_error( $reason ?: tno_sms_guess_reason( $message ), trim( sprintf( 'HTTP %d: %s', $answer['status'], implode( ' - ', array_unique( array_filter( array( $message, tno_sms_flatten( $errors ) ) ) ) ) ) ) );
}

function tno_sms_send_ippanel( string $phone, string $value, array $config ) {
	$data = tno_sms_call_ippanel( 'POST', '/send', $config, array(
		'sending_type' => 'pattern',
		'from_number'  => tno_sms_e164( $config['from'] ),
		'code'         => $config['template'],
		'recipients'   => array( tno_sms_e164( $phone ) ),
		'params'       => (object) array( $config['code_param'] => $value ),
	) );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$id = tno_sms_flatten( $data['message_outbox_ids'] ?? '' );
	return '' === $id ? tno_sms_error( 'failed', 'شناسه پیامک برنگشت.' ) : array( 'id' => $id );
}

function tno_sms_account_ippanel( array $config ) {
	$data = tno_sms_call_ippanel( 'GET', '/payment/credit/mine', $config );
	return is_wp_error( $data ) ? $data : array( 'credit' => is_numeric( $data['credit'] ?? null ) ? (float) $data['credit'] : null );
}

function tno_sms_lookup_ippanel( array $config ) {
	$data = tno_sms_call_ippanel( 'GET', '/patterns/' . rawurlencode( $config['template'] ), $config );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	return array(
		'active' => isset( $data['pattern_status'] ) ? 'active' === $data['pattern_status'] : null,
		'vars'   => is_array( $data['variable'] ?? null ) ? array_column( $data['variable'], 'name' ) : null,
		'text'   => tno_sms_flatten( $data['pattern_message'] ?? '' ),
	);
}

/* ==========================================================================
   Ghasedak
   ========================================================================== */

function tno_sms_call_ghasedak( string $method, string $path, array $config, ?array $json = null ) {
	$answer = tno_sms_request( $method, 'https://gateway.ghasedak.me/rest/api/v1/WebService' . $path, array( 'ApiKey' => $config['key'] ), $json );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	if ( ! empty( $answer['json']['isSuccess'] ) && isset( $answer['json']['data'] ) ) {
		return (array) $answer['json']['data'];
	}
	$message = tno_sms_flatten( $answer['json']['message'] ?? '' );
	$code    = (int) ( $answer['json']['statusCode'] ?? $answer['status'] );
	$reason  = in_array( 401, array( $code, $answer['status'] ), true ) ? 'auth' : ( $answer['status'] >= 500 ? 'busy' : tno_sms_guess_reason( $message ) );
	return tno_sms_error( $reason, sprintf( 'کد %d: %s', $code, $message ) );
}

function tno_sms_send_ghasedak( string $phone, string $value, array $config ) {
	$data = tno_sms_call_ghasedak( 'POST', '/SendOtpSMS', $config, array(
		'sendDate'     => gmdate( 'c' ),
		'receptors'    => array( array( 'mobile' => $phone, 'clientReferenceId' => wp_generate_uuid4() ) ),
		'templateName' => $config['template'],
		'inputs'       => array( array( 'param' => $config['code_param'], 'value' => $value ) ),
		'udh'          => false,
		'isVoice'      => false,
	) );
	return is_wp_error( $data ) ? $data : array( 'id' => tno_sms_flatten( $data['items'][0]['messageId'] ?? '' ) );
}

function tno_sms_account_ghasedak( array $config ) {
	$data = tno_sms_call_ghasedak( 'GET', '/GetAccountInformation', $config );
	return is_wp_error( $data ) ? $data : array( 'credit' => is_numeric( $data['credit'] ?? null ) ? (float) $data['credit'] : null );
}
