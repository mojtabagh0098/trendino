<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات مشترک انتخاب محصول یا نوشته در ویجت‌ها: بر اساس دسته، برچسب، قیمت و ... یا انتخاب تکی.
 * ساخت کوئری: inc/content-query.php
 */
trait TNO_Query_Trait {

	/**
	 * @param object $target خود ویجت یا یک Repeater
	 * @param array  $options type: product یا post | source_key، sources، default: گزینه منبع | filter_value: مقدار حالت فیلتر
	 *                        cats_key: نام کنترل دسته (برای سازگاری با صفحه‌های قبلی) | pick، order: نمایش این بخش‌ها
	 */
	private function register_query_controls( $target, array $options = [] ) {
		$o = $options + [
			'type'         => 'product',
			'source_key'   => 'q_source',
			'filter_value' => 'filter',
			'cats_key'     => 'q_cats',
			'sources'      => null,
			'default'      => null,
			'pick'         => true,
			'order'        => true,
		];
		$is_product = 'product' === $o['type'];
		$item       = $is_product ? 'محصول' : 'نوشته';
		$items      = $is_product ? 'محصولات' : 'نوشته‌ها';
		$C          = '\Elementor\Controls_Manager';
		$filter     = [ $o['source_key'] => $o['filter_value'] ];

		$list = static function ( string $key, string $label, string $kind, array $condition, string $description = '' ) use ( $target ) {
			$target->add_control( $key, [
				'label'       => $label,
				'type'        => 'tno_query',
				'kind'        => $kind,
				'multiple'    => true,
				'label_block' => true,
				'default'     => [],
				'description' => $description,
				'condition'   => $condition,
			] );
		};

		$target->add_control( $o['source_key'], [
			'label'       => "کدام {$items}؟",
			'type'        => $C::SELECT,
			'label_block' => true,
			'default'     => $o['default'] ?? $o['filter_value'],
			'options'     => $o['sources'] ?? [
				'filter' => 'بر اساس دسته، برچسب و ...',
				'pick'   => "انتخاب تکی {$items}",
			],
		] );

		if ( $o['pick'] ) {
			$list( 'q_ids', $items, $o['type'], [ $o['source_key'] => 'pick' ], $is_product ? 'نام، شناسه یا کد محصول (SKU) را جستجو کنید. به همان ترتیبی که انتخاب می‌کنید نمایش داده می‌شوند.' : 'عنوان یا شناسه نوشته را جستجو کنید. به همان ترتیبی که انتخاب می‌کنید نمایش داده می‌شوند.' );
		}

		$list( $o['cats_key'], 'دسته‌بندی‌ها', $is_product ? 'term:product_cat' : 'term:category', $filter, 'خالی = همه. زیردسته‌ها هم حساب می‌شوند.' );
		$list( 'q_tags', 'برچسب‌ها', $is_product ? 'term:product_tag' : 'term:post_tag', $filter );

		if ( $is_product ) {
			if ( tno_query_taxonomies( 'brand' ) ) {
				$list( 'q_brands', 'برندها', 'brand', $filter );
			}
			$list( 'q_attrs', 'ویژگی‌ها (رنگ، حافظه و ...)', 'attribute', $filter );
			$list( 'q_labels', 'لیبل‌های محصول', 'term:tno_product_label', $filter );
		} else {
			$list( 'q_authors', 'نویسنده‌ها', 'user', $filter );
		}

		$target->add_control( 'q_relation', [
			'label'       => $is_product ? 'اگر از چند بخش بالا انتخاب شد' : 'اگر هم دسته و هم برچسب انتخاب شد',
			'type'        => $C::SELECT,
			'label_block' => true,
			'default'     => 'all',
			'options'     => [
				'all' => "{$item} باید با همه جور باشد",
				'any' => 'یکی از آن‌ها کافی است',
			],
			'condition'   => $filter,
		] );

		$list( 'q_not_cats', 'به‌جز این دسته‌ها', $is_product ? 'term:product_cat' : 'term:category', $filter );
		$list( 'q_not_ids', "به‌جز این {$items}", $o['type'], $filter );

		if ( $is_product ) {
			foreach ( [ 'q_on_sale' => 'فقط تخفیف‌دارها', 'q_featured' => 'فقط محصولات ویژه', 'q_in_stock' => 'فقط موجودها' ] as $key => $label ) {
				$target->add_control( $key, [
					'label'     => $label,
					'type'      => $C::SWITCHER,
					'default'   => '',
					'condition' => $filter,
				] );
			}
			foreach ( [ 'q_min_price' => 'از قیمت', 'q_max_price' => 'تا قیمت' ] as $key => $label ) {
				$target->add_control( $key, [
					'label'     => $label,
					'type'      => $C::NUMBER,
					'min'       => 0,
					'condition' => $filter,
				] );
			}
		}

		$target->add_control( 'q_date', [
			'label'     => 'تاریخ انتشار',
			'type'      => $C::SELECT,
			'default'   => 'all',
			'options'   => [
				'all'    => 'همه',
				'7'      => '۷ روز اخیر',
				'30'     => '۳۰ روز اخیر',
				'90'     => '۳ ماه اخیر',
				'365'    => 'یک سال اخیر',
				'custom' => 'بازه دلخواه',
			],
			'condition' => $filter,
		] );
		foreach ( [ 'q_from' => 'از تاریخ', 'q_to' => 'تا تاریخ' ] as $key => $label ) {
			$target->add_control( $key, [
				'label'       => $label,
				'type'        => $C::TEXT,
				'placeholder' => '۱۴۰۵/۱۰/۰۱',
				'condition'   => $filter + [ 'q_date' => 'custom' ],
			] );
		}

		if ( $o['order'] ) {
			$target->add_control( 'q_order', [
				'label'     => 'ترتیب نمایش',
				'type'      => $C::SELECT,
				'default'   => 'newest',
				'options'   => [ 'newest' => 'جدیدترین', 'oldest' => 'قدیمی‌ترین', 'modified' => 'آخرین به‌روزرسانی' ]
					+ ( $is_product ? [ 'sales' => 'پرفروش‌ترین', 'rating' => 'بالاترین امتیاز', 'price_asc' => 'ارزان‌ترین', 'price_desc' => 'گران‌ترین' ] : [ 'comments' => 'بیشترین دیدگاه' ] )
					+ [ 'title' => 'حروف الفبا', 'random' => 'تصادفی' ],
				'condition' => $filter,
			] );
		}
	}

	/** مقدار کنترل‌های بالا برای tno_content_query() */
	private function query_choice( array $settings, string $type = 'product', string $source_key = 'q_source', string $cats_key = 'q_cats' ): array {
		$choice = [
			'type'   => $type,
			'source' => 'pick' === ( $settings[ $source_key ] ?? '' ) ? 'pick' : 'filter',
			'cats'   => $settings[ $cats_key ] ?? [],
		];
		foreach ( [ 'ids', 'tags', 'brands', 'attrs', 'labels', 'authors', 'relation', 'not_cats', 'not_ids', 'on_sale', 'featured', 'in_stock', 'min_price', 'max_price', 'date', 'from', 'to', 'order' ] as $key ) {
			if ( ! empty( $settings[ "q_$key" ] ) ) {
				$choice[ $key ] = $settings[ "q_$key" ];
			}
		}
		return $choice;
	}
}
