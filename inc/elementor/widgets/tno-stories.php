<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم به فایل
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;

/**
 * Trendino Interactive Stories Carousel & Fullscreen Lightbox Widget.
 */
class Elementor_TNO_Stories_Widget extends \TNO_Widget_Base {

	public function get_name() {
		return 'tno_stories';
	}

	public function get_title() {
		return 'استوریهای ترندینو';
	}

	public function get_icon() {
		return 'eicon-slider-push';
	}

	public function get_categories() {
		return array( 'trendino' );
	}

	public function get_style_depends() {
		return array( 'tno-stories-style' );
	}

	public function get_script_depends() {
		return array( 'tno-stories-script' );
	}

	protected function register_controls() {

		/* =========================================================
		 * TAB: CONTENT - STORIES LIST
		 * ========================================================= */
		$this->start_controls_section(
			'content_section',
			array(
				'label' => 'لیست استوری‌ها',
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'story_title',
			array(
				'label'       => 'عنوان استوری',
				'type'        => Controls_Manager::TEXT,
				'default'     => 'گوشی موبایل آیفون ۱۷',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'story_image',
			array(
				'label'   => 'تصویر دایره‌ای (بند انگشتی اسلایدر)',
				'type'    => Controls_Manager::MEDIA,
				'default' => array(
					'url' => Utils::get_placeholder_image_src(),
				),
			)
		);

		$repeater->add_control(
			'story_media_type',
			array(
				'label'   => 'نوع محتوای تمام‌صفحه',
				'type'    => Controls_Manager::SELECT,
				'default' => 'image',
				'options' => array(
					'image' => 'تصویر',
					'video' => 'ویدیو (MP4)',
				),
			)
		);

		$repeater->add_control(
			'story_slide_image',
			array(
				'label'       => 'تصویر تمام‌صفحه استوری',
				'type'        => Controls_Manager::MEDIA,
				'description' => 'در صورت خالی بودن، تصویر دایره‌ای نمایش داده می‌شود.',
				'condition'   => array( 'story_media_type' => 'image' ),
			)
		);

		$repeater->add_control(
			'story_video',
			array(
				'label'      => 'ویدیو استوری',
				'type'       => Controls_Manager::MEDIA,
				'media_type' => 'video',
				'condition'  => array( 'story_media_type' => 'video' ),
			)
		);

		$repeater->add_control(
			'story_video_poster',
			array(
				'label'       => 'تصویر کاور / پیش‌نمایش ویدیو',
				'type'        => Controls_Manager::MEDIA,
				'description' => 'در کارت‌های کناری پیش‌نمایش استوری نمایش داده می‌شود.',
				'condition'   => array( 'story_media_type' => 'video' ),
			)
		);

		$repeater->add_control(
			'story_duration',
			array(
				'label'     => 'مدت زمان نمایش تصویر (ثانیه)',
				'type'      => Controls_Manager::NUMBER,
				'default'   => 6,
				'min'       => 2,
				'max'       => 60,
				'condition' => array( 'story_media_type' => 'image' ),
			)
		);

		$repeater->add_control(
			'story_likes',
			array(
				'label'   => 'تعداد لایک اولیه',
				'type'    => Controls_Manager::NUMBER,
				'default' => 5948,
				'min'     => 0,
			)
		);

		$repeater->add_control(
			'story_shares',
			array(
				'label'   => 'تعداد اشتراک‌گذاری اولیه',
				'type'    => Controls_Manager::NUMBER,
				'default' => 5948,
				'min'     => 0,
			)
		);

		$repeater->add_control(
			'story_seed_comments',
			array(
				'label'       => 'کامنت‌های اولیه (اختیاری)',
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'description' => 'هر نظر در یک خط با فرمت: نام | تاریخ | متن نظر',
				'default'     => "سید محمد حسین امیری | ۲۳ خرداد ۱۴۰۵ | همه چیز به موقع و عالی بود، کیفیت و جزئیات محصول دقیقاً مطابق توضیحات است.\nعلی رضایی | ۲۴ خرداد ۱۴۰۵ | تجربه بسیار خوبی از خرید و بررسی این محصول داشتم و پیشنهاد می‌کنم.\nرضا حکمتی نسب | ۲۲ خرداد ۱۴۰۵ | اطلاعات ارائه‌شده در استوری بسیار کامل و کاربردی بود.",
			)
		);

		$repeater->add_control(
			'story_link',
			array(
				'label'       => 'لینک اشتراک‌گذاری / محصول (اختیاری)',
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://trendino.ir/product/...',
			)
		);

		$this->add_control(
			'stories_list',
			array(
				'label'       => 'استوری‌ها',
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ story_title }}}',
				'default'     => array(
					array( 'story_title' => 'لپتاپ' ),
					array( 'story_title' => 'اسپیکر' ),
					array( 'story_title' => 'لپتاپ' ),
					array( 'story_title' => 'اسپیکر' ),
					array( 'story_title' => 'لپتاپ' ),
					array( 'story_title' => 'اسپیکر' ),
					array( 'story_title' => 'لپتاپ' ),
					array( 'story_title' => 'اسپیکر' ),
				),
			)
		);

		$this->end_controls_section();

		/* =========================================================
		 * TAB: STYLE - SLIDER & RING
		 * ========================================================= */
		$this->start_controls_section(
			'style_section',
			array(
				'label' => 'استایل اسلایدر و دایره‌ها',
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'circle_size',
			array(
				'label'     => 'اندازه دایره استوری',
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 56, 'max' => 120 ) ),
				'default'   => array( 'size' => 78 ),
				'selectors' => array(
					'{{WRAPPER}} .tno-story-item__ring' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'items_gap',
			array(
				'label'     => 'فاصله بین استوری‌ها',
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 6, 'max' => 40 ) ),
				'default'   => array( 'size' => 16 ),
				'selectors' => array(
					'{{WRAPPER}} .tno-stories-track' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'ring_color_top',
			array(
				'label'     => 'رنگ حلقه استوری (بالا)',
				'type'      => Controls_Manager::COLOR,
				'default'   => '#E81327',
				'selectors' => array( '{{WRAPPER}} .tno-stories-wrap' => '--tno-story-ring-1: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ring_color_bottom',
			array(
				'label'     => 'رنگ حلقه استوری (پایین)',
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9D000F',
				'selectors' => array( '{{WRAPPER}} .tno-stories-wrap' => '--tno-story-ring-2: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => 'رنگ عنوان',
				'type'      => Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => array( '{{WRAPPER}} .tno-story-item__title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_active_color',
			array(
				'label'     => 'رنگ عنوان (هاور / فعال)',
				'type'      => Controls_Manager::COLOR,
				'default'   => '#03255C',
				'selectors' => array(
					'{{WRAPPER}} .tno-story-item:hover .tno-story-item__title'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .tno-story-item.is-active .tno-story-item__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => 'تایپوگرافی عنوان',
				'selector' => '{{WRAPPER}} .tno-story-item__title',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$raw_list = $settings['stories_list'] ?? array();
		if ( empty( $raw_list ) ) {
			return;
		}

		$widget_id    = $this->get_id();
		$stories_data = array();

		foreach ( $raw_list as $idx => $item ) {
			$rep_id       = ! empty( $item['_id'] ) ? $item['_id'] : (string) $idx;
			$story_key    = sanitize_key( 'tno_st_' . $widget_id . '_' . $rep_id );
			$saved_state  = function_exists( 'tno_stories_get_saved_state' )
				? tno_stories_get_saved_state( $story_key )
				: array( 'likes_delta' => 0, 'shares_delta' => 0, 'comments' => array() );

			$thumb_url    = ! empty( $item['story_image']['url'] ) ? $item['story_image']['url'] : Utils::get_placeholder_image_src();
			$media_type   = ( $item['story_media_type'] ?? 'image' ) === 'video' ? 'video' : 'image';
			$video_url    = ! empty( $item['story_video']['url'] ) ? $item['story_video']['url'] : '';
			$slide_img    = '';

			if ( $media_type === 'video' ) {
				$slide_img = ! empty( $item['story_video_poster']['url'] ) ? $item['story_video_poster']['url'] : $thumb_url;
			} else {
				$slide_img = ! empty( $item['story_slide_image']['url'] ) ? $item['story_slide_image']['url'] : $thumb_url;
			}

			$seed_comments = function_exists( 'tno_stories_parse_seed_comments' )
				? tno_stories_parse_seed_comments( (string) ( $item['story_seed_comments'] ?? '' ) )
				: array();

			$all_comments = array_merge( $saved_state['comments'], $seed_comments );
			$likes_total  = max( 0, (int) ( $item['story_likes'] ?? 0 ) + $saved_state['likes_delta'] );
			$shares_total = max( 0, (int) ( $item['story_shares'] ?? 0 ) + $saved_state['shares_delta'] );

			$stories_data[] = array(
				'key'       => $story_key,
				'title'     => (string) ( $item['story_title'] ?? '' ),
				'thumb'     => tno_own_url( (string) $thumb_url ),
				'media'     => array( 'id' => $item['story_image']['id'] ?? 0, 'url' => $thumb_url ),
				'mediaType' => $media_type,
				'image'     => tno_perf( 'webp' ) ? tno_perf_swap( tno_own_url( (string) $slide_img ) ) : tno_own_url( (string) $slide_img ),
				'video'     => (string) $video_url,
				'duration'  => max( 2, (int) ( $item['story_duration'] ?? 6 ) ),
				'likes'     => $likes_total,
				'shares'    => $shares_total,
				'comments'  => $all_comments,
				'link'      => (string) ( $item['story_link']['url'] ?? get_permalink() ),
			);
		}
		?>
		<div class="tno-stories-wrap" dir="rtl" data-tno-stories-widget="1">
			<div class="tno-stories-viewport" data-stories-viewport="1">
				<div class="tno-stories-track" data-stories-track="1">
					<?php foreach ( $stories_data as $i => $st ) : ?>
						<button
							type="button"
							class="tno-story-item"
							data-open-story="<?php echo esc_attr( (string) $i ); ?>"
							aria-label="<?php echo esc_attr( $st['title'] ); ?>"
						>
							<span class="tno-story-item__ring">
								<span class="tno-story-item__inner">
									<?php echo tno_image( $st['media'], array( 'sizes' => '80px', 'alt' => $st['title'], 'eager' => $i < 6 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</span>
							<span class="tno-story-item__title"><?php echo esc_html( $st['title'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>

			<script type="application/json" class="tno-stories-json"><?php echo wp_json_encode( array_map( static fn( array $st ): array => array_diff_key( $st, array( 'media' => 1 ) ), $stories_data ) ); ?></script>
		</div>
		<?php
	}
}
