<?php
/**
 * One-step manual updates of the parent theme from the public Trendino GitHub main branch.
 */
defined( 'ABSPATH' ) || exit;

/** Only full commit hashes received from GitHub may be used in archive URLs. */
function tno_update_valid_sha( $sha ): bool {
	return is_string( $sha ) && (bool) preg_match( '/^[a-f0-9]{40}$/', $sha );
}

function tno_update_page_url( array $extra_args = array() ): string {
	return add_query_arg( array_merge( array( 'page' => 'tno-settings', 'tab' => 'update' ), $extra_args ), admin_url( 'admin.php' ) );
}

/**
 * Determine whether the current theme upgrade is triggered by our updater (1-step AJAX or native fallback).
 */
function tno_is_manual_update_request(): bool {
	if ( ! empty( $GLOBALS['tno_one_click_sha'] ) && tno_update_valid_sha( $GLOBALS['tno_one_click_sha'] ) ) {
		return is_admin() && current_user_can( 'update_themes' );
	}

	return is_admin() && current_user_can( 'update_themes' )
		&& isset( $_GET['action'], $_GET['theme'] )
		&& 'upgrade-theme' === sanitize_key( wp_unslash( $_GET['action'] ) )
		&& get_template() === sanitize_text_field( wp_unslash( $_GET['theme'] ) );
}

/**
 * Fetch latest commit details from GitHub main branch.
 *
 * @return array{sha: string, message: string, date: string}|WP_Error
 */
function tno_fetch_latest_github_commit() {
	$response = wp_safe_remote_get( 'https://api.github.com/repos/mojtabagh0098/trendino/commits/main', array(
		'timeout' => 20,
		'headers' => array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'Trendino-Theme-Updater',
		),
	) );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return new WP_Error(
			'tno_github_unreachable',
			'دریافت اطلاعات از مخزن GitHub ناموفق بود. اتصال اینترنت سرور و دسترسی به api.github.com را بررسی کنید.'
		);
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	$sha  = is_array( $data ) ? ( $data['sha'] ?? '' ) : '';

	if ( ! tno_update_valid_sha( $sha ) ) {
		return new WP_Error(
			'tno_github_invalid_sha',
			'پاسخ دریافتی از GitHub معتبر نیست.'
		);
	}

	/*
	 * Commit signature policy.
	 *
	 * GitHub reports `verification.reason = "unsigned"` for the vast majority of
	 * commits (including this repository), so refusing them would block every
	 * update. What we do instead:
	 *   - a signature that is present but INVALID always blocks the update;
	 *   - an unsigned commit is accepted by default;
	 *   - sites that want the strict behaviour can opt in with
	 *     define( 'TNO_REQUIRE_SIGNED_UPDATES', true ) in wp-config.php.
	 * The archive itself is still downloaded over HTTPS pinned to the exact SHA
	 * returned by the API and its folder name is validated before install.
	 */
	$verification = is_array( $data['commit']['verification'] ?? null ) ? $data['commit']['verification'] : array();
	$is_verified  = ! empty( $verification['verified'] );
	$sign_reason  = sanitize_key( (string) ( $verification['reason'] ?? '' ) );
	$strict_sign  = defined( 'TNO_REQUIRE_SIGNED_UPDATES' ) && TNO_REQUIRE_SIGNED_UPDATES;

	if ( ! $is_verified ) {
		$invalid_reasons = array( 'bad_email', 'unknown_key', 'malformed_signature', 'invalid', 'bad_signature', 'unverified_email' );
		if ( in_array( $sign_reason, $invalid_reasons, true ) ) {
			return new WP_Error(
				'tno_github_bad_signature',
				'امضای دیجیتال آخرین کامیت معتبر نیست؛ برای امنیت، بروزرسانی متوقف شد.'
			);
		}

		if ( $strict_sign ) {
			return new WP_Error(
				'tno_github_unsigned',
				'این سایت فقط کامیت‌های امضاشده را می‌پذیرد و آخرین کامیت مخزن امضا ندارد.'
			);
		}
	}

	$commit_msg  = (string) ( $data['commit']['message'] ?? '' );
	$first_line  = trim( (string) strtok( $commit_msg, "\n" ) );
	$commit_date = (string) ( $data['commit']['committer']['date'] ?? '' );

	return array(
		'sha'      => $sha,
		'message'  => $first_line,
		'date'     => $commit_date,
		'verified' => $is_verified,
		'signature' => $sign_reason,
	);
}

/**
 * AJAX: Perform complete 1-step theme update directly from GitHub main branch without prior check.
 */
add_action( 'wp_ajax_tno_one_click_theme_update', function (): void {
	check_ajax_referer( 'tno_settings_ajax', 'nonce' );

	// Remote updates can be turned off per site with define( 'TNO_DISABLE_GIT_UPDATE', true ) in wp-config.php.
	if ( defined( 'TNO_DISABLE_GIT_UPDATE' ) && TNO_DISABLE_GIT_UPDATE ) {
		wp_send_json_error( array( 'message' => 'بروزرسانی از مخزن در این سایت غیرفعال است.' ), 403 );
	}

	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'update_themes' ) ) {
		wp_send_json_error( array( 'message' => 'شما مجوز بروزرسانی قالب را ندارید.' ), 403 );
	}

	// 1. Fetch latest commit SHA straight from GitHub main
	$latest = tno_fetch_latest_github_commit();
	if ( is_wp_error( $latest ) ) {
		wp_send_json_error( array( 'message' => $latest->get_error_message() ), 502 );
	}

	$sha = $latest['sha'];
	update_option( 'tno_update_available_commit', array(
		'sha'     => $sha,
		'message' => $latest['message'],
		'checked' => time(),
	), false );

	// 2. Initialize WordPress Filesystem & Upgrader silently
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	if ( ! class_exists( 'WP_Ajax_Upgrader_Skin' ) && file_exists( ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
	}

	$fs_ready = WP_Filesystem();
	if ( ! $fs_ready ) {
		// Fallback to native WordPress upgrade screen (which also includes a return link to this tab)
		$fallback_url = wp_nonce_url(
			add_query_arg( array( 'action' => 'upgrade-theme', 'theme' => get_template() ), admin_url( 'update.php' ) ),
			'upgrade-theme_' . get_template()
		);
		wp_send_json_error( array(
			'message'     => 'دسترسی مستقیم به فایل‌سیستم (Direct FS) فعال نیست. از لینک نصب استاندارد وردپرس استفاده کنید.',
			'fallbackUrl' => $fallback_url,
		), 500 );
	}

	$GLOBALS['tno_one_click_sha'] = $sha;
	wp_clean_themes_cache( true );

	$skin     = class_exists( 'WP_Ajax_Upgrader_Skin' ) ? new WP_Ajax_Upgrader_Skin() : new Automatic_Upgrader_Skin();
	$upgrader = new Theme_Upgrader( $skin );
	$result   = $upgrader->upgrade( get_template() );

	unset( $GLOBALS['tno_one_click_sha'] );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
	}

	$skin_errors = method_exists( $skin, 'get_errors' ) ? $skin->get_errors() : null;
	if ( is_wp_error( $skin_errors ) && $skin_errors->has_errors() ) {
		wp_send_json_error( array( 'message' => $skin_errors->get_error_message() ), 500 );
	}

	if ( false === $result ) {
		$messages = method_exists( $skin, 'get_upgrade_messages' ) ? $skin->get_upgrade_messages() : array();
		$fallback = ! empty( $messages )
			? implode( ' — ', array_map( 'wp_strip_all_tags', $messages ) )
			: 'نصب بروزرسانی انجام نشد. لطفاً دسترسی نوشتن پوشه wp-content/themes را بررسی کنید.';
		wp_send_json_error( array( 'message' => $fallback ), 500 );
	}

	update_option( 'tno_update_installed_commit', $sha, false );
	update_option( 'tno_update_installed_meta', array(
		'sha'     => $sha,
		'message' => $latest['message'],
		'updated' => time(),
	), false );

	wp_clean_themes_cache( true );

	wp_send_json_success( array(
		'message'     => 'قالب با موفقیت از مخزن گیت بروزرسانی شد!',
		'sha'         => substr( $sha, 0, 12 ),
		'commitMsg'   => $latest['message'],
		'redirectUrl' => tno_update_page_url( array( 'updated' => '1' ) ),
	) );
} );

/**
 * Render the Update Tab UI inside Theme Settings.
 */
function tno_render_update_settings(): void {
	$installed      = (string) get_option( 'tno_update_installed_commit', '' );
	$installed_meta = get_option( 'tno_update_installed_meta', array() );
	$can_update     = current_user_can( 'update_themes' );
	$theme          = wp_get_theme( get_template() );
	$just_updated   = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
	?>
	<?php if ( $just_updated ) : ?>
		<div class="tno-alert success" role="status">
			<span class="dashicons dashicons-yes-alt"></span>
			<div>
				<strong>بروزرسانی قالب با موفقیت انجام شد!</strong>
				<p>آخرین تغییرات شاخه <code>main</code> از گیت دریافت و جایگزین شدند و شما مجدداً به صفحه بروزرسانی هدایت شدید.</p>
			</div>
		</div>
	<?php endif; ?>

	<section class="tno-card tno-update-card">
		<div class="tno-card-head">
			<div>
				<span class="tno-card-indicator"></span>
				<h3>بروزرسانی تک‌مرحله‌ای قالب از گیت</h3>
			</div>
			<span class="tno-repo-pill" dir="ltr">github.com/mojtabagh0098/trendino • main</span>
		</div>

		<div class="tno-update-content">
			<div class="tno-update-stats">
				<div class="tno-update-stat">
					<span class="tno-update-stat-label">نسخه فعلی قالب</span>
					<strong class="tno-update-stat-value" dir="ltr"><?php echo esc_html( (string) $theme->get( 'Version' ) ); ?></strong>
				</div>

				<div class="tno-update-stat">
					<span class="tno-update-stat-label">آخرین کامیت نصب‌شده</span>
					<strong class="tno-update-stat-value" dir="ltr" id="tno-upd-installed-sha">
						<?php echo tno_update_valid_sha( $installed ) ? esc_html( substr( $installed, 0, 12 ) ) : '—'; ?>
					</strong>
				</div>

				<div class="tno-update-stat">
					<span class="tno-update-stat-label">زمان آخرین بروزرسانی</span>
					<strong class="tno-update-stat-value" id="tno-upd-installed-time">
						<?php
						echo ! empty( $installed_meta['updated'] )
							? esc_html( tno_jalali_label( (int) $installed_meta['updated'] ) . '، ' . tno_fa_digits( tno_local_date( 'H:i', (int) $installed_meta['updated'] ) ) )
							: 'ثبت نشده';
						?>
					</strong>
				</div>
			</div>

			<?php if ( ! empty( $installed_meta['message'] ) ) : ?>
				<div class="tno-update-commit-note">
					<span class="dashicons dashicons-editor-code"></span>
					<span>پیام آخرین کامیت نصب‌شده: <strong><?php echo esc_html( (string) $installed_meta['message'] ); ?></strong></span>
				</div>
			<?php endif; ?>

			<div class="tno-alert warning">
				<span class="dashicons dashicons-info-outline"></span>
				<div>
					<strong>پیش از بروزرسانی نسخه پشتیبان تهیه کنید.</strong>
					<p>با کلیک روی دکمه زیر، آخرین نسخه از شاخه <code>main</code> به‌صورت خودکار در یک مرحله دانلود و نصب شده و مجدداً به همین صفحه بازمی‌گردید. تنظیمات و دیتابیس دست‌نخورده باقی می‌مانند.</p>
				</div>
			</div>

			<div id="tno-update-feedback" class="tno-alert" hidden role="status"></div>

			<?php if ( $can_update ) : ?>
				<div class="tno-update-actions">
					<button type="button" class="tno-save tno-one-click-update-btn" id="tno-one-click-update-btn">
						<span class="dashicons dashicons-cloud-saved"></span>
						<span class="tno-update-btn-text">بروزرسانی و نصب مستقیم از گیت</span>
					</button>
					<span class="tno-update-hint" id="tno-update-progress-hint" hidden>در حال دریافت بسته از GitHub و جایگزینی فایل‌ها، لطفاً پنجره را نبندید...</span>
				</div>
			<?php else : ?>
				<p>برای بروزرسانی قالب به مجوز <code>update_themes</code> نیاز دارید.</p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/** Supply the pinned GitHub archive only during our explicit upgrade request. */
add_filter( 'site_transient_update_themes', function ( $updates ) {
	if ( ! tno_is_manual_update_request() ) {
		return $updates;
	}

	$sha = ! empty( $GLOBALS['tno_one_click_sha'] ) ? $GLOBALS['tno_one_click_sha'] : '';
	if ( ! tno_update_valid_sha( $sha ) ) {
		$available = get_option( 'tno_update_available_commit', array() );
		$sha       = is_array( $available ) ? ( $available['sha'] ?? '' ) : '';
	}

	if ( ! tno_update_valid_sha( $sha ) ) {
		return $updates;
	}

	if ( ! is_object( $updates ) ) {
		$updates = new stdClass();
	}
	if ( ! isset( $updates->response ) || ! is_array( $updates->response ) ) {
		$updates->response = array();
	}

	$updates->response[ get_template() ] = array(
		'theme'       => get_template(),
		'new_version' => $sha,
		'url'         => 'https://github.com/mojtabagh0098/trendino',
		'package'     => 'https://codeload.github.com/mojtabagh0098/trendino/zip/' . $sha,
	);

	return $updates;
} );

/** GitHub names archive directories after the commit; preserve the installed theme slug. */
add_filter( 'upgrader_source_selection', function ( $source, $remote_source, $upgrader, $hook_extra ) {
	if ( ! tno_is_manual_update_request() || ( $hook_extra['theme'] ?? '' ) !== get_template() ) {
		return $source;
	}

	$sha = ! empty( $GLOBALS['tno_one_click_sha'] ) ? $GLOBALS['tno_one_click_sha'] : '';
	if ( ! tno_update_valid_sha( $sha ) ) {
		$available = get_option( 'tno_update_available_commit', array() );
		$sha       = is_array( $available ) ? ( $available['sha'] ?? '' ) : '';
	}

	if ( ! tno_update_valid_sha( $sha ) || basename( untrailingslashit( $source ) ) !== 'trendino-' . $sha ) {
		return new WP_Error( 'tno_invalid_update_source', 'ساختار بسته بروزرسانی معتبر نیست.' );
	}

	global $wp_filesystem;
	if ( ! $wp_filesystem->exists( trailingslashit( $source ) . 'style.css' ) || ! $wp_filesystem->exists( trailingslashit( $source ) . 'functions.php' ) ) {
		return new WP_Error( 'tno_invalid_update_theme', 'فایل‌های اصلی قالب در بسته یافت نشد.' );
	}

	$destination = trailingslashit( $remote_source ) . get_template();
	if ( untrailingslashit( $source ) !== untrailingslashit( $destination ) && ! $wp_filesystem->move( $source, $destination ) ) {
		return new WP_Error( 'tno_update_rename_failed', 'آماده‌سازی پوشه قالب ناموفق بود.' );
	}

	$GLOBALS['tno_update_source_verified'] = $sha;
	return trailingslashit( $destination );
}, 10, 4 );

add_action( 'upgrader_process_complete', function ( $upgrader, $hook_extra ): void {
	$sha = $GLOBALS['tno_update_source_verified'] ?? '';
	if ( tno_is_manual_update_request() && ( $hook_extra['theme'] ?? '' ) === get_template()
		&& tno_update_valid_sha( $sha ) && is_array( $upgrader->result ) && is_array( $upgrader->skin->result ) ) {
		update_option( 'tno_update_installed_commit', $sha, false );
	}
}, 10, 2 );

/** Ensure even native update.php screen links right back to the Theme Update tab. */
add_filter( 'update_theme_complete_actions', function ( array $actions, string $theme ): array {
	if ( $theme === get_template() ) {
		$actions['tno_back_to_updater'] = '<a href="' . esc_url( tno_update_page_url( array( 'updated' => '1' ) ) ) . '">بازگشت به صفحه بروزرسانی قالب ترندینو</a>';
	}
	return $actions;
}, 10, 2 );
