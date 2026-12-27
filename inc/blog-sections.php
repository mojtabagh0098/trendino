<?php
/**
 * Which articles each section of the blog page shows, chosen in the theme settings.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sections of the blog page in their order, with their limits and defaults.
 *
 * @return array<string, array<string, mixed>>
 */
function tno_blog_sections(): array {
	return array(
		'featured' => array(
			'label' => 'مقاله بزرگ بالای صفحه',
			'auto'  => 'نوشته سنجاق‌شده، وگرنه آخرین نوشته',
			'count' => 1,
			'max'   => 1,
		),
		'side'     => array(
			'label' => 'مقاله‌های کنار مقاله بزرگ',
			'auto'  => 'آخرین نوشته‌ها',
			'count' => 3,
			'max'   => 3,
		),
		'latest'   => array(
			'label' => 'جدیدترین مقالات',
			'auto'  => 'آخرین نوشته‌ها',
			'title' => 'جدیدترین مقالات',
			'count' => 8,
			'max'   => 24,
			'hint'  => 'در هر ردیف ۴ مقاله جا می‌شود.',
		),
		'guides'   => array(
			'label' => 'مقالات آموزشی',
			'auto'  => 'دسته «آموزشی»، وگرنه آخرین نوشته‌ها',
			'count' => 6,
			'max'   => 24,
			'hint'  => 'در هر ردیف ۳ مقاله جا می‌شود. عنوان این بخش در تب «بلاگ» است.',
		),
		'feed'     => array(
			'label' => 'لیست اصلی (صفحه‌بندی‌شده)',
			'auto'  => 'همه نوشته‌ها از جدید به قدیم',
			'title' => 'آخرین مقالات',
			'count' => 5,
			'max'   => 30,
			'hint'  => 'تعداد در هر صفحه است و در صفحه‌های دسته، برچسب و جستجو هم استفاده می‌شود.',
		),
		'popular'  => array(
			'label' => 'ستون مقالات پربازدید',
			'auto'  => 'نوشته‌های با بیشترین دیدگاه',
			'title' => 'دیگر مقالات پر بازدید',
			'count' => 4,
			'max'   => 12,
		),
	);
}

/**
 * Value of one section option; an option that was never saved falls back to the default.
 *
 * @return mixed
 */
function tno_blog_section_option( string $section, string $name ) {
	$defaults = array(
		'show'     => 1,
		'title'    => tno_blog_sections()[ $section ]['title'] ?? '',
		'source'   => 'auto',
		'cats'     => array(),
		'tags'     => array(),
		'relation' => 'any',
		'not_cats' => array(),
		'author'   => 0,
		'date'     => 'all',
		'from'     => '',
		'to'       => '',
		'order'    => 'newest',
		'ids'      => '',
		'count'    => tno_blog_sections()[ $section ]['count'],
	);
	// The category chosen before this screen existed.
	$old_guides = 'guides' === $section ? (int) get_theme_mod( 'tno_blog_guides_cat', 0 ) : 0;
	if ( $old_guides ) {
		$defaults['source'] = 'filter';
		$defaults['cats']   = array( $old_guides );
	}
	return get_theme_mod( "tno_blog_{$section}_{$name}", $defaults[ $name ] );
}

function tno_blog_section_visible( string $section ): bool {
	return 'feed' === $section || (bool) tno_blog_section_option( $section, 'show' );
}

function tno_blog_section_count( string $section ): int {
	return min( tno_blog_sections()[ $section ]['max'], max( 1, (int) tno_blog_section_option( $section, 'count' ) ) );
}

/**
 * IDs written as «12,45,7», in their order.
 *
 * @return int[]
 */
function tno_blog_parse_ids( string $ids ): array {
	return array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $ids ) ) ) ) );
}

/**
 * A Jalali date such as ۱۴۰۵/۱۰/۶ in the form 1405/10/06, or an empty string when it is not a date.
 */
function tno_jalali_normalize( string $date ): string {
	$date = strtr( trim( $date ), array_combine( mb_str_split( '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩' ), array_merge( range( 0, 9 ), range( 0, 9 ) ) ) );
	if ( ! preg_match( '~^(1[34]\d\d)[/.\-](\d{1,2})[/.\-](\d{1,2})$~', $date, $m ) ) {
		return '';
	}
	list( , $year, $month, $day ) = array_map( 'intval', $m );
	if ( $month < 1 || $month > 12 || $day < 1 || $day > ( $month <= 6 ? 31 : 30 ) ) {
		return '';
	}
	return sprintf( '%04d/%02d/%02d', $year, $month, $day );
}

/**
 * The Gregorian day (Y-m-d) of a normalized Jalali date.
 */
function tno_jalali_to_gregorian( string $date ): string {
	$date = tno_jalali_normalize( $date );
	if ( '' === $date ) {
		return '';
	}
	list( $year, $month, $day ) = array_map( 'intval', explode( '/', $date ) );

	$year += 1595;
	$days  = -355668 + 365 * $year + intdiv( $year, 33 ) * 8 + intdiv( $year % 33 + 3, 4 ) + $day
		+ ( $month < 7 ? ( $month - 1 ) * 31 : ( $month - 7 ) * 30 + 186 );

	// Day 719528 of this count is 1970-01-01.
	return gmdate( 'Y-m-d', ( $days - 719528 ) * DAY_IN_SECONDS );
}

/**
 * Query arguments for the articles of a section, without the page size.
 */
function tno_blog_section_args( string $section ): array {
	$option = static fn( string $name ) => tno_blog_section_option( $section, $name );
	$args   = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
	);

	if ( 'manual' === $option( 'source' ) ) {
		// Post 0 does not exist: an empty choice shows nothing instead of everything.
		$args['post__in'] = tno_blog_parse_ids( (string) $option( 'ids' ) ) ?: array( 0 );
		$args['orderby']  = 'post__in';
		return $args;
	}

	if ( 'filter' !== $option( 'source' ) ) {
		if ( 'popular' === $section ) {
			$args['orderby'] = array( 'comment_count' => 'DESC', 'date' => 'DESC' );
		}
		if ( 'guides' === $section ) {
			$term = get_term_by( 'slug', 'educational', 'category' ) ?: get_term_by( 'slug', 'guide', 'category' ) ?: get_term_by( 'name', 'آموزشی', 'category' );
			if ( $term instanceof WP_Term ) {
				$args['cat'] = $term->term_id;
			}
		}
		return $args;
	}

	$include = array();
	foreach ( array( 'cats' => 'category', 'tags' => 'post_tag' ) as $name => $taxonomy ) {
		$terms = array_filter( array_map( 'absint', (array) $option( $name ) ) );
		if ( $terms ) {
			$include[] = array( 'taxonomy' => $taxonomy, 'terms' => $terms );
		}
	}
	$tax_query = array();
	if ( $include ) {
		$tax_query[] = array( 'relation' => 'all' === $option( 'relation' ) ? 'AND' : 'OR' ) + $include;
	}
	$not_cats = array_filter( array_map( 'absint', (array) $option( 'not_cats' ) ) );
	if ( $not_cats ) {
		$tax_query[] = array( 'taxonomy' => 'category', 'terms' => $not_cats, 'operator' => 'NOT IN' );
	}
	if ( $tax_query ) {
		$args['tax_query'] = array( 'relation' => 'AND' ) + $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}

	if ( (int) $option( 'author' ) ) {
		$args['author'] = (int) $option( 'author' );
	}

	$date = (string) $option( 'date' );
	if ( 'custom' === $date ) {
		$range = array_filter( array(
			'after'  => tno_jalali_to_gregorian( (string) $option( 'from' ) ),
			'before' => tno_jalali_to_gregorian( (string) $option( 'to' ) ),
		) );
		if ( $range ) {
			$args['date_query'] = array( $range + array( 'inclusive' => true ) );
		}
	} elseif ( (int) $date > 0 ) {
		$args['date_query'] = array( array( 'after' => tno_local_date( 'Y-m-d', time() - (int) $date * DAY_IN_SECONDS ), 'inclusive' => true ) );
	}

	$orders = array(
		'oldest'   => array( 'date' => 'ASC' ),
		'modified' => array( 'modified' => 'DESC' ),
		'comments' => array( 'comment_count' => 'DESC', 'date' => 'DESC' ),
		'title'    => array( 'title' => 'ASC' ),
		'random'   => 'rand',
	);
	if ( isset( $orders[ $option( 'order' ) ] ) ) {
		$args['orderby'] = $orders[ $option( 'order' ) ];
	}

	return $args;
}

/**
 * The articles of a section.
 *
 * @param int[] $exclude Articles that earlier sections already show.
 * @return WP_Post[]
 */
function tno_blog_section_posts( string $section, array $exclude = array() ): array {
	if ( ! tno_blog_section_visible( $section ) ) {
		return array();
	}
	$count = tno_blog_section_count( $section );
	$args  = tno_blog_section_args( $section ) + array(
		'posts_per_page'   => $count,
		'suppress_filters' => false,
	);

	if ( isset( $args['post__in'] ) ) {
		// WordPress ignores post__not_in next to post__in, and a hand-made choice must stay as it is.
		return get_posts( $args );
	}
	if ( 'featured' === $section && 'auto' === tno_blog_section_option( $section, 'source' ) ) {
		$sticky = array_filter( array_map( 'absint', (array) get_option( 'sticky_posts' ) ) );
		$found  = $sticky ? get_posts( array( 'post__in' => $sticky ) + $args ) : array();
		if ( $found ) {
			return $found;
		}
	}
	if ( $exclude ) {
		$args['post__not_in'] = $exclude;
	}
	return get_posts( $args );
}

/** The list of the blog home follows its settings, so that its page count is right. */
add_action( 'pre_get_posts', function ( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || $query->is_feed() ) {
		return;
	}
	$is_post_search = $query->is_search() && 'post' === $query->get( 'post_type' );
	if ( ! $query->is_home() && ! $query->is_category() && ! $query->is_tag() && ! $query->is_author() && ! $query->is_date() && ! $is_post_search ) {
		return;
	}
	$query->set( 'posts_per_page', tno_blog_section_count( 'feed' ) );
	$query->set( 'ignore_sticky_posts', true );

	if ( $query->is_home() ) {
		foreach ( array_diff_key( tno_blog_section_args( 'feed' ), array( 'post_type' => 1, 'post_status' => 1 ) ) as $key => $value ) {
			$query->set( $key, $value );
		}
	}
} );

/* ==========================================================================
   Theme settings
   ========================================================================== */

add_filter( 'tno_settings_schema', function ( array $sections ): array {
	$terms = static function ( string $taxonomy, array $selected ): array {
		$found = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'count', 'order' => 'DESC', 'number' => 300 ) );
		$list  = is_array( $found ) ? wp_list_pluck( $found, 'name', 'term_id' ) : array();
		foreach ( $selected as $term_id ) {
			$term = isset( $list[ $term_id ] ) ? null : get_term( (int) $term_id, $taxonomy );
			if ( $term instanceof WP_Term ) {
				$list[ $term_id ] = $term->name;
			}
		}
		return $list;
	};

	$authors = array( 0 => 'همه نویسنده‌ها' );
	foreach ( get_users( array( 'capability' => array( 'edit_posts' ), 'fields' => array( 'ID', 'display_name' ), 'number' => 200 ) ) as $user ) {
		$authors[ (int) $user->ID ] = $user->display_name;
	}

	$groups = array(
		'تنظیم کلی' => array(
			'tno_blog_unique' => array( 'label' => 'بدون نوشته تکراری', 'type' => 'checkbox', 'default' => 0, 'description' => 'نوشته‌ای که در یک بخش بالاتر آمده، در بخش‌های بعدی (تا مقالات آموزشی) تکرار نمی‌شود. روی انتخاب دستی اثر ندارد.' ),
		),
	);

	foreach ( tno_blog_sections() as $id => $section ) {
		$p       = "tno_blog_{$id}_";
		$shown   = 'feed' === $id ? array() : array( $p . 'show' => array( '1' ) );
		$filter  = $shown + array( $p . 'source' => array( 'filter' ) );
		$orders  = array( 'newest' => 'جدیدترین', 'oldest' => 'قدیمی‌ترین', 'modified' => 'آخرین به‌روزرسانی', 'comments' => 'بیشترین دیدگاه', 'title' => 'حروف الفبا', 'random' => 'تصادفی' );
		$default = static fn( string $name ) => tno_blog_section_option( $id, $name );
		if ( 'feed' === $id ) {
			unset( $orders['random'] ); // The next page would repeat articles.
		}

		$fields = array();
		if ( $shown ) {
			$fields['show'] = array( 'label' => 'نمایش این بخش', 'type' => 'checkbox', 'default' => 1 );
		}
		if ( isset( $section['title'] ) ) {
			$fields['title'] = array( 'label' => 'عنوان بخش', 'type' => 'text', 'default' => $section['title'], 'when' => $shown );
		}
		$fields['source'] = array(
			'label'       => 'کدام نوشته‌ها؟',
			'type'        => 'select',
			'default'     => $default( 'source' ),
			'choices'     => array( 'auto' => 'خودکار', 'filter' => 'بر اساس دسته، برچسب، تاریخ و ...', 'manual' => 'انتخاب دستی نوشته‌ها' ),
			'description' => 'خودکار: ' . $section['auto'],
			'when'        => $shown,
		);
		if ( $section['max'] > 1 ) {
			$fields['count'] = array( 'label' => 'feed' === $id ? 'تعداد در هر صفحه' : 'حداکثر تعداد', 'type' => 'number', 'default' => $section['count'], 'min' => 1, 'max' => $section['max'], 'description' => $section['hint'] ?? '', 'when' => $shown );
		}
		$fields += array(
			'cats'     => array( 'label' => 'دسته‌بندی‌ها', 'type' => 'terms', 'taxonomy' => 'category', 'default' => $default( 'cats' ), 'choices' => $terms( 'category', (array) $default( 'cats' ) ), 'description' => 'زیردسته‌ها هم حساب می‌شوند. بدون انتخاب یعنی همه.', 'when' => $filter ),
			'tags'     => array( 'label' => 'برچسب‌ها', 'type' => 'terms', 'taxonomy' => 'post_tag', 'default' => array(), 'choices' => $terms( 'post_tag', (array) $default( 'tags' ) ), 'description' => 'بدون انتخاب یعنی همه.', 'when' => $filter ),
			'relation' => array( 'label' => 'اگر هم دسته و هم برچسب انتخاب شد', 'type' => 'select', 'default' => 'any', 'choices' => array( 'any' => 'داشتن یکی کافی است', 'all' => 'هر دو را داشته باشد' ), 'when' => $filter ),
			'not_cats' => array( 'label' => 'دسته‌هایی که نمایش داده نشوند', 'type' => 'terms', 'taxonomy' => 'category', 'default' => array(), 'choices' => $terms( 'category', (array) $default( 'not_cats' ) ), 'when' => $filter ),
			'date'     => array( 'label' => 'تاریخ انتشار', 'type' => 'select', 'default' => 'all', 'choices' => array( 'all' => 'همه زمان‌ها', '7' => '۷ روز گذشته', '30' => '۳۰ روز گذشته', '90' => '۳ ماه گذشته', '180' => '۶ ماه گذشته', '365' => 'یک سال گذشته', 'custom' => 'بازه دلخواه' ), 'when' => $filter ),
			'from'     => array( 'label' => 'از تاریخ (شمسی)', 'type' => 'jdate', 'default' => '', 'when' => $filter + array( $p . 'date' => array( 'custom' ) ) ),
			'to'       => array( 'label' => 'تا تاریخ (شمسی)', 'type' => 'jdate', 'default' => '', 'when' => $filter + array( $p . 'date' => array( 'custom' ) ) ),
			'order'    => array( 'label' => 'ترتیب نمایش', 'type' => 'select', 'default' => 'newest', 'choices' => $orders, 'when' => $filter ),
			'author'   => array( 'label' => 'نویسنده', 'type' => 'select', 'default' => 0, 'choices' => $authors, 'when' => $filter ),
			'ids'      => array( 'label' => 'نوشته‌های انتخابی', 'type' => 'posts', 'default' => '', 'max' => 'feed' === $id ? 200 : $section['max'], 'description' => 'عنوان نوشته را جستجو کنید. نوشته‌ها به همین ترتیب نمایش داده می‌شوند.', 'when' => $shown + array( $p . 'source' => array( 'manual' ) ) ),
		);

		$groups[ $section['label'] ] = array_combine(
			array_map( static fn( string $name ): string => $p . $name, array_keys( $fields ) ),
			array_values( $fields )
		);
	}

	$tab = array(
		'blog_posts' => array(
			'title'       => 'نوشته‌های بلاگ',
			'icon'        => 'dashicons-filter',
			'description' => 'برای هر بخش صفحه بلاگ تعیین کنید چه نوشته‌هایی نمایش داده شوند. بخشی که نوشته‌ای نداشته باشد، پنهان می‌شود.',
			'groups'      => $groups,
		),
	);
	$at = array_search( 'blog', array_keys( $sections ), true );
	$at = false === $at ? count( $sections ) : $at + 1;
	return array_slice( $sections, 0, $at, true ) + $tab + array_slice( $sections, $at, null, true );
}, 20 );
