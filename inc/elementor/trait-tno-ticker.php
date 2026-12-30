<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * انیمیشن‌های مشترک اسلایدر محصولات: تنظیمات المنتور، بارگذاری فایل‌ها و چاپ کارت‌ها.
 * ویجت باید کنترل «enable_carousel» داشته باشد. حرکت: assets/js/ticker.js | ظاهر: assets/css/ticker.css
 */
trait TNO_Ticker_Trait {

    use TNO_Slider_Rows_Trait;

    /**
     * انیمیشن‌ها و مقدار پیش‌فرض هر کدام
     * slides: تعداد کارت در دسکتاپ، تبلت و موبایل | gap: فاصله کارت‌ها | speed: پیکسل در ثانیه
     */
    private static function ticker_animations(): array {
        return [
            'reel'  => [ 'label' => 'ویترین عمودی (حرکت پیوسته)', 'slides' => [ 3.2, 2.4, 1.4 ], 'gap' => 15, 'speed' => 60 ],
            'flip'  => [ 'label' => 'کارت‌های یک‌درمیان (حرکت پیوسته)', 'slides' => [ 3.4, 2.3, 1.25 ], 'gap' => 20, 'speed' => 70 ],
            'focus' => [ 'label' => 'تمرکز روی کارت وسط (قدم‌به‌قدم)', 'slides' => [ 5, 3, 1.7 ], 'gap' => 24, 'speed' => 0 ],
            'strip' => [ 'label' => 'نوار باریک (حرکت پیوسته)', 'slides' => [ 0, 0, 0 ], 'gap' => 60, 'speed' => 50 ],
        ];
    }

    public function get_style_depends() {
        return $this->is_editing() ? [ 'swiper', 'tno-ticker' ] : ( $this->uses_ticker() ? [ 'tno-ticker' ] : [ 'swiper' ] );
    }

    private function is_editing(): bool {
        $elementor = \Elementor\Plugin::$instance;
        return $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();
    }

    private function uses_ticker(): bool {
        $settings = (array) $this->get_data( 'settings' );
        return isset( self::ticker_animations()[ $settings['slider_animation'] ?? '' ] ) && 'yes' === ( $settings['enable_carousel'] ?? 'yes' );
    }

    /** @param bool $own_card آیا ویجت کارت اختصاصی خودش را هم به render_ticker می‌دهد؟ */
    private function register_ticker_controls( bool $own_card = false ) {
        $this->add_control(
            'slider_animation',
            [
                'label' => 'انیمیشن اسلایدر',
                'type' => \Elementor\Controls_Manager::SELECT,
                'label_block' => true,
                'default' => 'classic',
                'options' => [ 'classic' => 'اسلایدر ساده' ] + array_map( static fn( $item ) => $item['label'], self::ticker_animations() ),
                'condition' => [ 'enable_carousel' => 'yes' ],
            ]
        );

        $this->register_rows_control( [ 'enable_carousel' => 'yes' ] );

        $animated = [ 'enable_carousel' => 'yes', 'slider_animation!' => 'classic' ];
        $moving   = [ 'enable_carousel' => 'yes', 'slider_animation' => [ 'reel', 'flip', 'strip' ] ];

        $this->add_control(
            'ticker_layout',
            [
                'label' => 'چیدمان مخصوص انیمیشن',
                'description' => 'اگر خاموش باشد، همان کارت معمولی محصول با این حرکت نمایش داده می‌شود.',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'condition' => $own_card ? $animated : $moving,
            ]
        );

        $this->add_responsive_control(
            'ticker_slides',
            [
                'label' => 'تعداد کارت در عرض',
                'description' => 'خالی = مقدار پیشنهادی همان انیمیشن. عدد اعشاری هم قبول می‌شود (مثلاً 3.5).',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 10,
                'step' => 0.1,
                'condition' => $animated,
            ]
        );

        $this->add_control(
            'ticker_speed',
            [
                'label' => 'سرعت حرکت (پیکسل در ثانیه)',
                'description' => 'خالی = مقدار پیشنهادی همان انیمیشن.',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 10,
                'max' => 400,
                'condition' => $moving,
            ]
        );

        $this->add_control(
            'ticker_delay',
            [
                'label' => 'مکث روی هر کارت (ثانیه)',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0.5,
                'max' => 15,
                'step' => 0.1,
                'default' => 1.5,
                'condition' => [ 'enable_carousel' => 'yes', 'slider_animation' => 'focus' ],
            ]
        );

        $this->add_control(
            'ticker_direction',
            [
                'label' => 'جهت حرکت',
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'left',
                'options' => [ 'left' => 'به سمت چپ', 'right' => 'به سمت راست' ],
                'condition' => $animated,
            ]
        );

        $this->add_control(
            'ticker_pause',
            [
                'label' => 'توقف با رفتن ماوس روی کارت‌ها',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'condition' => $animated,
            ]
        );

        $this->add_control(
            'ticker_bleed',
            [
                'label' => 'نمایش از لبه تا لبه صفحه',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'condition' => [ 'enable_carousel' => 'yes', 'slider_animation' => 'flip' ],
            ]
        );

        $this->add_control(
            'ticker_arrows',
            [
                'label' => 'نمایش فلش‌ها',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => '',
                'condition' => $animated,
            ]
        );
    }

    /**
     * اسلایدرهای متحرک: حرکت را assets/js/ticker.js انجام می‌دهد و کارت‌ها یک بار در صفحه چاپ می‌شوند.
     *
     * @param callable|null $own_card کارت اختصاصی ویجت؛ وقتی «چیدمان مخصوص انیمیشن» خاموش باشد به جای کارت عمودی چاپ می‌شود.
     */
    private function render_ticker( \WP_Query $query, array $settings, ?callable $own_card = null ) {
        $type   = $settings['slider_animation'];
        $preset = self::ticker_animations()[ $type ];
        $layout = 'focus' === $type || 'yes' !== $settings['ticker_layout'] ? 'card' : $type;
        $slides = $preset['slides'];

        $gap    = $preset['gap'];

        if ( 'yes' === $settings['ticker_layout'] ) {
            $own_card = null;
        }
        if ( $own_card ) {
            $slides = 'focus' === $type ? [ 3, 2, 1.25 ] : [ 3.2, 2.2, 1.25 ];
            $gap    = 20;
        } elseif ( 'strip' === $type && 'card' === $layout ) {
            $slides = [ 5, 3, 2 ];
            $gap    = 24;
        }
        foreach ( [ 'ticker_slides', 'ticker_slides_tablet', 'ticker_slides_mobile' ] as $i => $key ) {
            if ( ! empty( $settings[ $key ] ) ) {
                $slides[ $i ] = min( 10, max( 1, (float) $settings[ $key ] ) );
            }
        }

        $style = sprintf( '--gap:%dpx;--n:%s;--n-tablet:%s;--n-mobile:%s', $gap, ...array_map( static fn( $n ) => rtrim( rtrim( number_format( $n, 2, '.', '' ), '0' ), '.' ), $slides ) );
        $rows  = $this->slider_rows( $settings, $query->post_count );
        $look  = $this->rows_look( $rows );
        $has_n = $slides[0] > 0 || $slides[1] > 0 || $slides[2] > 0;
        $card  = 0;
        ?>
        <div class="tno-flash-deal-wrapper tno-ticker is-<?php echo esc_attr( $type ); ?><?php echo 'card' === $layout ? '' : ' has-layout'; ?><?php echo $has_n ? '' : ' is-natural'; ?><?php echo 'flip' === $type && 'yes' === $settings['ticker_bleed'] ? ' is-bleed' : ''; ?><?php echo esc_attr( $look['class'] ); ?>"
            style="<?php echo esc_attr( rtrim( $style . ';' . $look['style'], ';' ) ); ?>"
            data-mode="<?php echo 'focus' === $type ? 'step' : 'flow'; ?>"
            data-direction="<?php echo 'right' === $settings['ticker_direction'] ? 'right' : 'left'; ?>"
            data-speed="<?php echo esc_attr( (string) ( (float) $settings['ticker_speed'] ?: $preset['speed'] ) ); ?>"
            data-delay="<?php echo esc_attr( (string) ( (float) $settings['ticker_delay'] ?: 1.5 ) ); ?>"
            data-pause="<?php echo 'yes' === $settings['ticker_pause'] ? '1' : '0'; ?>">
            <div class="tno-ticker__view">
                <ul class="tno-ticker__track">
                    <?php
                    while ( $query->have_posts() ) :
                        $query->the_post();
                        $product = wc_get_product( get_the_ID() );
                        if ( ! $product ) {
                            continue;
                        }
                        // کارت‌های یک‌درمیان، در عرض و در ارتفاع. برای تبلت و موبایل ticker.js آن را به‌روز می‌کند.
                        $is_reversed = 1 === ( intdiv( $card, $rows[0] ) + $card % $rows[0] ) % 2;
                        $card++;
                        if ( $own_card ) {
                            echo '<li class="tno-ticker__item">';
                            $own_card( $product );
                            echo '</li>';
                            continue;
                        }
                        $label = 'yes' === ( $settings['show_label'] ?? 'yes' ) && 'strip' !== $layout ? tno_get_product_labels_html( $product->get_id() ) : '';
                        $image = '<a href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . $product->get_image( 'woocommerce_thumbnail', [ 'draggable' => 'false' ] ) . '</a>';
                        ?>
                        <li class="tno-ticker__item">
                            <div class="prod-card<?php echo 'flip' === $layout && $is_reversed ? ' is-reversed' : ''; ?>">
                                <?php if ( 'flip' === $layout ) : ?>
                                    <div class="prod-panel prod-panel--info"><?php $this->render_ticker_info( $product, $settings ); ?></div>
                                    <div class="prod-panel prod-panel--media"><?php echo $label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><div class="prod-thumb"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></div>
                                <?php else : ?>
                                    <?php echo $label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <div class="prod-thumb"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                                    <div class="prod-panel prod-panel--info"><?php $this->render_ticker_info( $product, $settings ); ?></div>
                                <?php endif; ?>
                            </div>
                        </li>
                        <?php
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </ul>
            </div>
            <?php if ( 'yes' === $settings['ticker_arrows'] ) : ?>
                <button type="button" class="tno-swiper-btn tno-swiper-prev" data-ticker-step="right" aria-label="کارت‌های سمت راست"><svg width="9" height="17" viewBox="0 0 9 17" aria-hidden="true"><path d="M0.218784 15.2198C0.149102 15.2895 0.0938272 15.3722 0.0561152 15.4632C0.0184031 15.5543 -0.00100803 15.6519 -0.00100803 15.7504C-0.00100803 15.849 0.0184031 15.9465 0.0561152 16.0376C0.0938272 16.1286 0.149102 16.2114 0.218784 16.281C0.288467 16.3507 0.371193 16.406 0.462237 16.4437C0.553283 16.4814 0.650864 16.5008 0.74941 16.5008C0.847956 16.5008 0.945538 16.4814 1.03658 16.4437C1.12763 16.406 1.21035 16.3507 1.28004 16.281L8.78004 8.78104C8.84977 8.71139 8.90509 8.62867 8.94283 8.53762C8.98057 8.44657 9 8.34898 9 8.25042C9 8.15186 8.98057 8.05426 8.94283 7.96321C8.90509 7.87216 8.84977 7.78945 8.78004 7.71979L1.28004 0.219792C1.1393 0.0790615 0.948433 -3.92322e-09 0.74941 0C0.550387 3.92322e-09 0.359515 0.0790615 0.218784 0.219792C0.0780544 0.360523 -0.00100803 0.551394 -0.00100803 0.750417C-0.00100803 0.94944 0.0780544 1.14031 0.218784 1.28104L7.1891 8.25042L0.218784 15.2198Z" fill="#212121"/></svg></button>
                <button type="button" class="tno-swiper-btn tno-swiper-next" data-ticker-step="left" aria-label="کارت‌های سمت چپ"><svg width="9" height="17" viewBox="0 0 9 17" aria-hidden="true"><path d="M8.78122 15.2198C8.8509 15.2895 8.90617 15.3722 8.94388 15.4632C8.9816 15.5543 9.00101 15.6519 9.00101 15.7504C9.00101 15.849 8.9816 15.9465 8.94388 16.0376C8.90617 16.1286 8.8509 16.2114 8.78122 16.281C8.71153 16.3507 8.62881 16.406 8.53776 16.4437C8.44672 16.4814 8.34914 16.5008 8.25059 16.5008C8.15204 16.5008 8.05446 16.4814 7.96342 16.4437C7.87237 16.406 7.78965 16.3507 7.71996 16.281L0.219965 8.78104C0.150232 8.71139 0.0949136 8.62867 0.0571704 8.53762C0.0194272 8.44657 0 8.34898 0 8.25042C0 8.15186 0.0194272 8.05426 0.0571704 7.96321C0.0949136 7.87216 0.150232 7.78945 0.219965 7.71979L7.71996 0.219792C7.8607 0.0790615 8.05157 -3.92322e-09 8.25059 0C8.44961 3.92322e-09 8.64048 0.0790615 8.78122 0.219792C8.92195 0.360523 9.00101 0.551394 9.00101 0.750417C9.00101 0.94944 8.92195 1.14031 8.78122 1.28104L1.8109 8.25042L8.78122 15.2198Z" fill="#212121"/></svg></button>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_ticker_info( \WC_Product $product, array $settings ) {
        $regular = (float) ( $product->is_type( 'variable' ) ? $product->get_variation_regular_price( 'min' ) : $product->get_regular_price() );
        $price   = (float) ( $product->is_type( 'variable' ) ? $product->get_variation_price( 'min' ) : $product->get_price() );
        $off     = $product->is_in_stock() && $product->is_on_sale() && $regular > $price ? (int) round( ( 1 - $price / $regular ) * 100 ) : 0;
        ?>
        <div class="prod-title"><a href="<?php echo esc_url( $product->get_permalink() ); ?>" draggable="false"><?php
            // کد مدل مثل KD-49X7500H در سطر نشکند.
            echo preg_replace( '~(?<![&#\w-])[A-Za-z0-9]{1,12}(?:-[A-Za-z0-9]{1,12}){1,3}(?![\w;-])~', '<span style="white-space:nowrap">$0</span>', esc_html( $product->get_name() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        ?></a></div>
        <div class="<?php echo $off ? 'prod-price-row' : 'prod-price-row-simple'; ?>">
            <?php if ( $off && 'yes' === ( $settings['show_discount'] ?? 'yes' ) ) : ?>
                <span class="prod-discount"><?php echo esc_html( tno_fa_num( $off ) ); ?>٪</span>
            <?php endif; ?>
            <span class="prod-price"><?php
                // بازه قیمت در کارت باریک جا نمی‌شود؛ برای محصول متغیر کمترین قیمت نوشته می‌شود.
                if ( ! $product->is_in_stock() ) {
                    echo '<ins>ناموجود</ins>';
                } elseif ( '' === (string) $product->get_price() ) {
                    echo '<ins>تماس بگیرید</ins>';
                } elseif ( $product->is_type( 'variable' ) && $product->get_variation_price( 'min' ) !== $product->get_variation_price( 'max' ) ) {
                    if ( $off && 'offer' === ( $settings['card_look'] ?? '' ) ) {
                        echo '<del>' . wc_price( $product->get_variation_regular_price( 'min', true ) ) . '</del> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    echo '<ins><small>از</small> ' . wc_price( $product->get_variation_price( 'min', true ) ) . '</ins>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                } else {
                    echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
            ?></span>
        </div>
        <?php
    }
}
