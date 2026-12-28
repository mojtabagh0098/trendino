<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Elementor_TNO_Taste_Box_Widget extends \Elementor\Widget_Base {

	public function get_name() { return 'tno_taste_box'; }
	public function get_title() { return 'باکس سلیقه (ترندینو)'; }
	public function get_icon() { return 'eicon-gallery-grid'; }
	public function get_categories() { return [ 'trendino' ]; }

	protected function register_controls() {
		// ================= Content =================
		$this->start_controls_section('content_section', [
			'label' => 'محتوای متنی و لینک',
			'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
		]);

		$this->add_control('highlight_text', [
			'label' => 'متن رنگی (مثال: گوشی موبایل)',
			'type' => \Elementor\Controls_Manager::TEXT,
			'default' => 'گوشی موبایل',
		]);

		$this->add_control('normal_text_1', [
			'label' => 'متن معمولی ۱ (مثال: براساس)',
			'type' => \Elementor\Controls_Manager::TEXT,
			'default' => 'براساس',
		]);

		$this->add_control('normal_text_2', [
			'label' => 'متن معمولی ۲ (خط دوم)',
			'type' => \Elementor\Controls_Manager::TEXT,
			'default' => 'سلیقه شما',
		]);

		$this->add_control('box_link', [
			'label' => 'لینک کل باکس',
			'type' => \Elementor\Controls_Manager::URL,
			'placeholder' => 'https://...',
		]);

		$this->end_controls_section();

		// ================= Images =================
		$this->start_controls_section('images_section', [
			'label' => 'تصاویر',
			'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
		]);

		$this->add_control('main_image', [
			'label' => 'تصویر اصلی (داخل باکس متنی)',
			'type' => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ],
		]);

		$this->end_controls_section();

		// ================= Hover Product Cards =================
		$this->start_controls_section('products_section', [
			'label' => 'کارت محصول (هاور)',
			'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
		]);

		$this->add_control('products_note', [
			'type' => \Elementor\Controls_Manager::RAW_HTML,
			'raw' => 'برای هر کارت تصویری یک محصول ووکامرس انتخاب کنید؛ تصویر، عنوان، قیمت و درصد تخفیف از خود محصول خوانده می‌شود و با هاور روی کارت، کارت محصول بالای باکس نمایش داده می‌شود.',
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
		]);

		$this->add_control('grid_product_1', [
			'label' => 'محصول کارت ۱ (بالا چپ)',
			'type' => \Elementor\Controls_Manager::SELECT2,
			'options' => $this->get_product_choices(),
			'label_block' => true,
			'multiple' => false,
		]);

		$this->add_control('grid_product_2', [
			'label' => 'محصول کارت ۲ (پایین راست)',
			'type' => \Elementor\Controls_Manager::SELECT2,
			'options' => $this->get_product_choices(),
			'label_block' => true,
			'multiple' => false,
		]);

		$this->add_control('grid_product_3', [
			'label' => 'محصول کارت ۳ (پایین چپ)',
			'type' => \Elementor\Controls_Manager::SELECT2,
			'options' => $this->get_product_choices(),
			'label_block' => true,
			'multiple' => false,
		]);

		$this->end_controls_section();

		// ================= Style =================
		$this->start_controls_section('style_section', [
			'label' => 'رنگ‌بندی',
			'tab' => \Elementor\Controls_Manager::TAB_STYLE,
		]);

		$this->add_control('highlight_color', [
			'label' => 'رنگ متن متمایز',
			'type' => \Elementor\Controls_Manager::COLOR,
			'default' => '#ef394e',
			'selectors' => [
				'{{WRAPPER}} .tno-tb-highlight' => 'color: {{VALUE}};',
			],
		]);

		$this->add_control('text_color', [
			'label' => 'رنگ متن معمولی',
			'type' => \Elementor\Controls_Manager::COLOR,
			'default' => '#333333',
			'selectors' => [
				'{{WRAPPER}} .tno-tb-title' => 'color: {{VALUE}};',
			],
		]);

		$this->add_control('text_box_bg', [
			'label' => 'پس‌زمینه باکس متنی',
			'type' => \Elementor\Controls_Manager::COLOR,
			'default' => '#f5f5f5',
			'selectors' => [
				'{{WRAPPER}} .tno-tb-text-cell' => 'background-color: {{VALUE}};',
			],
		]);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'title_typography',
				'label' => 'تایپوگرافی',
				'selector' => '{{WRAPPER}} .tno-tb-title',
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		
		if ( ! empty( $settings['box_link']['url'] ) ) {
			$this->add_link_attributes( 'wrapper_link', $settings['box_link'] );
		}
		$wrapper_tag = ! empty( $settings['box_link']['url'] ) ? 'a' : 'div';
		?>
		<<?php echo $wrapper_tag; ?> class="tno-taste-box-wrapper" <?php echo $this->get_render_attribute_string( 'wrapper_link' ); ?>>
			<div class="tno-tb-grid">
				
				<!-- Cell 1: Text Box (Top Right in RTL) -->
				<div class="tno-tb-cell tno-tb-text-cell">
					<div class="tno-tb-title">
						<span class="tno-tb-highlight"><?php echo esc_html( $settings['highlight_text'] ); ?></span> 
						<?php echo esc_html( $settings['normal_text_1'] ); ?>
						<?php echo esc_html( $settings['normal_text_2'] ); ?>
					</div>
					
					<div class="tno-tb-bottom-row">
						<span class="tno-tb-arrow">
							<svg width="18" height="15" viewBox="0 0 18 15" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M18.0006 7.50042C18.0006 7.69933 17.9216 7.8901 17.7809 8.03075C17.6403 8.1714 17.4495 8.25042 17.2506 8.25042L2.5609 8.25042L8.03122 13.7198C8.1009 13.7895 8.15617 13.8722 8.19389 13.9632C8.2316 14.0543 8.25101 14.1519 8.25101 14.2504C8.25101 14.349 8.2316 14.4465 8.19389 14.5376C8.15617 14.6286 8.1009 14.7114 8.03122 14.781C7.96153 14.8507 7.87881 14.906 7.78776 14.9437C7.69672 14.9814 7.59914 15.0008 7.50059 15.0008C7.40204 15.0008 7.30446 14.9814 7.21342 14.9437C7.12237 14.906 7.03965 14.8507 6.96996 14.781L0.219965 8.03104C0.150233 7.96139 0.0949134 7.87867 0.0571702 7.78762C0.019427 7.69657 0 7.59898 0 7.50042C0 7.40186 0.019427 7.30426 0.0571702 7.21321C0.0949134 7.12216 0.150233 7.03945 0.219965 6.96979L6.96996 0.219792C7.1107 0.0790615 7.30157 -1.48284e-09 7.50059 0C7.69961 1.48284e-09 7.89048 0.0790615 8.03122 0.219792C8.17195 0.360523 8.25101 0.551394 8.25101 0.750417C8.25101 0.94944 8.17195 1.14031 8.03122 1.28104L2.5609 6.75042L17.2506 6.75042C17.4495 6.75042 17.6403 6.82943 17.7809 6.97009C17.9216 7.11074 18.0006 7.3015 18.0006 7.50042Z" fill="black"/>
							</svg>
						</span>
						<?php if ( ! empty( $settings['main_image']['url'] ) ) : ?>
							<?php
							list( $main_img_width, $main_img_height ) = $this->get_image_dimensions( $settings['main_image'] );
							?>
							<img src="<?php echo esc_url( $settings['main_image']['url'] ); ?>" class="tno-tb-main-img" width="<?php echo esc_attr( $main_img_width ); ?>" height="<?php echo esc_attr( $main_img_height ); ?>" alt="Product" loading="lazy" decoding="async">
						<?php endif; ?>
					</div>
				</div>

				<!-- Cells 2-4: product cards (hover card) or plain grid images -->
				<?php
				$grid_cells = array(
					1 => array( 'image' => 'grid_image_1', 'product' => 'grid_product_1', 'alt' => 'Grid Image 1' ),
					2 => array( 'image' => 'grid_image_2', 'product' => 'grid_product_2', 'alt' => 'Grid Image 2' ),
					3 => array( 'image' => 'grid_image_3', 'product' => 'grid_product_3', 'alt' => 'Grid Image 3' ),
				);
				foreach ( $grid_cells as $grid_cell ) :
					$product_id = ! empty( $settings[ $grid_cell['product'] ] ) ? absint( $settings[ $grid_cell['product'] ] ) : 0;
					$product    = ( $product_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : false;

					if ( $product ) {
						echo $this->render_product_cell( $product, 'a' === $wrapper_tag ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						continue;
					}
					?>
					<?php
					// No product selected: keep the image an older version of this widget may have saved.
					$fallback_url = ! empty( $settings[ $grid_cell['image'] ]['url'] )
						? $settings[ $grid_cell['image'] ]['url']
						: \Elementor\Utils::get_placeholder_image_src();
					?>
					<div class="tno-tb-cell tno-tb-img-cell">
						<img src="<?php echo esc_url( $fallback_url ); ?>" alt="<?php echo esc_attr( $grid_cell['alt'] ); ?>">
					</div>
				<?php endforeach; ?>

			</div>
		</<?php echo $wrapper_tag; ?>>
		<?php
	}

	/**
	 * Products offered in the "کارت محصول (هاور)" selects (cached for the request).
	 *
	 * @return array<int,string>
	 */
	private function get_product_choices() {
		static $choices = null;
		if ( null !== $choices ) {
			return $choices;
		}
		$choices = array();
		if ( ! function_exists( 'get_posts' ) || ! post_type_exists( 'product' ) ) {
			return $choices;
		}
		$ids = get_posts( array(
			'post_type'        => 'product',
			'post_status'      => 'publish',
			'posts_per_page'   => 300,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		) );
		foreach ( $ids as $id ) {
			$choices[ $id ] = get_the_title( $id );
		}
		return $choices;
	}

	/**
	 * Format a price with Persian digits.
	 */
	private function format_price_amount( $amount ) {
		$formatted = number_format( (float) $amount );
		return function_exists( 'tno_fa_num' ) ? tno_fa_num( $formatted ) : $formatted;
	}

	/**
	 * A grid cell backed by a WooCommerce product, including the hover product card
	 * (title, old price, current price and discount badge) that floats above the box.
	 */
	private function render_product_cell( $product, $wrapper_is_link ) {
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		$price   = (float) $product->get_price();
		$percent = 0;
		if ( $regular > 0 && $sale > 0 && $regular > $sale ) {
			$percent = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
		}

		$name        = $product->get_name();
		$permalink   = $product->get_permalink();
		$image_html  = $product->get_image( 'woocommerce_thumbnail', array( 'alt' => $name ) );
		$percent_txt = function_exists( 'tno_fa_num' ) ? tno_fa_num( $percent ) : (string) $percent;
		$show_old    = $percent > 0 && $regular > 0;

		ob_start();
		?>
		<div class="tno-tb-cell tno-tb-img-cell tno-tb-product-cell">
			<?php if ( $wrapper_is_link ) : ?>
				<span class="tno-tb-product-thumb"><?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<?php else : ?>
				<a class="tno-tb-product-thumb" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $name ); ?>"><?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>

			<div class="tno-tb-pop" role="tooltip">
				<div class="tno-tb-pop__title"><?php echo esc_html( $name ); ?></div>
				<div class="tno-tb-pop__price">
					<?php if ( $show_old ) : ?>
						<del class="tno-tb-pop__old"><?php echo esc_html( $this->format_price_amount( $regular ) ); ?></del>
					<?php endif; ?>
					<div class="tno-tb-pop__row">
						<?php if ( $percent > 0 ) : ?>
							<span class="tno-tb-pop__badge"><?php echo esc_html( $percent_txt . '٪' ); ?></span>
						<?php endif; ?>
						<span class="tno-tb-pop__now"><?php if ( '' === $product->get_price() ) : ?>تماس بگیرید<?php elseif ( tno_is_free( $price ) ) : ?><?php echo esc_html( tno_free_label() ); ?><?php else : ?><?php echo esc_html( $this->format_price_amount( $price ) ); ?><span class="tno-tb-pop__currency">تومان</span><?php endif; ?></span>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Width/height of an image chosen with an Elementor MEDIA control.
	 *
	 * The MEDIA control stores the attachment id (and url), not the dimensions,
	 * so they are read from the attachment; URL-only images are resolved through
	 * the media library or the local file. A neutral fallback guarantees the
	 * rendered <img> always carries width and height attributes.
	 *
	 * @param array $image MEDIA control value.
	 * @return array{0:int,1:int}
	 */
	private function get_image_dimensions( $image ) {
		if ( ! is_array( $image ) ) {
			$image = array();
		}

		// Some Elementor versions already include the dimensions in the value.
		$width  = ! empty( $image['width'] ) ? (int) $image['width'] : 0;
		$height = ! empty( $image['height'] ) ? (int) $image['height'] : 0;

		if ( ( ! $width || ! $height ) && ! empty( $image['id'] ) && function_exists( 'wp_get_attachment_image_src' ) ) {
			$src = wp_get_attachment_image_src( (int) $image['id'], 'full' );
			if ( is_array( $src ) && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
				$width  = (int) $src[1];
				$height = (int) $src[2];
			}
		}

		if ( ( ! $width || ! $height ) && ! empty( $image['url'] ) && function_exists( 'attachment_url_to_postid' ) ) {
			$attachment_id = (int) attachment_url_to_postid( (string) $image['url'] );
			if ( $attachment_id && function_exists( 'wp_get_attachment_image_src' ) ) {
				$src = wp_get_attachment_image_src( $attachment_id, 'full' );
				if ( is_array( $src ) && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
					$width  = (int) $src[1];
					$height = (int) $src[2];
				}
			}
		}

		// File on this server without a media-library record.
		if ( ( ! $width || ! $height ) && ! empty( $image['url'] ) && function_exists( 'getimagesize' ) && function_exists( 'wp_parse_url' ) ) {
			$path = (string) wp_parse_url( (string) $image['url'], PHP_URL_PATH );
			if ( '' !== $path && defined( 'ABSPATH' ) ) {
				$file = rtrim( ABSPATH, '/\\' ) . $path;
				if ( is_readable( $file ) ) {
					$size = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
					if ( is_array( $size ) && ! empty( $size[0] ) && ! empty( $size[1] ) ) {
						$width  = (int) $size[0];
						$height = (int) $size[1];
					}
				}
			}
		}

		// Last resort: never render the image without width/height.
		if ( ! $width || ! $height ) {
			$width  = 164;
			$height = 164;
		}

		return array( $width, $height );
	}
}