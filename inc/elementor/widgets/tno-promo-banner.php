<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Elementor_TNO_Promo_Banner_Widget extends \TNO_Widget_Base {

	public function get_name() { return 'tno_promo_banner'; }
	public function get_title() { return 'بنر پروموشن عریض'; }
	public function get_icon() { return 'eicon-banner'; }
	public function get_categories() { return [ 'trendino' ]; }

	protected function register_controls() {
		// ================= Content =================
		$this->start_controls_section('content_section', [
			'label' => 'محتوا',
			'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
		]);

		$this->add_control('title', [
			'label' => 'عنوان اصلی',
			'type' => \Elementor\Controls_Manager::TEXT,
			'default' => 'تجربه‌ای متفاوت با محصولات ما...',
		]);

		$this->add_control('description', [
			'label' => 'توضیحات',
			'type' => \Elementor\Controls_Manager::TEXTAREA,
			'default' => 'ترکیبی از طراحی زیبا، سرعت و عملکرد بی‌نظیر',
		]);

		$this->add_control('badge_text', [
			'label' => 'متن لیبل (مثل Snapp Pay)',
			'type' => \Elementor\Controls_Manager::TEXT,
			'default' => 'Snapp Pay 💳',
		]);

		$this->add_control('banner_image', [
			'label' => 'تصویر محصول',
			'type' => \Elementor\Controls_Manager::MEDIA,
			'default' => [
				'url' => \Elementor\Utils::get_placeholder_image_src(),
			],
		]);

		$this->add_control('banner_link', [
			'label' => 'لینک بنر',
			'type' => \Elementor\Controls_Manager::URL,
		]);

		$this->end_controls_section();

		// ================= Style =================
		$this->start_controls_section('style_section', [
			'label' => 'رنگ‌بندی',
			'tab' => \Elementor\Controls_Manager::TAB_STYLE,
		]);

		$this->add_control('bg_gradient_start', [
			'label' => 'رنگ شروع گرادیانت',
			'type' => \Elementor\Controls_Manager::COLOR,
			'default' => '#0a1440',
			'selectors' => [
				'{{WRAPPER}} .tno-promo-banner' => '--bg-start: {{VALUE}};',
			],
		]);

		$this->add_control('bg_gradient_end', [
			'label' => 'رنگ پایان گرادیانت',
			'type' => \Elementor\Controls_Manager::COLOR,
			'default' => '#132878',
			'selectors' => [
				'{{WRAPPER}} .tno-promo-banner' => '--bg-end: {{VALUE}};',
			],
		]);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		
		if ( ! empty( $settings['banner_link']['url'] ) ) {
			$this->add_link_attributes( 'banner_wrapper', $settings['banner_link'] );
		}
		
		$wrapper_tag = ! empty( $settings['banner_link']['url'] ) ? 'a' : 'div';

		// Light backgrounds need dark text: titles/descriptions are white by default.
		$bg_start = '';
		if ( ! empty( $settings['bg_gradient_start'] ) ) {
			$bg_start = is_array( $settings['bg_gradient_start'] )
				? (string) ( $settings['bg_gradient_start']['value'] ?? '' )
				: (string) $settings['bg_gradient_start'];
		}
		$banner_classes = 'tno-promo-banner';
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $bg_start ) ) {
			$hex = ltrim( $bg_start, '#' );
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			$r = hexdec( substr( $hex, 0, 2 ) );
			$g = hexdec( substr( $hex, 2, 2 ) );
			$b = hexdec( substr( $hex, 4, 2 ) );
			// Perceived luminance (sRGB): above .68 is a light surface.
			$luminance = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;
			if ( $luminance > 0.68 ) {
				$banner_classes .= ' is-light';
			}
		}
		?>
		<<?php echo $wrapper_tag; ?> class="<?php echo esc_attr( $banner_classes ); ?>" <?php echo $this->get_render_attribute_string( 'banner_wrapper' ); ?>>
			
			<?php if ( ! empty( $settings['badge_text'] ) ) : ?>
				<div class="tno-promo-badge"><?php echo esc_html( $settings['badge_text'] ); ?></div>
			<?php endif; ?>

			<div class="tno-promo-content">
				<h3 class="tno-promo-title"><?php echo esc_html( $settings['title'] ); ?></h3>
				<?php if ( ! empty( $settings['description'] ) ) : ?>
					<p class="tno-promo-desc"><?php echo wp_kses_post( $settings['description'] ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $settings['banner_image']['url'] ) ) : ?>
				<div class="tno-promo-image">
					<?php echo tno_image( $settings['banner_image'], [ 'sizes' => '160px', 'alt' => \Elementor\Control_Media::get_image_alt( $settings['banner_image'] ), 'natural' => true ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>

		</<?php echo $wrapper_tag; ?>>
		<?php
	}
}