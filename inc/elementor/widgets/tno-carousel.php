<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_TNO_Carousel_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'tno_carousel';
	}

	public function get_title() {
		return 'کاروسل ترندینو';
	}

	public function get_icon() {
		return 'eicon-slider-push';
	}

	public function get_categories() {
		return [ 'trendino' ];
	}

	public function get_script_depends() {
		return [ 'swiper', 'tno-widgets-script' ];
	}

	protected function register_controls() {

		$this->start_controls_section(
			'content_section',
			[
				'label' => 'محتوا و تنظیمات',
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$repeater = new \Elementor\Repeater();

		$repeater->add_control(
			'slide_bg',
			[
				'label' => 'تصویر / پس‌زمینه اسلاید',
				'type'  => \Elementor\Controls_Manager::MEDIA,
			]
		);

		$repeater->add_control(
			'slide_bg_color',
			[
				'label' => 'رنگ پس‌زمینه اسلاید',
				'type'  => \Elementor\Controls_Manager::COLOR,
			]
		);

		$repeater->add_control(
			'slide_content',
			[
				'label' => 'محتوا',
				'type'  => \Elementor\Controls_Manager::WYSIWYG,
			]
		);

		$repeater->add_control(
			'slide_link',
			[
				'label'       => 'لینک اسلاید (اختیاری)',
				'type'        => \Elementor\Controls_Manager::URL,
				'placeholder' => 'https://...',
			]
		);

		$this->add_control(
			'slides',
			[
				'label'   => 'اسلایدها',
				'type'    => \Elementor\Controls_Manager::REPEATER,
				'fields'  => $repeater->get_controls(),
				'default' => [],
			]
		);

		$this->add_responsive_control(
			'slides_to_show',
			[
				'label'          => 'تعداد نمایش اسلاید',
				'type'           => \Elementor\Controls_Manager::NUMBER,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'min'            => 1,
				'max'            => 12,
				'step'           => 0.5,
			]
		);

		$this->add_control(
			'loop',
			[
				'label'   => 'حلقه بی‌نهایت',
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'   => 'پخش خودکار',
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'no',
			]
		);

		$this->add_control(
			'slide_spacing',
			[
				'label'   => 'فاصله اسلایدها (px)',
				'type'    => \Elementor\Controls_Manager::SLIDER,
				'default' => [ 'size' => 20 ],
				'range'   => [
					'px' => [ 'min' => 0, 'max' => 100 ],
				],
			]
		);

		$this->add_control(
			'show_arrows',
			[
				'label'   => 'نمایش دکمه‌های ناوبری',
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'prev_arrow_icon',
			[
				'label'     => 'آیکون قبلی',
				'type'      => \Elementor\Controls_Manager::ICONS,
				'condition' => [ 'show_arrows' => 'yes' ],
			]
		);

		$this->add_control(
			'next_arrow_icon',
			[
				'label'     => 'آیکون بعدی',
				'type'      => \Elementor\Controls_Manager::ICONS,
				'condition' => [ 'show_arrows' => 'yes' ],
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * TAB: STYLE - ARROWS
		 * ========================================================= */
		$this->start_controls_section(
			'style_arrows',
			[
				'label'     => 'استایل دکمه‌ها',
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => [ 'show_arrows' => 'yes' ],
			]
		);

		$this->add_control(
			'arrow_color',
			[
				'label'     => 'رنگ آیکون',
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1F2937',
				'selectors' => [
					'{{WRAPPER}} .tno-carousel .swiper-button-prev, {{WRAPPER}} .tno-carousel .swiper-button-next' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'arrow_bg_color',
			[
				'label'     => 'رنگ پس‌زمینه',
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .tno-carousel .swiper-button-prev, {{WRAPPER}} .tno-carousel .swiper-button-next' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name'     => 'arrow_border',
				'label'    => 'حاشیه (Border)',
				'selector' => '{{WRAPPER}} .tno-carousel .swiper-button-prev, {{WRAPPER}} .tno-carousel .swiper-button-next',
			]
		);

		$this->add_control(
			'arrow_border_radius',
			[
				'label'     => 'شعاع حاشیه',
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'selectors' => [
					'{{WRAPPER}} .tno-carousel .swiper-button-prev, {{WRAPPER}} .tno-carousel .swiper-button-next' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * TAB: STYLE - SLIDES
		 * ========================================================= */
		$this->start_controls_section(
			'style_slides',
			[
				'label' => 'استایل اسلایدها',
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'slide_min_height',
			[
				'label'     => 'حداقل ارتفاع اسلاید',
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 40, 'max' => 600 ] ],
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-slide' => 'min-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'slide_padding',
			[
				'label'      => 'فاصله داخلی اسلاید (Padding)',
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [
					'{{WRAPPER}} .tno-carousel-slide' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'image_fit',
			[
				'label'     => 'نحوه نمایش تصویر پس‌زمینه',
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'contain',
				'options'   => [
					'contain' => 'کامل بدون برش (Contain)',
					'cover'   => 'پر کردن کادر (Cover)',
				],
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-bg-img' => 'object-fit: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'slide_border_radius',
			[
				'label'     => 'شعاع حاشیه اسلاید',
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-slide' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$slides   = is_array( $settings['slides'] ?? null ) ? $settings['slides'] : [];

		if ( empty( $slides ) ) {
			return;
		}

		$desktop_slides = max( 1, (float) ( $settings['slides_to_show'] ?? 3 ) );
		$tablet_slides  = max( 1, (float) ( $settings['slides_to_show_tablet'] ?? min( 2, $desktop_slides ) ) );
		$mobile_slides  = max( 1, (float) ( $settings['slides_to_show_mobile'] ?? 1 ) );
		$spacing        = (int) ( $settings['slide_spacing']['size'] ?? 20 );
		$is_loop        = ( 'yes' === ( $settings['loop'] ?? 'yes' ) ) && count( $slides ) > 1;
		$is_autoplay    = ( 'yes' === ( $settings['autoplay'] ?? 'no' ) );

		$id = 'tno-carousel-' . $this->get_id();

		$swiper_settings = [
			'slidesPerView' => $mobile_slides,
			'spaceBetween'  => $spacing,
			'loop'          => $is_loop,
			'watchOverflow' => true,
			'observer'      => true,
			'observeParents'=> true,
			'breakpoints'   => [
				768  => [
					'slidesPerView' => $tablet_slides,
					'spaceBetween'  => $spacing,
				],
				1025 => [
					'slidesPerView' => $desktop_slides,
					'spaceBetween'  => $spacing,
				],
			],
		];

		if ( $is_autoplay ) {
			$swiper_settings['autoplay'] = [
				'delay'                => 3500,
				'disableOnInteraction' => false,
			];
		}

		if ( 'yes' === ( $settings['show_arrows'] ?? 'yes' ) ) {
			$swiper_settings['navigation'] = [
				'nextEl' => '#' . $id . ' .swiper-button-next',
				'prevEl' => '#' . $id . ' .swiper-button-prev',
			];
		}

		$css_vars = sprintf(
			'--tno-car-cols: %s; --tno-car-cols-tablet: %s; --tno-car-cols-mobile: %s; --tno-car-gap: %dpx;',
			esc_attr( (string) $desktop_slides ),
			esc_attr( (string) $tablet_slides ),
			esc_attr( (string) $mobile_slides ),
			$spacing
		);
		?>
		<div
			id="<?php echo esc_attr( $id ); ?>"
			class="tno-carousel swiper"
			dir="rtl"
			style="<?php echo $css_vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"
			data-settings="<?php echo esc_attr( wp_json_encode( $swiper_settings ) ); ?>"
		>
			<div class="swiper-wrapper">
				<?php foreach ( $slides as $idx => $slide ) :
					$bg_url = '';
					if ( ! empty( $slide['slide_bg']['url'] ) ) {
						$bg_url = (string) $slide['slide_bg']['url'];
					} elseif ( ! empty( $slide['slide_bg']['id'] ) ) {
						$bg_url = (string) wp_get_attachment_image_url( (int) $slide['slide_bg']['id'], 'full' );
					}

					$bg_color = ! empty( $slide['slide_bg_color'] ) ? $slide['slide_bg_color'] : '';
					$content  = (string) ( $slide['slide_content'] ?? '' );
					$has_img  = ( $bg_url !== '' );
					$has_txt  = ( trim( wp_strip_all_tags( $content ) ) !== '' || strpos( $content, '<img' ) !== false );
					$link_url = $slide['slide_link']['url'] ?? '';
					$tag      = $link_url !== '' ? 'a' : 'div';

					if ( $link_url !== '' ) {
						$this->add_link_attributes( 'slide_link_' . $idx, $slide['slide_link'] );
					}
					?>
					<<?php echo esc_attr( $tag ); ?>
						<?php echo $link_url !== '' ? $this->get_render_attribute_string( 'slide_link_' . $idx ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						class="swiper-slide tno-carousel-slide<?php echo $has_img ? ' has-bg-img' : ''; ?><?php echo $has_txt ? ' has-content' : ''; ?>"
						<?php if ( $bg_color !== '' ) : ?>style="background-color: <?php echo esc_attr( $bg_color ); ?>;"<?php endif; ?>
					>
						<?php if ( $has_img ) : ?>
							<img src="<?php echo esc_url( $bg_url ); ?>" class="tno-carousel-bg-img" alt="">
						<?php endif; ?>

						<?php if ( $has_txt ) : ?>
							<div class="tno-carousel-slide-content">
								<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						<?php endif; ?>
					</<?php echo esc_attr( $tag ); ?>>
				<?php endforeach; ?>
			</div>

			<?php if ( 'yes' === ( $settings['show_arrows'] ?? 'yes' ) ) : ?>
				<button type="button" class="swiper-button-prev" aria-label="قبلی">
					<?php if ( ! empty( $settings['prev_arrow_icon']['value'] ) ) : ?>
						<?php \Elementor\Icons_Manager::render_icon( $settings['prev_arrow_icon'], [ 'aria-hidden' => 'true' ] ); ?>
					<?php else : ?>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
					<?php endif; ?>
				</button>
				<button type="button" class="swiper-button-next" aria-label="بعدی">
					<?php if ( ! empty( $settings['next_arrow_icon']['value'] ) ) : ?>
						<?php \Elementor\Icons_Manager::render_icon( $settings['next_arrow_icon'], [ 'aria-hidden' => 'true' ] ); ?>
					<?php else : ?>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
					<?php endif; ?>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}
}
