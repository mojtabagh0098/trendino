<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Elementor_Trendino_Products_Widget extends \Elementor\Widget_Base {

	use TNO_Ticker_Trait;
	use TNO_Query_Trait;

	public function get_name() { return 'trendino_products'; }
	public function get_title() { return 'محصولات پرفروش ترندینو'; }
	public function get_icon() { return 'eicon-products'; }
	public function get_categories() { return [ 'trendino' ]; }

	/** tno-widgets-script تب‌ها را هم جابه‌جا می‌کند، پس همیشه لازم است. */
	public function get_script_depends() {
		if ( $this->is_editing() ) {
			return [ 'swiper', 'tno-widgets-script', 'tno-ticker' ];
		}
		return $this->uses_ticker() ? [ 'tno-widgets-script', 'tno-ticker' ] : [ 'swiper', 'tno-widgets-script' ];
	}

	protected function register_controls() {
		$this->start_controls_section('content_section', [
			'label' => 'محتوا',
			'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
		]);

		$this->add_control('widget_title', [
			'label' => 'عنوان اصلی',
			'type' => \Elementor\Controls_Manager::TEXT,
			'default' => 'پرفروش ترین ها',
		]);

		$this->add_control('view_all_text', [
			'label' => 'متن دکمه مشاهده همه',
			'type' => \Elementor\Controls_Manager::TEXT,
			'default' => 'مشاهده همه',
		]);

		$this->add_control('view_all_link', [
			'label' => 'لینک دکمه',
			'type' => \Elementor\Controls_Manager::URL,
		]);

		$this->add_control('posts_per_page', [
			'label' => 'تعداد محصول در هر تب',
			'description' => 'روی تب‌هایی که محصولاتشان تکی انتخاب شده اثر ندارد.',
			'type' => \Elementor\Controls_Manager::NUMBER,
			'default' => 6,
		]);

		$repeater = new \Elementor\Repeater();
		$repeater->add_control('tab_title', [
			'label' => 'عنوان تب',
			'type' => \Elementor\Controls_Manager::TEXT,
			'required' => true,
		]);
		$this->register_query_controls( $repeater );
		$repeater->add_control('category_slug', [
			'label' => 'نامک دسته‌بندی (Slug)',
			'description' => 'روش قدیمی انتخاب دسته؛ فقط وقتی «دسته‌بندی‌ها» خالی باشد استفاده می‌شود. برای نمایش همه دسته‌ها این را هم خالی کنید.',
			'type' => \Elementor\Controls_Manager::TEXT,
			'condition' => [ 'q_source' => 'filter' ],
		]);

		$this->add_control('tabs', [
			'label' => 'تب‌ها',
			'type' => \Elementor\Controls_Manager::REPEATER,
			'fields' => $repeater->get_controls(),
			'default' => [
				[ 'tab_title' => 'لپتاپ', 'category_slug' => 'laptop' ],
				[ 'tab_title' => 'گوشی', 'category_slug' => 'mobile' ],
				[ 'tab_title' => 'کنسول', 'category_slug' => 'console' ],
				[ 'tab_title' => 'ساعت', 'category_slug' => 'watch' ],
			],
			'title_field' => '{{{ tab_title }}}',
		]);

		$this->end_controls_section();

		$this->start_controls_section('slider_section', [
			'label' => 'تنظیمات اسلایدر',
			'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
		]);

		$this->add_control('enable_carousel', [
			'label' => 'نمایش محصولات تب به‌صورت اسلایدر',
			'type' => \Elementor\Controls_Manager::SWITCHER,
			'default' => 'yes',
		]);

		$this->register_ticker_controls( true );

		$classic = [ 'enable_carousel' => 'yes', 'slider_animation' => 'classic' ];

		$this->add_responsive_control('slides_to_show', [
			'label' => 'تعداد نمایش در هر اسلاید',
			'type' => \Elementor\Controls_Manager::NUMBER,
			'default' => 3,
			'tablet_default' => 2,
			'mobile_default' => 1.25,
			'min' => 1,
			'max' => 6,
			'step' => 0.05,
			'condition' => $classic,
		]);

		$this->add_control('slider_rows', [
			'label' => 'تعداد ردیف',
			'type' => \Elementor\Controls_Manager::SELECT,
			'default' => '1',
			'options' => [ '1' => 'یک ردیف', '2' => 'دو ردیف' ],
			'condition' => $classic,
		]);

		$this->add_control('autoplay', [
			'label' => 'پخش خودکار',
			'type' => \Elementor\Controls_Manager::SWITCHER,
			'default' => 'yes',
			'condition' => $classic,
		]);

		$this->add_control('loop', [
			'label' => 'حلقه بی‌نهایت',
			'type' => \Elementor\Controls_Manager::SWITCHER,
			'default' => 'yes',
			'condition' => $classic,
		]);

		$this->add_control('show_arrows', [
			'label' => 'نمایش فلش‌ها',
			'type' => \Elementor\Controls_Manager::SWITCHER,
			'default' => 'yes',
			'condition' => $classic,
		]);

		$this->add_control('show_dots', [
			'label' => 'نمایش نقطه‌ها',
			'type' => \Elementor\Controls_Manager::SWITCHER,
			'default' => '',
			'condition' => $classic,
		]);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		if ( ! class_exists( 'WooCommerce' ) ) return;
		?>
		<div class="tno-bestsellers-wrapper">
			<!-- Header -->
			<div class="tno-bs-header">
                <div class="tno-bs-right">
                    <span class="tno-bs-dot"></span>
                    <h2 class="tno-bs-title"><?php echo esc_html( $settings['widget_title'] ); ?></h2>
                </div>

				<div class="tno-bs-divider"></div>
                
                <div class="tno-bs-left">
                    <div class="tno-bs-tabs">
                        <?php foreach ( $settings['tabs'] as $index => $tab ) : 
                            $active = $index === 0 ? 'active' : '';
                        ?>
                            <button class="tno-tab-btn <?php echo esc_attr($active); ?>" data-target="tno-tab-<?php echo esc_attr($tab['_id']); ?>">
                                <?php echo esc_html( $tab['tab_title'] ); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <?php if ( ! empty( $settings['view_all_link']['url'] ) ) : ?>
                        <a href="<?php echo esc_url( $settings['view_all_link']['url'] ); ?>" class="tno-bs-viewall">
                            <?php echo esc_html( $settings['view_all_text'] ); ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
                        </a>
                    <?php endif; ?>
                </div>
			</div>

			<!-- Content Panes -->
			<div class="tno-bs-content">
				<?php foreach ( $settings['tabs'] as $index => $tab ) : 
					$active = $index === 0 ? 'active' : '';
				?>
					<div class="tno-tab-pane <?php echo esc_attr($active); ?>" id="tno-tab-<?php echo esc_attr($tab['_id']); ?>">
						<?php $this->render_products( $tab, $settings ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/** محصولات یک تب: اسلایدر ساده، اسلایدر متحرک یا شبکه دو ردیفی. */
	private function render_products( array $tab, array $settings ) {
		$choice = $this->query_choice( $tab );
		$slug   = trim( (string) ( $tab['category_slug'] ?? '' ) );
		if ( 'filter' === $choice['source'] && ! $choice['cats'] && '' !== $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			// دسته‌ای که پیدا نشود نباید به معنی «همه محصولات» باشد.
			$choice = $term ? [ 'cats' => [ $term->term_id ] ] + $choice : [ 'source' => 'pick', 'ids' => [] ];
		}
		$query = tno_content_query( $choice, (int) $settings['posts_per_page'] ?: 6 );

		if ( ! $query->have_posts() ) {
			echo '<p class="tno-no-products">محصولی برای این تب یافت نشد.</p>';
			return;
		}

		$slider = 'yes' === $settings['enable_carousel'];

		if ( $slider && isset( self::ticker_animations()[ $settings['slider_animation'] ?? '' ] ) ) {
			$this->render_ticker( $query, $settings, [ $this, 'render_card' ] );
			return;
		}

		$products = array_filter( array_map( 'wc_get_product', $query->posts ) );

		if ( ! $slider ) {
			echo '<div class="tno-bs-grid tno-bs-grid--two-rows">';
			array_map( [ $this, 'render_card' ], $products );
			echo '</div>';
			return;
		}

		$columns = array_chunk( $products, '2' === $settings['slider_rows'] ? 2 : 1 );
		$desktop = max( 1, (float) ( $settings['slides_to_show'] ?: 3 ) );
		$tablet  = max( 1, (float) ( ( $settings['slides_to_show_tablet'] ?? 0 ) ?: 2 ) );
		$mobile  = max( 1, (float) ( ( $settings['slides_to_show_mobile'] ?? 0 ) ?: 1.25 ) );
		$endless = 'yes' === $settings['loop'];
		$config  = [
			'slidesPerView' => $mobile,
			'spaceBetween'  => 12,
			'watchOverflow' => true,
			// کپی کردن کارت‌ها فقط وقتی درست کار می‌کند که از عرض صفحه بیشتر باشند؛ وگرنه از آخر به اول برمی‌گردد.
			'loop'          => $endless && count( $columns ) > ceil( $desktop ),
			'rewind'        => $endless && count( $columns ) <= ceil( $desktop ),
			'breakpoints'   => [
				768  => [ 'slidesPerView' => $tablet, 'spaceBetween' => 16 ],
				1025 => [ 'slidesPerView' => $desktop, 'spaceBetween' => 20 ],
			],
		];
		if ( 'yes' === $settings['autoplay'] ) {
			$config['autoplay'] = [ 'delay' => 3500, 'disableOnInteraction' => false, 'pauseOnMouseEnter' => true ];
		}
		?>
		<div class="tno-flash-deal-wrapper tno-bs-slider" style="<?php echo esc_attr( "--n:$desktop;--n-tablet:$tablet;--n-mobile:$mobile" ); ?>">
			<div class="swiper tno-bs-swiper<?php echo '2' === $settings['slider_rows'] ? ' has-two-rows' : ''; ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" data-settings="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
				<div class="swiper-wrapper">
					<?php foreach ( $columns as $column ) : ?>
						<div class="swiper-slide"><?php array_map( [ $this, 'render_card' ], $column ); ?></div>
					<?php endforeach; ?>
				</div>
				<?php if ( 'yes' === $settings['show_dots'] ) : ?>
					<div class="swiper-pagination"></div>
				<?php endif; ?>
			</div>
			<?php if ( 'yes' === $settings['show_arrows'] ) : ?>
				<button type="button" class="tno-swiper-btn tno-swiper-prev" aria-label="محصولات قبلی"><svg width="9" height="17" viewBox="0 0 9 17" aria-hidden="true"><path d="M0.218784 15.2198C0.149102 15.2895 0.0938272 15.3722 0.0561152 15.4632C0.0184031 15.5543 -0.00100803 15.6519 -0.00100803 15.7504C-0.00100803 15.849 0.0184031 15.9465 0.0561152 16.0376C0.0938272 16.1286 0.149102 16.2114 0.218784 16.281C0.288467 16.3507 0.371193 16.406 0.462237 16.4437C0.553283 16.4814 0.650864 16.5008 0.74941 16.5008C0.847956 16.5008 0.945538 16.4814 1.03658 16.4437C1.12763 16.406 1.21035 16.3507 1.28004 16.281L8.78004 8.78104C8.84977 8.71139 8.90509 8.62867 8.94283 8.53762C8.98057 8.44657 9 8.34898 9 8.25042C9 8.15186 8.98057 8.05426 8.94283 7.96321C8.90509 7.87216 8.84977 7.78945 8.78004 7.71979L1.28004 0.219792C1.1393 0.0790615 0.948433 -3.92322e-09 0.74941 0C0.550387 3.92322e-09 0.359515 0.0790615 0.218784 0.219792C0.0780544 0.360523 -0.00100803 0.551394 -0.00100803 0.750417C-0.00100803 0.94944 0.0780544 1.14031 0.218784 1.28104L7.1891 8.25042L0.218784 15.2198Z" fill="#212121"/></svg></button>
				<button type="button" class="tno-swiper-btn tno-swiper-next" aria-label="محصولات بعدی"><svg width="9" height="17" viewBox="0 0 9 17" aria-hidden="true"><path d="M8.78122 15.2198C8.8509 15.2895 8.90617 15.3722 8.94388 15.4632C8.9816 15.5543 9.00101 15.6519 9.00101 15.7504C9.00101 15.849 8.9816 15.9465 8.94388 16.0376C8.90617 16.1286 8.8509 16.2114 8.78122 16.281C8.71153 16.3507 8.62881 16.406 8.53776 16.4437C8.44672 16.4814 8.34914 16.5008 8.25059 16.5008C8.15204 16.5008 8.05446 16.4814 7.96342 16.4437C7.87237 16.406 7.78965 16.3507 7.71996 16.281L0.219965 8.78104C0.150232 8.71139 0.0949136 8.62867 0.0571704 8.53762C0.0194272 8.44657 0 8.34898 0 8.25042C0 8.15186 0.0194272 8.05426 0.0571704 7.96321C0.0949136 7.87216 0.150232 7.78945 0.219965 7.71979L7.71996 0.219792C7.8607 0.0790615 8.05157 -3.92322e-09 8.25059 0C8.44961 3.92322e-09 8.64048 0.0790615 8.78122 0.219792C8.92195 0.360523 9.00101 0.551394 9.00101 0.750417C9.00101 0.94944 8.92195 1.14031 8.78122 1.28104L1.8109 8.25042L8.78122 15.2198Z" fill="#212121"/></svg></button>
			<?php endif; ?>
		</div>
		<?php
	}

	/** کارت افقی محصول */
	private function render_card( \WC_Product $product ) {
		// متن به جای قیمت؛ number_format() با قیمت خالی کل صفحه را متوقف می‌کند.
		$price         = tno_pdp_price_data( $product );
		$state         = [ 'out' => 'ناموجود', 'call' => 'تماس بگیرید' ][ tno_pdp_state( $product, $price ) ] ?? ( tno_is_free( $price['price'] ) ? tno_free_label( $price['from'] ) : '' );
		$regular_price = $product->get_regular_price();
		$sale_price    = $product->get_sale_price();
		$percentage    = 0;
		if ( $regular_price && $sale_price && $regular_price > $sale_price ) {
			$percentage = round( ( ( $regular_price - $sale_price ) / $regular_price ) * 100 );
		}
		?>
		<div class="tno-hz-card">
			<div class="tno-hz-image">
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>">
					<?php echo $product->get_image( 'woocommerce_thumbnail', [ 'draggable' => 'false' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			</div>
			<div class="tno-hz-info">
				<h3 class="tno-hz-title">
					<a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
				</h3>
				<div class="tno-hz-meta">
					<div class="tno-hz-discount-wrap">
						<?php if ( $percentage > 0 ) : ?>
							<span class="tno-hz-badge"><?php echo esc_html( $percentage ); ?>%</span>
						<?php endif; ?>
					</div>
					<div class="tno-hz-price">
						<?php if ( ! $state && $product->is_on_sale() && $regular_price ) : ?>
							<del><?php echo wc_price( $regular_price ); ?></del>
						<?php endif; ?>
						<ins><?php if ( $state ) : echo esc_html( $state ); else : echo esc_html( number_format( (float) $product->get_price() ) ); ?> <span>تومان</span><?php endif; ?></ins>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
