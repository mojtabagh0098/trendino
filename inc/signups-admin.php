<?php
/**
 * «عضویت‌ها» in the dashboard: the list of signups and the connection to newsletter services.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tno_signups_capability(): string {
	return (string) apply_filters( 'tno_signups_capability', 'manage_options' );
}

add_action( 'admin_menu', function (): void {
	$cap  = tno_signups_capability();
	$hook = add_menu_page( 'عضویت‌ها', 'عضویت‌ها', $cap, 'tno-signups', 'tno_signups_page', 'dashicons-email-alt', 60 );
	add_submenu_page( 'tno-signups', 'لیست عضویت‌ها', 'لیست عضویت‌ها', $cap, 'tno-signups', 'tno_signups_page' );
	$services = add_submenu_page( 'tno-signups', 'اتصال به خبرنامه', 'اتصال به خبرنامه', $cap, 'tno-signup-services', 'tno_signup_services_page' );

	add_action( "load-$hook", 'tno_signups_actions' );
	add_action( "load-$hook", static function (): void {
		add_screen_option( 'per_page', array( 'label' => 'تعداد در هر صفحه', 'default' => 20, 'option' => 'tno_signups_per_page' ) );
	} );

	add_action( 'admin_enqueue_scripts', static function ( $current ) use ( $hook, $services ): void {
		if ( ! in_array( $current, array( $hook, $services ), true ) ) {
			return;
		}
		foreach ( array( 'tno-settings' => '/assets/css/admin-settings.css', 'tno-signups' => '/assets/css/signups-admin.css' ) as $handle => $file ) {
			wp_enqueue_style( $handle, get_template_directory_uri() . $file, array(), (string) filemtime( get_template_directory() . $file ) );
		}
	} );
} );

add_filter( 'set_screen_option_tno_signups_per_page', static fn( $keep, $option, $value ) => min( 200, max( 1, (int) $value ) ), 10, 3 );

/** States of the hand-over: key => label. */
function tno_signup_states(): array {
	return array(
		'done'    => 'ارسال شد',
		'pending' => 'در صف',
		'failed'  => 'ناموفق',
		'skip'    => 'قابل ارسال نیست',
		'none'    => 'ارسال نشده',
	);
}

/**
 * The filters of the current screen as SQL.
 */
function tno_signups_where(): string {
	global $wpdb;
	$get   = static fn( string $key ): string => isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$where = array( '1=1' );

	if ( isset( tno_signup_forms()[ $get( 'form' ) ] ) ) {
		$where[] = $wpdb->prepare( 'form = %s', $get( 'form' ) );
	}
	if ( isset( tno_signup_states()[ $get( 'state' ) ] ) ) {
		$where[] = $wpdb->prepare( 'sync = %s', 'none' === $get( 'state' ) ? '' : $get( 'state' ) );
	}
	foreach ( array( 'from' => '>=', 'to' => '<' ) as $key => $sign ) {
		$day = tno_jalali_to_gregorian( $get( $key ) );
		if ( $day ) {
			$time    = ( new DateTimeImmutable( $day, wp_timezone() ) )->modify( 'to' === $key ? '+1 day' : '+0 day' )->getTimestamp();
			$where[] = $wpdb->prepare( "created_at $sign %d", $time ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
	if ( '' !== $get( 's' ) ) {
		$like    = '%' . $wpdb->esc_like( tno_account_to_latin_digits( $get( 's' ) ) ) . '%';
		$where[] = $wpdb->prepare( '( email LIKE %s OR phone LIKE %s OR name LIKE %s )', $like, $like, '%' . $wpdb->esc_like( $get( 's' ) ) . '%' );
	}
	return implode( ' AND ', $where );
}

/** Address of the list, with the filters that are on. */
function tno_signups_url( array $args = array() ): string {
	$keep = array();
	foreach ( array( 'form', 'state', 'from', 'to', 's' ) as $key ) {
		if ( ! empty( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$keep[ $key ] = rawurlencode( sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}
	return add_query_arg( array_merge( $keep, $args ), admin_url( 'admin.php?page=tno-signups' ) );
}

/**
 * Bulk actions, sending and the CSV file; all of them run before the page is printed.
 */
function tno_signups_actions(): void {
	tno_signups_install();
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
	require_once get_template_directory() . '/inc/class-tno-signups-table.php';

	global $wpdb;
	$table  = tno_signups_table();
	$action = ( new Tno_Signups_Table() )->current_action();
	if ( ! $action || ! current_user_can( tno_signups_capability() ) ) {
		return;
	}

	if ( in_array( $action, array( 'delete', 'send' ), true ) ) {
		check_admin_referer( 'bulk-signups' );
		$ids   = isset( $_REQUEST['signup'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_REQUEST['signup'] ) ) ) : array();
		$count = 0;
		if ( $ids && 'send' === $action ) {
			$count = tno_signup_enqueue( $ids );
			tno_signup_run_queue();
		} elseif ( $ids ) {
			$count = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', $ids ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		wp_safe_redirect( tno_signups_url( array( 'tno_did' => $action, 'tno_count' => $count ) ) );
		exit;
	}

	if ( 'send_all' === $action ) {
		check_admin_referer( 'tno_signups_send_all' );
		$ids   = $wpdb->get_col( "SELECT id FROM $table WHERE sync IN ('','failed')" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = 0;
		foreach ( array_chunk( $ids, 500 ) as $part ) {
			$count += tno_signup_enqueue( $part );
		}
		tno_signup_run_queue();
		wp_safe_redirect( tno_signups_url( array( 'tno_did' => 'send', 'tno_count' => $count ) ) );
		exit;
	}

	if ( 'run_queue' === $action ) {
		check_admin_referer( 'tno_signups_run_queue' );
		wp_safe_redirect( tno_signups_url( array( 'tno_did' => 'run', 'tno_count' => tno_signup_run_queue() ) ) );
		exit;
	}

	if ( 'csv' === $action ) {
		check_admin_referer( 'tno_signups_csv' );
		tno_signups_csv();
	}
}

/**
 * Send the filtered list as a CSV file that Excel opens with Persian letters.
 */
function tno_signups_csv(): void {
	global $wpdb;
	$table = tno_signups_table();
	$where = tno_signups_where();

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="signups-' . tno_local_date( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( 'ایمیل', 'موبایل', 'نام', 'فرم', 'تاریخ شمسی', 'تاریخ میلادی', 'صفحه', 'وضعیت ارسال' ), ',', '"', '' );

	// A spreadsheet would run a cell that starts with one of these signs as a formula.
	$safe = static fn( string $cell ): string => preg_match( '/^[=+\-@\t\r]/', $cell ) ? "'" . $cell : $cell;
	$last = PHP_INT_MAX;
	do {
		$rows = $wpdb->get_results( "SELECT * FROM $table WHERE $where AND " . $wpdb->prepare( 'id < %d ORDER BY id DESC LIMIT 1000', $last ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		foreach ( $rows as $row ) {
			$last = (int) $row->id;
			$time = (int) $row->created_at;
			$j    = $time ? tno_gregorian_to_jalali( $time ) : null;
			fputcsv( $out, array_map( $safe, array(
				$row->email,
				$row->phone,
				$row->name,
				tno_signup_forms()[ $row->form ] ?? $row->form,
				$j ? sprintf( '%04d/%02d/%02d', $j['year'], $j['month'], $j['day'] ) : '',
				$time ? tno_local_date( 'Y-m-d H:i', $time ) : '',
				$row->page,
				tno_signup_states()[ $row->sync ?: 'none' ] ?? '',
			) ), ',', '"', '' );
		}
	} while ( count( $rows ) === 1000 );
	fclose( $out );
	exit;
}

/** Header shared by both screens. */
function tno_signups_hero( string $title, string $text, string $url, string $label ): void {
	?>
	<header class="tno-admin-hero">
		<div>
			<div class="tno-eyebrow"><span class="tno-dot"></span><span>ترندینو</span></div>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $text ); ?></p>
		</div>
		<a class="tno-site-link" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
	</header>
	<?php
}

function tno_signups_notice( string $type, string $text ): void {
	printf( '<div class="tno-alert %s" role="status"><span class="dashicons dashicons-%s"></span><div>%s</div></div>', esc_attr( $type ), 'success' === $type ? 'yes-alt' : 'warning', esc_html( $text ) );
}

function tno_signups_page(): void {
	global $wpdb;
	$table  = tno_signups_table();
	$fa     = static fn( int $number ): string => tno_fa_digits( number_format( $number ) );
	$totals = array_map( 'intval', wp_list_pluck( $wpdb->get_results( "SELECT form, COUNT(*) AS total FROM $table GROUP BY form" ), 'total', 'form' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$month  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE created_at >= %d", time() - 30 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$queue  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE sync = 'pending'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$failed = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE sync = 'failed'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$ready  = (bool) array_filter( array_keys( tno_signup_forms() ), 'tno_signup_route_ready' );
	$list   = new Tno_Signups_Table();
	$list->prepare_items();
	?>
	<div class="tno-admin tno-signups" dir="rtl">
		<?php
		tno_signups_hero( 'عضویت‌ها', 'همه ایمیل‌ها و شماره‌هایی که از فرم‌های سایت ثبت شده‌اند.', admin_url( 'admin.php?page=tno-signup-services' ), 'اتصال به خبرنامه' );

		$count = isset( $_GET['tno_count'] ) ? absint( $_GET['tno_count'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		switch ( isset( $_GET['tno_did'] ) ? sanitize_key( $_GET['tno_did'] ) : '' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			case 'delete':
				tno_signups_notice( 'success', $fa( $count ) . ' مورد حذف شد.' );
				break;
			case 'send':
				$count
					? tno_signups_notice( 'success', $fa( $count ) . ' مورد در صف ارسال قرار گرفت. نتیجه در ستون «ارسال به سرویس» دیده می‌شود.' )
					: tno_signups_notice( 'warning', 'موردی برای ارسال نبود. ابتدا برای فرم‌ها یک سرویس انتخاب کنید.' );
				break;
			case 'run':
				tno_signups_notice( 'success', $fa( $count ) . ' مورد از صف پردازش شد.' );
				break;
		}
		?>

		<div class="tno-signups-stats">
			<div class="tno-card"><span>کل عضویت‌ها</span><strong><?php echo esc_html( $fa( array_sum( $totals ) ) ); ?></strong></div>
			<div class="tno-card"><span>۳۰ روز گذشته</span><strong><?php echo esc_html( $fa( $month ) ); ?></strong></div>
			<?php foreach ( tno_signup_forms() as $id => $label ) : ?>
				<div class="tno-card"><span><?php echo esc_html( $label ); ?></span><strong><?php echo esc_html( $fa( $totals[ $id ] ?? 0 ) ); ?></strong></div>
			<?php endforeach; ?>
		</div>

		<form method="get" class="tno-card tno-signups-list">
			<input type="hidden" name="page" value="tno-signups">
			<div class="tno-signups-tools">
				<a class="button" href="<?php echo esc_url( wp_nonce_url( tno_signups_url( array( 'action' => 'csv' ) ), 'tno_signups_csv' ) ); ?>">خروجی اکسل (CSV)</a>
				<?php if ( $ready ) : ?>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( tno_signups_url( array( 'action' => 'send_all' ) ), 'tno_signups_send_all' ) ); ?>">ارسال همه موارد ارسال‌نشده</a>
				<?php endif; ?>
				<?php if ( $queue ) : ?>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( tno_signups_url( array( 'action' => 'run_queue' ) ), 'tno_signups_run_queue' ) ); ?>">پردازش صف (<?php echo esc_html( $fa( $queue ) ); ?>)</a>
				<?php endif; ?>
				<?php if ( $failed ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=tno-signups&state=failed' ) ); ?>"><?php echo esc_html( $fa( $failed ) ); ?> ارسال ناموفق</a>
				<?php endif; ?>
				<?php $list->search_box( 'جستجو', 'tno-signups' ); ?>
			</div>
			<?php $list->display(); ?>
		</form>
	</div>
	<?php
}

/* ==========================================================================
   Connection screen
   ========================================================================== */

add_action( 'admin_post_tno_signup_service', function (): void {
	if ( ! current_user_can( tno_signups_capability() ) ) {
		wp_die( 'دسترسی مجاز نیست.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tno_signup_service' );

	$id      = isset( $_POST['service'] ) ? sanitize_key( $_POST['service'] ) : '';
	$service = tno_signup_services()[ $id ] ?? null;
	if ( ! $service ) {
		wp_die( 'سرویس پیدا نشد.', '', array( 'response' => 400 ) );
	}

	$all    = (array) get_option( 'tno_signup_services', array() );
	$config = tno_signup_service_config( $id );
	$state  = 'saved';

	if ( isset( $_POST['disconnect'] ) ) {
		unset( $all[ $id ] );
		$state = 'removed';
	} else {
		$input = isset( $_POST['config'] ) && is_array( $_POST['config'] ) ? wp_unslash( $_POST['config'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned one by one below.
		foreach ( array_keys( $service['fields'] ) as $name ) {
			$value = isset( $input[ $name ] ) && is_string( $input[ $name ] ) ? trim( $input[ $name ] ) : '';
			if ( 'url' === $name ) {
				$config[ $name ] = esc_url_raw( $value, array( 'https', 'http' ) );
			} elseif ( '' !== $value ) {
				$config[ $name ] = sanitize_text_field( $value ); // An empty key field keeps the saved key.
			}
		}
		foreach ( array_keys( $service['options'] ?? array() ) as $name ) {
			$config[ $name ] = empty( $input[ $name ] ) ? 0 : 1;
		}
		$all[ $id ] = $config;
	}
	update_option( 'tno_signup_services', $all, false );

	if ( 'saved' === $state ) {
		$lists = tno_signup_service_ready( $id ) ? call_user_func( $service['lists'], $config ) : new WP_Error( 'final', 'همه کادرهای لازم را پر کنید.' );
		if ( is_wp_error( $lists ) ) {
			$state = 'error';
			set_transient( 'tno_signup_error_' . get_current_user_id(), $lists->get_error_message(), 5 * MINUTE_IN_SECONDS );
			$all[ $id ]['lists'] = $config['lists'] ?? array();
			$all[ $id ]['ok']    = 0;
		} else {
			$all[ $id ]['lists'] = $lists;
			$all[ $id ]['ok']    = time();
		}
		update_option( 'tno_signup_services', $all, false );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=tno-signup-services&did=' . $state . '&service=' . $id . '#tno-service-' . $id ) );
	exit;
} );

add_action( 'admin_post_tno_signup_routes', function (): void {
	if ( ! current_user_can( tno_signups_capability() ) ) {
		wp_die( 'دسترسی مجاز نیست.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tno_signup_routes' );

	$input  = isset( $_POST['route'] ) && is_array( $_POST['route'] ) ? map_deep( wp_unslash( $_POST['route'] ), 'sanitize_text_field' ) : array();
	$routes = array();
	foreach ( array_keys( tno_signup_forms() ) as $form ) {
		// The select holds «service|list», so a list can never be paired with another service.
		$target          = explode( '|', (string) ( $input[ $form ]['target'] ?? '' ), 2 );
		$own             = trim( (string) ( $input[ $form ]['own'] ?? '' ) );
		$service         = isset( tno_signup_services()[ $target[0] ] ) ? $target[0] : '';
		$list            = (string) ( $target[1] ?? '' );
		$routes[ $form ] = array(
			'service' => $service,
			'list'    => $service && '*' === $list ? $own : $list,
			'notify'  => empty( $input[ $form ]['notify'] ) ? 0 : 1,
		);
	}
	update_option( 'tno_signup_routes', $routes, false );
	wp_safe_redirect( admin_url( 'admin.php?page=tno-signup-services&did=routes' ) );
	exit;
} );

function tno_signup_services_page(): void {
	$services = tno_signup_services();
	$did      = isset( $_GET['did'] ) ? sanitize_key( $_GET['did'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$current  = isset( $_GET['service'] ) ? sanitize_key( $_GET['service'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ready    = array_filter( array_keys( $services ), 'tno_signup_service_ready' );
	?>
	<div class="tno-admin tno-signups" dir="rtl">
		<?php
		tno_signups_hero( 'اتصال به خبرنامه', 'سرویس خود را وصل کنید و برای هر فرم مشخص کنید عضوها به کدام لیست بروند.', admin_url( 'admin.php?page=tno-signups' ), 'لیست عضویت‌ها' );
		if ( 'routes' === $did ) {
			tno_signups_notice( 'success', 'تنظیم فرم‌ها ذخیره شد. عضوهای جدید خودکار ارسال می‌شوند؛ برای عضوهای قبلی از لیست عضویت‌ها دکمه «ارسال همه موارد ارسال‌نشده» را بزنید.' );
		}
		?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tno-card">
			<input type="hidden" name="action" value="tno_signup_routes">
			<?php wp_nonce_field( 'tno_signup_routes' ); ?>
			<div class="tno-card-head"><div><span class="tno-card-indicator"></span><h3>مقصد هر فرم</h3></div></div>
			<div class="tno-signup-routes">
				<?php if ( ! $ready ) : ?>
					<p>هنوز سرویسی وصل نشده است. یکی از سرویس‌های پایین را وصل کنید تا اینجا قابل انتخاب شود.</p>
				<?php endif; ?>
				<?php
				foreach ( tno_signup_forms() as $form => $label ) :
					$route    = tno_signup_route( $form );
					$is_known = false;
					?>
					<div class="tno-signup-route">
						<strong><?php echo esc_html( $label ); ?></strong>
						<div class="tno-field">
							<select name="route[<?php echo esc_attr( $form ); ?>][target]" aria-label="<?php echo esc_attr( 'مقصد ' . $label ); ?>">
								<option value="">فقط در سایت ذخیره شود</option>
								<?php foreach ( $ready as $id ) : ?>
									<optgroup label="<?php echo esc_attr( $services[ $id ]['label'] ); ?>">
										<?php
										$lists = empty( $services[ $id ]['no_list'] ) ? (array) ( tno_signup_service_config( $id )['lists'] ?? array() ) : array( '' => 'ارسال به این آدرس' );
										foreach ( $lists as $list => $name ) :
											$is_chosen = $route['service'] === $id && $route['list'] === (string) $list;
											$is_known  = $is_known || $is_chosen;
											?>
											<option value="<?php echo esc_attr( $id . '|' . $list ); ?>" <?php selected( $is_chosen ); ?>><?php echo esc_html( $name ); ?></option>
										<?php endforeach; ?>
										<?php if ( empty( $services[ $id ]['no_list'] ) ) : ?>
											<option value="<?php echo esc_attr( $id . '|*' ); ?>" <?php selected( $route['service'] === $id && ! $is_known ); ?>>شناسه لیست را خودم می‌نویسم</option>
										<?php endif; ?>
									</optgroup>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="tno-field tno-signup-own">
							<input type="text" dir="ltr" name="route[<?php echo esc_attr( $form ); ?>][own]" value="<?php echo esc_attr( $is_known ? '' : $route['list'] ); ?>" placeholder="شناسه لیست" aria-label="<?php echo esc_attr( 'شناسه لیست ' . $label ); ?>">
						</div>
						<label><input type="checkbox" name="route[<?php echo esc_attr( $form ); ?>][notify]" value="1" <?php checked( $route['notify'] ); ?>> ایمیل به مدیر سایت</label>
					</div>
				<?php endforeach; ?>
				<p class="tno-signup-note">کسی که در سایت حساب می‌سازد، لزوماً عضویت در خبرنامه را نپذیرفته است. برای «ثبت‌نام در سایت» فقط وقتی سرویس انتخاب کنید که در قوانین سایت به کاربر گفته باشید.</p>
				<button class="tno-save" type="submit">ذخیره مقصدها</button>
			</div>
		</form>

		<div class="tno-signup-services">
			<?php
			foreach ( $services as $id => $service ) :
				$config = tno_signup_service_config( $id );
				$is_ok  = ! empty( $config['ok'] ) && tno_signup_service_ready( $id );
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tno-card" id="tno-service-<?php echo esc_attr( $id ); ?>">
					<input type="hidden" name="action" value="tno_signup_service">
					<input type="hidden" name="service" value="<?php echo esc_attr( $id ); ?>">
					<?php wp_nonce_field( 'tno_signup_service' ); ?>
					<div class="tno-card-head">
						<div><span class="tno-card-indicator"></span><h3><?php echo esc_html( $service['label'] ); ?></h3></div>
						<span class="tno-signup-state <?php echo $is_ok ? 'is-done' : ( $config ? 'is-failed' : '' ); ?>"><?php echo esc_html( $is_ok ? 'متصل' : ( $config ? 'نیاز به بررسی' : $service['group'] ) ); ?></span>
					</div>
					<div class="tno-signup-service">
						<?php
						if ( $current === $id && 'saved' === $did ) {
							$total = count( (array) ( $config['lists'] ?? array() ) );
							tno_signups_notice( 'success', empty( $service['no_list'] ) ? sprintf( 'اتصال برقرار شد. %s لیست پیدا شد.', tno_fa_digits( (string) $total ) ) : 'پیام آزمایشی با موفقیت فرستاده شد.' );
						} elseif ( $current === $id && 'error' === $did ) {
							tno_signups_notice( 'error', (string) ( get_transient( 'tno_signup_error_' . get_current_user_id() ) ?: 'اتصال برقرار نشد.' ) );
						} elseif ( $current === $id && 'removed' === $did ) {
							tno_signups_notice( 'success', 'اطلاعات این سرویس پاک شد.' );
						}
						?>
						<?php if ( $service['help'] ) : ?>
							<p><?php echo esc_html( $service['help'] ); ?></p>
						<?php endif; ?>
						<?php foreach ( $service['fields'] as $name => $label ) : ?>
							<div class="tno-field">
								<div class="tno-field-copy"><label for="<?php echo esc_attr( "tno-$id-$name" ); ?>"><?php echo esc_html( $label ); ?></label></div>
								<?php if ( 'url' === $name ) : ?>
									<input id="<?php echo esc_attr( "tno-$id-$name" ); ?>" type="url" dir="ltr" name="config[url]" value="<?php echo esc_attr( $config['url'] ?? '' ); ?>" placeholder="https://" required>
								<?php else : ?>
									<input id="<?php echo esc_attr( "tno-$id-$name" ); ?>" type="password" dir="ltr" name="config[<?php echo esc_attr( $name ); ?>]" value="" autocomplete="new-password" placeholder="<?php echo empty( $config[ $name ] ) ? '' : '•••••••• ذخیره شده'; ?>">
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
						<?php foreach ( $service['options'] ?? array() as $name => $label ) : ?>
							<label><input type="checkbox" name="config[<?php echo esc_attr( $name ); ?>]" value="1" <?php checked( ! empty( $config[ $name ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
						<div class="tno-signup-buttons">
							<button class="tno-save" type="submit">ذخیره و بررسی اتصال</button>
							<?php if ( $config ) : ?>
								<button class="button-link button-link-delete" type="submit" name="disconnect" value="1" formnovalidate>قطع اتصال</button>
							<?php endif; ?>
						</div>
					</div>
				</form>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
