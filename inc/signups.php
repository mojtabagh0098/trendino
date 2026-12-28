<?php
/**
 * Everyone who signs up through a form of the theme: storage, forms and privacy.
 *
 * Another form joins in two steps: name it with the `tno_signup_forms` filter and call
 * tno_signup_add( 'its-id', array( 'email' => … ) ) when it is sent.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNO_SIGNUPS_DB = '1';

/**
 * Forms that fill the list: id => label.
 *
 * @return array<string, string>
 */
function tno_signup_forms(): array {
	return (array) apply_filters( 'tno_signup_forms', array(
		'footer'   => 'خبرنامه فوتر',
		'blog'     => 'خبرنامه بلاگ',
		'register' => 'ثبت‌نام در سایت',
	) );
}

function tno_signups_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'tno_signups';
}

/**
 * Create the table once per version, and bring in the addresses the blog form kept in an option before.
 */
function tno_signups_install(): void {
	if ( TNO_SIGNUPS_DB === get_option( 'tno_signups_db' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table = tno_signups_table();
	dbDelta( "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		form varchar(40) NOT NULL,
		contact varchar(190) NOT NULL,
		email varchar(190) NOT NULL DEFAULT '',
		phone varchar(20) NOT NULL DEFAULT '',
		name varchar(190) NOT NULL DEFAULT '',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		page varchar(500) NOT NULL DEFAULT '',
		created_at int(10) unsigned NOT NULL DEFAULT 0,
		sync varchar(10) NOT NULL DEFAULT '',
		sync_note varchar(255) NOT NULL DEFAULT '',
		attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
		next_try int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY form_contact (form,contact),
		KEY sync_next (sync,next_try),
		KEY created_at (created_at)
	) {$wpdb->get_charset_collate()};" );

	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
		return; // Tried again with the next request.
	}
	update_option( 'tno_signups_db', TNO_SIGNUPS_DB );

	$old = get_option( 'tno_blog_newsletter_subscribers' );
	if ( is_array( $old ) ) {
		foreach ( $old as $email ) {
			// The old list had no dates.
			tno_signup_add( 'blog', array( 'email' => (string) $email, 'created_at' => 0, 'quiet' => true ) );
		}
		delete_option( 'tno_blog_newsletter_subscribers' );
	}
}
add_action( 'admin_init', 'tno_signups_install' );

/**
 * Save one signup. A contact that is already in the list of the form is not saved twice.
 *
 * @param array{email?: string, phone?: string, name?: string, user_id?: int, page?: string, created_at?: int, quiet?: bool} $data
 * @return int Row ID, or 0 when nothing could be saved.
 */
function tno_signup_add( string $form, array $data ): int {
	global $wpdb;
	tno_signups_install();

	$email   = strtolower( sanitize_email( (string) ( $data['email'] ?? '' ) ) );
	$email   = is_email( $email ) && strlen( $email ) <= 190 ? $email : '';
	$phone   = function_exists( 'tno_phone' ) ? tno_phone( (string) ( $data['phone'] ?? '' ) ) : '';
	$contact = $email ?: $phone;
	if ( ! isset( tno_signup_forms()[ $form ] ) || '' === $contact ) {
		return 0;
	}

	$table = tno_signups_table();
	$find  = static fn(): int => (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE form = %s AND contact = %s", $form, $contact ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$id    = $find();
	if ( $id ) {
		return $id;
	}

	$is_silent = $wpdb->suppress_errors(); // Two requests at once: the unique key refuses the second row.
	$saved     = $wpdb->insert( $table, array(
		'form'       => $form,
		'contact'    => $contact,
		'email'      => $email,
		'phone'      => $phone,
		'name'       => mb_substr( sanitize_text_field( (string) ( $data['name'] ?? '' ) ), 0, 190 ),
		'user_id'    => absint( $data['user_id'] ?? 0 ),
		'page'       => mb_substr( esc_url_raw( (string) ( $data['page'] ?? '' ) ), 0, 500 ),
		'created_at' => (int) ( $data['created_at'] ?? time() ),
	) );
	$id        = $saved ? (int) $wpdb->insert_id : 0;
	$wpdb->suppress_errors( $is_silent );
	if ( ! $id ) {
		return $find();
	}

	if ( empty( $data['quiet'] ) ) {
		tno_signup_enqueue( array( $id ) );
		if ( tno_signup_route( $form )['notify'] ) {
			wp_mail(
				(string) get_option( 'admin_email' ),
				sprintf( 'عضویت جدید: %s - %s', tno_signup_forms()[ $form ], wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				"مخاطب: $contact\n\n" . admin_url( 'admin.php?page=tno-signups' )
			);
		}
		do_action( 'tno_signup_added', $id, $form, $email, $phone );
	}
	return $id;
}

/** The page a form was sent from, without its query. */
function tno_signup_page(): string {
	$page = (string) strtok( (string) wp_get_raw_referer(), '?#' );
	// The hidden field of a WordPress form holds only the path.
	if ( str_starts_with( $page, '/' ) && ! str_starts_with( $page, '//' ) ) {
		$home = wp_parse_url( home_url() );
		$page = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $page;
	}
	return $page;
}

/** New customer accounts, from the login page as well as from the checkout. */
add_action( 'woocommerce_created_customer', function ( $user_id ): void {
	$user = get_userdata( (int) $user_id );
	if ( $user ) {
		tno_signup_add( 'register', array(
			'email'   => $user->user_email,
			'phone'   => (string) get_user_meta( $user->ID, 'billing_phone', true ) ?: $user->user_login,
			'name'    => trim( $user->first_name . ' ' . $user->last_name ),
			'user_id' => $user->ID,
			'page'    => tno_signup_page(),
		) );
	}
}, 20 );

/* ==========================================================================
   WordPress privacy tools: export and erase the data of one person
   ========================================================================== */

add_filter( 'wp_privacy_personal_data_exporters', function ( array $exporters ): array {
	$exporters['tno-signups'] = array(
		'exporter_friendly_name' => 'عضویت‌های ترندینو',
		'callback'               => static function ( string $email ): array {
			global $wpdb;
			$table = tno_signups_table();
			$items = array();
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE email = %s", strtolower( $email ) ) ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$items[] = array(
					'group_id'    => 'tno-signups',
					'group_label' => 'عضویت‌ها',
					'item_id'     => 'tno-signup-' . $row->id,
					'data'        => array(
						array( 'name' => 'فرم', 'value' => tno_signup_forms()[ $row->form ] ?? $row->form ),
						array( 'name' => 'ایمیل', 'value' => $row->email ),
						array( 'name' => 'موبایل', 'value' => $row->phone ),
						array( 'name' => 'نام', 'value' => $row->name ),
						array( 'name' => 'تاریخ', 'value' => $row->created_at ? tno_jalali_label( (int) $row->created_at ) : '' ),
					),
				);
			}
			return array( 'data' => $items, 'done' => true );
		},
	);
	return $exporters;
} );

add_filter( 'wp_privacy_personal_data_erasers', function ( array $erasers ): array {
	$erasers['tno-signups'] = array(
		'eraser_friendly_name' => 'عضویت‌های ترندینو',
		'callback'             => static function ( string $email ): array {
			global $wpdb;
			$removed = $wpdb->delete( tno_signups_table(), array( 'email' => strtolower( $email ) ) );
			return array( 'items_removed' => (bool) $removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
		},
	);
	return $erasers;
} );
