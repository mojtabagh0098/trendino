<?php
/**
 * Login, registration and password reset with the phone number.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$asset    = get_template_directory_uri();
$settings = tno_auth_settings();
$logo     = ! empty( $settings['auth_logo'] ) ? $settings['auth_logo'] : tno_site_logo_url( $asset . '/assets/img/logo-auth.png' );
$terms    = function_exists( 'wc_terms_and_conditions_page_id' ) ? (int) wc_terms_and_conditions_page_id() : 0;
// The file time in the address makes browsers drop their old copy after a theme update.
$file     = static fn( string $path ): string => $asset . $path . '?ver=' . filemtime( get_template_directory() . $path );
$eye      = '<button class="eye" type="button" aria-label="نمایش رمز عبور" aria-pressed="false"><svg width="18" height="18" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M247.31,124.76c-.35-.79-8.82-19.58-27.65-38.41C194.57,61.26,162.88,48,128,48S61.43,61.26,36.34,86.35C17.51,105.18,9,124,8.69,124.76a8,8,0,0,0,0,6.5c.35.79,8.82,19.57,27.65,38.4C61.43,194.74,93.12,208,128,208s66.57-13.26,91.66-38.34c18.83-18.83,27.3-37.61,27.65-38.4A8,8,0,0,0,247.31,124.76ZM128,192c-30.78,0-57.67-11.19-79.93-33.25A133.47,133.47,0,0,1,25,128,133.33,133.33,0,0,1,48.07,97.25C70.33,75.19,97.22,64,128,64s57.67,11.19,79.93,33.25A133.46,133.46,0,0,1,231.05,128C223.84,141.46,192.43,192,128,192Zm0-112a48,48,0,1,0,48,48A48.05,48.05,0,0,0,128,80Zm0,80a32,32,0,1,1,32-32A32,32,0,0,1,128,160Z"/></svg><svg width="18" height="18" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M53.92,34.62A8,8,0,1,0,42.08,45.38L61.32,66.55C25,88.84,9.38,123.2,8.69,124.76a8,8,0,0,0,0,6.5c.35.79,8.82,19.57,27.65,38.4C61.43,194.74,93.12,208,128,208a127.11,127.11,0,0,0,52.07-10.83l22,24.21a8,8,0,1,0,11.84-10.76Zm47.33,75.84,41.67,45.85a32,32,0,0,1-41.67-45.85ZM128,192c-30.78,0-57.67-11.19-79.93-33.25A133.16,133.16,0,0,1,25,128c4.69-8.79,19.66-33.39,47.35-49.38l18,19.75a48,48,0,0,0,63.66,70l14.73,16.2A112,112,0,0,1,128,192Zm6-95.43a8,8,0,0,1,3-15.72,48.16,48.16,0,0,1,38.77,42.64,8,8,0,0,1-7.22,8.71,6.39,6.39,0,0,1-.75,0,8,8,0,0,1-8-7.26A32.09,32.09,0,0,0,134,96.57Zm113.28,34.69c-.42.94-10.55,23.37-33.36,43.8a8,8,0,1,1-10.67-11.92A132.77,132.77,0,0,0,231.05,128a133.15,133.15,0,0,0-23.12-30.77C185.67,75.19,158.78,64,128,64a118.37,118.37,0,0,0-19.36,1.57A8,8,0,1,1,106,49.79,134,134,0,0,1,128,48c34.88,0,66.57,13.26,91.66,38.35,18.83,18.83,27.3,37.62,27.65,38.41A8,8,0,0,1,247.31,131.26Z"/></svg></button>';
$caret    = '<svg width="20" height="20" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M165.66,202.34a8,8,0,0,1-11.32,11.32l-80-80a8,8,0,0,1,0-11.32l80-80a8,8,0,0,1,11.32,11.32L91.31,128Z"/></svg>';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<meta name="robots" content="noindex">
	<title>ورود / ثبت نام | <?php bloginfo( 'name' ); ?></title>
	<?php wp_site_icon(); ?>
	<?php tno_pwa_head(); ?>
	<link rel="preload" href="<?php echo esc_url( $asset . '/assets/fonts/yekanbakh/webfonts/YekanBakhFa-400.woff2' ); ?>" as="font" type="font/woff2" crossorigin media="(max-width: 700px)">
	<link rel="stylesheet" href="<?php echo esc_url( $file( '/assets/css/auth.css' ) ); ?>">
	<?php tno_print_brand_css(); ?>
</head>
<body>
<main class="auth-card" id="auth"
	data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
	data-nonce="<?php echo esc_attr( wp_create_nonce( 'tno_auth' ) ); ?>"
	data-redirect="<?php echo esc_attr( tno_destination() ); ?>"
	data-forgot="<?php echo isset( $_GET['forgot'] ) ? '1' : '0'; ?>">
	<div class="auth-art" aria-hidden="true"<?php if ( ! empty( $settings['auth_art'] ) ) : ?> style="--auth-art:url('<?php echo esc_url( $settings['auth_art'] ); ?>')"<?php endif; ?>></div>
	<section class="auth-panel">
		<a class="auth-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( $logo ); ?>" width="109" height="104" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></a>

		<div class="auth-content">
			<section data-step="phone">
				<h1>ورود / ثبت نام</h1>
				<p class="subtitle" id="phone-subtitle">لطفا شماره موبایل خود را وارد کنید</p>
				<form id="phone-form" novalidate>
					<input class="field phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="09121234567" aria-label="شماره موبایل">
					<button class="primary" type="submit" disabled>تایید و ادامه</button>
				</form>
				<p class="terms">ورود شما به معنی پذیرش <a href="<?php echo esc_url( $terms ? get_permalink( $terms ) : home_url( '/' ) ); ?>">قوانین و مقررات</a> <?php echo esc_html( get_bloginfo( 'name' ) ?: 'ترندینو' ); ?> است</p>
			</section>

			<section data-step="password" hidden>
				<h1>ورود / ثبت نام</h1>
				<p class="subtitle">رمز عبور خود را وارد کنید</p>
				<form id="password-form" novalidate>
					<div class="password-field"><input class="field" name="password" type="password" autocomplete="current-password" aria-label="رمز عبور"><?php echo $eye; ?></div>
					<button class="primary" type="submit" disabled>تایید</button>
				</form>
				<div class="links">
					<button type="button" id="otp-login">ورود با رمز یکبار مصرف <?php echo $caret; ?></button>
					<button type="button" id="forgot">فراموشی رمز عبور <?php echo $caret; ?></button>
				</div>
			</section>

			<section data-step="otp" hidden>
				<h1>ورود / ثبت نام</h1>
				<p class="subtitle">کد تایید برای شماره <bdi id="target-phone"></bdi> پیامک شد</p>
				<form id="otp-form" novalidate>
					<div class="otp-row" dir="ltr">
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<input type="text" inputmode="numeric" autocomplete="<?php echo 1 === $i ? 'one-time-code' : 'off'; ?>" aria-label="<?php echo esc_attr( 'رقم ' . $i . ' کد تایید' ); ?>">
						<?php endfor; ?>
					</div>
					<div class="timer"><span><b dir="ltr"></b> دقیقه مانده تا دریافت مجدد کد</span><button type="button" id="resend" hidden>دریافت مجدد کد</button></div>
					<button class="primary" type="submit" disabled>تایید</button>
				</form>
				<div class="links">
					<button type="button" id="back-password" hidden>ورود با رمز عبور <?php echo $caret; ?></button>
					<button type="button" class="back-phone">تغییر شماره موبایل <?php echo $caret; ?></button>
				</div>
			</section>

			<section data-step="newPassword" hidden>
				<h1 id="new-title">تغییر رمز عبور</h1>
				<p class="subtitle">رمز عبور جدید خود را وارد کنید</p>
				<form id="new-password-form" novalidate>
					<div class="password-field"><input class="field" name="password" type="password" autocomplete="new-password" aria-label="رمز عبور جدید"><?php echo $eye; ?></div>
					<div class="strength" data-level=""><span class="strength-label" aria-live="polite"></span><div class="bars"><i></i><i></i><i></i></div></div>
					<ul class="rules"><li>شامل عدد</li><li>حداقل ۸ حرف</li><li>شامل یک حرف بزرگ و یک حرف کوچک</li><li>شامل علامت <bdi dir="ltr">(@#$%^&amp;)</bdi></li></ul>
					<div class="password-field"><input class="field" name="confirm" type="password" autocomplete="new-password" placeholder="تکرار رمز عبور جدید" aria-label="تکرار رمز عبور جدید"><?php echo $eye; ?></div>
					<button class="primary" type="submit" disabled>تغییر رمز عبور</button>
				</form>
			</section>
		</div>

		<div class="notice" role="alert" hidden><svg width="16" height="16" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true"><path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm0,192a88,88,0,1,1,88-88A88.1,88.1,0,0,1,128,216Zm-8-80V80a8,8,0,0,1,16,0v56a8,8,0,0,1-16,0Zm20,36a12,12,0,1,1-12-12A12,12,0,0,1,140,172Z"/></svg><span></span></div>
	</section>
</main>
<script src="<?php echo esc_url( $file( '/assets/js/login.js' ) ); ?>" defer></script>
</body>
</html>
