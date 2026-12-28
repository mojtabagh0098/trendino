<?php
/** Trendino phone authentication. SMS delivery must be configured separately. */
if ( ! defined( 'ABSPATH' ) ) exit;

function tno_auth_url( $redirect = '' ) {
    $url = add_query_arg( 'tno_auth', '1', home_url( '/' ) );
    // add_query_arg() does not encode: a target with its own query would lose everything after the first «&».
    return $redirect ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url ) : $url;
}
// add_filter( 'login_url', function( $url, $redirect, $force_reauth ) { return tno_auth_url( $redirect ); }, 10, 3 );
add_filter( 'register_url', function() { return tno_auth_url(); } );
add_filter( 'lostpassword_url', function( $url, $redirect ) { return add_query_arg( 'forgot', '1', tno_auth_url( $redirect ) ); }, 10, 2 );
// add_action( 'login_init', function() {
//     $action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
//     // Logout and password-protected post handling rely on WordPress's own nonce checks.
//     if ( in_array( $action, array( 'logout', 'postpass', 'confirmaction' ), true ) ) return;
//     $redirect = isset( $_REQUEST['redirect_to'] ) ? wp_validate_redirect( wp_unslash( $_REQUEST['redirect_to'] ), '' ) : '';
//     $url = tno_auth_url( $redirect );
//     if ( in_array( $action, array( 'lostpassword', 'retrievepassword', 'resetpass', 'rp' ), true ) ) $url = add_query_arg( 'forgot', '1', $url );
//     wp_safe_redirect( $url ); exit;
// } );
add_action( 'template_redirect', function() {
    if ( isset( $_GET['tno_auth'] ) && '1' === $_GET['tno_auth'] ) {
        if ( is_user_logged_in() ) { wp_safe_redirect( tno_destination() ); exit; }
        nocache_headers();
        include get_template_directory() . '/template-parts/auth-page.php'; exit;
    }
    if ( ! is_user_logged_in() && function_exists( 'is_account_page' ) && is_account_page() ) {
        $target = home_url( $GLOBALS['wp']->request ? user_trailingslashit( $GLOBALS['wp']->request ) : '/' );
        // Keeps the query of the request, which also is the whole address with plain permalinks.
        $query  = isset( $_SERVER['QUERY_STRING'] ) ? wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated in tno_destination().
        wp_safe_redirect( tno_auth_url( $query ? $target . '?' . $query : $target ) ); exit;
    }
    // Preserve guest checkout when WooCommerce allows it.
    if ( ! is_user_logged_in() && function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && 'no' === get_option( 'woocommerce_enable_guest_checkout' ) ) {
        wp_safe_redirect( tno_auth_url( wc_get_checkout_url() ) ); exit;
    }
} );
function tno_destination() {
    $fallback = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
    if ( ! $fallback ) $fallback = home_url( '/' );
    $redirect = isset( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ? trim( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
    // An empty target passes wp_validate_redirect() and would end in a blank page; the login page itself would loop.
    if ( '' === $redirect || false !== strpos( $redirect, 'tno_auth=' ) ) return $fallback;
    return wp_validate_redirect( $redirect, $fallback ) ?: $fallback;
}
function tno_phone( $value ) {
    $value = is_string( $value ) ? $value : '';
    $value = strtr( $value, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
    $value = preg_replace( '/[\s\-()]/u', '', $value );
    // +98912…, 0098912…, 98912…, 912… and +980912… are all the number 0912….
    $value = preg_replace( '/^(?:\+|00)?98(?=0?9[0-9]{9}$)/', '', $value );
    if ( preg_match( '/^9[0-9]{9}$/', $value ) ) $value = '0' . $value;
    return preg_match( '/^09[0-9]{9}$/', $value ) ? $value : '';
}
function tno_find_user( $phone ) {
    // Accounts made on this page use the number as their user name. That one wins over a billing phone, which
    // any customer can type into the checkout and so could lock the real owner out.
    $login = get_user_by( 'login', $phone );
    if ( $login ) return $login;
    $local = substr( $phone, 1 );
    $users = get_users( array( 'meta_key' => 'billing_phone', 'meta_value' => array( $phone, $local, '98' . $local, '+98' . $local, '0098' . $local ), 'meta_compare' => 'IN', 'number' => 2, 'fields' => 'all' ) );
    if ( ! $users ) {
        // Older profiles may hold spaces, dashes or Persian digits.
        global $wpdb;
        $like = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'billing_phone' AND ( meta_value LIKE %s OR meta_value REGEXP '[^0-9+]' ) LIMIT 5000", '%' . $wpdb->esc_like( $local ) ) );
        foreach ( $like as $row ) {
            if ( tno_phone( $row->meta_value ) !== $phone ) continue;
            $user = get_user_by( 'id', $row->user_id );
            if ( $user ) $users[] = $user;
        }
    }
    if ( count( $users ) > 1 ) return new WP_Error( 'ambiguous', 'این شماره به چند حساب متصل است. با پشتیبانی تماس بگیرید.' );
    return $users ? $users[0] : false;
}
function tno_session_key() {
    $token = isset( $_COOKIE['tno_auth_session'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['tno_auth_session'] ) ) : '';
    return preg_match( '/^[a-f0-9]{64}$/', $token ) ? 'tno_session_' . hash( 'sha256', $token ) : '';
}
function tno_new_session( $phone, $purpose ) {
    $old = tno_session_key(); if ( $old ) delete_transient( $old );
    $token = bin2hex( random_bytes( 32 ) );
    setcookie( 'tno_auth_session', $token, array( 'expires' => time() + 900, 'path' => COOKIEPATH ?: '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
    $key = 'tno_session_' . hash( 'sha256', $token );
    set_transient( $key, array( 'phone' => $phone, 'purpose' => $purpose ), 900 );
    return $key;
}
function tno_limit( $type, $identity, $max, $ttl ) {
    $key = 'tno_limit_' . hash( 'sha256', $type . '|' . $identity );
    $count = (int) get_transient( $key );
    if ( $count >= $max ) wp_send_json_error( array( 'message' => 'تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.' ), 429 );
    set_transient( $key, $count + 1, $ttl );
}
function tno_send_code( $phone, $code ) {
    // Override via tno_auth_send_sms filter, returning true or WP_Error.
    $result = apply_filters( 'tno_auth_send_sms', null, $phone, $code );
    if ( null !== $result ) return $result;
    // Provider is selected in Theme Settings → سامانه پیامکی (Kavenegar by default).
    if ( function_exists( 'tno_sms_send' ) ) return tno_sms_send( $phone, $code );
    return new WP_Error( 'sms_config', 'سامانه پیامک تنظیم نشده است.' );
}
function tno_cooldown() {
    return max( 30, min( 600, (int) tno_auth_settings()['otp_cooldown'] ) );
}
/** Seconds until another code may be sent to this number. */
function tno_code_wait( $phone ) {
    $last = (int) get_transient( 'tno_sms_last_' . hash( 'sha256', $phone ) );
    return $last ? max( 0, $last + tno_cooldown() - time() ) : 0;
}
/** Whether the code sent last in this session can still be entered. */
function tno_code_alive( $session ) {
    return ! empty( $session['code_hash'] ) && time() <= ( $session['expires'] ?? 0 ) && ( $session['attempts'] ?? 0 ) < max( 1, min( 10, (int) tno_auth_settings()['otp_attempts'] ) );
}
/** Send a code, or keep the one that was just sent. Returns the seconds until the next one. */
function tno_issue_code( $key, $session ) {
    $phone = $session['phone'];
    $cooldown = tno_cooldown();
    $expiry = max( 60, min( 900, (int) tno_auth_settings()['otp_expiry'] ) );
    $wait = tno_code_wait( $phone );
    if ( $wait ) {
        if ( tno_code_alive( $session ) ) return $wait;
        wp_send_json_error( array( 'message' => sprintf( 'برای دریافت مجدد کد %d ثانیه صبر کنید.', $wait ), 'wait' => $wait ), 429 );
    }
    tno_limit( 'sms-phone', $phone, 5, HOUR_IN_SECONDS );
    tno_limit( 'sms-ip', $_SERVER['REMOTE_ADDR'] ?? '', 20, HOUR_IN_SECONDS );
    $code = (string) random_int( 10000, 99999 );
    $sent = tno_send_code( $phone, $code );
    if ( true !== $sent ) wp_send_json_error( array( 'message' => 'ارسال پیامک ناموفق بود یا سامانه پیامک تنظیم نشده است. لطفاً با پشتیبانی تماس بگیرید.' ), 503 );
    $session['code_hash'] = wp_hash_password( $code ); $session['expires'] = time() + $expiry; $session['attempts'] = 0; $session['verified'] = false;
    set_transient( $key, $session, 900 );
    set_transient( 'tno_sms_last_' . hash( 'sha256', $phone ), time(), $cooldown );
    return $cooldown;
}
function tno_sign_in( $user ) {
    wp_set_current_user( $user->ID ); wp_set_auth_cookie( $user->ID, true );
    do_action( 'wp_login', $user->user_login, $user );
    $key = tno_session_key(); if ( $key ) delete_transient( $key );
    wp_send_json_success( array( 'redirect' => tno_destination() ) );
}
add_action( 'wp_ajax_nopriv_tno_auth', 'tno_auth_ajax' );
add_action( 'wp_ajax_tno_auth', 'tno_auth_ajax' );
function tno_auth_ajax() {
    nocache_headers();
    // Signed in meanwhile, for example in another tab: go on to the target.
    if ( is_user_logged_in() ) wp_send_json_success( array( 'redirect' => tno_destination() ) );
    if ( ! check_ajax_referer( 'tno_auth', 'nonce', false ) ) wp_send_json_error( array( 'message' => 'صفحه منقضی شده است. در حال بارگذاری دوباره ...', 'reload' => true ), 403 );
    $step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
    tno_limit( 'requests-ip', $_SERVER['REMOTE_ADDR'] ?? '', 150, HOUR_IN_SECONDS );
    if ( 'start' === $step ) {
        $phone = tno_phone( isset( $_POST['phone'] ) ? wp_unslash( $_POST['phone'] ) : '' );
        if ( ! $phone ) wp_send_json_error( array( 'message' => 'شماره وارد شده صحیح نمی‌باشد لطفا مجددا امتحان کنید' ) );
        $user = tno_find_user( $phone );
        if ( is_wp_error( $user ) ) wp_send_json_error( array( 'message' => 'امکان ادامه با این شماره وجود ندارد. با پشتیبانی تماس بگیرید.' ) );
        $forgot = ! empty( $_POST['forgot'] );
        // Unknown number on reset: look like a normal OTP step but send nothing, so account existence is not revealed.
        if ( $forgot && ! $user ) { tno_new_session( $phone, 'reset' ); wp_send_json_success( array( 'step' => 'otp', 'phone' => $phone, 'wait' => tno_cooldown() ) ); }
        if ( ! $user && ! $forgot && empty( tno_auth_settings()['registration'] ) ) wp_send_json_error( array( 'message' => 'ثبت‌نام کاربران جدید در حال حاضر غیرفعال است.' ) );
        $purpose = $forgot ? 'reset' : ( $user ? 'login' : 'register' );
        // The same visitor with the same number: the code that is on its way stays valid.
        $old_key = tno_session_key(); $old = $old_key ? get_transient( $old_key ) : false;
        $code = is_array( $old ) && $old['phone'] === $phone && tno_code_alive( $old ) ? array_intersect_key( $old, array_flip( array( 'code_hash', 'expires', 'attempts' ) ) ) : array();
        $key = tno_new_session( $phone, $purpose );
        $session = array( 'phone' => $phone, 'purpose' => $purpose ) + $code;
        set_transient( $key, $session, 900 );
        $wait = 'login' === $purpose ? 0 : tno_issue_code( $key, $session );
        wp_send_json_success( array( 'step' => 'login' === $purpose ? 'password' : 'otp', 'phone' => $phone, 'wait' => $wait ) );
    }
    $key = tno_session_key(); $session = $key ? get_transient( $key ) : false;
    if ( ! $session ) wp_send_json_error( array( 'message' => 'نشست منقضی شده است. دوباره شروع کنید.', 'restart' => true ), 403 );
    $phone = $session['phone']; $user = tno_find_user( $phone );
    if ( is_wp_error( $user ) ) wp_send_json_error( array( 'message' => $user->get_error_message() ) );
    if ( 'password' === $step && 'login' === $session['purpose'] && $user ) {
        tno_limit( 'password-phone', $phone, 10, 15 * MINUTE_IN_SECONDS );
        tno_limit( 'password-ip', $_SERVER['REMOTE_ADDR'] ?? '', 30, 15 * MINUTE_IN_SECONDS );
        $password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
        $authenticated = wp_authenticate( $user->user_login, $password );
        if ( is_wp_error( $authenticated ) ) wp_send_json_error( array( 'message' => 'رمز خود را درست وارد کنید' ) );
        tno_sign_in( $authenticated );
    }
    if ( 'send' === $step && 'reset' === $session['purpose'] && ! $user ) { wp_send_json_success( array( 'wait' => tno_cooldown() ) ); }
    if ( 'send' === $step && in_array( $session['purpose'], array( 'login', 'register', 'reset' ), true ) ) {
        wp_send_json_success( array( 'wait' => tno_issue_code( $key, $session ) ) );
    }
    if ( 'verify' === $step ) {
        tno_limit( 'otp-phone', $phone, 15, 15 * MINUTE_IN_SECONDS );
        $code = isset( $_POST['code'] ) && is_string( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
        if ( ! tno_code_alive( $session ) ) wp_send_json_error( array( 'message' => 'کد منقضی شده است. کد جدید دریافت کنید.' ) );
        $session['attempts']++; set_transient( $key, $session, 900 );
        if ( ! preg_match( '/^[0-9]{5}$/', $code ) || ! wp_check_password( $code, $session['code_hash'] ) ) wp_send_json_error( array( 'message' => 'کد تایید وارد شده اشتباه می‌باشد' ) );
        unset( $session['code_hash'] ); $session['verified'] = true; $session['verified_until'] = time() + 300; set_transient( $key, $session, 900 );
        if ( 'login' === $session['purpose'] && $user ) tno_sign_in( $user );
        wp_send_json_success( array( 'step' => 'newPassword' ) );
    }
    if ( 'set_password' === $step && ! empty( $session['verified'] ) && time() <= ( $session['verified_until'] ?? 0 ) && in_array( $session['purpose'], array( 'register', 'reset' ), true ) ) {
        $password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
        $confirm = isset( $_POST['confirm'] ) && is_string( $_POST['confirm'] ) ? wp_unslash( $_POST['confirm'] ) : '';
        if ( strlen( $password ) < 8 || ! preg_match( '/[0-9]/', $password ) || ! preg_match( '/[a-z]/', $password ) || ! preg_match( '/[A-Z]/', $password ) || ! preg_match( '/[@#$%^&*!?]/', $password ) ) wp_send_json_error( array( 'message' => 'رمز عبور شرایط لازم را ندارد' ) );
        if ( $password !== $confirm ) wp_send_json_error( array( 'message' => 'تکرار رمز عبور صحیح نمی‌باشد' ) );
        if ( 'register' === $session['purpose'] ) {
            if ( empty( tno_auth_settings()['registration'] ) ) wp_send_json_error( array( 'message' => 'ثبت‌نام کاربران جدید در حال حاضر غیرفعال است.' ) );
            if ( $user ) wp_send_json_error( array( 'message' => 'این شماره قبلاً ثبت شده است. دوباره وارد شوید.' ) );
            $id = wp_insert_user( array( 'user_login' => $phone, 'user_pass' => $password, 'role' => get_role( 'customer' ) ? 'customer' : 'subscriber' ) );
            if ( is_wp_error( $id ) ) wp_send_json_error( array( 'message' => 'ساخت حساب ناموفق بود. دوباره تلاش کنید.' ) );
            update_user_meta( $id, 'billing_phone', $phone );
            $user = get_user_by( 'id', $id );
            if ( function_exists( 'WC' ) ) do_action( 'woocommerce_created_customer', $id, array( 'user_login' => $phone ), false );
        } else {
            if ( ! $user ) wp_send_json_error( array( 'message' => 'حساب کاربری پیدا نشد.' ) );
            wp_set_password( $password, $user->ID ); $user = get_user_by( 'id', $user->ID );
        }
        tno_sign_in( $user );
    }
    // The time to choose a password is over, or the steps were left out of order.
    wp_send_json_error( array( 'message' => 'زمان این مرحله تمام شده است. دوباره شروع کنید.', 'restart' => true ), 400 );
}
