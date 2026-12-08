<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! get_theme_mod( 'tno_ann_enable', true ) ) {
    return;
}

$ann_text     = get_theme_mod( 'tno_ann_text', 'شروع تخفیف تابستانه <b>ترندینو</b> از 28 تیرماه' );
$ann_link     = get_theme_mod( 'tno_ann_link', '' );
$ann_closable = get_theme_mod( 'tno_ann_closable', true );
$ann_bg_shape = get_theme_mod( 'tno_ann_show_bg_shape', true );
?>
<div class="c-announcement">
    <div class="container c-announcement__container">
        
        <!-- آیکون‌های تزئینی سمت راست نوار اعلان -->
        <div class="c-announcement__side c-announcement__side--right">
            <?php if ( $ann_bg_shape ) : ?>
                <svg class="c-announcement__bags" width="66" height="42" viewBox="0 0 66 42" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="28" y="4" width="34" height="38" rx="6" fill="white" fill-opacity="0.1"/>
                    <path d="M39 14C39 17.3137 41.6863 20 45 20C48.3137 20 51 17.3137 51 14" stroke="#012561" stroke-width="2.5" stroke-linecap="round"/>
                    <rect x="4" y="18" width="22" height="24" rx="4" fill="white" fill-opacity="0.15"/>
                    <path d="M11 25C11 27.2091 12.7909 29 15 29C17.2091 29 19 27.2091 19 25" stroke="#012561" stroke-width="2" stroke-linecap="round"/>
                </svg>
            <?php endif; ?>
        </div>

        <!-- متن مرکزی نوار اعلان -->
        <div class="c-announcement__content">
            <?php if ( ! empty( $ann_link ) ) : ?>
                <a href="<?php echo esc_url( $ann_link ); ?>" class="c-announcement__link">
                    <?php echo wp_kses_post( $ann_text ); ?>
                </a>
            <?php else : ?>
                <?php echo wp_kses_post( $ann_text ); ?>
            <?php endif; ?>
        </div>

        <!-- دکمه بستن در سمت چپ -->
        <div class="c-announcement__side c-announcement__side--left">
            <?php if ( $ann_closable ) : ?>
                <button type="button" class="c-announcement__close" aria-label="بستن اعلان">
                    <svg width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M9.85403 9.14653C9.90048 9.19298 9.93733 9.24813 9.96247 9.30883C9.98762 9.36953 10.0006 9.43458 10.0006 9.50028C10.0006 9.56598 9.98762 9.63103 9.96247 9.69173C9.93733 9.75242 9.90048 9.80757 9.85403 9.85403C9.80757 9.90048 9.75242 9.93733 9.69173 9.96247C9.63103 9.98762 9.56598 10.0006 9.50028 10.0006C9.43458 10.0006 9.36953 9.98762 9.30883 9.96247C9.24813 9.93733 9.19298 9.90048 9.14653 9.85403L5.00028 5.70715L0.854028 9.85403C0.760208 9.94785 0.63296 10.0006 0.500278 10.0006C0.367596 10.0006 0.240348 9.94785 0.146528 9.85403C0.0527077 9.76021 2.61548e-09 9.63296 0 9.50028C-2.61548e-09 9.3676 0.0527077 9.24035 0.146528 9.14653L4.2934 5.00028L0.146528 0.854028C0.0527077 0.760208 0 0.63296 0 0.500278C0 0.367596 0.0527077 0.240348 0.146528 0.146528C0.240348 0.0527077 0.367596 0 0.500278 0C0.63296 0 0.760208 0.0527077 0.854028 0.146528L5.00028 4.2934L9.14653 0.146528C9.24035 0.0527077 9.3676 -2.61548e-09 9.50028 0C9.63296 2.61548e-09 9.76021 0.0527077 9.85403 0.146528C9.94785 0.240348 10.0006 0.367596 10.0006 0.500278C10.0006 0.63296 9.94785 0.760208 9.85403 0.854028L5.70715 5.00028L9.85403 9.14653Z" fill="white"/>
                    </svg>
                </button>
            <?php endif; ?>
        </div>

    </div>
</div>