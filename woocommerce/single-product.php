<?php
/**
 * The Template for displaying all single products (Trendino Custom PDP)
 *
 * Sections live in template-parts/pdp/. Every part receives the same $args.
 *
 * @package Trendino
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
tno_pdp_icon_sprite();

while ( have_posts() ) :
    the_post();
    global $product;

    if ( ! is_a( $product, 'WC_Product' ) ) {
        $product = wc_get_product( get_the_ID() );
    }

    if ( post_password_required() ) {
        echo '<div class="tno-pdp container">' . get_the_password_form() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        continue;
    }

    $product_id = $product->get_id();
    $all_images = array_values( array_unique( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ) );
    $history    = get_post_meta( $product_id, '_tno_price_history', true );
    $history    = is_array( $history ) ? array_values( array_filter( $history, static function ( $entry ) {
        return is_array( $entry ) && ( $entry['currency'] ?? '' ) === get_woocommerce_currency() && isset( $entry['time'], $entry['regular'], $entry['price'] );
    } ) ) : array();
    $questions  = get_comments( array(
        'post_id'  => $product_id,
        'status'   => 'approve',
        'type__in' => array( 'tno_question', 'tno_qa' ),
        'parent'   => 0,
        'orderby'  => 'comment_date_gmt',
        'order'    => 'DESC',
    ) );

    $args = array(
        'product'      => $product,
        'product_id'   => $product_id,
        'price'        => tno_pdp_price_data( $product ),
        'images'       => $all_images,
        'history'      => $history,
        'video_url'    => get_post_meta( $product_id, '_tno_product_video', true ),
        'catalog_url'  => get_post_meta( $product_id, '_tno_product_catalog', true ),
        'key_features' => TNO_PDP_Manager::get_product_key_features( $product ),
        'spec_groups'  => TNO_PDP_Manager::get_product_spec_groups( $product ),
        'summary'      => tno_pdp_summary( $product_id ),
        'reviews'      => tno_pdp_get_reviews( $product_id, 'newest', 0, TNO_PDP_REVIEWS_STEP ),
        'questions'    => $questions,
    );
    $part = static function ( string $name, array $extra = array() ) use ( $args ): void {
        get_template_part( 'template-parts/pdp/' . $name, null, $extra + $args );
    };

    TNO_PDP_Manager::render_breadcrumb( $product );
    ?>
    <div class="container tno-pdp-notices"><?php wc_print_notices(); ?></div>
    <main <?php wc_product_class( 'tno-pdp container', $product ); ?> dir="rtl">

        <?php $part( 'labels' ); ?>

        <div class="tno-pdp-layout">
            <div class="tno-pdp-main">
                <div class="tno-pdp-top">
                    <?php $part( 'gallery' ); ?>
                    <?php $part( 'summary' ); ?>
                </div>
                <?php $part( 'trust' ); ?>
                <?php $part( 'tabs' ); ?>
                <?php $part( 'description' ); ?>
                <?php $part( 'specs' ); ?>
                <?php $part( 'reviews' ); ?>
                <?php $part( 'questions' ); ?>
            </div>
            <aside class="tno-pdp-aside"><?php $part( 'buybox' ); ?></aside>
        </div>

        <?php
        $related_ids = wc_get_related_products( $product_id, 10 );
        $bought_ids  = array_unique( array_merge( $product->get_cross_sell_ids(), $product->get_upsell_ids() ) );
        $part( 'carousel', array( 'title' => 'کالاهای مشابه', 'ids' => $related_ids ?: $bought_ids ) );
        $part( 'carousel', array( 'title' => 'در کنارش خریداری شده', 'ids' => $bought_ids ) );
        ?>
    </main>

    <?php
    $part( 'forms' );

    // Shared dialogs: gallery, chart, share, compare, video and cart success.
    $video_url    = $args['video_url'];
    $catalog_url  = $args['catalog_url'];
    $key_features = $args['key_features'];
    $main_img_url = $all_images ? wp_get_attachment_image_url( $all_images[0], 'woocommerce_thumbnail' ) : wc_placeholder_img_src();
    include get_template_directory() . '/template-parts/components/pdp-gallery-modals.php';

    // After the footer, so the bar ends below it on phones.
    add_action( 'wp_footer', static function () use ( $part ): void {
        $part( 'sticky-bar' );
    }, 5 );

endwhile;
get_footer();
