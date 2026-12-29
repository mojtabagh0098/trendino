<?php
/**
 * «سامانه پیامکی» in the theme settings: accounts, patterns, checks, test messages and the log.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_enqueue_scripts', function ( $hook ): void {
	if ( 'toplevel_page_tno-settings' !== $hook ) {
		return;
	}
	foreach ( array( 'css', 'js' ) as $type ) {
		$file = "/assets/$type/admin-sms.$type";
		$url  = get_template_directory_uri() . $file;
		$ver  = (string) filemtime( get_template_directory() . $file );
		'css' === $type ? wp_enqueue_style( 'tno-sms', $url, array( 'tno-settings' ), $ver ) : wp_enqueue_script( 'tno-sms', $url, array( 'tno-settings' ), $ver, true );
	}
}, 20 );

/* ==========================================================================
   Reading the form
   ========================================================================== */

/**
 * The form as clean values. An empty key keeps the saved one.
 *
 * @param array $post Unslashed request.
 * @return array{provider: string, backup: string, accounts: array<string, array<string, mixed>>}
 */
function tno_sms_form( array $post ): array {
	$form     = is_array( $post['sms'] ?? null ) ? $post['sms'] : array();
	$saved    = tno_sms_accounts();
	$gateways = tno_sms_gateways();
	$text     = static fn( $value ): string => is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '';
	$latin    = static fn( string $value ): string => strtr( $value, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );

	$accounts = array();
	foreach ( $gateways as $id => $gateway ) {
		if ( ! is_array( $form['accounts'][ $id ] ?? null ) ) {
			if ( isset( $saved[ $id ] ) ) {
				$accounts[ $id ] = $saved[ $id ];
			}
			continue;
		}
		$in      = $form['accounts'][ $id ];
		$account = array( 'key' => (string) ( $saved[ $id ]['key'] ?? '' ), 'username' => $text( $in['username'] ?? '' ), 'from' => preg_replace( '/[^0-9+]/', '', $latin( $text( $in['from'] ?? '' ) ) ), 'messages' => array() );
		// A key may hold any printable character, so only spaces and control characters go.
		$key = is_string( $in['key'] ?? null ) ? preg_replace( '/[\x00-\x20\x7F]|\x{200B}|\x{200C}|\x{200E}|\x{200F}|\x{FEFF}/u', '', $in['key'] ) : '';
		if ( $key ) {
			$account['key'] = $key;
		} elseif ( ! empty( $in['clear_key'] ) ) {
			$account['key'] = '';
		}
		foreach ( tno_sms_messages() as $name => $message ) {
			$own = is_array( $in['messages'][ $name ] ?? null ) ? $in['messages'][ $name ] : array();
			$account['messages'][ $name ] = array_filter( array(
				'template' => $latin( $text( $own['template'] ?? '' ) ),
				// People copy the name together with its marks: %code%, #code#, {code}.
				'param'    => trim( $text( $own['param'] ?? '' ), "%#{}[] \t" ),
				'text'     => is_scalar( $own['text'] ?? '' ) ? trim( sanitize_textarea_field( (string) ( $own['text'] ?? '' ) ) ) : '',
			), 'strlen' );
		}
		if ( array_filter( array( $account['key'], $account['username'], $account['from'], array_filter( $account['messages'] ) ) ) ) {
			$accounts[ $id ] = $account;
		}
	}

	$provider = sanitize_key( $text( $form['provider'] ?? '' ) );
	$provider = isset( $gateways[ $provider ] ) ? $provider : tno_sms_provider();
	$backup   = sanitize_key( $text( $form['backup'] ?? '' ) );
	return array( 'provider' => $provider, 'backup' => isset( $gateways[ $backup ] ) && $backup !== $provider ? $backup : '', 'accounts' => $accounts );
}

/** Called by the settings page. */
function tno_sms_settings_save( array $post ): void {
	$form = tno_sms_form( $post );
	update_option( 'tno_sms_accounts', $form['accounts'], false );

	$options = array_diff_key( (array) get_option( 'tno_auth_settings', array() ), array_flip( array( 'sms_username', 'sms_template', 'sms_code_param', 'sms_from', 'sms_text' ) ) );
	update_option( 'tno_auth_settings', array( 'sms_provider' => $form['provider'], 'sms_backup' => $form['backup'] ) + $options, false );

	// Where these values lived before every service had its own account.
	delete_option( 'tno_sms_api_key' );
	remove_theme_mod( 'tno_stock_sms_template' );
	remove_theme_mod( 'tno_stock_sms_param' );
}

/* ==========================================================================
   Check, test and log requests
   ========================================================================== */

/** Ends the request when the user may not do this. Returns the unslashed request. */
function tno_sms_guard( string $action, int $max ): array {
	check_ajax_referer( 'tno_settings_ajax', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
	}
	if ( ! tno_license_active() ) {
		wp_send_json_error( array( 'message' => tno_license_message() ), 403 );
	}
	if ( ! tno_rate_limit_hit( 'sms_' . $action, $max, 10 * MINUTE_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'تعداد درخواست‌ها زیاد است. چند دقیقه دیگر دوباره امتحان کنید.' ), 429 );
	}
	return wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
}

/** The service a request is about, and its values from the form. */
function tno_sms_requested( array $post, array $form ): array {
	$provider = is_string( $post['gateway'] ?? null ) ? sanitize_key( $post['gateway'] ) : '';
	$provider = isset( tno_sms_gateways()[ $provider ] ) ? $provider : $form['provider'];
	return array( $provider, $form['accounts'][ $provider ] ?? array() );
}

function tno_sms_is_saved( string $message, string $provider, array $account ): bool {
	return tno_sms_fingerprint( tno_sms_config( $message, $provider ) ) === tno_sms_fingerprint( tno_sms_config( $message, $provider, $account ) );
}

add_action( 'wp_ajax_tno_sms_check', function (): void {
	$post = tno_sms_guard( 'check', 30 );
	[ $provider, $account ] = tno_sms_requested( $post, tno_sms_form( $post ) );
	wp_send_json_success( array( 'rows' => tno_sms_check( $provider, $account ) ) );
} );

add_action( 'wp_ajax_tno_sms_test', function (): void {
	$post     = tno_sms_guard( 'test', 10 );
	$messages = tno_sms_messages();
	$message  = is_string( $post['message'] ?? null ) && isset( $messages[ $post['message'] ] ) ? $post['message'] : 'login';
	$phone    = tno_phone( is_string( $post['phone'] ?? null ) ? $post['phone'] : '' );
	if ( ! $phone ) {
		wp_send_json_error( array( 'message' => 'شماره موبایل را مثل 09121234567 وارد کنید.', 'field' => 'phone' ), 400 );
	}

	[ $provider, $account ] = tno_sms_requested( $post, tno_sms_form( $post ) );
	$config  = tno_sms_config( $message, $provider, $account );
	$missing = tno_sms_missing( $config );
	if ( $missing ) {
		wp_send_json_error( array( 'message' => sprintf( 'اول این موارد را برای %s پر کنید: %s.', $config['label'], implode( '، ', $missing ) ) ), 400 );
	}

	$result = tno_sms_deliver( $phone, tno_sms_test_value( $message ), $config, true );
	$answer = array(
		'log'    => tno_sms_log_rows(),
		'status' => tno_sms_status(),
		'saved'  => tno_sms_is_saved( $message, $provider, $account ),
	);
	if ( is_wp_error( $result ) ) {
		wp_send_json_success( $answer + array( 'ok' => false, 'title' => 'پیامک فرستاده نشد', 'text' => $result->get_error_message(), 'detail' => (string) $result->get_error_data()['detail'] ) );
	}
	wp_send_json_success( $answer + array(
		'ok'     => true,
		'title'  => sprintf( '%s پیامک را پذیرفت', $config['label'] ),
		'text'   => sprintf( 'باید تا یک دقیقه دیگر پیامکی با %s «%s» به %s برسد.', $messages[ $message ]['value'], $result['value'], $phone )
			. ( $result['note'] ? ' ' . $result['note'] : '' ),
		'detail' => trim( ( $result['id'] ? 'شناسه پیامک: ' . $result['id'] . ' - ' : '' ) . sprintf( 'زمان پاسخ: %s ثانیه', number_format( $result['ms'] / 1000, 1 ) ) ),
	) );
} );

add_action( 'wp_ajax_tno_sms_clear_log', function (): void {
	tno_sms_guard( 'clear', 30 );
	update_option( 'tno_sms_log', array( 'rows' => array() ) + tno_sms_log(), false );
	wp_send_json_success( array( 'log' => tno_sms_log_rows() ) );
} );

/** What a test message carries: a random code, or the name of a real product. */
function tno_sms_test_value( string $message ): string {
	if ( 'stock' === $message ) {
		$ids = get_posts( array( 'post_type' => 'product', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true ) );
		return $ids ? wp_strip_all_tags( get_post_field( 'post_title', $ids[0], 'raw' ) ) : 'کالای نمونه';
	}
	return (string) apply_filters( 'tno_sms_test_value', (string) random_int( 10000, 99999 ), $message );
}

/** The shop owner hears about failing login codes on the dashboard too; the page itself is opened rarely. */
add_action( 'admin_notices', function (): void {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$status = tno_sms_status();
	if ( 'error' === $status['state'] ) {
		printf(
			'<div class="notice notice-error"><p><strong>%s.</strong> %s <a href="%s">بررسی سامانه پیامکی</a></p></div>',
			esc_html( $status['title'] ),
			esc_html( $status['text'] ),
			esc_url( admin_url( 'admin.php?page=tno-settings&tab=sms' ) )
		);
	}
} );

/* ==========================================================================
   Page
   ========================================================================== */

/** Banner class and icon of a state. */
function tno_sms_state_look( string $state ): array {
	$looks = array( 'ok' => array( 'ready', 'yes-alt', 'is-ok' ), 'custom' => array( 'ready', 'admin-plugins', 'is-ok' ), 'error' => array( 'error', 'warning', 'is-error' ) );
	return $looks[ $state ] ?? array( 'warning', 'info-outline', 'is-warn' );
}

/** Ids of the services with all they need for the login code. */
function tno_sms_ready_gateways(): array {
	return array_values( array_filter( array_keys( tno_sms_gateways() ), static fn( string $id ): bool => tno_sms_is_configured( tno_sms_config( 'login', $id ) ) ) );
}

/** Inside the form of the tab. */
function tno_sms_settings_render(): void {
	$gateways = tno_sms_gateways();
	$provider = tno_sms_provider();
	$backup   = tno_sms_backup();
	$accounts = tno_sms_accounts();
	$ready    = tno_sms_ready_gateways();
	$phone    = tno_phone( (string) get_user_meta( get_current_user_id(), 'billing_phone', true ) );
	$panel    = static function ( string $id ) use ( $gateways, $accounts ): void {
		tno_sms_gateway_panel( $id, $gateways[ $id ], (array) ( $accounts[ $id ] ?? array() ) );
	};
	?>
	<section class="tno-card">
		<div class="tno-card-head"><div><span class="tno-card-indicator"></span><h3 id="tno-sms-pick">سرویس‌دهنده پیامک</h3></div></div>
		<div class="tno-sms-body">
			<p class="tno-sms-note">سرویسی را که از آن پنل پیامک دارید انتخاب کنید. اطلاعات هر سرویس جدا نگه داشته می‌شود و با عوض کردن سرویس پاک نمی‌شود.</p>
			<div class="tno-sms-gateways" role="radiogroup" aria-labelledby="tno-sms-pick">
				<?php foreach ( $gateways as $id => $gateway ) : ?>
					<label class="tno-sms-gateway">
						<input type="radio" name="sms[provider]" value="<?php echo esc_attr( $id ); ?>" <?php checked( $id, $provider ); ?>>
						<span>
							<strong><?php echo esc_html( $gateway['label'] ); ?></strong>
							<small dir="ltr"><?php echo esc_html( $gateway['site'] ?? '' ); ?></small>
							<em <?php echo in_array( $id, $ready, true ) ? '' : 'hidden'; ?>>اطلاعات کامل</em>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<div id="tno-sms-main"><?php $panel( $provider ); ?></div>

	<section class="tno-card" id="tno-sms-test">
		<div class="tno-card-head"><div><span class="tno-card-indicator"></span><h3>ارسال پیامک تست</h3></div></div>
		<div class="tno-sms-body">
			<p class="tno-sms-note">یک پیامک واقعی با همین مقدارهای بالا فرستاده می‌شود، حتی اگر هنوز ذخیره نکرده باشید. هزینه آن از اعتبار پنل شما کم می‌شود.</p>
			<div class="tno-sms-test">
				<label>شماره موبایل
					<input type="tel" id="tno-sms-phone" dir="ltr" inputmode="tel" autocomplete="tel" placeholder="09121234567" value="<?php echo esc_attr( $phone ); ?>">
				</label>
				<label>کدام پیامک
					<select id="tno-sms-message">
						<?php foreach ( tno_sms_messages() as $id => $message ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $message['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label id="tno-sms-via" <?php echo $backup ? '' : 'hidden'; ?>>از طریق
					<select>
						<option value="main">سرویس اصلی</option>
						<option value="backup">سرویس پشتیبان</option>
					</select>
				</label>
				<button type="button" class="tno-sms-button is-primary" id="tno-sms-send"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><span>ارسال پیامک تست</span></button>
			</div>
			<div class="tno-sms-result" id="tno-sms-test-result" role="status" hidden></div>
		</div>
	</section>

	<section class="tno-card">
		<div class="tno-card-head"><div><span class="tno-card-indicator"></span><h3>سرویس پشتیبان</h3></div><span class="tno-card-caption">اختیاری</span></div>
		<div class="tno-fields">
			<div class="tno-field tno-field-wide">
				<div class="tno-field-copy">
					<label for="tno-sms-backup">اگر سرویس اصلی پیامک را نفرستاد، با کدام سرویس فرستاده شود؟</label>
					<p>مثلاً وقتی اعتبار پنل اصلی تمام شده یا پاسخ نمی‌دهد. اطلاعات سرویس پشتیبان را هم باید کامل کنید.</p>
				</div>
				<select id="tno-sms-backup" name="sms[backup]">
					<option value="">پشتیبان نداشته باشد</option>
					<?php foreach ( $gateways as $id => $gateway ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $id, $backup ); ?> <?php disabled( $id, $provider ); ?>><?php echo esc_html( $gateway['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
	</section>

	<div id="tno-sms-second"><?php if ( $backup ) { $panel( $backup ); } ?></div>
	<div id="tno-sms-rest" hidden><?php foreach ( array_diff( array_keys( $gateways ), array( $provider, $backup ) ) as $id ) { $panel( $id ); } ?></div>

	<section class="tno-card">
		<div class="tno-card-head">
			<div><span class="tno-card-indicator"></span><h3>گزارش آخرین پیامک‌ها</h3></div>
			<button type="button" class="tno-sms-link" id="tno-sms-clear">پاک کردن گزارش</button>
		</div>
		<div class="tno-sms-log">
			<table>
				<thead><tr><th scope="col">زمان</th><th scope="col">پیامک</th><th scope="col">شماره</th><th scope="col">سرویس</th><th scope="col">نتیجه</th></tr></thead>
				<tbody id="tno-sms-log"><?php echo tno_sms_log_rows(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></tbody>
			</table>
		</div>
		<p class="tno-sms-note tno-sms-log-note">«پذیرفته شد» یعنی سرویس پیامک را برای ارسال قبول کرده است؛ وضعیت رسیدن به گوشی را در پنل همان سرویس ببینید. کد ورود و شماره کامل در گزارش نگه داشته نمی‌شود.</p>
	</section>
	<?php
}

/** Connection and patterns of one service. */
function tno_sms_gateway_panel( string $id, array $gateway, array $account ): void {
	$name = "sms[accounts][$id]";
	$site = tno_sms_site_name();
	?>
	<div class="tno-sms-panel" data-gateway="<?php echo esc_attr( $id ); ?>">
		<section class="tno-card">
			<div class="tno-card-head">
				<div><span class="tno-card-indicator"></span><h3>اتصال به <?php echo esc_html( $gateway['label'] ); ?></h3></div>
				<?php if ( ! empty( $gateway['docs'] ) ) : ?><a class="tno-sms-link" href="<?php echo esc_url( $gateway['docs'] ); ?>" target="_blank" rel="noopener">راهنمای وب‌سرویس ↗</a><?php endif; ?>
			</div>
			<?php if ( ! empty( $gateway['steps'] ) ) : ?>
				<ol class="tno-sms-steps">
					<?php foreach ( $gateway['steps'] as $step ) : ?><li><?php echo esc_html( $step ); ?></li><?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<div class="tno-fields">
				<?php
				foreach ( $gateway['fields'] as $key => $field ) :
					$field_id  = "tno-sms-$id-$key";
					$is_secret = 'key' === $key;
					$constant  = tno_sms_constant( $id, $key );
					$has_key   = $is_secret && '' !== (string) ( $account['key'] ?? '' );
					?>
					<div class="tno-field <?php echo $is_secret ? 'tno-field-wide' : ''; ?>">
						<div class="tno-field-copy">
							<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field['label'] ); ?><?php echo empty( $field['optional'] ) ? '' : ' <small>(اختیاری)</small>'; ?></label>
							<p><?php echo esc_html( $field['help'] ); ?></p>
						</div>
						<?php if ( '' !== $constant ) : ?>
							<input id="<?php echo esc_attr( $field_id ); ?>" type="text" disabled value="از wp-config.php خوانده می‌شود">
						<?php elseif ( $is_secret ) : ?>
							<div class="tno-sms-secret">
								<input id="<?php echo esc_attr( $field_id ); ?>" type="password" dir="ltr" autocomplete="new-password" spellcheck="false" name="<?php echo esc_attr( $name ); ?>[key]" value="" placeholder="<?php echo $has_key ? '••••••••••••' : ''; ?>">
								<button type="button" class="tno-sms-eye" aria-pressed="false" aria-label="نمایش کلید"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button>
							</div>
							<div class="tno-secret-meta" data-saved-key <?php echo $has_key ? '' : 'hidden'; ?>>
								<span class="tno-sms-saved">کلید ذخیره شده است. برای تغییر، کلید تازه را وارد کنید.</span>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[clear_key]" value="1"> حذف کلید</label>
							</div>
						<?php else : ?>
							<input id="<?php echo esc_attr( $field_id ); ?>" type="text" dir="ltr" autocomplete="off" spellcheck="false" name="<?php echo esc_attr( "{$name}[$key]" ); ?>" value="<?php echo esc_attr( (string) ( $account[ $key ] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $field['example'] ?? '' ); ?>">
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="tno-sms-check">
				<button type="button" class="tno-sms-button" data-check><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><span>بررسی اتصال و الگوها</span></button>
				<span>رایگان است و پیامکی نمی‌فرستد.</span>
				<ul class="tno-sms-checks" role="status" hidden></ul>
			</div>
		</section>

		<section class="tno-card">
			<div class="tno-card-head"><div><span class="tno-card-indicator"></span><h3>الگوهای پیامک در <?php echo esc_html( $gateway['label'] ); ?></h3></div></div>
			<?php
			foreach ( tno_sms_messages() as $message_id => $message ) :
				$own      = (array) ( $account['messages'][ $message_id ] ?? array() );
				$field_id = "tno-sms-$id-$message_id";
				$field    = "{$name}[messages][$message_id]";
				$param    = (string) ( $own['param'] ?? '' ) ?: $message['param'];
				$variable = $gateway['pattern']['var'];
				$sample   = strtr( esc_html( $message['sample'] ), array(
					'{site}' => esc_html( $site ),
					'{var}'  => sprintf( '<bdi dir="ltr" data-var="%s">%s</bdi>', esc_attr( $variable ), esc_html( str_replace( '{p}', $param, $variable ) ) ),
				) );
				$constant = 'login' === $message_id ? tno_sms_constant( $id, 'template' ) : '';
				?>
				<div class="tno-sms-message">
					<div class="tno-sms-message__head">
						<h4><?php echo esc_html( $message['label'] ); ?></h4>
						<em class="<?php echo $message['required'] ? 'is-required' : ''; ?>"><?php echo $message['required'] ? 'ضروری' : 'اختیاری'; ?></em>
						<p><?php echo esc_html( $message['help'] ); ?></p>
					</div>
					<div class="tno-sms-sample">
						<span>متن نمونه برای ساخت الگو در پنل:</span>
						<pre data-sample><?php echo $sample; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></pre>
						<button type="button" class="tno-sms-link" data-copy>کپی متن</button>
					</div>
					<div class="tno-sms-message__fields">
						<div class="tno-field">
							<div class="tno-field-copy"><label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $gateway['pattern']['label'] ); ?></label></div>
							<?php if ( '' !== $constant ) : ?>
								<input id="<?php echo esc_attr( $field_id ); ?>" type="text" disabled value="از wp-config.php خوانده می‌شود">
							<?php else : ?>
								<input id="<?php echo esc_attr( $field_id ); ?>" type="text" dir="ltr" autocomplete="off" spellcheck="false" name="<?php echo esc_attr( $field ); ?>[template]" value="<?php echo esc_attr( (string) ( $own['template'] ?? '' ) ); ?>" placeholder="<?php echo 'login' === $message_id ? esc_attr( $gateway['pattern']['example'] ) : ''; ?>">
							<?php endif; ?>
						</div>
						<?php if ( $gateway['param'] ) : ?>
							<div class="tno-field">
								<div class="tno-field-copy"><label for="<?php echo esc_attr( $field_id ); ?>-param">نام متغیر «<?php echo esc_html( $message['value'] ); ?>» در الگو</label></div>
								<input id="<?php echo esc_attr( $field_id ); ?>-param" type="text" dir="ltr" autocomplete="off" spellcheck="false" data-param name="<?php echo esc_attr( $field ); ?>[param]" value="<?php echo esc_attr( $param ); ?>" placeholder="<?php echo esc_attr( $message['param'] ); ?>">
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $gateway['plain'] ) ) : ?>
							<div class="tno-field tno-field-wide">
								<div class="tno-field-copy"><label for="<?php echo esc_attr( $field_id ); ?>-text">متن ساده، فقط وقتی الگو خالی است</label><p><bdi>{code}</bdi> با <?php echo esc_html( $message['value'] ); ?> جایگزین می‌شود.</p></div>
								<textarea id="<?php echo esc_attr( $field_id ); ?>-text" rows="2" name="<?php echo esc_attr( $field ); ?>[text]"><?php echo esc_textarea( (string) ( $own['text'] ?? '' ) ?: $message['text'] ); ?></textarea>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</section>
	</div>
	<?php
}

/** Rows of the log table, escaped. */
function tno_sms_log_rows(): string {
	$rows = tno_sms_log()['rows'];
	if ( ! $rows ) {
		return '<tr><td colspan="5" class="tno-sms-empty">هنوز پیامکی فرستاده نشده است.</td></tr>';
	}
	$labels   = tno_sms_providers();
	$messages = tno_sms_messages();
	$html     = '';
	foreach ( $rows as $row ) {
		$html .= sprintf(
			'<tr class="%s"><td>%s</td><td>%s%s</td><td><bdi dir="ltr">%s</bdi></td><td>%s</td><td><strong>%s</strong>%s%s</td></tr>',
			$row['ok'] ? 'is-ok' : 'is-fail',
			esc_html( tno_sms_time_label( (int) $row['time'] ) ),
			esc_html( $messages[ $row['message'] ]['label'] ?? $row['message'] ),
			$row['test'] ? ' <em>تست</em>' : '',
			esc_html( $row['phone'] ),
			esc_html( $labels[ $row['provider'] ] ?? $row['provider'] ),
			$row['ok'] ? 'پذیرفته شد' : 'فرستاده نشد',
			$row['text'] ? '<span>' . esc_html( $row['text'] ) . '</span>' : '',
			$row['detail'] ? '<small>' . esc_html( $row['detail'] ) . '</small>' : ''
		);
	}
	return $html;
}
