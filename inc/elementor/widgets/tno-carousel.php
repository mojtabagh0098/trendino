<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_TNO_Carousel_Widget extends \TNO_Widget_Base {

	use TNO_Slider_Rows_Trait;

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
		if ( $this->is_editing() ) {
			return [ 'swiper', 'tno-widgets-script', 'tno-ticker' ];
		}
		return $this->is_focus() ? [ 'tno-ticker' ] : [ 'swiper', 'tno-widgets-script' ];
	}

	public function get_style_depends() {
		return $this->is_editing() ? [ 'swiper', 'tno-ticker' ] : ( $this->is_focus() ? [ 'tno-ticker' ] : [ 'swiper' ] );
	}

	private function is_editing(): bool {
		$elementor = \Elementor\Plugin::$instance;
		return $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();
	}

	private function is_focus(): bool {
		return 'focus' === ( ( (array) $this->get_data( 'settings' ) )['slider_animation'] ?? '' );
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
			'slide_media_type',
			[
				'label'   => 'نوع نمایش اسلاید',
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'image',
				'options' => [ 'image' => 'تصویر', 'icon' => 'آیکون' ],
			]
		);

		$repeater->add_control( 'slide_icon', [
			'label'     => 'آیکون اسلاید',
			'type'      => \Elementor\Controls_Manager::ICONS,
			'condition' => [ 'slide_media_type' => 'icon' ],
		] );

		$repeater->add_control( 'slide_icon_color', [
			'label'     => 'رنگ آیکون',
			'type'      => \Elementor\Controls_Manager::COLOR,
			'condition' => [ 'slide_media_type' => 'icon' ],
		] );

		$repeater->add_control( 'slide_icon_hover_color', [
			'label'     => 'رنگ آیکون در هاور',
			'type'      => \Elementor\Controls_Manager::COLOR,
			'condition' => [ 'slide_media_type' => 'icon' ],
		] );

		$repeater->add_control( 'slide_icon_hover_bg_color', [
			'label'     => 'رنگ پس‌زمینه آیکون در هاور',
			'type'      => \Elementor\Controls_Manager::COLOR,
			'condition' => [ 'slide_media_type' => 'icon' ],
		] );

		$repeater->add_control(
			'slide_bg',
			[
				'label' => 'تصویر / پس‌زمینه اسلاید (عادی)',
				'type'  => \Elementor\Controls_Manager::MEDIA,
			]
		);

		$repeater->add_control(
			'slide_hover_bg',
			[
				'label'       => 'تصویر اسلاید در هاور (اختیاری)',
				'type'        => \Elementor\Controls_Manager::MEDIA,
				'description' => 'مثلاً نسخه سفید لوگو برای نمایش روی پس‌زمینه تیره در حالت هاور.',
			]
		);

		$repeater->add_control(
			'slide_bg_color',
			[
				'label' => 'رنگ پس‌زمینه اسلاید (عادی)',
				'type'  => \Elementor\Controls_Manager::COLOR,
			]
		);

		$repeater->add_control(
			'slide_bg_hover_color',
			[
				'label' => 'رنگ پس‌زمینه اسلاید (هاور)',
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

		$this->add_control(
			'slider_animation',
			[
				'label'       => 'انیمیشن اسلایدر',
				'type'        => \Elementor\Controls_Manager::SELECT,
				'label_block' => true,
				'default'     => 'classic',
				'options'     => [
					'classic' => 'اسلایدر ساده',
					'focus'   => 'تمرکز روی کارت وسط (قدم‌به‌قدم)',
				],
				'description' => 'در حالت تمرکز، کارت وسط بزرگ می‌شود و رنگ‌ها و تصویر «هاور» خودش را می‌گیرد.',
			]
		);

		$this->add_control(
			'focus_delay',
			[
				'label'     => 'مکث روی هر کارت (ثانیه)',
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.5,
				'max'       => 15,
				'step'      => 0.1,
				'default'   => 1.5,
				'condition' => [ 'slider_animation' => 'focus' ],
			]
		);

		$this->add_control(
			'focus_direction',
			[
				'label'     => 'جهت حرکت',
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'left',
				'options'   => [ 'left' => 'به سمت چپ', 'right' => 'به سمت راست' ],
				'condition' => [ 'slider_animation' => 'focus' ],
			]
		);

		$this->add_control(
			'focus_pause',
			[
				'label'     => 'توقف با رفتن ماوس روی کارت‌ها',
				'type'      => \Elementor\Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'slider_animation' => 'focus' ],
			]
		);

		$this->add_responsive_control(
			'slides_to_show',
			[
				'label'          => 'تعداد نمایش اسلاید',
				'type'           => \Elementor\Controls_Manager::NUMBER,
				'default'        => 7,
				'tablet_default' => 4,
				'mobile_default' => 2,
				'min'            => 1,
				'max'            => 12,
				'step'           => 0.5,
			]
		);

		$this->register_rows_control();

		$this->add_control(
			'loop',
			[
				'label'     => 'حلقه بی‌نهایت',
				'type'      => \Elementor\Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'slider_animation' => 'classic' ],
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'     => 'پخش خودکار',
				'type'      => \Elementor\Controls_Manager::SWITCHER,
				'default'   => 'no',
				'condition' => [ 'slider_animation' => 'classic' ],
			]
		);

		$this->add_control(
			'slide_spacing',
			[
				'label'   => 'فاصله اسلایدها (px)',
				'type'    => \Elementor\Controls_Manager::SLIDER,
				'default' => [ 'size' => 14 ],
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
				'default'   => '#374151',
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-btn' => 'color: {{VALUE}};',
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
					'{{WRAPPER}} .tno-carousel-btn' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name'     => 'arrow_border',
				'label'    => 'حاشیه (Border)',
				'selector' => '{{WRAPPER}} .tno-carousel-btn',
			]
		);

		$this->add_control(
			'arrow_border_radius',
			[
				'label'     => 'شعاع حاشیه',
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-btn' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		/* =========================================================
		 * TAB: STYLE - SLIDES (Normal & Hover)
		 * ========================================================= */
		$this->start_controls_section(
			'style_slides',
			[
				'label' => 'استایل اسلایدها',
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->start_controls_tabs( 'tabs_slide_style' );

		$this->start_controls_tab(
			'tab_slide_normal',
			[ 'label' => 'عادی' ]
		);

		$this->add_control(
			'slide_global_bg_color',
			[
				'label'     => 'رنگ پس‌زمینه پیش‌فرض اسلایدها',
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-outer' => '--tno-slide-default-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'slide_global_text_color',
			[
				'label'     => 'رنگ متن اسلایدها',
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-slide' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name'     => 'slide_border',
				'label'    => 'حاشیه اسلاید',
				'selector' => '{{WRAPPER}} .tno-carousel-slide',
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'slide_shadow',
				'selector' => '{{WRAPPER}} .tno-carousel-slide',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_slide_hover',
			[ 'label' => 'هاور' ]
		);

		$this->add_control(
			'slide_global_hover_bg_color',
			[
				'label'     => 'رنگ پس‌زمینه اسلایدها (هاور)',
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#002460',
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-outer' => '--tno-slide-default-bg-hover: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'slide_global_hover_text_color',
			[
				'label'     => 'رنگ متن اسلایدها (هاور)',
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-slide:hover, {{WRAPPER}} .is-lit .tno-carousel-slide' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'slide_hover_border_color',
			[
				'label'     => 'رنگ حاشیه اسلاید (هاور)',
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-slide:hover, {{WRAPPER}} .is-lit .tno-carousel-slide' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'hover_invert_logo',
			[
				'label'        => 'سفید شدن خودکار تصویر در هاور',
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => 'بله',
				'label_off'    => 'خیر',
				'return_value' => 'yes',
				'default'      => 'no',
				'description'  => 'مناسب برای لوگوهای تک‌رنگ یا تیره هنگام هاور روی پس‌زمینه تیره.',
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'slide_height',
			[
				'label'     => 'ارتفاع اسلاید',
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'separator' => 'before',
				'range'     => [ 'px' => [ 'min' => 40, 'max' => 500 ] ],
				'default'   => [ 'size' => 64 ],
				'selectors' => [
					'{{WRAPPER}} .tno-carousel-slide' => 'height: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};',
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
				'label'     => 'نحوه نمایش تصویر',
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'contain',
				'options'   => [
					'contain' => 'کامل بدون برش (لوگو / آیکون)',
					'cover'   => 'پر کردن کادر (بنر کامل)',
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
				'default'   => [ 'size' => 12 ],
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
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

		$desktop_slides = max( 1, (float) ( $settings['slides_to_show'] ?? 7 ) );
		$tablet_slides  = max( 1, (float) ( $settings['slides_to_show_tablet'] ?? min( 4, $desktop_slides ) ) );
		$mobile_slides  = max( 1, (float) ( $settings['slides_to_show_mobile'] ?? 2 ) );
		$spacing        = (int) ( $settings['slide_spacing']['size'] ?? 14 );
		$show_arrows    = ( 'yes' === ( $settings['show_arrows'] ?? 'yes' ) );
		$is_loop        = ( 'yes' === ( $settings['loop'] ?? 'yes' ) ) && count( $slides ) > 1;
		$is_autoplay    = ( 'yes' === ( $settings['autoplay'] ?? 'no' ) );
		$invert_hover   = ( 'yes' === ( $settings['hover_invert_logo'] ?? 'no' ) );
		$image_fit      = ( $settings['image_fit'] ?? 'contain' ) === 'cover' ? 'cover' : 'contain';

		$id = 'tno-carousel-' . $this->get_id();

		$swiper_settings = [
			'slidesPerView'  => $mobile_slides,
			'spaceBetween'   => $spacing,
			'loop'           => $is_loop,
			'watchOverflow'  => true,
			'observer'       => true,
			'observeParents' => true,
			'breakpoints'    => [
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

		if ( $show_arrows ) {
			$swiper_settings['navigation'] = [
				'nextEl' => '#' . $id . '-outer .tno-carousel-next',
				'prevEl' => '#' . $id . '-outer .tno-carousel-prev',
			];
		}

		$is_focus = 'focus' === ( $settings['slider_animation'] ?? '' );
		$look     = $this->rows_look( $this->slider_rows( $settings, count( $slides ) ), [ $desktop_slides, $tablet_slides, $mobile_slides ], $spacing );

		$lead         = tno_is_lead_widget( $this );
		$image_widths = [
			round( 92 / max( 1, (float) $mobile_slides ), 1 ) . 'vw',
			round( 96 / max( 1, (float) $tablet_slides ), 1 ) . 'vw',
			(int) round( 1280 / max( 1, (float) $desktop_slides ) ) . 'px',
		];

		$outer_vars = sprintf(
			'--tno-car-cols: %s; --tno-car-cols-tablet: %s; --tno-car-cols-mobile: %s; --tno-car-gap: %dpx;',
			esc_attr( (string) $desktop_slides ),
			esc_attr( (string) $tablet_slides ),
			esc_attr( (string) $mobile_slides ),
			$spacing
		);
		if ( $is_focus ) {
			$outer_vars .= sprintf( ' --n: %s; --n-tablet: %s; --n-mobile: %s; --gap: %dpx;', $desktop_slides, $tablet_slides, $mobile_slides, $spacing ) . ' ' . $look['style'];
		}
		?>
		<div
			id="<?php echo esc_attr( $id ); ?>-outer"
			class="tno-carousel-outer<?php echo $is_focus ? ' tno-ticker is-focus' . esc_attr( $look['class'] ) : ''; ?><?php echo $show_arrows ? ' has-arrows' : ''; ?><?php echo $invert_hover ? ' is-invert-hover' : ''; ?> is-fit-<?php echo esc_attr( $image_fit ); ?>"
			dir="rtl"
			style="<?php echo $outer_vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"
			<?php if ( $is_focus ) : ?>
				data-mode="step"
				data-direction="<?php echo 'right' === ( $settings['focus_direction'] ?? '' ) ? 'right' : 'left'; ?>"
				data-delay="<?php echo esc_attr( (string) ( (float) ( $settings['focus_delay'] ?? 0 ) ?: 1.5 ) ); ?>"
				data-pause="<?php echo 'yes' === ( $settings['focus_pause'] ?? 'yes' ) ? '1' : '0'; ?>"
			<?php endif; ?>
		>
			<?php if ( $show_arrows ) : ?>
				<button type="button" class="tno-carousel-btn tno-carousel-prev"<?php echo $is_focus ? ' data-ticker-step="right"' : ''; ?> aria-label="قبلی">
					<?php if ( ! empty( $settings['prev_arrow_icon']['value'] ) ) : ?>
						<?php \Elementor\Icons_Manager::render_icon( $settings['prev_arrow_icon'], [ 'aria-hidden' => 'true' ] ); ?>
					<?php else : ?>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
					<?php endif; ?>
				</button>
			<?php endif; ?>

			<div
				id="<?php echo esc_attr( $id ); ?>"
				<?php if ( $is_focus ) : ?>
					class="tno-ticker__view"
				<?php else : ?>
					class="tno-carousel swiper<?php echo esc_attr( $look['class'] ); ?>"
					<?php echo $look['style'] ? 'style="' . esc_attr( $look['style'] ) . '"' : ''; ?>
					data-settings="<?php echo esc_attr( wp_json_encode( $swiper_settings ) ); ?>"
				<?php endif; ?>
			>
				<div class="<?php echo $is_focus ? 'tno-ticker__track' : 'swiper-wrapper'; ?>">
					<?php foreach ( $slides as $idx => $slide ) :
						$bg_url = '';
						if ( ! empty( $slide['slide_bg']['url'] ) ) {
							$bg_url = (string) $slide['slide_bg']['url'];
						} elseif ( ! empty( $slide['slide_bg']['id'] ) ) {
							$bg_url = (string) wp_get_attachment_image_url( (int) $slide['slide_bg']['id'], 'full' );
						}

						$hover_img_url = '';
						if ( ! empty( $slide['slide_hover_bg']['url'] ) ) {
							$hover_img_url = (string) $slide['slide_hover_bg']['url'];
						} elseif ( ! empty( $slide['slide_hover_bg']['id'] ) ) {
							$hover_img_url = (string) wp_get_attachment_image_url( (int) $slide['slide_hover_bg']['id'], 'full' );
						}

						$slide_inline = '';
						$media_type = ( $slide['slide_media_type'] ?? 'image' ) === 'icon' ? 'icon' : 'image';
						$icon_color = sanitize_hex_color( $slide['slide_icon_color'] ?? '' );
						$icon_hover_color = sanitize_hex_color( $slide['slide_icon_hover_color'] ?? '' );
						$icon_hover_bg_color = sanitize_hex_color( $slide['slide_icon_hover_bg_color'] ?? '' );
						if ( ! empty( $slide['slide_bg_color'] ) ) {
							$slide_inline .= '--tno-slide-bg: ' . esc_attr( $slide['slide_bg_color'] ) . ';';
						}
						if ( ! empty( $slide['slide_bg_hover_color'] ) ) {
							$slide_inline .= '--tno-slide-bg-hover: ' . esc_attr( $slide['slide_bg_hover_color'] ) . ';';
						}
						if ( $icon_color ) {
							$slide_inline .= '--tno-slide-icon-color:' . esc_attr( $icon_color ) . ';';
						}
						if ( $icon_hover_color ) {
							$slide_inline .= '--tno-slide-icon-hover-color:' . esc_attr( $icon_hover_color ) . ';';
						}
						if ( $icon_hover_bg_color ) {
							$slide_inline .= '--tno-slide-icon-hover-bg:' . esc_attr( $icon_hover_bg_color ) . ';';
						}

						$content  = (string) ( $slide['slide_content'] ?? '' );
						$has_img  = ( 'image' === $media_type && $bg_url !== '' );
						$has_himg = ( 'image' === $media_type && $hover_img_url !== '' );
						$has_icon = ( 'icon' === $media_type && ! empty( $slide['slide_icon']['value'] ) );
						$has_txt  = ( trim( wp_strip_all_tags( $content ) ) !== '' || strpos( $content, '<img' ) !== false );
						$link_url = $slide['slide_link']['url'] ?? '';
						$tag      = $link_url !== '' ? 'a' : 'div';

						if ( $link_url !== '' ) {
							$this->add_link_attributes( 'slide_link_' . $idx, $slide['slide_link'] );
						}
						if ( $is_focus ) {
							echo '<div class="tno-ticker__item">';
						}
						?>
						<<?php echo esc_attr( $tag ); ?>
							<?php echo $link_url !== '' ? $this->get_render_attribute_string( 'slide_link_' . $idx ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							class="<?php echo $is_focus ? '' : 'swiper-slide '; ?>tno-carousel-slide<?php echo $has_img ? ' has-bg-img' : ''; ?><?php echo $has_himg ? ' has-hover-img' : ''; ?><?php echo $has_icon ? ' has-icon' : ''; ?><?php echo $has_txt ? ' has-content' : ''; ?>"
							<?php if ( $slide_inline !== '' ) : ?>style="<?php echo $slide_inline; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"<?php endif; ?>
						>
							<?php if ( $has_img ) : ?>
								<?php echo tno_image( [ 'id' => $slide['slide_bg']['id'] ?? 0, 'url' => $bg_url ], [ 'sizes' => $image_widths, 'class' => 'tno-carousel-bg-img tno-carousel-bg-img--normal', 'lead' => $lead && 0 === $idx, 'eager' => $lead && $idx < 2, 'natural' => 'contain' === $image_fit ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>

							<?php if ( $has_himg ) : ?>
								<?php echo tno_image( [ 'id' => $slide['slide_hover_bg']['id'] ?? 0, 'url' => $hover_img_url ], [ 'sizes' => $image_widths, 'class' => 'tno-carousel-bg-img tno-carousel-bg-img--hover', 'natural' => 'contain' === $image_fit ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>

							<?php if ( $has_icon ) : ?>
								<span class="tno-carousel-slide-icon" aria-hidden="true">
									<?php \Elementor\Icons_Manager::render_icon( $slide['slide_icon'], [ 'aria-hidden' => 'true' ] ); ?>
								</span>
							<?php endif; ?>

							<?php if ( $has_txt ) : ?>
								<div class="tno-carousel-slide-content">
									<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</div>
							<?php endif; ?>
						</<?php echo esc_attr( $tag ); ?>>
						<?php if ( $is_focus ) : ?></div><?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( $show_arrows ) : ?>
				<button type="button" class="tno-carousel-btn tno-carousel-next"<?php echo $is_focus ? ' data-ticker-step="left"' : ''; ?> aria-label="بعدی">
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
