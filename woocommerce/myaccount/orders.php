<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$bundle        = tno_account_get_customer_orders_bundle( get_current_user_id() );
$orders        = $bundle['orders'];
$counts        = $bundle['counts'];
$active_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';

if ( ! in_array( $active_filter, [ 'all', 'processing', 'shipped', 'completed' ], true ) ) {
	$active_filter = 'all';
}

?>

<?php
tno_account_page_head(
	'سفارش های من',
	'<span class="tno-acc-mobile-total">' . esc_html( tno_fa_digits( (string) $counts['all'] ) ) . ' سفارش</span>'
);
?>

<div id="tno-orders-app" data-active-filter="<?php echo esc_attr( $active_filter ); ?>">
	<!-- Filter Pills Box -->
	<section class="tno-acc-card tno-orders-filter-card">
		<h2 class="tno-acc-card-title">سفارش های من</h2>

		<div class="tno-stat-grid tno-stat-grid--filter" role="tablist" aria-label="وضعیت سفارش">
			<?php foreach ( tno_account_order_filters() as $key => $label ) : ?>
				<button type="button" class="tno-stat-pill<?php echo $active_filter === $key ? ' is-active' : ''; ?>" data-order-filter="<?php echo esc_attr( $key ); ?>" role="tab" aria-selected="<?php echo $active_filter === $key ? 'true' : 'false'; ?>">
					<span class="tno-stat-right">
						<?php echo tno_acc_icon( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="tno-stat-label"><?php echo esc_html( $label ); ?></span>
					</span>
					<span class="tno-stat-count"><?php echo esc_html( tno_fa_digits( (string) $counts[ $key ] ) ); ?> سفارش</span>
				</button>
			<?php endforeach; ?>
		</div>
	</section>

	<div class="tno-acc-divider"></div>

	<!-- Orders Accordion Stack -->
	<div class="tno-orders-list" id="tno-orders-list">
		<?php if ( ! empty( $orders ) ) : ?>
			<?php foreach ( $orders as $idx => $order ) :
				$status_meta = tno_account_get_status_meta( $order->get_status() );
				$is_visible  = ( $active_filter === 'all' || $status_meta['bucket'] === $active_filter );
				$is_open     = ( $idx < 2 );
				$order_num   = tno_fa_digits( (string) $order->get_order_number() );
				$date_label  = tno_account_get_order_date_label( $order );
				$view_url    = $order->get_view_order_url();
				?>
				<article
					class="tno-ord-card <?php echo $is_open ? 'is-open' : ''; ?>"
					data-order-bucket="<?php echo esc_attr( $status_meta['bucket'] ); ?>"
					<?php echo $is_visible ? '' : 'hidden'; ?>
				>
					<div class="tno-ord-card-head">
						<div class="tno-ord-head-right">
							<span class="tno-status-badge tno-status-badge--<?php echo esc_attr( $status_meta['tone'] ); ?>">
								<?php echo esc_html( $status_meta['label'] ); ?>
							</span>

							<div class="tno-ord-head-metas">
								<span class="tno-ord-head-meta">
									<span class="tno-muted-lbl">کد سفارش :</span>
									<span><?php echo esc_html( $order_num ); ?></span>
								</span>
								<span class="tno-ord-head-meta">
									<span class="tno-muted-lbl">تاریخ تحویل :</span>
									<span><?php echo esc_html( $date_label ); ?></span>
								</span>
							</div>
						</div>

						<div class="tno-ord-head-left">
							<a href="<?php echo esc_url( $view_url ); ?>" class="tno-ord-detail-btn tno-desktop-only">جزئیات سفارش</a>
							<button type="button" class="tno-ord-toggle-btn" data-toggle-order="1" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-label="باز و بسته کردن اقلام سفارش">
								<?php echo tno_acc_icon( 'caret', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>
					</div>

					<div class="tno-ord-card-body" <?php echo $is_open ? '' : 'hidden'; ?>>
						<?php
						foreach ( $order->get_items() as $item ) {
							if ( $item instanceof WC_Order_Item_Product ) {
								tno_account_render_order_item_row( $item, $order, false );
							}
						}
						?>
					</div>

					<!-- Mobile Meta & Full-Width Detail Button -->
					<div class="tno-ord-mobile-foot">
						<div class="tno-ord-mobile-metas">
							<span><span class="tno-muted-lbl">کد سفارش :</span> <?php echo esc_html( $order_num ); ?></span>
							<span><span class="tno-muted-lbl">تاریخ تحویل :</span> <?php echo esc_html( $date_label ); ?></span>
						</div>
						<a href="<?php echo esc_url( $view_url ); ?>" class="tno-ord-detail-btn tno-ord-detail-btn--full">جزئیات سفارش</a>
					</div>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>

		<div class="tno-acc-empty-card" id="tno-orders-empty" <?php echo ! empty( $orders ) ? 'hidden' : ''; ?>>
			<span class="tno-addr-empty-icon"><?php echo tno_acc_icon( 'orders', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<p class="tno-acc-empty-title">سفارشی در این بخش یافت نشد</p>
			<p class="tno-acc-empty-sub">هنوز سفارشی با این وضعیت برای حساب کاربری شما ثبت نشده است.</p>
		</div>
	</div>
</div>