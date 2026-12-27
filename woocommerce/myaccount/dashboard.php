<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user         = wp_get_current_user();
$full_name    = trim( $user->first_name . ' ' . $user->last_name );
$display_name = $full_name !== '' ? $full_name : $user->display_name;
$brand_name   = get_bloginfo( 'name' ) ?: 'ترندینو';

$bundle       = tno_account_get_customer_orders_bundle( $user->ID );
$counts       = $bundle['counts'];
$orders_url   = wc_get_account_endpoint_url( 'orders' );

$logo_url     = get_template_directory_uri() . '/assets/img/logo-header.png';
$custom_logo  = get_theme_mod( 'custom_logo' );
if ( $custom_logo ) {
	$custom_src = wp_get_attachment_image_url( (int) $custom_logo, 'full' );
	if ( $custom_src ) {
		$logo_url = $custom_src;
	}
}
?>

<!-- Welcome Banner -->
<section class="tno-dash-banner">
	<div class="tno-dash-banner-text">
		<h2 class="tno-dash-banner-title">
			سلام <?php if ( $user->first_name !== '' && $user->last_name !== '' ) : ?><?php echo esc_html( $user->first_name ); ?><span class="tno-desktop-only"> <?php echo esc_html( $user->last_name ); ?></span><?php else : ?><?php echo esc_html( $display_name ); ?><?php endif; ?> عزیز خوش آمدی به داشبورد حساب کاربری <?php echo esc_html( $brand_name ); ?>
		</h2>
		<p class="tno-dash-banner-sub">خریدها، امتیازها و تجربه‌هایت؛ همه در یک جا.</p>
	</div>
	<span class="tno-acc-rings" aria-hidden="true">
		<span class="tno-acc-rings-core"><img src="<?php echo esc_url( $logo_url ); ?>" alt="" width="31" height="29"></span>
	</span>
</section>

<?php tno_account_page_head( 'داشبورد' ); ?>

<!-- My Orders Summary Card -->
<section class="tno-acc-card tno-dash-orders">
	<h2 class="tno-acc-card-title">سفارش های من</h2>

	<div class="tno-stat-grid">
		<?php foreach ( tno_account_order_filters() as $key => $label ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'status', $key, $orders_url ) ); ?>" class="tno-stat-pill">
				<span class="tno-stat-right">
					<?php echo tno_acc_icon( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="tno-stat-label"><?php echo esc_html( $label ); ?></span>
				</span>
				<span class="tno-stat-count"><?php echo esc_html( tno_fa_digits( (string) $counts[ $key ] ) ); ?> سفارش</span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
