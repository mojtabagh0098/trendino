<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id     = get_current_user_id();
$addresses   = tno_account_get_addresses( $user_id );
$iran_states = WC()->countries->get_states( 'IR' ) ?: [];
?>

<?php if ( empty( $addresses ) ) : ?>
	<?php tno_account_page_head( 'آدرس ها' ); ?>

	<!-- Empty State -->
	<section class="tno-acc-card tno-acc-empty-card tno-addr-empty-card">
		<div class="tno-addr-empty-icon" aria-hidden="true">
			<?php echo tno_acc_icon( 'pin', 37 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<h2 class="tno-acc-empty-title">تا به حال آدرسی ثبت نشده است !</h2>
		<p class="tno-acc-empty-sub">نخستین گام برای ثبت سفارش، وارد کردن آدرس تحویل مورد نظر شماست</p>
		<button type="button" class="tno-acc-dark-btn" data-open-address-modal="1">ثبت آدرس</button>
	</section>
<?php else : ?>
	<!-- Populated Addresses Header -->
	<?php
	tno_account_page_head(
		'لیست آدرس ها',
		'<button type="button" class="tno-addr-add-btn" data-open-address-modal="1">' . tno_acc_icon( 'plus' ) . '<span>افزودن آدرس جدید</span></button>'
	);
	?>

	<!-- Populated Addresses Single Card List -->
	<section class="tno-acc-card tno-addr-list-card">
		<?php foreach ( $addresses as $addr ) : ?>
			<?php
			$is_default   = ! empty( $addr['is_default'] );
			$state_name   = (string) ( $addr['state_name'] ?? ( $iran_states[ $addr['state'] ?? '' ] ?? ( $addr['state'] ?? '' ) ) );
			$addr_display = (string) ( $addr['display'] ?? '' );
			?>
			<article class="tno-addr-item<?php echo $is_default ? ' is-default' : ''; ?>">
				<!-- Row 1: Pin + Address Text | Default Toggle Pill -->
				<div class="tno-addr-item-top">
					<div class="tno-addr-item-location">
						<span class="tno-addr-pin-icon<?php echo $is_default ? ' is-default' : ''; ?>" aria-hidden="true">
							<?php echo tno_acc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<p class="tno-addr-text"><?php echo esc_html( tno_fa_digits( $addr_display ) ); ?></p>
					</div>

					<button
						type="button"
						class="tno-addr-default-btn<?php echo $is_default ? ' is-active' : ''; ?>"
						data-set-default-address="<?php echo esc_attr( (string) ( $addr['id'] ?? '' ) ); ?>"
						<?php echo $is_default ? 'aria-pressed="true"' : 'aria-pressed="false"'; ?>
					>
						<span class="tno-addr-default-circle" aria-hidden="true">
							<?php echo $is_default ? tno_acc_icon( 'done', 24 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<span>آدرس پیش فرض</span>
					</button>
				</div>

				<!-- Row 2: Metadata Chips | Edit Button -->
				<div class="tno-addr-item-bottom">
					<div class="tno-addr-meta-chips">
						<?php if ( ! empty( $addr['receiver'] ) ) : ?>
							<span class="tno-addr-chip">
								<span class="tno-addr-chip-lbl">گیرنده :</span>
								<span><?php echo esc_html( (string) $addr['receiver'] ); ?></span>
							</span>
						<?php endif; ?>
						<?php if ( $state_name !== '' ) : ?>
							<span class="tno-addr-chip">
								<span class="tno-addr-chip-lbl">استان :</span>
								<span><?php echo esc_html( $state_name ); ?></span>
							</span>
						<?php endif; ?>
						<?php if ( ! empty( $addr['city'] ) ) : ?>
							<span class="tno-addr-chip">
								<span class="tno-addr-chip-lbl">شهر :</span>
								<span><?php echo esc_html( (string) $addr['city'] ); ?></span>
							</span>
						<?php endif; ?>
						<?php if ( ! empty( $addr['phone'] ) ) : ?>
							<span class="tno-addr-chip">
								<span class="tno-addr-chip-lbl">شماره تماس :</span>
								<span><?php echo esc_html( tno_fa_digits( (string) $addr['phone'] ) ); ?></span>
							</span>
						<?php endif; ?>
						<?php if ( ! empty( $addr['postcode'] ) ) : ?>
							<span class="tno-addr-chip">
								<span class="tno-addr-chip-lbl">کد پستی :</span>
								<span><?php echo esc_html( tno_fa_digits( (string) $addr['postcode'] ) ); ?></span>
							</span>
						<?php endif; ?>
					</div>

					<button
						type="button"
						class="tno-addr-edit-btn"
						data-edit-address="<?php echo esc_attr( wp_json_encode( $addr ) ); ?>"
					>
						<?php echo tno_acc_icon( 'pencil', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>ویرایش</span>
					</button>
				</div>
			</article>
		<?php endforeach; ?>
	</section>
<?php endif; ?>

<!-- Add / Edit Address Modal -->
<div class="tno-acc-modal-backdrop" id="tno-address-modal" hidden role="dialog" aria-modal="true" aria-labelledby="tno-addr-modal-title">
	<div class="tno-acc-modal tno-acc-modal--wide tno-acc-sheet--tall">
		<div class="tno-acc-modal-head">
			<h2 id="tno-addr-modal-title">افزودن آدرس جدید</h2>
			<button type="button" class="tno-acc-modal-close" data-close-modal="tno-address-modal" aria-label="بستن">
				<?php echo tno_acc_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span>بستن</span>
			</button>
		</div>

		<form id="tno-address-form" class="tno-addr-form" novalidate>
			<input type="hidden" name="address_id" id="tno-addr-id" value="">

			<!-- Row 1: Province & Cascading City -->
			<div class="tno-addr-form-grid">
				<div class="tno-acc-field tno-addr-field">
					<div class="tno-addr-label-row">
						<label for="tno-addr-state">استان</label>
						<span class="tno-req-tag">* الزامی</span>
					</div>
					<select id="tno-addr-state" name="state" required>
						<option value="">انتخاب کنید</option>
						<?php foreach ( $iran_states as $code => $name ) : ?>
							<option value="<?php echo esc_attr( (string) $code ); ?>"><?php echo esc_html( (string) $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="tno-acc-field tno-addr-field">
					<div class="tno-addr-label-row">
						<label for="tno-addr-city">شهر</label>
						<span class="tno-req-tag">* الزامی</span>
					</div>
					<select id="tno-addr-city" name="city" required disabled>
						<option value="">انتخاب کنید</option>
					</select>
				</div>
			</div>

			<!-- Row 2: Full Postal Address -->
			<div class="tno-acc-field tno-addr-field">
				<div class="tno-addr-label-row">
					<label for="tno-addr-line">نشانی پستی</label>
					<span class="tno-req-tag">* الزامی</span>
				</div>
				<textarea id="tno-addr-line" name="address_1" rows="4" placeholder="خیابان ، کوچه ، جزئیات آدرس" required></textarea>
			</div>

			<!-- Row 3: Plaque & Unit -->
			<div class="tno-addr-form-grid">
				<div class="tno-acc-field tno-addr-field">
					<div class="tno-addr-label-row">
						<label for="tno-addr-plaque">پلاک</label>
					</div>
					<input type="text" id="tno-addr-plaque" name="plaque" placeholder="وارد نمایید...">
				</div>

				<div class="tno-acc-field tno-addr-field">
					<div class="tno-addr-label-row">
						<label for="tno-addr-unit">واحد</label>
					</div>
					<input type="text" id="tno-addr-unit" name="unit" placeholder="وارد نمایید...">
				</div>
			</div>

			<!-- Row 4: Postal Code -->
			<div class="tno-acc-field tno-addr-field">
				<div class="tno-addr-label-row">
					<label for="tno-addr-postcode">کدپستی</label>
					<span class="tno-req-tag">* الزامی</span>
				</div>
				<input type="text" id="tno-addr-postcode" name="postcode" inputmode="numeric" maxlength="10" placeholder="۱۰ رقمی باشد..." required>
				<span class="tno-addr-postcode-error" id="tno-addr-postcode-error" hidden>کدپستی وارد شده صحیح نمی باشد .</span>
			</div>

			<div class="tno-modal-feedback" id="tno-addr-feedback" aria-live="polite"></div>

			<div class="tno-addr-modal-foot">
				<button type="submit" class="tno-addr-submit-btn" id="tno-addr-submit" disabled>
					<span>تایید و ادامه</span>
					<?php echo tno_acc_icon( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>

				<button type="button" class="tno-addr-modal-delete" id="tno-addr-modal-delete" hidden>حذف آدرس</button>
			</div>
		</form>
	</div>
</div>
