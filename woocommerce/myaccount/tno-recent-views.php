<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user_id       = get_current_user_id();
$product_ids   = tno_account_get_recent_view_ids( $user_id );
$products      = [];
$shop_url      = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

if ( ! empty( $product_ids ) && function_exists( 'wc_get_product' ) ) {
	foreach ( $product_ids as $pid ) {
		$prod = wc_get_product( $pid );
		if ( $prod instanceof WC_Product && $prod->get_status() === 'publish' ) {
			$products[] = $prod;
		}
	}
}
?>

<?php tno_account_page_head( 'آخرین کالاهای دیده شده' ); ?>

<?php if ( empty( $products ) ) : ?>
	<section class="tno-acc-card tno-acc-empty-card">
		<div class="tno-addr-empty-icon" aria-hidden="true">
			<?php echo tno_acc_icon( 'tno-recent-views', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<h2 class="tno-acc-empty-title">هنوز کالایی مشاهده نکرده‌اید!</h2>
		<p class="tno-acc-empty-sub">محصولاتی که بازدید می‌کنید به‌صورت خودکار در این بخش نمایش داده می‌شوند.</p>
		<a href="<?php echo esc_url( $shop_url ); ?>" class="tno-acc-dark-btn">مشاهده محصولات</a>
	</section>
<?php else : ?>
	<section class="tno-acc-card tno-acc-prod-section" id="tno-acc-prod-section">
		<div class="tno-acc-prod-grid" id="tno-acc-prod-grid" data-prod-context="recent">
			<?php foreach ( $products as $product ) : ?>
				<?php tno_account_render_product_card( $product, 'recent' ); ?>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="tno-acc-card tno-acc-empty-card" id="tno-acc-prod-empty" hidden>
		<div class="tno-addr-empty-icon" aria-hidden="true">
			<?php echo tno_acc_icon( 'tno-recent-views', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<h2 class="tno-acc-empty-title">لیست بازدیدهای اخیر خالی است!</h2>
		<p class="tno-acc-empty-sub">محصولاتی که بازدید می‌کنید به‌صورت خودکار در این بخش نمایش داده می‌شوند.</p>
		<a href="<?php echo esc_url( $shop_url ); ?>" class="tno-acc-dark-btn">مشاهده محصولات</a>
	</section>
<?php endif; ?>
