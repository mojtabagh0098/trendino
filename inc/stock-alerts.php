<?php
/**
 * «موجود شد خبرم کن»: requests of signed-in customers, the messages sent when a product is back, and their list.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNO_STOCK_ALERTS_DB    = '1';
const TNO_STOCK_ALERTS_BATCH = 25;

function tno_stock_alerts_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'tno_stock_alerts';
}

function tno_stock_alerts_install(): void {
	if ( TNO_STOCK_ALERTS_DB === get_option( 'tno_stock_alerts_db' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table = tno_stock_alerts_table();
	dbDelta( "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		product_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		channel varchar(10) NOT NULL,
		contact varchar(190) NOT NULL,
		status varchar(10) NOT NULL DEFAULT 'waiting',
		attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
		created_at int(10) unsigned NOT NULL DEFAULT 0,
		sent_at int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY product_user (product_id,user_id),
		KEY status_product (status,product_id)
	) {$wpdb->get_charset_collate()};" );

	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
		update_option( 'tno_stock_alerts_db', TNO_STOCK_ALERTS_DB );
	}
}
add_action( 'admin_init', 'tno_stock_alerts_install' );

/* ==========================================================================
   Settings
   ========================================================================== */

add_filter( 'tno_settings_schema', function ( array $sections ): array {
	$sections['product'] = array(
		'title'       => 'صفحه محصول',
		'icon'        => 'dashicons-products',
		'description' => 'جعبه خرید در حالت‌های «ناموجود» و «تماس بگیرید».',
		'groups'      => array(
			'محصول بدون قیمت (تماس بگیرید)' => array(
				'tno_pdp_call_phone' => array( 'label' => 'شماره تماس با کارشناسان', 'type' => 'text', 'default' => '', 'description' => 'اگر خالی باشد، شماره تماس اول فوتر نمایش داده می‌شود.' ),
			),
			'محصول ناموجود (خبرم کن)' => array(
				'tno_stock_sms_template' => array( 'label' => 'نام / کد الگوی پیامک «موجود شد»', 'type' => 'text', 'default' => '', 'description' => 'یک الگوی جدا در پنل پیامک خود بسازید که نام محصول را به عنوان متغیر بگیرد. تا وقتی خالی است، مشتری فقط گزینه ایمیل را می‌بیند. اتصال پنل در بخش «سامانه پیامکی» است. در ملی پیامک بدون الگو هم با خط فرستنده ارسال می‌شود.' ),
				'tno_stock_sms_param'    => array( 'label' => 'نام متغیر محصول در الگو', 'type' => 'text', 'default' => 'product', 'description' => 'برای فراز اس‌ام‌اس، IPPanel و SMS.ir. در کاوه‌نگار نام محصول در token20 (با فاصله) و token (با نیم‌فاصله) فرستاده می‌شود.' ),
			),
		),
	);
	return $sections;
} );

/** The shop's SMS service with the pattern of this message. */
function tno_stock_sms_config(): array {
	return array(
		'template'   => trim( (string) get_theme_mod( 'tno_stock_sms_template', '' ) ),
		'code_param' => trim( (string) get_theme_mod( 'tno_stock_sms_param', 'product' ) ) ?: 'product',
		'text'       => "«{code}» موجود شد.\n" . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
	);
}

function tno_stock_sms_ready(): bool {
	return has_filter( 'tno_stock_alert_send_sms' ) || tno_sms_is_configured( array_merge( tno_sms_settings(), tno_stock_sms_config() ) );
}

/* ==========================================================================
   Requests
   ========================================================================== */

/**
 * Where a customer can be reached: channel => address. A way the shop cannot use is left out.
 *
 * @return array<string, string>
 */
function tno_stock_alert_contacts( int $user_id ): array {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return array();
	}
	$email = is_email( $user->user_email ) ? $user->user_email : (string) get_user_meta( $user_id, 'billing_email', true );
	$phone = tno_phone( (string) get_user_meta( $user_id, 'billing_phone', true ) ) ?: tno_phone( $user->user_login );

	return array_filter( array(
		'email' => is_email( $email ) ? $email : '',
		'sms'   => $phone && tno_stock_sms_ready() ? $phone : '',
	) );
}

function tno_stock_alert_exists( int $product_id, int $user_id ): bool {
	global $wpdb;
	if ( ! $user_id || TNO_STOCK_ALERTS_DB !== get_option( 'tno_stock_alerts_db' ) ) {
		return false;
	}
	$table = tno_stock_alerts_table();
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE product_id = %d AND user_id = %d AND status = 'waiting'", $product_id, $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

add_action( 'wp_ajax_tno_stock_alert', function (): void {
	check_ajax_referer( 'tno_pdp_nonce', 'nonce' );
	global $wpdb;

	$product  = wc_get_product( absint( $_POST['product_id'] ?? 0 ) );
	$channel  = sanitize_key( wp_unslash( $_POST['channel'] ?? '' ) );
	$user_id  = get_current_user_id();
	$contacts = tno_stock_alert_contacts( $user_id );

	if ( ! $product || $product->is_type( 'variation' ) || 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'message' => 'محصول پیدا نشد.' ), 404 );
	}
	if ( $product->is_in_stock() ) {
		wp_send_json_error( array( 'message' => 'این کالا همین حالا موجود شده است. صفحه را دوباره بارگذاری کنید.' ), 409 );
	}
	if ( ! isset( $contacts[ $channel ] ) ) {
		wp_send_json_error( array( 'message' => 'یکی از راه‌های اطلاع‌رسانی را انتخاب کنید.' ), 400 );
	}
	if ( ! tno_rate_limit_hit( 'stock_alert', 30, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.' ), 429 );
	}

	tno_stock_alerts_install();
	$saved = $wpdb->replace( tno_stock_alerts_table(), array(
		'product_id' => $product->get_id(),
		'user_id'    => $user_id,
		'channel'    => $channel,
		'contact'    => $contacts[ $channel ],
		'status'     => 'waiting',
		'created_at' => time(),
	) );
	if ( ! $saved ) {
		wp_send_json_error( array( 'message' => 'درخواست ثبت نشد. لطفاً دوباره تلاش کنید.' ), 500 );
	}
	wp_send_json_success();
} );

/* ==========================================================================
   Messages
   ========================================================================== */

/** Send the messages of a product a minute after it is back, so a stock corrected at once disturbs nobody. */
function tno_stock_alerts_schedule( int $product_id ): void {
	if ( $product_id && ! wp_next_scheduled( 'tno_stock_alerts_send', array( $product_id ) ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'tno_stock_alerts_send', array( $product_id ) );
	}
}

function tno_stock_alerts_waiting( int $product_id ): int {
	global $wpdb;
	if ( TNO_STOCK_ALERTS_DB !== get_option( 'tno_stock_alerts_db' ) ) {
		return 0;
	}
	$table = tno_stock_alerts_table();
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE product_id = %d AND status = 'waiting'", $product_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

foreach ( array( 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status' ) as $tno_hook ) {
	add_action( $tno_hook, function ( $id, $status ): void {
		$product_id = (int) ( wp_get_post_parent_id( (int) $id ) ?: $id );
		if ( 'outofstock' !== $status && tno_stock_alerts_waiting( $product_id ) ) {
			tno_stock_alerts_schedule( $product_id );
		}
	}, 10, 2 );
}

// Imports that write to the database directly fire no stock hook: look for those products twice a day.
add_action( 'init', function (): void {
	if ( ! wp_next_scheduled( 'tno_stock_alerts_check' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'tno_stock_alerts_check' );
	}
} );
add_action( 'switch_theme', static fn() => wp_clear_scheduled_hook( 'tno_stock_alerts_check' ) );

add_action( 'tno_stock_alerts_check', function (): void {
	global $wpdb;
	if ( TNO_STOCK_ALERTS_DB !== get_option( 'tno_stock_alerts_db' ) || ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	$table = tno_stock_alerts_table();
	$wpdb->update( $table, array( 'status' => 'waiting' ), array( 'status' => 'sending' ) ); // Left by a run that was cut off.
	foreach ( $wpdb->get_col( "SELECT DISTINCT product_id FROM $table WHERE status = 'waiting' LIMIT 500" ) as $id ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$product = wc_get_product( (int) $id );
		if ( $product && $product->is_in_stock() ) {
			tno_stock_alerts_schedule( (int) $id );
		}
	}
} );

add_action( 'tno_stock_alerts_send', function ( $product_id ): void {
	global $wpdb;
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $product_id ) : null;
	if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_in_stock() || ! tno_stock_alerts_waiting( (int) $product_id ) ) {
		return;
	}

	$table = tno_stock_alerts_table();
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE product_id = %d AND status = 'waiting' ORDER BY id LIMIT %d", $product_id, TNO_STOCK_ALERTS_BATCH ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( $rows as $row ) {
		// Claim the row first: a second cron run must not send the same message again.
		if ( ! $wpdb->update( $table, array( 'status' => 'sending' ), array( 'id' => $row->id, 'status' => 'waiting' ) ) ) {
			continue;
		}
		$sent     = 'sms' === $row->channel ? tno_stock_alert_sms( $row->contact, $product ) : tno_stock_alert_email( $row->contact, $product );
		$attempts = (int) $row->attempts + 1;
		$wpdb->update( $table, array(
			'status'   => $sent ? 'sent' : ( $attempts < 3 ? 'waiting' : 'failed' ),
			'attempts' => $attempts,
			'sent_at'  => $sent ? time() : 0,
		), array( 'id' => $row->id ) );
	}

	if ( tno_stock_alerts_waiting( (int) $product_id ) ) {
		wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'tno_stock_alerts_send', array( (int) $product_id ) );
	}
} );

function tno_stock_alert_email( string $email, WC_Product $product ): bool {
	$mailer = WC()->mailer();
	$name   = $product->get_name();
	$body   = '<p>کالایی که منتظرش بودید دوباره موجود شد:</p>'
		. '<p><strong>' . esc_html( $name ) . '</strong></p>'
		. '<p><a href="' . esc_url( $product->get_permalink() ) . '">مشاهده و خرید محصول</a></p>'
		. '<p>این پیام فقط یک بار و به درخواست خودتان فرستاده شده است.</p>';
	return (bool) $mailer->send( $email, sprintf( '%s موجود شد', $name ), $mailer->wrap_message( 'کالای شما موجود شد', '<div dir="rtl" style="text-align:right">' . $body . '</div>' ) );
}

function tno_stock_alert_sms( string $phone, WC_Product $product ): bool {
	$name = implode( ' ', array_slice( preg_split( '/\s+/u', $product->get_name() ), 0, 8 ) );

	/**
	 * Send the message through a service the theme does not know: return true or false, or null to use the theme's.
	 */
	$result = apply_filters( 'tno_stock_alert_send_sms', null, $phone, $product );
	if ( null !== $result ) {
		return true === $result;
	}
	$config = tno_stock_sms_config();
	if ( 'kavenegar' === tno_sms_provider() ) {
		// `token` takes no spaces, `token20` does.
		$config['extra'] = array( 'token20' => $name );
		$name            = str_replace( ' ', "\u{200C}", $name );
	}
	return true === tno_sms_send( $phone, $name, $config );
}

/* ==========================================================================
   Privacy and removal
   ========================================================================== */

foreach ( array( 'deleted_user' => 'user_id', 'deleted_post' => 'product_id' ) as $tno_hook => $tno_column ) {
	add_action( $tno_hook, function ( $id ) use ( $tno_column ): void {
		global $wpdb;
		if ( TNO_STOCK_ALERTS_DB === get_option( 'tno_stock_alerts_db' ) ) {
			$wpdb->delete( tno_stock_alerts_table(), array( $tno_column => (int) $id ) );
		}
	} );
}

add_filter( 'wp_privacy_personal_data_exporters', function ( array $exporters ): array {
	$exporters['tno-stock-alerts'] = array(
		'exporter_friendly_name' => 'درخواست‌های «خبرم کن» ترندینو',
		'callback'               => static function ( string $email ): array {
			global $wpdb;
			$user  = get_user_by( 'email', $email );
			$table = tno_stock_alerts_table();
			$items = array();
			foreach ( $user ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE user_id = %d", $user->ID ) ) : array() as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$items[] = array(
					'group_id'    => 'tno-stock-alerts',
					'group_label' => 'درخواست‌های «خبرم کن»',
					'item_id'     => 'tno-stock-alert-' . $row->id,
					'data'        => array(
						array( 'name' => 'محصول', 'value' => get_the_title( (int) $row->product_id ) ),
						array( 'name' => 'ارسال به', 'value' => $row->contact ),
						array( 'name' => 'تاریخ', 'value' => tno_jalali_label( (int) $row->created_at ) ),
					),
				);
			}
			return array( 'data' => $items, 'done' => true );
		},
	);
	return $exporters;
} );

add_filter( 'wp_privacy_personal_data_erasers', function ( array $erasers ): array {
	$erasers['tno-stock-alerts'] = array(
		'eraser_friendly_name' => 'درخواست‌های «خبرم کن» ترندینو',
		'callback'             => static function ( string $email ): array {
			global $wpdb;
			$user    = get_user_by( 'email', $email );
			$removed = $user ? $wpdb->delete( tno_stock_alerts_table(), array( 'user_id' => $user->ID ) ) : 0;
			return array( 'items_removed' => (bool) $removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
		},
	);
	return $erasers;
} );

/* ==========================================================================
   List in the dashboard: عضویت‌ها > خبرم کن
   ========================================================================== */

add_action( 'admin_menu', function (): void {
	$hook = add_submenu_page( 'tno-signups', 'موجود شد خبرم کن', 'خبرم کن', tno_signups_capability(), 'tno-stock-alerts', 'tno_stock_alerts_page' );
	add_action( 'admin_enqueue_scripts', static function ( $current ) use ( $hook ): void {
		if ( $current !== $hook ) {
			return;
		}
		foreach ( array( 'tno-settings' => '/assets/css/admin-settings.css', 'tno-signups' => '/assets/css/signups-admin.css' ) as $handle => $file ) {
			wp_enqueue_style( $handle, get_template_directory_uri() . $file, array(), (string) filemtime( get_template_directory() . $file ) );
		}
	} );
	add_action( "load-$hook", static function (): void {
		if ( empty( $_POST['alert'] ) || ! current_user_can( tno_signups_capability() ) ) {
			return;
		}
		check_admin_referer( 'tno_stock_alerts' );
		global $wpdb;
		foreach ( array_map( 'absint', (array) $_POST['alert'] ) as $id ) {
			$wpdb->delete( tno_stock_alerts_table(), array( 'id' => $id ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=tno-stock-alerts&deleted=1' ) );
		exit;
	} );
}, 20 );

function tno_stock_alerts_page(): void {
	global $wpdb;
	$table  = tno_stock_alerts_table();
	$page   = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table ORDER BY id DESC LIMIT 50 OFFSET %d", ( $page - 1 ) * 50 ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$states = array( 'waiting' => 'در انتظار موجودی', 'sending' => 'در حال ارسال', 'sent' => 'ارسال شد', 'failed' => 'ناموفق' );
	?>
	<div class="tno-admin tno-signups" dir="rtl">
		<?php tno_signups_hero( 'موجود شد خبرم کن', 'مشتری‌هایی که منتظر موجود شدن یک محصول هستند. پیام هر نفر با موجود شدن محصول خودکار فرستاده می‌شود.', admin_url( 'admin.php?page=tno-settings&tab=product' ), 'تنظیمات پیامک' ); ?>
		<?php if ( isset( $_GET['deleted'] ) ) { tno_signups_notice( 'success', 'درخواست‌های انتخاب‌شده حذف شدند.' ); } // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<?php if ( ! tno_stock_sms_ready() ) { tno_signups_notice( 'warning', 'الگوی پیامک «موجود شد» تنظیم نشده است؛ مشتری فعلاً فقط گزینه ایمیل را می‌بیند.' ); } ?>
		<form method="post">
			<?php wp_nonce_field( 'tno_stock_alerts' ); ?>
			<style>.tno-stock-table{margin-top:20px}.tno-stock-table :is(th,td){text-align:right}</style>
			<table class="wp-list-table widefat striped tno-stock-table">
				<thead><tr>
					<td class="check-column"><input type="checkbox" aria-label="انتخاب همه"></td>
					<th>محصول</th><th>مشتری</th><th>ارسال به</th><th>تاریخ درخواست</th><th>وضعیت</th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $row ) :
					$user = get_userdata( (int) $row->user_id );
					?>
					<tr>
						<th class="check-column"><input type="checkbox" name="alert[]" value="<?php echo (int) $row->id; ?>" aria-label="انتخاب"></th>
						<td><a href="<?php echo esc_url( (string) get_edit_post_link( (int) $row->product_id ) ); ?>"><?php echo esc_html( get_the_title( (int) $row->product_id ) ); ?></a></td>
						<td><?php echo esc_html( $user ? $user->display_name : '-' ); ?></td>
						<td><?php echo 'sms' === $row->channel ? 'پیامک' : 'ایمیل'; ?> <bdi dir="ltr"><?php echo esc_html( $row->contact ); ?></bdi></td>
						<td><?php echo esc_html( tno_jalali_label( (int) $row->created_at ) ); ?></td>
						<td><?php echo esc_html( ( $states[ $row->status ] ?? $row->status ) . ( $row->sent_at ? ' - ' . tno_jalali_label( (int) $row->sent_at ) : '' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="6">هنوز کسی درخواستی ثبت نکرده است.</td></tr>
				<?php endif; ?>
				</tbody>
			</table>
			<div class="tablenav">
				<?php if ( $rows ) : ?><button class="button">حذف انتخاب‌شده‌ها</button><?php endif; ?>
				<div class="tablenav-pages"><?php echo wp_kses_post( (string) paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $page, 'total' => max( 1, (int) ceil( $total / 50 ) ) ) ) ); ?></div>
			</div>
		</form>
	</div>
	<?php
}
