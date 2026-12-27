<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user         = wp_get_current_user();
$full_name    = trim( $user->first_name . ' ' . $user->last_name );
$display_name = $full_name !== '' ? $full_name : $user->display_name;
$phone        = (string) get_user_meta( $user->ID, 'billing_phone', true );
if ( $phone === '' ) {
	$phone = (string) get_user_meta( $user->ID, 'digits_phone_no', true );
}
if ( $phone === '' && preg_match( '/^09\d{9}$/', $user->user_login ) ) {
	$phone = $user->user_login;
}

$is_view_order = is_wc_endpoint_url( 'view-order' );
$menu_items    = wc_get_account_menu_items();
?>

<nav class="tno-acc-nav-card" aria-label="منوی حساب کاربری">
	<div class="tno-acc-nav-title">پروفایل</div>

	<div class="tno-acc-profile">
		<div class="tno-acc-avatar">
			<?php echo tno_acc_icon( 'edit-account', 28 ) . get_avatar( $user->ID, 128, '', '', [ 'width' => 54, 'height' => 54, 'extra_attr' => 'onerror="this.remove()"' ] ); ?>
		</div>
		<div class="tno-acc-profile-info">
			<strong class="tno-acc-profile-name"><?php echo esc_html( $display_name ); ?></strong>
			<?php if ( $phone !== '' ) : ?>
				<span class="tno-acc-profile-phone" dir="ltr"><?php echo esc_html( tno_fa_digits( $phone ) ); ?></span>
			<?php endif; ?>
		</div>
	</div>

	<ul class="tno-acc-menu">
		<?php foreach ( $menu_items as $endpoint => $label ) :
			$classes = wc_get_account_menu_item_classes( $endpoint );
			if ( $endpoint === 'orders' && $is_view_order ) {
				$classes .= ' is-active';
			}
			$is_logout = ( $endpoint === 'customer-logout' );
			?>
			<li class="tno-acc-menu-item <?php echo esc_attr( $classes ); ?> <?php echo $is_logout ? 'tno-acc-menu-item--logout' : ''; ?>">
				<a
					href="<?php echo esc_url( $is_logout ? wc_logout_url() : ( $endpoint === 'dashboard' ? tno_account_dashboard_url() : wc_get_account_endpoint_url( $endpoint ) ) ); ?>"
					class="tno-acc-menu-link"
					<?php echo $is_logout ? 'data-open-logout-modal="1"' : ''; ?>
				>
					<span class="tno-acc-menu-icon" aria-hidden="true">
						<?php echo tno_acc_icon( (string) $endpoint ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<span class="tno-acc-menu-label"><?php echo esc_html( $label ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>