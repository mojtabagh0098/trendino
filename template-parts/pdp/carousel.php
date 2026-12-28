<?php
/**
 * A row of product cards.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

$items = array_slice( array_filter( array_map( 'wc_get_product', $args['ids'] ), 'wc_products_array_filter_visible' ), 0, 10 );
if ( ! $items ) {
	return;
}
$terms = get_the_terms( $args['product_id'], 'product_cat' );
$link  = $terms && ! is_wp_error( $terms ) ? get_term_link( $terms[0] ) : wc_get_page_permalink( 'shop' );
?>
<section class="tno-pdp-row">
	<header>
		<h2><i></i><?php echo esc_html( $args['title'] ); ?></h2><hr>
		<a href="<?php echo esc_url( $link ); ?>">مشاهده همه<?php echo tno_pdp_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
	</header>
	<div class="tno-pdp-row__wrap">
		<button type="button" class="tno-pdp-row__btn is-prev" aria-label="قبلی"><?php echo tno_pdp_icon( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		<ul class="tno-pdp-row__track">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$price = tno_pdp_price_data( $item );
				$text  = array( 'out' => 'ناموجود', 'call' => 'تماس بگیرید', 'free' => 'رایگان' )[ tno_pdp_state( $item, $price ) ] ?? '';
				?>
			<li class="tno-pdp-card">
				<a href="<?php echo esc_url( $item->get_permalink() ); ?>">
					<?php echo tno_get_product_labels_html( $item->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="tno-pdp-card__img"><?php echo $item->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '210px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h3><?php echo esc_html( tno_pdp_keep_model( $item->get_name() ) ); ?></h3>
					<div class="tno-pdp-card__foot">
						<?php if ( $text ) : ?>
						<span class="tno-pdp-card__out"><?php echo esc_html( $text ); ?></span>
						<?php else : ?>
							<?php if ( $price['off'] ) : ?><span class="tno-pdp-off"><?php echo esc_html( tno_fa_num( $price['off'] ) ); ?>٪</span><?php endif; ?>
						<div class="tno-pdp-price">
							<?php if ( $price['off'] ) : ?><del><?php echo esc_html( tno_pdp_price( $price['regular'] ) ); ?></del><?php endif; ?>
							<?php if ( null !== $price['price'] ) : ?><ins><?php if ( tno_is_free( $price['price'] ) ) : ?><b><?php echo esc_html( tno_free_label( $price['from'] ) ); ?></b><?php else : ?><b><?php echo esc_html( tno_pdp_price( $price['price'] ) ); ?></b> <small><?php echo esc_html( tno_pdp_currency() ); ?></small><?php endif; ?></ins><?php endif; ?>
						</div>
						<?php endif; ?>
					</div>
				</a>
			</li>
			<?php endforeach; ?>
		</ul>
		<button type="button" class="tno-pdp-row__btn is-next" aria-label="بعدی"><?php echo tno_pdp_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
</section>
