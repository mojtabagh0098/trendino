<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TNO_CHECKOUT_OPTION_KEY = 'tno_checkout_settings';

/**
 * Default values for all customizable checkout & thank-you elements.
 *
 * @return array<string, mixed>
 */
function tno_checkout_default_settings(): array {
	return [
		// Delivery schedule
		'enable_delivery_schedule' => 1,
		'delivery_start_offset'    => 1,
		'delivery_days_count'      => 6,
		'delivery_time_slots'      => "ساعت ۹ تا ۱۱\nساعت ۱۱ تا ۱۳\nساعت ۱۳ تا ۱۵",

		// Payment step
		'coupon_title'             => 'کد تخفیف',
		'coupon_desc'              => 'کد تخفیف خود را وارد کنید تا تخفیف روی سفارش شما اعمال شود !',
		'coupon_placeholder'       => 'Discount 20%',
		'invoice_notice_enabled'   => 1,
		'invoice_notice_text'      => 'برای دریافت فاکتور به حساب کاربری بروید.',
		'installment_gateway_id'   => 'snapppay',
		'installment_count'        => 4,

		// Thank-you: Success
		'success_subtitle'         => 'جهت دریافت جزئیات بیشتر لطفاً ایمیل یا پیامک خود را بررسی کنید',
		'invoice_btn_enabled'      => 1,
		'invoice_btn_label'        => 'دریافت فاکتور',
		'invoice_btn_url'          => '', // Empty = the invoice of the theme
		'home_btn_label'           => 'بازگشت به صفحه اصلی',

		// Next-purchase coupon ticket
		'coupon_ticket_enabled'    => 1,
		'coupon_ticket_wc_id'      => 0, // Optional: bind to an actual WC coupon
		'coupon_ticket_percent'    => '۴۰%',
		'coupon_ticket_label'      => 'کوپن تخفیف خرید بعدی شما',
		'coupon_ticket_code'       => '@Discount',

		// Thank-you: Failed
		'failed_subtitle'          => 'لطفا سفارش خودرا چک کرده و دوباره تلاش کنید',
		'retry_link_enabled'       => 1,

		// Social cards on thank-you page
		'social_section_enabled'   => 1,
		'social_section_title'     => 'ما در شبکه های اجتماعی دنبال کنید',
		'social_bale_enabled'      => 1,
		'social_bale_label'        => 'بله',
		'social_bale_url'          => '#',
		'social_instagram_enabled' => 1,
		'social_instagram_label'   => 'اینستاگرام',
		'social_instagram_url'     => '#',
		'social_telegram_enabled'  => 1,
		'social_telegram_label'    => 'تلگرام',
		'social_telegram_url'      => '#',
	];
}

/**
 * Retrieve all checkout settings merged with defaults.
 *
 * @return array<string, mixed>
 */
function tno_get_checkout_settings(): array {
	$saved = get_option( TNO_CHECKOUT_OPTION_KEY, [] );
	if ( ! is_array( $saved ) ) {
		$saved = [];
	}
	return wp_parse_args( $saved, tno_checkout_default_settings() );
}

/**
 * Retrieve a single checkout setting key.
 *
 * @param mixed $fallback
 * @return mixed
 */
function tno_get_checkout_option( string $key, $fallback = null ) {
	$settings = tno_get_checkout_settings();
	if ( array_key_exists( $key, $settings ) ) {
		return $settings[ $key ];
	}
	return $fallback;
}

/** Section of tno_settings_schema(). The values stay in the option above. */
function tno_checkout_settings_section(): array {
	$defaults = tno_checkout_default_settings();
	$coupons  = [ 0 => 'کد و مقدار را خودم می‌نویسم' ];
	$ids      = get_posts( [ 'post_type' => 'shop_coupon', 'post_status' => 'publish', 'posts_per_page' => 100, 'fields' => 'ids', 'no_found_rows' => true ] );
	// A chosen coupon stays in the list, also when it is an old one.
	foreach ( array_unique( array_filter( [ (int) tno_get_checkout_option( 'coupon_ticket_wc_id', 0 ), ...$ids ] ) ) as $id ) {
		$coupons[ $id ] = get_post_field( 'post_title', $id, 'raw' ) ?: 'کوپن حذف‌شده';
	}

	$schedule = [ 'enable_delivery_schedule' => [ '1' ] ];
	$ticket   = [ 'coupon_ticket_enabled' => [ '1' ] ];
	$socials  = [ 'social_section_enabled' => [ '1' ] ];
	$groups   = [
		'زمان ارسال' => [
			'enable_delivery_schedule' => [ 'label' => 'انتخاب روز و ساعت ارسال توسط مشتری', 'type' => 'checkbox' ],
			'delivery_start_offset'    => [ 'label' => 'شروع از چند روز بعد', 'type' => 'number', 'min' => 0, 'max' => 14, 'description' => '۰ = امروز، ۱ = فردا.', 'when' => $schedule ],
			'delivery_days_count'      => [ 'label' => 'تعداد روزهای قابل انتخاب', 'type' => 'number', 'min' => 1, 'max' => 14, 'when' => $schedule ],
			'delivery_time_slots'      => [ 'label' => 'بازه‌های ساعتی', 'type' => 'textarea', 'description' => 'هر خط یک بازه.', 'when' => $schedule ],
		],
		'مرحله پرداخت و کد تخفیف' => [
			'coupon_title'           => [ 'label' => 'عنوان بخش کد تخفیف', 'type' => 'text' ],
			'coupon_placeholder'     => [ 'label' => 'متن راهنمای داخل کادر کد', 'type' => 'text', 'ltr' => true ],
			'coupon_desc'            => [ 'label' => 'توضیح بخش کد تخفیف', 'type' => 'text', 'wide' => true ],
			'invoice_notice_enabled' => [ 'label' => 'یادآوری دریافت فاکتور کنار خلاصه خرید', 'type' => 'checkbox' ],
			'invoice_notice_text'    => [ 'label' => 'متن یادآوری فاکتور', 'type' => 'text', 'wide' => true, 'when' => [ 'invoice_notice_enabled' => [ '1' ] ] ],
			'installment_gateway_id' => [ 'label' => 'شناسه درگاه قسطی', 'type' => 'text', 'ltr' => true, 'description' => 'کنار درگاهی که شناسه‌اش این عبارت را دارد (مثلاً snapppay) مبلغ هر قسط نوشته می‌شود.' ],
			'installment_count'      => [ 'label' => 'تعداد اقساط', 'type' => 'number', 'min' => 2, 'max' => 24 ],
		],
		'کوپن خرید بعدی (صفحه خرید موفق)' => [
			'coupon_ticket_enabled' => [ 'label' => 'نمایش بلیط کوپن بعد از خرید موفق', 'type' => 'checkbox' ],
			'coupon_ticket_wc_id'   => [ 'label' => 'کوپن ووکامرس', 'type' => 'select', 'choices' => $coupons, 'description' => 'با انتخاب کوپن، کد و مقدار تخفیف از خود آن خوانده می‌شود.', 'when' => $ticket ],
			'coupon_ticket_label'   => [ 'label' => 'متن داخل بلیط', 'type' => 'text', 'when' => $ticket ],
			'coupon_ticket_percent' => [ 'label' => 'مقدار تخفیف', 'type' => 'text', 'when' => $ticket + [ 'coupon_ticket_wc_id' => [ '0' ] ] ],
			'coupon_ticket_code'    => [ 'label' => 'کد تخفیف', 'type' => 'text', 'ltr' => true, 'description' => 'همین کد باید در ووکامرس ساخته شده باشد؛ وگرنه بلیط فقط به مدیر نشان داده می‌شود.', 'when' => $ticket + [ 'coupon_ticket_wc_id' => [ '0' ] ] ],
		],
		'صفحه نتیجه خرید' => [
			'success_subtitle'    => [ 'label' => 'متن زیر عنوان خرید موفق', 'type' => 'text', 'wide' => true ],
			'failed_subtitle'     => [ 'label' => 'متن زیر عنوان خرید ناموفق', 'type' => 'text', 'wide' => true ],
			'retry_link_enabled'  => [ 'label' => 'امکان پرداخت دوباره همان سفارش بعد از خرید ناموفق', 'type' => 'checkbox' ],
			'invoice_btn_enabled' => [ 'label' => 'دکمه دریافت فاکتور', 'type' => 'checkbox' ],
			'invoice_btn_label'   => [ 'label' => 'عنوان دکمه فاکتور', 'type' => 'text', 'when' => [ 'invoice_btn_enabled' => [ '1' ] ] ],
			'home_btn_label'      => [ 'label' => 'عنوان دکمه بازگشت', 'type' => 'text' ],
			'invoice_btn_url'     => [ 'label' => 'نشانی فاکتور دیگر', 'type' => 'url', 'wide' => true, 'placeholder' => 'https://example.com/invoice/{order_id}', 'description' => 'فقط اگر فاکتور را افزونه دیگری می‌سازد؛ {order_id} شماره سفارش می‌شود. خالی = فاکتور خود قالب. در صفحه جزئیات سفارش هم همین استفاده می‌شود.' ],
		],
		'شبکه‌های اجتماعی (صفحه خرید موفق)' => [
			'social_section_enabled' => [ 'label' => 'نمایش کارت‌های شبکه‌های اجتماعی', 'type' => 'checkbox' ],
			'social_section_title'   => [ 'label' => 'عنوان این بخش', 'type' => 'text', 'wide' => true, 'when' => $socials ],
		],
	];
	foreach ( [ 'bale' => 'بله', 'instagram' => 'اینستاگرام', 'telegram' => 'تلگرام' ] as $slug => $name ) {
		$on = $socials + [ "social_{$slug}_enabled" => [ '1' ] ];
		$groups['شبکه‌های اجتماعی (صفحه خرید موفق)'] += [
			"social_{$slug}_enabled" => [ 'label' => "کارت $name", 'type' => 'checkbox', 'when' => $socials ],
			"social_{$slug}_label"   => [ 'label' => "نام روی کارت $name", 'type' => 'text', 'when' => $on ],
			"social_{$slug}_url"     => [ 'label' => "لینک $name", 'type' => 'url', 'when' => $on ],
		];
	}
	foreach ( $groups as &$fields ) {
		foreach ( $fields as $key => &$field ) {
			$field['default'] = $defaults[ $key ];
		}
		unset( $field );
	}
	unset( $fields );

	return [
		'title'       => 'تسویه حساب و کوپن',
		'icon'        => 'dashicons-cart',
		'description' => 'زمان ارسال، کد تخفیف، کوپن خرید بعدی و صفحه نتیجه خرید.',
		'store'       => TNO_CHECKOUT_OPTION_KEY,
		'groups'      => $groups,
	];
}

/** These settings had their own page; its address still works. admin_menu runs before WordPress refuses an unknown page. */
add_action( 'admin_menu', function (): void {
	if ( 'tno-checkout-settings' === ( $_GET['page'] ?? '' ) && current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=tno-settings&tab=checkout' ) );
		exit;
	}
} );
