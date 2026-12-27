<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id       = get_current_user_id();
$user          = wp_get_current_user();
$first_name    = (string) $user->first_name;
$last_name     = (string) $user->last_name;
$email         = (string) $user->user_email;
$phone         = (string) get_user_meta( $user_id, 'billing_phone', true );
if ( $phone === '' ) {
	$phone = (string) get_user_meta( $user_id, 'digits_phone_no', true );
}
if ( $phone === '' && preg_match( '/^09\d{9}$/', (string) $user->user_login ) ) {
	$phone = (string) $user->user_login;
}
$national_code = (string) get_user_meta( $user_id, '_tno_national_code', true );
if ( $national_code === '' ) {
	$national_code = (string) get_user_meta( $user_id, 'billing_national_code', true );
}

?>

<?php tno_account_page_head( 'اطلاعات حساب کاربری' ); ?>

<section class="tno-acc-card tno-edit-account-card">
	<form id="tno-edit-account-form" class="tno-edit-account-form" method="post" novalidate>
		<div class="tno-edit-account-grid">
			<!-- Row 1: Right -> First Name -->
			<div class="tno-acc-pill-field">
				<label for="tno-acc-first-name">نام</label>
				<span class="tno-acc-pill-input">
					<input
						type="text"
						id="tno-acc-first-name"
						name="first_name"
						value="<?php echo esc_attr( $first_name ); ?>"
						placeholder="مثال : احسان"
						autocomplete="given-name"
					>
					<?php echo tno_acc_icon( 'pencil', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</div>

			<!-- Row 1: Middle -> Last Name -->
			<div class="tno-acc-pill-field">
				<label for="tno-acc-last-name">نام خانوادگی</label>
				<span class="tno-acc-pill-input">
					<input
						type="text"
						id="tno-acc-last-name"
						name="last_name"
						value="<?php echo esc_attr( $last_name ); ?>"
						placeholder="مثال : فرجامی"
						autocomplete="family-name"
					>
					<?php echo tno_acc_icon( 'pencil', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</div>

			<!-- Row 1: Left -> Mobile Phone -->
			<div class="tno-acc-pill-field">
				<label for="tno-acc-phone">شماره همراه</label>
				<span class="tno-acc-pill-input">
					<input
						type="tel"
						id="tno-acc-phone"
						name="phone"
						value="<?php echo esc_attr( $phone !== '' ? tno_fa_digits( $phone ) : '' ); ?>"
						placeholder="۰۹۱۲۳۴۵۶۷۸۹"
						autocomplete="tel"
						inputmode="numeric"
					>
					<?php echo tno_acc_icon( 'pencil', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</div>

			<!-- Row 2: Right -> Email -->
			<div class="tno-acc-pill-field">
				<label for="tno-acc-email">ایمیل</label>
				<span class="tno-acc-pill-input">
					<input
						type="email"
						id="tno-acc-email"
						name="email"
						value="<?php echo esc_attr( $email ); ?>"
						placeholder="مثال : sample1236@gmail.com"
						autocomplete="email"
					>
					<?php echo tno_acc_icon( 'pencil', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</div>

			<!-- Row 2: Middle -> National Code -->
			<div class="tno-acc-pill-field">
				<label for="tno-acc-national-code">کد ملی</label>
				<span class="tno-acc-pill-input">
					<input
						type="text"
						id="tno-acc-national-code"
						name="national_code"
						value="<?php echo esc_attr( $national_code !== '' ? tno_fa_digits( $national_code ) : '' ); ?>"
						placeholder="۰۰۲۴۵۴۵۶۷۸۸۲"
						inputmode="numeric"
						maxlength="10"
					>
					<?php echo tno_acc_icon( 'pencil', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</div>
		</div>

		<div id="tno-edit-account-feedback" class="tno-edit-account-feedback" hidden role="status"></div>

		<div class="tno-edit-account-actions">
			<button type="submit" id="tno-edit-account-submit" class="tno-acc-save-pill-btn">
				<?php echo tno_acc_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span>ذخیره اطلاعات</span>
			</button>
		</div>
	</form>
</section>
