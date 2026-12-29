<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * افزودن دستهبندی جدید به المنتور
 */
function tno_add_elementor_widget_categories( $elements_manager ) {
	$elements_manager->add_category(
		'trendino',
		[
			'title' => 'Trendino',
			'icon'  => 'fa fa-plug',
		]
	);
}
add_action( 'elementor/elements/categories_registered', 'tno_add_elementor_widget_categories', 99 );

/**
 * ثبت ویجتهاالمنتور برای قالب
 */
function tno_register_elementor_widgets( $widgets_manager ) {

	// 1. فراخوانی فایلهای حاوی کلاس ویجتها
	require_once( get_template_directory() . '/inc/elementor/class-tno-widget-base.php' );
	require_once( get_template_directory() . '/inc/elementor/trait-tno-rows.php' );
	require_once( get_template_directory() . '/inc/elementor/trait-tno-ticker.php' );
	require_once( get_template_directory() . '/inc/elementor/trait-tno-query.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-box-title.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-stories.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-hero.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-categories.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-flash-deal.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-carousel.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-best-sellers.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-promo-banner.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-section-header.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-taste-box.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-articles.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-archive-plp.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-page-intro.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-faq.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-about-stats.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-about-timeline.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-about-team.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-about-testimonials.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-contact-cards.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-support-banner.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-social-cards.php' );
	require_once( get_template_directory() . '/inc/elementor/widgets/tno-policy-card.php' );


	// 2. ثبت (Register) کردن ویجتها در المنتور
	$widgets_manager->register( new \Elementor_TNO_Box_Title_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Stories_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Hero_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Categories_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Flash_Deal_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Carousel_Widget() );
	$widgets_manager->register( new \Elementor_Trendino_Products_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Promo_Banner_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Section_Header_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Taste_Box_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Articles_Widget() );
	$widgets_manager->register( new \Elementor_TNO_PLP_Categories_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Archive_Products_Widget() );
	$widgets_manager->register( new \Elementor_TNO_Category_SEO_Widget() );
	$widgets_manager->register( new \TNO_Widget_Page_Intro() );
	$widgets_manager->register( new \TNO_Widget_FAQ() );
	$widgets_manager->register( new \TNO_Widget_About_Stats() );
	$widgets_manager->register( new \TNO_Widget_About_Timeline() );
	$widgets_manager->register( new \TNO_Widget_About_Team() );
	$widgets_manager->register( new \TNO_Widget_About_Testimonials() );
	$widgets_manager->register( new \TNO_Widget_Contact_Cards() );
	$widgets_manager->register( new \TNO_Widget_Support_Banner() );
	$widgets_manager->register( new \TNO_Widget_Social_Cards() );
	$widgets_manager->register( new \TNO_Widget_Policy_Card() );
	

}

/**
 * افزودن گروه فونت اختصاصی قالب به المنتور
 */
add_filter( 'elementor/fonts/groups', function ( array $font_groups ): array {
	return array_merge(
		array( 'trendino_fonts' => 'فونت‌های ترندینو' ),
		$font_groups
	);
} );

/**
 * ثبت فونت‌های rokh و yekanbakh در لیست انتخاب فونت تایپوگرافی المنتور
 */
add_filter( 'elementor/fonts/additional_fonts', function ( array $additional_fonts ): array {
	$additional_fonts['rokh']      = 'trendino_fonts';
	$additional_fonts['yekanbakh'] = 'trendino_fonts';
	return $additional_fonts;
} );

/**
 * آیکون‌های طرح ترندینو در پنجره انتخاب آیکون المنتور
 */
add_filter( 'elementor/icons_manager/additional_tabs', function ( array $tabs ): array {
	$file = '/assets/css/tno-icons.css';

	$tabs['tno-icons'] = array(
		'name'          => 'tno-icons',
		'label'         => 'آیکون‌های ترندینو',
		'url'           => get_template_directory_uri() . $file,
		'prefix'        => 'tnoi-',
		'displayPrefix' => 'tnoi',
		'labelIcon'     => 'eicon-star',
		'ver'           => (string) filemtime( get_template_directory() . $file ),
		'native'        => true,
		'icons'         => array( 'clock', 'phone', 'map', 'pin', 'chat', 'question', 'user', 'heart', 'bag', 'package', 'truck', 'check', 'star', 'gift', 'headset', 'shield', 'envelope', 'card', 'return', 'percent', 'telegram', 'instagram', 'whatsapp' ),
	);
	return $tabs;
} );

// کنترل جستجو و انتخاب محصول، نوشته، دسته و ...
add_action( 'elementor/controls/register', function ( $controls_manager ) {
	require_once get_template_directory() . '/inc/elementor/class-tno-control-query.php';
	$controls_manager->register( new \TNO_Control_Query() );
} );

// استفاده از هوک استاندارد المنتور برای ثبت ویجت
add_action( 'elementor/widgets/register', 'tno_register_elementor_widgets' );

// add_action('elementor/editor/after_enqueue_styles', function () {
//     wp_enqueue_style(
//         'theme-style',
//         get_stylesheet_uri()
//     );
// });