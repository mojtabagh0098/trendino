<?php
/**
 * Printable invoice (design frame "A4 - 3"). Loaded by inc/invoice.php without the header and footer of the site.
 *
 * @var array{order: WC_Order} $args
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) || ! ( $args['order'] ?? null ) instanceof WC_Order ) {
	exit;
}

$order    = $args['order'];
$uri      = get_template_directory_uri();
$ver      = static fn( string $file ): string => $uri . $file . '?ver=' . filemtime( get_template_directory() . $file );
$title    = tno_invoice_title();
$number   = (string) $order->get_order_number();
$currency = html_entity_decode( get_woocommerce_currency_symbol( $order->get_currency() ), ENT_QUOTES, 'UTF-8' );
$logo     = (string) get_theme_mod( 'tno_invoice_logo', '' ) ?: tno_site_logo_url( $uri . '/assets/img/logo-auth.png' );
$thanks   = trim( (string) get_theme_mod( 'tno_invoice_thanks', 'از خرید شما سپاسگزاریم' ) );
$created  = $order->get_date_created();
$stamp    = $created ? $created->getTimestamp() : time();
$date     = tno_gregorian_to_jalali( $stamp );
$date     = tno_fa_digits( sprintf( '%02d %s %d %s', $date['day'], $date['month_name'], $date['year'], tno_local_date( 'H:i', $stamp ) ) );
$seller   = tno_invoice_seller();
$parties  = [
	[ 'مشخصات فروشنده', $seller, 'نشانی شرکت' ],
	[ 'مشخصات خریدار', tno_invoice_buyer( $order ), 'نشانی' ],
];
$totals   = tno_invoice_totals( $order );
$last     = count( $totals ) - 1;
$back     = $order->get_user_id() === get_current_user_id() && is_user_logged_in() ? $order->get_view_order_url() : '';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=840">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( 'فاکتور سفارش ' . $number ); ?></title>
	<?php foreach ( [ '400', '500', '700', '800' ] as $weight ) : ?>
		<link rel="preload" href="<?php echo esc_url( "{$uri}/assets/fonts/yekanbakh/webfonts/YekanBakhFa-{$weight}.woff2" ); ?>" as="font" type="font/woff2" crossorigin>
	<?php endforeach; ?>
	<link rel="stylesheet" href="<?php echo esc_url( $ver( '/assets/css/invoice.css' ) ); ?>">
	<?php tno_print_brand_css(); ?>
	<script src="<?php echo esc_url( $ver( '/assets/js/invoice.js' ) ); ?>" defer></script>
</head>
<body>
	<div class="bar">
		<button type="button" data-print>چاپ یا ذخیره PDF</button>
		<?php if ( $back !== '' ) : ?>
			<a href="<?php echo esc_url( $back ); ?>">بازگشت به سفارش</a>
		<?php endif; ?>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=tno-settings&tab=invoice' ) ); ?>">تنظیمات فاکتور</a>
		<?php endif; ?>
	</div>

	<main class="sheet">
		<header class="top">
			<img class="logo" src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<h1><?php echo esc_html( $title ); ?></h1>
			<div class="meta">
				<p>شماره سفارش: <bdi><?php echo esc_html( $number ); ?></bdi></p>
				<p>تاریخ ثبت سفارش: <?php echo esc_html( $date ); ?></p>
			</div>
		</header>

		<?php foreach ( $parties as [ $heading, $party, $address_label ] ) : ?>
			<section class="party">
				<h2><?php echo esc_html( $heading ); ?></h2>
				<div class="party__body">
					<?php foreach ( array_filter( $party['fields'], 'strlen' ) as $label => $value ) : ?>
						<p><?php echo esc_html( $label ); ?>: <?php echo esc_html( $value ); ?></p>
					<?php endforeach; ?>
					<?php if ( $party['address'] !== '' ) : ?>
						<p class="address"><?php echo esc_html( $address_label ); ?>: <?php echo esc_html( $party['address'] ); ?></p>
					<?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>

		<table>
			<colgroup><col class="col-no"><col><col class="col-qty"><col class="col-price"><col class="col-sum"></colgroup>
			<thead>
				<tr class="gap" aria-hidden="true"><td colspan="5"></td></tr>
				<tr>
					<th class="no" scope="col">ردیف</th>
					<th class="item" scope="col">کالا</th>
					<th class="qty" scope="col">تعداد</th>
					<th class="price" scope="col">قیمت ( <?php echo esc_html( $currency ); ?>)</th>
					<th class="sum" scope="col">جمع کل ( <?php echo esc_html( $currency ); ?> )</th>
				</tr>
			</thead>
			<tfoot>
				<tr class="gap" aria-hidden="true"><td colspan="5"></td></tr>
			</tfoot>
			<tbody>
				<?php foreach ( tno_invoice_items( $order ) as $i => $row ) : ?>
					<tr>
						<td class="no"><?php echo esc_html( tno_fa_digits( (string) ( $i + 1 ) ) ); ?></td>
						<td class="item"><div><img src="<?php echo esc_url( $row['image'] ); ?>" alt=""><span><?php echo esc_html( $row['name'] ); ?></span></div></td>
						<td class="qty"><?php echo esc_html( $row['qty'] ); ?></td>
						<td class="price"><div class="num"><b><?php echo esc_html( $row['price'] ); ?></b></div></td>
						<td class="sum"><div class="num"><b><?php echo esc_html( $row['total'] ); ?></b></div></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tbody class="totals">
				<?php foreach ( $totals as $i => $row ) : ?>
					<tr<?php echo $i === $last ? ' class="final"' : ''; ?>>
						<th colspan="4" scope="row"><?php echo esc_html( $row['label'] ); ?></th>
						<td class="sum"><div class="num"><b><?php echo esc_html( $row['value'] ); ?></b></div></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( $thanks !== '' ) : ?>
			<p class="thanks">
				<?php echo esc_html( $thanks ); ?>
				<svg viewBox="222.938 656.188 18.124 15.625" aria-hidden="true"><path fill="#E91E31" d="M235.906 656.188C234.337 656.188 232.944 656.807 232 657.872C231.056 656.807 229.663 656.188 228.094 656.188C226.727 656.189 225.416 656.733 224.45 657.7C223.483 658.666 222.939 659.977 222.938 661.344C222.938 666.995 231.204 671.511 231.555 671.701C231.692 671.774 231.845 671.813 232 671.813C232.155 671.813 232.308 671.774 232.445 671.701C232.796 671.511 241.062 666.995 241.062 661.344C241.061 659.977 240.517 658.666 239.55 657.7C238.584 656.733 237.273 656.189 235.906 656.188ZM235.477 667.309C234.389 668.233 233.226 669.064 232 669.794C230.774 669.064 229.611 668.233 228.523 667.309C226.83 665.857 224.812 663.642 224.812 661.344C224.812 660.474 225.158 659.639 225.774 659.024C226.389 658.408 227.224 658.062 228.094 658.062C229.484 658.062 230.648 658.797 231.132 659.98C231.202 660.152 231.323 660.3 231.477 660.404C231.632 660.507 231.814 660.563 232 660.563C232.186 660.563 232.368 660.507 232.523 660.404C232.677 660.3 232.798 660.152 232.868 659.98C233.352 658.797 234.516 658.062 235.906 658.062C236.776 658.062 237.611 658.408 238.226 659.024C238.842 659.639 239.188 660.474 239.188 661.344C239.188 663.642 237.17 665.857 235.477 667.309Z"/></svg>
			</p>
		<?php endif; ?>
	</main>
</body>
</html>
