<?php
/**
 * Trendino Theme Settings — Tabbed Instant-Switch & AJAX Workspace.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ==========================================================================
   Licence of rtl-theme.com

   What it locks: these settings, the customer club settings and new Trendino widgets in Elementor. The shop itself is
   never locked, so a customer's sales do not stop when the licence cannot be checked.

   The marketplace wants its condition in one file only, with the licence file next to it (inc/RTL_License_*.php).
   ========================================================================== */

/**
 * State of the licence: active, no-loader, no-file or inactive.
 *
 * Asked once per request and never stored: switching the licence off has to work at once.
 */
function tno_license_status(): string {
	static $status = null;
	if ( null !== $status ) {
		return $status;
	}

	$file = __DIR__ . '/RTL_License_2d3758bd234fcc3b.php';

	// build:dev-start -- A copy of the repository has no licence file. tools/build.php takes these lines out.
	if ( ! is_file( $file ) ) {
		$status = 'active';
		return $status;
	}
	// build:dev-end

	if ( ! is_file( $file ) ) {
		$status = 'no-file';
		return $status;
	}
	if ( ! extension_loaded( 'ionCube Loader' ) ) {
		$status = 'no-loader';
		return $status;
	}

	$status = 'inactive';
	try {
		if ( ! class_exists( 'RTL_License_2d3758bd234fcc3b', false ) ) {
			require_once $file;
		}

		// --------------------------------------------------------------------------------------------------- Start RTL License

		$rtlLicenseClassName = 'RTL_License_2d3758bd234fcc3b';

		if (
			class_exists($rtlLicenseClassName, false)
			&& method_exists($rtlLicenseClassName, 'isActive')
		) {
			try {
				$rtlLicenseReflection = new \ReflectionClass($rtlLicenseClassName);
				$rtlLicenseFilePath   = $rtlLicenseReflection->getFileName();

				if (is_string($rtlLicenseFilePath) && is_file($rtlLicenseFilePath)) {
					$rtlLicenseFileHash = @sha1_file($rtlLicenseFilePath);

					if (
						is_string($rtlLicenseFileHash)
						&& hash_equals('7bf6a5d15af82852dc5ee421a66ffcf898c1da12', $rtlLicenseFileHash)
					) {
						$rtlLicenseClass = new $rtlLicenseClassName();

						if ($rtlLicenseClass->{'isActive'}() === true) {
							$status = 'active';
						}
					}
				}
			} catch (\ReflectionException $e) {
				// بررسی لایسنس ناموفق بود.
			}
		}

		// ----------------------------------------------------------------------------------------------------- End RTL License
	} catch ( \Throwable $error ) {
		// A failure inside the licence service must not take the dashboard down.
		$status = 'inactive';
	}
	return $status;
}

function tno_license_active(): bool {
	return 'active' === tno_license_status();
}

/** Is the licence manager plugin of the marketplace running? Only used to choose the right help text. */
function tno_license_manager_active(): bool {
	if ( class_exists( 'RtlRequired', false ) || class_exists( 'RTL\RSM\Core\ServiceContainer', false ) ) {
		return true;
	}
	$plugins = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	return (bool) preg_grep( '~(^|/)RTL-CareUnit(/|\.php$)~i', array_map( 'strval', $plugins ) );
}

/** Why the settings are locked, and what to do. */
function tno_license_message(): string {
	switch ( tno_license_status() ) {
		case 'no-file':
			return 'فایل لایسنس در این نسخه قالب نیست. قالب را دوباره از «دانلودها» در حساب راست‌چین دریافت و نصب کنید.';
		case 'no-loader':
			return 'ionCube Loader روی هاست شما فعال نیست. از پشتیبانی هاست بخواهید آن را برای همین نسخه PHP فعال کند.';
		default:
			return tno_license_manager_active()
				? 'لایسنس قالب برای این دامنه فعال نیست. آن را در «مدیریت لایسنس راست‌چین» فعال کنید و این صفحه را دوباره باز کنید.'
				: 'افزونه «مدیریت لایسنس راست‌چین» نصب یا فعال نیست. آن را نصب کنید و لایسنس قالب را در آن فعال کنید.';
	}
}

/** What a locked page shows instead of its settings. */
function tno_license_screen( string $title ): void {
	?>
	<div class="tno-admin" dir="rtl">
		<header class="tno-admin-hero"><div>
			<div class="tno-eyebrow"><span class="tno-dot"></span><span>قالب ترندینو</span></div>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p>برای باز شدن این صفحه، لایسنس قالب را فعال کنید.</p>
		</div></header>
		<section class="tno-card tno-license-card">
			<span class="dashicons dashicons-lock" aria-hidden="true"></span>
			<h2>لایسنس قالب فعال نیست</h2>
			<p><?php echo esc_html( tno_license_message() ); ?></p>
			<p>فروشگاه، سفارش‌ها و تنظیمات ذخیره‌شده دست نخورده‌اند و سایت برای مشتری‌ها کار می‌کند.</p>
			<a class="tno-save" href="https://www.rtl-theme.com/rcu-install-manual/" target="_blank" rel="noopener noreferrer">راهنمای فعال‌سازی</a>
		</section>
	</div>
	<?php
}

/** The marketplace gives the wording of this notice. Its own plugin tells the rest once it runs. */
add_action( 'admin_notices', function (): void {
	if ( ! current_user_can( 'activate_plugins' ) || tno_license_manager_active() || tno_license_active() ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>محصول <strong>ترندینو</strong> برای فعال‌سازی نیاز به افزونه <strong>"مدیریت لایسنس راست‌چین"</strong> دارد که در حال حاضر بر روی سایت شما نصب/فعال نشده است. جهت راهنمایی بیشتر به <a href="https://www.rtl-theme.com/rcu-install-manual/" target="_blank" rel="noopener noreferrer">این صفحه</a> مراجعه نمایید.</p></div>';
} );

function tno_auth_settings() {
	return wp_parse_args( get_option( 'tno_auth_settings', array() ), array(
		'registration'  => 1,
		'otp_expiry'    => 300,
		'otp_cooldown'  => 94,
		'otp_attempts'  => 5,
		'sms_provider'  => 'kavenegar',
		'sms_backup'    => '',
		// Values from before every service had its own account; see tno_sms_accounts().
		'sms_username'  => '',
		'sms_template'  => '',
		'sms_code_param' => 'code',
		'sms_from'      => '',
		'sms_text'      => 'کد ورود شما: {code}',
		'auth_logo'     => '',
		'auth_art'      => '',
	) );
}

function tno_settings_schema() {
	$font  = array( 'rokh' => 'رخ (Rokh)', "'Yekan Bakh'" => 'یکان بخ (Yekan Bakh)', 'yekanbakh' => 'یکان بخ متغیر', 'inherit' => 'پیش‌فرض قالب' );
	$menus = function_exists( 'mytheme_get_menus_choices' ) ? mytheme_get_menus_choices() : array( '' => 'پیش‌فرض' );

	$templates = array( 0 => 'چیدمان پیش‌فرض' );
	foreach ( get_posts( array( 'post_type' => 'elementor_library', 'posts_per_page' => -1, 'post_status' => 'publish' ) ) as $post ) {
		$templates[ $post->ID ] = $post->post_title;
	}

	$sections = array(
		'general' => tno_general_settings_section(),
		'auth' => array(
			'title'       => 'ورود و ثبت‌نام',
			'icon'        => 'dashicons-shield-alt',
			'description' => 'تنظیم تجربه ورود، ثبت‌نام و امنیت کد یکبارمصرف.',
			'groups'      => array(
				'رفتار و امنیت' => array(
					'registration' => array( 'label' => 'ثبت‌نام کاربران جدید', 'type' => 'checkbox', 'default' => 1, 'description' => 'کاربران جدید پس از تایید شماره و تعیین رمز، حساب دریافت می‌کنند.' ),
					'otp_expiry'   => array( 'label' => 'اعتبار کد یکبارمصرف', 'type' => 'number', 'default' => 300, 'min' => 60, 'max' => 900, 'description' => 'زمان اعتبار کد به ثانیه (۶۰ تا ۹۰۰).' ),
					'otp_cooldown' => array( 'label' => 'فاصله ارسال مجدد', 'type' => 'number', 'default' => 94, 'min' => 30, 'max' => 600, 'description' => 'حداقل فاصله بین پیامک‌ها به ثانیه.' ),
					'otp_attempts' => array( 'label' => 'حداکثر تلاش برای هر کد', 'type' => 'number', 'default' => 5, 'min' => 1, 'max' => 10, 'description' => 'پس از این تعداد، دریافت کد جدید ضروری است.' ),
				),
				'ظاهر صفحه ورود' => array(
					'auth_logo' => array( 'label' => 'لوگوی صفحه ورود', 'type' => 'image', 'default' => '', 'description' => 'خالی = لوگوی سایت در تب عمومی.' ),
					'auth_art'  => array( 'label' => 'تصویر کنار فرم', 'type' => 'image', 'default' => '', 'description' => 'تصویر عمودی با نسبت تقریبی ۴۳۲ به ۷۳۲ پیشنهاد می‌شود.' ),
				),
			),
		),
		// Its form has its own page: inc/sms-settings.php.
		'sms' => array(
			'title'       => 'سامانه پیامکی',
			'icon'        => 'dashicons-email-alt',
			'description' => 'اتصال پنل پیامک، الگوی پیامک‌ها، ارسال تست و گزارش.',
			'groups'      => array(),
			'render'      => 'tno_sms_settings_render',
			'save'        => 'tno_sms_settings_save',
		),
		'header' => array(
			'title'       => 'هدر و اعلان',
			'icon'        => 'dashicons-welcome-view-site',
			'description' => 'نوار اطلاع‌رسانی و شمارنده شگفت‌انگیز هدر.',
			'groups'      => array(
				'نوار اعلان' => array(
					'tno_ann_enable'        => array( 'label' => 'نمایش نوار اعلان', 'type' => 'checkbox', 'default' => true ),
					'tno_ann_text'          => array( 'label' => 'متن اعلان', 'type' => 'html', 'default' => 'شروع تخفیف تابستانه <b>ترندینو</b> از 28 تیرماه' ),
					'tno_ann_link'          => array( 'label' => 'لینک اعلان', 'type' => 'url', 'default' => '' ),
					'tno_ann_closable'      => array( 'label' => 'امکان بستن اعلان', 'type' => 'checkbox', 'default' => true ),
					'tno_ann_show_bg_shape' => array( 'label' => 'نمایش شکل پس‌زمینه', 'type' => 'checkbox', 'default' => true ),
					'tno_ann_bg_color'      => array( 'label' => 'رنگ پس‌زمینه', 'type' => 'color', 'default' => '#012561', 'description' => 'تا وقتی عوض نشود، از رنگ اصلی قالب پیروی می‌کند.' ),
					'tno_ann_text_color'    => array( 'label' => 'رنگ متن', 'type' => 'color', 'default' => '#ffffff' ),
					'tno_ann_bold_color'    => array( 'label' => 'رنگ متن بولد', 'type' => 'color', 'default' => '#ffffff' ),
					'tno_ann_font_family'   => array( 'label' => 'فونت اعلان', 'type' => 'select', 'choices' => $font, 'default' => 'rokh' ),
					'tno_ann_font_size'     => array( 'label' => 'اندازه فونت (پیکسل)', 'type' => 'number', 'default' => 16, 'min' => 10, 'max' => 32 ),
					'tno_ann_font_weight'   => array( 'label' => 'وزن فونت', 'type' => 'select', 'default' => '400', 'choices' => array( '300' => 'سبک', '400' => 'معمولی', '500' => 'متوسط', '700' => 'بولد', '800' => 'فوق ضخیم' ) ),
					'tno_ann_padding_y'     => array( 'label' => 'فاصله عمودی (پیکسل)', 'type' => 'number', 'default' => 10, 'min' => 4, 'max' => 40 ),
				),
				'شگفت‌انگیز هدر' => array(
					'tno_hdeal_enable'        => array( 'label' => 'نمایش ویجت شگفت‌انگیز', 'type' => 'checkbox', 'default' => true ),
					'tno_hdeal_title'         => array( 'label' => 'عنوان', 'type' => 'text', 'default' => 'شگفت انگیزات' ),
					'tno_hdeal_link'          => array( 'label' => 'لینک', 'type' => 'url', 'default' => '#' ),
					'tno_hdeal_show_timer'    => array( 'label' => 'نمایش شمارنده', 'type' => 'checkbox', 'default' => true ),
					'tno_hdeal_end_date'      => array( 'label' => 'تاریخ پایان', 'type' => 'datetime-local', 'default' => date( 'Y-m-d\TH:i', strtotime( '+18 days +3 hours +52 minutes' ) ) ),
					'tno_hdeal_primary_color' => array( 'label' => 'رنگ اصلی', 'type' => 'color', 'default' => '#E81327', 'description' => 'تا وقتی عوض نشود، از رنگ تأکیدی قالب پیروی می‌کند.' ),
					'tno_hdeal_title_color'   => array( 'label' => 'رنگ عنوان', 'type' => 'color', 'default' => '#212121' ),
					'tno_hdeal_num_color'     => array( 'label' => 'رنگ اعداد', 'type' => 'color', 'default' => '#ffffff' ),
					'tno_hdeal_font_family'   => array( 'label' => 'فونت', 'type' => 'select', 'choices' => $font, 'default' => "'Yekan Bakh'" ),
					'tno_hdeal_title_size'    => array( 'label' => 'اندازه عنوان (پیکسل)', 'type' => 'number', 'default' => 15, 'min' => 11, 'max' => 24 ),
				),
			),
		),
		'footer' => array(
			'title'       => 'فوتر و اطلاعات تماس',
			'icon'        => 'dashicons-layout',
			'description' => 'محتوا، شبکه‌های اجتماعی و ستون‌های فوتر.',
			'groups'      => array(
				'معرفی و ارتباط' => array(
					'footer_logo'       => array( 'label' => 'لوگوی فوتر', 'type' => 'image', 'default' => '', 'description' => 'زمینه فوتر تیره است؛ نسخه روشن لوگو را بگذارید. اگر خالی باشد و لوگوی سایت را گذاشته باشید، نام سایت نوشته می‌شود.' ),
					'footer_about_text' => array( 'label' => 'متن معرفی', 'type' => 'textarea', 'default' => "لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است.\nلورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است." ),
					'footer_phone_1'    => array( 'label' => 'شماره تماس اول', 'type' => 'text', 'default' => '', 'placeholder' => '021-1234567' ),
					'footer_phone_2'    => array( 'label' => 'شماره تماس دوم', 'type' => 'text', 'default' => '', 'placeholder' => '09121234567' ),
					'footer_email'      => array( 'label' => 'ایمیل', 'type' => 'email', 'default' => 'abcdefg@gmail.com' ),
					'footer_address'    => array( 'label' => 'آدرس', 'type' => 'text', 'default' => 'تهران، خیابان ولیعصر، بالاتر از میدان ونک، پلاک ۱۵۵، طبقه اول' ),
				),
				'شبکه‌های اجتماعی' => array(),
				'ستون‌ها و نمادها' => array(),
			),
		),
		'shop' => array(
			'title'       => 'آرشیو فروشگاه',
			'icon'        => 'dashicons-store',
			'description' => 'چیدمان محصولات، فیلترها و محتوای سئو.',
			'groups'      => array(
				'چیدمان و محتوا' => array(
					'tno_plp_elementor_template_id' => array( 'label' => 'قالب المنتور آرشیو', 'type' => 'select', 'default' => 0, 'choices' => $templates ),
					'tno_plp_columns'               => array( 'label' => 'تعداد ستون محصولات', 'type' => 'select', 'default' => 4, 'choices' => array( 3 => '۳ ستون', 4 => '۴ ستون', 5 => '۵ ستون' ) ),
					'tno_plp_per_page'              => array( 'label' => 'تعداد محصول در هر صفحه', 'type' => 'number', 'default' => 24, 'min' => 1, 'max' => 200 ),
					'tno_plp_brand_tax'             => array( 'label' => 'نامک تاکسونومی برند', 'type' => 'key', 'default' => 'pa_brand' ),
					'tno_plp_color_tax'             => array( 'label' => 'نامک تاکسونومی رنگ', 'type' => 'key', 'default' => 'pa_color' ),
					'tno_plp_max_price_limit'       => array( 'label' => 'سقف اسلایدر قیمت', 'type' => 'number', 'default' => 100000000, 'min' => 1, 'max' => 999999999999 ),
					'tno_plp_default_seo_title'     => array( 'label' => 'عنوان پیش‌فرض سئو', 'type' => 'text', 'default' => 'قیمت گوشی موبایل' ),
					'tno_plp_default_seo_text'      => array( 'label' => 'متن پیش‌فرض سئو', 'type' => 'html', 'default' => '', 'description' => 'HTML مجاز وردپرس پذیرفته می‌شود.' ),
				),
				'اجزای صفحه' => array(),
			),
		),
		'checkout' => tno_checkout_settings_section(),
		'invoice' => array(
			'title'       => 'فاکتور',
			'icon'        => 'dashicons-media-text',
			'description' => 'مشخصاتی که در فاکتور چاپی سفارش‌ها دیده می‌شود. فیلدهای خالی در فاکتور چاپ نمی‌شوند.',
			'groups'      => array(
				'سربرگ و متن پایانی' => array(
					'tno_invoice_logo'   => array( 'label' => 'لوگوی فاکتور', 'type' => 'image', 'default' => '', 'description' => 'خالی = لوگوی سایت در تب عمومی.' ),
					'tno_invoice_title'  => array( 'label' => 'عنوان فاکتور', 'type' => 'text', 'default' => '', 'description' => 'خالی = «صورتحساب فروشگاه» و نام سایت.' ),
					'tno_invoice_thanks' => array( 'label' => 'متن پایان فاکتور', 'type' => 'text', 'default' => 'از خرید شما سپاسگزاریم' ),
				),
				'مشخصات فروشنده' => array(
					'tno_invoice_seller'      => array( 'label' => 'نام فروشنده یا شرکت', 'type' => 'text', 'default' => '', 'description' => 'خالی = نام سایت.' ),
					'tno_invoice_economic_no' => array( 'label' => 'شماره اقتصادی', 'type' => 'text', 'default' => '' ),
					'tno_invoice_national_id' => array( 'label' => 'شناسه ملی', 'type' => 'text', 'default' => '' ),
					'tno_invoice_register_no' => array( 'label' => 'شماره ثبت', 'type' => 'text', 'default' => '' ),
					'tno_invoice_phone'       => array( 'label' => 'تلفن و فکس', 'type' => 'text', 'default' => '' ),
					'tno_invoice_postcode'    => array( 'label' => 'کد پستی', 'type' => 'text', 'default' => '', 'description' => 'خالی = کد پستی فروشگاه در تنظیمات ووکامرس.' ),
					'tno_invoice_address'     => array( 'label' => 'نشانی', 'type' => 'text', 'default' => '', 'description' => 'خالی = نشانی فروشگاه در تنظیمات ووکامرس.' ),
				),
			),
		),
		'update' => array(
			'title'       => 'بروزرسانی قالب',
			'icon'        => 'dashicons-update',
			'description' => 'بروزرسانی مستقیم و یک‌مرحله‌ای قالب از مخزن رسمی گیت.',
			'groups'      => array(),
		),
	);

	foreach ( array( 'whatsapp' => 'واتساپ', 'instagram' => 'اینستاگرام', 'youtube' => 'یوتیوب', 'telegram' => 'تلگرام' ) as $key => $label ) {
		$sections['footer']['groups']['شبکه‌های اجتماعی'][ 'footer_social_' . $key ] = array( 'label' => $label, 'type' => 'url', 'default' => '#' );
	}
	foreach ( array( 1 => 'دسته بندی محصولات', 2 => 'محصولات پرفروش', 3 => 'دسترسی سریع', 4 => 'نمادهای اعتبار' ) as $i => $title ) {
		$sections['footer']['groups']['ستون‌ها و نمادها'][ 'footer_col' . $i . '_title' ] = array( 'label' => 'عنوان ستون ' . $i, 'type' => 'text', 'default' => $title );
		$sections['footer']['groups']['ستون‌ها و نمادها'][ 'footer_col' . $i . '_title_accent' ] = array( 'label' => 'بخش دوم عنوان ستون ' . $i, 'type' => 'text', 'default' => '', 'description' => 'متن اختیاری که پس از عنوان و به رنگ انتخابی نمایش داده می‌شود.' );
		$sections['footer']['groups']['ستون‌ها و نمادها'][ 'footer_col' . $i . '_title_accent_color' ] = array( 'label' => 'رنگ بخش دوم عنوان ستون ' . $i, 'type' => 'color', 'default' => '#E91E31' );
		if ( $i <= 3 ) {
			$sections['footer']['groups']['ستون‌ها و نمادها'][ 'footer_col' . $i . '_menu' ] = array( 'label' => 'فهرست ستون ' . $i, 'type' => 'select', 'default' => '', 'choices' => $menus );
		}
	}
	foreach ( array( 1, 2 ) as $i ) {
		$sections['footer']['groups']['ستون‌ها و نمادها'][ 'footer_badge_' . $i ] = array( 'label' => 'کد نماد ' . $i, 'type' => 'html', 'default' => '' );
	}
	foreach ( array( 'breadcrumb' => 'مسیر راهنما', 'top_cats' => 'دسته‌بندی‌های بالا', 'sidebar' => 'سایدبار فیلترها', 'cat_filter' => 'فیلتر دسته‌بندی', 'brand_filter' => 'فیلتر برند', 'color_filter' => 'فیلتر رنگ', 'price_filter' => 'فیلتر قیمت', 'toggles' => 'سوئیچ‌های موجودی و حراج', 'seo_box' => 'باکس سئو' ) as $key => $label ) {
		$sections['shop']['groups']['اجزای صفحه'][ 'tno_plp_show_' . $key ] = array( 'label' => 'نمایش ' . $label, 'type' => 'checkbox', 'default' => true );
	}

	// Updates from Git are for the developer's own copy; the marketplace updates the sold one.
	if ( ! function_exists( 'tno_render_update_settings' ) ) {
		unset( $sections['update'] );
	}

	return apply_filters( 'tno_settings_schema', $sections );
}

add_action( 'admin_menu', function (): void {
	add_menu_page( 'تنظیمات قالب ترندینو', 'تنظیمات قالب', 'manage_options', 'tno-settings', 'tno_settings_page', 'dashicons-admin-generic', 61 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ): void {
	if ( 'toplevel_page_tno-settings' !== $hook ) {
		return;
	}

	$theme_uri  = get_template_directory_uri();
	$theme_path = get_template_directory();

	$css_ver = file_exists( $theme_path . '/assets/css/admin-settings.css' ) ? (string) filemtime( $theme_path . '/assets/css/admin-settings.css' ) : '2.0';
	$js_ver  = file_exists( $theme_path . '/assets/js/admin-settings.js' ) ? (string) filemtime( $theme_path . '/assets/js/admin-settings.js' ) : '2.0';

	wp_enqueue_media();
	wp_enqueue_style( 'tno-settings', $theme_uri . '/assets/css/admin-settings.css', array(), $css_ver );
	wp_enqueue_script( 'tno-settings', $theme_uri . '/assets/js/admin-settings.js', array(), $js_ver, true );

	$schema   = tno_settings_schema();
	$meta_map = array();
	foreach ( $schema as $id => $sec ) {
		$meta_map[ $id ] = array(
			'title'       => $sec['title'] ?? '',
			'description' => $sec['description'] ?? '',
			'icon'        => $sec['icon'] ?? 'dashicons-admin-generic',
		);
	}

	wp_localize_script( 'tno-settings', 'tnoSettingsConfig', array(
		'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'tno_settings_ajax' ),
		'baseUrl'   => admin_url( 'admin.php?page=tno-settings' ),
		'restUrl'   => rest_url( 'wp/v2/posts' ),
		'restNonce' => wp_create_nonce( 'wp_rest' ),
		'activeTab' => tno_settings_tab( $schema ),
		'sections'  => $meta_map,
	) );
} );

function tno_settings_tab( $schema ): string {
	$tab = isset( $_REQUEST['tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['tab'] ) ) : 'general';
	return isset( $schema[ $tab ] ) ? $tab : 'general';
}

function tno_settings_value( $tab, $key, $field ) {
	$default = $field['default'] ?? '';
	if ( 'auth' === $tab ) {
		$opts = tno_auth_settings();
		return $opts[ $key ] ?? $default;
	}
	if ( 'checkout' === $tab ) {
		return tno_get_checkout_option( $key, $default );
	}
	// An option of WordPress itself; texts are kept there with HTML entities.
	if ( ! empty( $field['option'] ) ) {
		$value = get_option( $field['option'], $default );
		return is_string( $value ) ? wp_specialchars_decode( $value, ENT_QUOTES ) : $value;
	}
	return get_theme_mod( $key, $default );
}

function tno_settings_clean( $value, $field ) {
	$type = $field['type'];
	if ( 'terms' === $type ) {
		$ids = array_unique( array_filter( array_map( 'absint', array_filter( (array) $value, 'is_scalar' ) ) ) );
		return array_values( array_filter( $ids, static fn( int $id ): bool => (bool) term_exists( $id, $field['taxonomy'] ) ) );
	}
	if ( 'posts' === $type ) {
		return implode( ',', array_slice( tno_blog_parse_ids( (string) $value ), 0, $field['max'] ) );
	}
	if ( 'jdate' === $type ) {
		return tno_jalali_normalize( (string) $value );
	}
	if ( 'checkbox' === $type ) {
		return ! empty( $value ) ? 1 : 0;
	}
	if ( 'number' === $type ) {
		return max( $field['min'] ?? 0, min( $field['max'] ?? PHP_INT_MAX, (int) $value ) );
	}
	if ( 'select' === $type ) {
		return array_key_exists( (string) $value, $field['choices'] ) ? (string) $value : (string) ( $field['default'] ?? '' );
	}
	if ( 'html' === $type ) {
		return wp_kses_post( $value );
	}
	if ( 'textarea' === $type ) {
		return sanitize_textarea_field( $value );
	}
	if ( 'image' === $type || 'url' === $type ) {
		// Braces of a placeholder such as {order_id} are no part of an address and would be dropped.
		$value = str_replace( array( '{', '}' ), array( 'tnobraceopen', 'tnobraceclose' ), trim( (string) $value ) );
		$value = '#' === $value ? '#' : esc_url_raw( $value );
		return str_replace( array( 'tnobraceopen', 'tnobraceclose' ), array( '{', '}' ), $value );
	}
	if ( 'media' === $type ) {
		$id   = absint( $value );
		$meta = $id ? wp_get_attachment_metadata( $id ) : array();
		if ( ! $id || 0 !== strpos( (string) get_post_mime_type( $id ), 'image/' ) ) {
			return 0;
		}
		// The page refuses such a picture with a message; this is for a request that skipped the page.
		return ! empty( $field['square'] ) && (int) ( $meta['width'] ?? 0 ) !== (int) ( $meta['height'] ?? 0 ) ? 0 : $id;
	}
	if ( 'email' === $type ) {
		return sanitize_email( $value );
	}
	if ( 'color' === $type ) {
		return sanitize_hex_color( $value ) ?: $field['default'];
	}
	if ( 'key' === $type ) {
		return sanitize_key( $value );
	}
	return sanitize_text_field( $value );
}

/**
 * Shared save handler used by both AJAX and fallback admin_post submissions.
 */
function tno_process_tab_save( string $tab, array $schema, array $post_data ): array {
	$values = isset( $post_data['fields'] ) && is_array( $post_data['fields'] ) ? $post_data['fields'] : array();

	if ( ! empty( $schema[ $tab ]['save'] ) ) {
		call_user_func( $schema[ $tab ]['save'], $post_data );
	} else {
		// A section keeps its values in one option or, by default, in theme mods.
		$store   = 'auth' === $tab ? 'tno_auth_settings' : ( $schema[ $tab ]['store'] ?? '' );
		$options = 'auth' === $tab ? tno_auth_settings() : ( $store ? (array) get_option( $store, array() ) : array() );
		foreach ( $schema[ $tab ]['groups'] as $fields ) {
			foreach ( $fields as $key => $field ) {
				$raw   = isset( $values[ $key ] ) && ( is_scalar( $values[ $key ] ) || 'terms' === $field['type'] ) ? $values[ $key ] : '';
				$clean = tno_settings_clean( $raw, $field );

				if ( ! empty( $field['required'] ) && '' === $clean ) {
					continue;
				}
				if ( $store ) {
					$options[ $key ] = $clean;
				} elseif ( ! empty( $field['option'] ) ) {
					update_option( $field['option'], $clean );
				} elseif ( 'media' === $field['type'] && ! $clean ) {
					remove_theme_mod( $key );
				} else {
					set_theme_mod( $key, $clean );
				}
			}
		}
		if ( $store ) {
			update_option( $store, $options, 'auth' === $tab ? false : null );
		}
	}

	do_action( 'tno_settings_saved', $tab, $values );

	return array(
		'tabTitle' => $schema[ $tab ]['title'] ?? '',
		'sms'      => tno_sms_status() + array( 'ready' => tno_sms_ready_gateways() ),
	);
}

add_action( 'admin_post_tno_save_settings', function (): void {
	if ( ! current_user_can( 'manage_options' ) || ! tno_license_active() ) {
		wp_die( 'دسترسی مجاز نیست.' );
	}
	check_admin_referer( 'tno_save_settings' );

	$schema = tno_settings_schema();
	$tab    = tno_settings_tab( $schema );
	tno_process_tab_save( $tab, $schema, wp_unslash( $_POST ) );

	wp_safe_redirect( add_query_arg( array( 'page' => 'tno-settings', 'tab' => $tab, 'saved' => '1' ), admin_url( 'admin.php' ) ) );
	exit;
} );

/**
 * AJAX: Save any settings tab without page reload.
 */
add_action( 'wp_ajax_tno_save_settings_ajax', function (): void {
	check_ajax_referer( 'tno_settings_ajax', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
	}
	if ( ! tno_license_active() ) {
		wp_send_json_error( array( 'message' => tno_license_message() ), 403 );
	}

	$schema = tno_settings_schema();
	$tab    = tno_settings_tab( $schema );

	if ( empty( $schema[ $tab ]['groups'] ) && empty( $schema[ $tab ]['save'] ) ) {
		wp_send_json_error( array( 'message' => 'بخش انتخاب‌شده معتبر نیست.' ), 400 );
	}

	$meta = tno_process_tab_save( $tab, $schema, wp_unslash( $_POST ) );

	wp_send_json_success( array(
		'message' => sprintf( 'تنظیمات بخش «%s» با موفقیت ذخیره شد.', $meta['tabTitle'] ),
		'sms'     => $meta['sms'],
	) );
} );

function tno_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! tno_license_active() ) {
		tno_license_screen( 'تنظیمات قالب' );
		return;
	}

	$schema           = tno_settings_schema();
	$active_tab       = tno_settings_tab( $schema );
	$section          = $schema[ $active_tab ];
	$sms_status       = tno_sms_status();
	$sms_look         = tno_sms_state_look( $sms_status['state'] );
	$theme_ver        = (string) wp_get_theme( get_template() )->get( 'Version' );
	?>
	<div class="tno-admin" dir="rtl" id="tno-settings-app">
		<header class="tno-admin-hero">
			<div>
				<div class="tno-eyebrow">
					<span class="tno-dot"></span>
					<span>میز مدیریت ترندینو</span>
					<span class="tno-ver-badge" dir="ltr">v<?php echo esc_html( $theme_ver ); ?></span>
				</div>
				<h1>تنظیمات یکپارچه قالب</h1>
				<p>همه بخش‌های فروشگاه را از همین‌جا تنظیم کنید؛ هر بخش جدا ذخیره می‌شود.</p>
			</div>
			<a class="tno-site-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
				<span>مشاهده سایت</span>
				<span aria-hidden="true">↗</span>
			</a>
		</header>

		<div class="tno-workspace">
			<aside class="tno-sidebar">
				<div class="tno-sidebar-label">بخش‌های تنظیمات</div>
				<nav aria-label="بخش‌های تنظیمات قالب" role="tablist">
					<?php foreach ( $schema as $id => $item ) : ?>
						<button
							type="button"
							role="tab"
							class="tno-nav-item <?php echo $id === $active_tab ? 'is-active' : ''; ?>"
							data-tno-tab="<?php echo esc_attr( $id ); ?>"
							aria-selected="<?php echo $id === $active_tab ? 'true' : 'false'; ?>"
						>
							<span class="dashicons <?php echo esc_attr( $item['icon'] ?? 'dashicons-admin-generic' ); ?>"></span>
							<span><?php echo esc_html( $item['title'] ); ?></span>
							<?php if ( 'sms' === $id ) : ?>
								<span class="tno-nav-badge <?php echo esc_attr( $sms_look[2] ); ?>" id="tno-sms-nav-dot" title="<?php echo esc_attr( $sms_status['title'] ); ?>"></span>
							<?php endif; ?>
							<span class="tno-nav-dirty" hidden>ذخیره نشده</span>
							<span class="tno-arrow">‹</span>
						</button>
					<?php endforeach; ?>
				</nav>

				<div class="tno-sidebar-help">
					<span class="dashicons dashicons-superhero-alt"></span>
					<strong>ذخیره بدون رفرش</strong>
					<p>بین بخش‌ها جابه‌جا شوید؛ تغییرات ذخیره‌نشده تا وقتی صفحه باز است از بین نمی‌روند.</p>
				</div>
			</aside>

			<main class="tno-main">
				<div class="tno-heading">
					<div>
						<span class="tno-breadcrumb">تنظیمات قالب / <span id="tno-head-crumb"><?php echo esc_html( $section['title'] ); ?></span></span>
						<h2 id="tno-head-title"><?php echo esc_html( $section['title'] ); ?></h2>
						<p id="tno-head-desc"><?php echo esc_html( $section['description'] ?? '' ); ?></p>
					</div>
					<span id="tno-head-icon" class="tno-heading-icon dashicons <?php echo esc_attr( $section['icon'] ?? 'dashicons-admin-generic' ); ?>"></span>
				</div>

				<?php if ( isset( $_GET['saved'] ) ) : ?>
					<div class="tno-alert success" role="status"><span class="dashicons dashicons-yes-alt"></span> تنظیمات این بخش با موفقیت ذخیره شد.</div>
				<?php endif; ?>

				<!-- State of the SMS service (on the auth and sms tabs) -->
				<div
					id="tno-sms-status-banner"
					class="tno-alert <?php echo esc_attr( $sms_look[0] ); ?>"
					<?php echo in_array( $active_tab, array( 'auth', 'sms' ), true ) ? '' : 'hidden'; ?>
				>
					<span class="dashicons dashicons-<?php echo esc_attr( $sms_look[1] ); ?>"></span>
					<div>
						<strong id="tno-sms-status-title"><?php echo esc_html( $sms_status['title'] ); ?></strong>
						<p id="tno-sms-status-desc"><?php echo esc_html( $sms_status['text'] ); ?></p>
					</div>
					<button
						type="button"
						class="tno-inline-tab-link"
						id="tno-jump-sms-btn"
						data-jump-tab="sms"
						<?php echo 'auth' === $active_tab ? '' : 'hidden'; ?>
					>سامانه پیامکی ←</button>
				</div>

				<?php foreach ( $schema as $id => $tab_sec ) : ?>
					<div
						class="tno-tab-panel <?php echo $id === $active_tab ? 'is-active' : ''; ?>"
						data-tab-panel="<?php echo esc_attr( $id ); ?>"
						role="tabpanel"
						<?php echo $id === $active_tab ? '' : 'hidden'; ?>
					>
						<?php if ( 'update' === $id ) : ?>
							<?php tno_render_update_settings(); ?>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tno-ajax-form" data-form-tab="<?php echo esc_attr( $id ); ?>">
								<input type="hidden" name="action" value="tno_save_settings">
								<input type="hidden" name="tab" value="<?php echo esc_attr( $id ); ?>">
								<?php wp_nonce_field( 'tno_save_settings' ); ?>

								<?php if ( ! empty( $tab_sec['render'] ) ) { call_user_func( $tab_sec['render'] ); } ?>
								<?php foreach ( $tab_sec['groups'] as $group => $fields ) : ?>
									<section class="tno-card">
										<div class="tno-card-head">
											<div>
												<span class="tno-card-indicator"></span>
												<h3><?php echo esc_html( $group ); ?></h3>
											</div>
											<span class="tno-card-caption">تنظیمات بخش</span>
										</div>
										<div class="tno-fields">
											<?php foreach ( $fields as $key => $field ) : ?>
												<?php tno_settings_field( $id, $key, $field ); ?>
											<?php endforeach; ?>
										</div>
									</section>
								<?php endforeach; ?>

								<div class="tno-savebar">
									<div>
										<strong>تغییرات بخش «<?php echo esc_html( $tab_sec['title'] ); ?>»</strong>
										<span class="tno-savebar-sub" data-saved="با کلیک روی دکمه، تغییرات بدون رفرش صفحه ذخیره می‌شوند." data-dirty="تغییرات این بخش هنوز ذخیره نشده است.">با کلیک روی دکمه، تغییرات بدون رفرش صفحه ذخیره می‌شوند.</span>
									</div>
									<button class="tno-save" type="submit">
										<span class="dashicons dashicons-saved"></span>
										<span class="tno-save-label">ذخیره تغییرات</span>
									</button>
								</div>
							</form>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</main>
		</div>

		<div class="tno-toast" id="tno-settings-toast" hidden role="status" aria-live="polite"></div>
		<footer class="tno-admin-footer">ترندینو <span>•</span> پنل تنظیمات یکپارچه قالب</footer>
	</div>
	<?php
}

function tno_settings_field( $tab, $key, $field ): void {
	$type  = $field['type'];
	$value = tno_settings_value( $tab, $key, $field );
	$id    = 'tno-field-' . $key;
	?>
	<div class="tno-field <?php echo 'checkbox' === $type ? 'tno-field-toggle' : ''; ?> <?php echo ! empty( $field['wide'] ) || in_array( $type, array( 'textarea', 'html', 'image', 'media', 'posts' ), true ) ? 'tno-field-wide' : ''; ?>"<?php echo empty( $field['when'] ) ? '' : ' data-when="' . esc_attr( (string) wp_json_encode( $field['when'] ) ) . '"'; ?>>
		<div class="tno-field-copy">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<?php if ( ! empty( $field['description'] ) ) : ?>
				<p><?php echo esc_html( $field['description'] ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( 'checkbox' === $type ) : ?>
			<label class="tno-switch">
				<input id="<?php echo esc_attr( $id ); ?>" type="checkbox" name="fields[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $value ); ?>>
				<span></span>
				<span class="screen-reader-text"><?php echo esc_html( $field['label'] ); ?></span>
			</label>
		<?php elseif ( 'select' === $type ) : ?>
			<select id="<?php echo esc_attr( $id ); ?>" name="fields[<?php echo esc_attr( $key ); ?>]">
				<?php foreach ( $field['choices'] as $choice => $label ) : ?>
					<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( (string) $value, (string) $choice ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'terms' === $type ) : ?>
			<div class="tno-terms" role="group" aria-label="<?php echo esc_attr( $field['label'] ); ?>">
				<?php if ( count( $field['choices'] ) > 8 ) : ?>
					<input class="tno-terms-search" id="<?php echo esc_attr( $id ); ?>" type="search" placeholder="جستجو ..." autocomplete="off">
				<?php endif; ?>
				<div class="tno-terms-list">
					<?php foreach ( $field['choices'] as $term_id => $name ) : ?>
						<label><input type="checkbox" name="fields[<?php echo esc_attr( $key ); ?>][]" value="<?php echo esc_attr( (string) $term_id ); ?>" <?php checked( in_array( (int) $term_id, array_map( 'intval', (array) $value ), true ) ); ?>><span><?php echo esc_html( $name ); ?></span></label>
					<?php endforeach; ?>
					<?php if ( ! $field['choices'] ) : ?>
						<p>هنوز موردی ساخته نشده است.</p>
					<?php endif; ?>
				</div>
			</div>
		<?php elseif ( 'posts' === $type ) : ?>
			<div class="tno-posts" data-max="<?php echo esc_attr( (string) $field['max'] ); ?>">
				<input type="hidden" name="fields[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>">
				<ol class="tno-posts-list">
					<?php foreach ( tno_blog_parse_ids( (string) $value ) as $post_id ) : ?>
						<?php if ( 'publish' === get_post_status( $post_id ) ) : ?>
							<li data-id="<?php echo esc_attr( (string) $post_id ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ol>
				<input id="<?php echo esc_attr( $id ); ?>" class="tno-posts-search" type="search" placeholder="جستجوی عنوان نوشته ..." autocomplete="off">
				<ul class="tno-posts-results" hidden></ul>
			</div>
		<?php elseif ( 'jdate' === $type ) : ?>
			<input id="<?php echo esc_attr( $id ); ?>" class="tno-jdate" type="text" inputmode="numeric" dir="ltr" name="fields[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( tno_fa_digits( (string) $value ) ); ?>" placeholder="۱۴۰۵/۰۱/۰۱" autocomplete="off">
		<?php elseif ( in_array( $type, array( 'textarea', 'html' ), true ) ) : ?>
			<textarea id="<?php echo esc_attr( $id ); ?>" name="fields[<?php echo esc_attr( $key ); ?>]" rows="4"><?php echo esc_textarea( $value ); ?></textarea>
		<?php elseif ( 'image' === $type ) : ?>
			<div class="tno-media">
				<input id="<?php echo esc_attr( $id ); ?>" type="url" name="fields[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" placeholder="https://">
				<button class="tno-media-select" type="button">انتخاب تصویر</button>
				<button class="tno-media-clear" type="button">حذف</button>
				<?php if ( $value ) : ?>
					<img src="<?php echo esc_url( $value ); ?>" alt="پیش‌نمایش تصویر">
				<?php else : ?>
					<img alt="پیش‌نمایش تصویر" hidden>
				<?php endif; ?>
			</div>
		<?php elseif ( 'media' === $type ) : ?>
			<?php $preview = $value ? (string) wp_get_attachment_image_url( (int) $value, 'medium' ) : ''; ?>
			<div class="tno-media tno-media-card" data-media-id data-square="<?php echo esc_attr( (string) ( $field['square'] ?? '' ) ); ?>">
				<input id="<?php echo esc_attr( $id ); ?>" type="hidden" name="fields[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $preview ? (string) $value : '' ); ?>">
				<span class="tno-media-frame"><img <?php echo $preview ? 'src="' . esc_url( $preview ) . '"' : 'hidden'; ?> alt="پیش‌نمایش <?php echo esc_attr( $field['label'] ); ?>"><em>انتخاب نشده</em></span>
				<button class="tno-media-select" type="button" aria-label="انتخاب <?php echo esc_attr( $field['label'] ); ?>">انتخاب تصویر</button>
				<button class="tno-media-clear" type="button" aria-label="حذف <?php echo esc_attr( $field['label'] ); ?>" <?php echo $preview ? '' : 'hidden'; ?>>حذف</button>
				<p class="tno-media-note" role="status" hidden></p>
			</div>
		<?php elseif ( 'color' === $type ) : ?>
			<div class="tno-color-wrap" data-default="<?php echo esc_attr( strtolower( (string) $field['default'] ) ); ?>"<?php echo empty( $field['on_white'] ) ? '' : ' data-white-text'; ?>>
				<input id="<?php echo esc_attr( $id ); ?>" type="color" name="fields[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>">
				<span class="tno-color-hex" dir="ltr"><?php echo esc_html( strtoupper( (string) $value ) ); ?></span>
				<button type="button" class="tno-color-reset" hidden>برگشت به پیش‌فرض</button>
			</div>
			<?php if ( ! empty( $field['on_white'] ) ) : ?>
				<p class="tno-color-note" role="status" hidden>نوشته سفید روی این رنگ خوب خوانده نمی‌شود؛ رنگ تیره‌تری انتخاب کنید.</p>
			<?php endif; ?>
		<?php else : ?>
			<input
				id="<?php echo esc_attr( $id ); ?>"
				type="<?php echo esc_attr( in_array( $type, array( 'number', 'email', 'datetime-local' ), true ) ? $type : 'text' ); ?>"
				<?php echo empty( $field['ltr'] ) ? '' : 'dir="ltr"'; ?>
				<?php echo empty( $field['placeholder'] ) ? '' : 'placeholder="' . esc_attr( $field['placeholder'] ) . '"'; ?>
				<?php echo empty( $field['required'] ) ? '' : 'required'; ?>
				<?php echo 'url' === $type ? 'inputmode="url" dir="ltr"' : ''; // «#» and /shop are allowed, but type="url" would block saving. ?>
				name="fields[<?php echo esc_attr( $key ); ?>]"
				value="<?php echo esc_attr( $value ); ?>"
				<?php if ( isset( $field['min'] ) ) echo 'min="' . esc_attr( $field['min'] ) . '"'; ?>
				<?php if ( isset( $field['max'] ) ) echo 'max="' . esc_attr( $field['max'] ) . '"'; ?>
			>
		<?php endif; ?>
	</div>
	<?php
}
