<?php
/**
 * Dates of the theme.
 *
 * Persian date plugins (such as Parsi Date) replace the result of wp_date(), get_the_date(), get_comment_date()
 * and similar functions by a Jalali date. The theme converts dates itself, so it must never start from those
 * functions: a second conversion turns the year 1405 into 784.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Format a Unix timestamp in the time zone of the site; always Gregorian, with Latin digits and untouched by plugins.
 */
function tno_local_date( string $format, ?int $timestamp = null ): string {
	return ( new DateTimeImmutable( '@' . ( $timestamp ?? time() ) ) )->setTimezone( wp_timezone() )->format( $format );
}

/**
 * The Jalali parts of a Unix timestamp, in the time zone of the site.
 *
 * @return array{year: int, month: int, day: int, month_name: string, weekday: string}
 */
function tno_gregorian_to_jalali( int $timestamp ): array {
	$g_y = (int) tno_local_date( 'Y', $timestamp );
	$g_m = (int) tno_local_date( 'n', $timestamp );
	$g_d = (int) tno_local_date( 'j', $timestamp );
	$w   = (int) tno_local_date( 'w', $timestamp );

	$g_d_m = [ 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 ];
	$gy2   = ( $g_m > 2 ) ? ( $g_y + 1 ) : $g_y;
	$days  = 355666 + ( 365 * $g_y ) + (int) ( ( $gy2 + 3 ) / 4 ) - (int) ( ( $gy2 + 99 ) / 100 ) + (int) ( ( $gy2 + 399 ) / 400 ) + $g_d + $g_d_m[ $g_m - 1 ];

	$jy   = -1595 + ( 33 * (int) ( $days / 12053 ) );
	$days %= 12053;
	$jy   += 4 * (int) ( $days / 1461 );
	$days %= 1461;

	if ( $days > 365 ) {
		$jy   += (int) ( ( $days - 1 ) / 365 );
		$days = ( $days - 1 ) % 365;
	}

	if ( $days < 186 ) {
		$jm = 1 + (int) ( $days / 31 );
		$jd = 1 + ( $days % 31 );
	} else {
		$jm = 7 + (int) ( ( $days - 186 ) / 30 );
		$jd = 1 + ( ( $days - 186 ) % 30 );
	}

	$months = [
		1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
		5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
		9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
	];

	$weekdays = [
		0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه شنبه', 3 => 'چهارشنبه',
		4 => 'پنجشنبه', 5 => 'جمعه', 6 => 'شنبه',
	];

	return [
		'year'       => $jy,
		'month'      => $jm,
		'day'        => $jd,
		'month_name' => $months[ $jm ] ?? '',
		'weekday'    => $weekdays[ $w ] ?? '',
	];
}

/**
 * Jalali day, month name and year with Persian digits: ۶ دی ۱۴۰۵
 */
function tno_jalali_label( int $timestamp ): string {
	$j = tno_gregorian_to_jalali( $timestamp );
	return tno_fa_digits( (string) $j['day'] ) . ' ' . $j['month_name'] . ' ' . tno_fa_digits( (string) $j['year'] );
}

/**
 * Unix timestamp of a comment.
 */
function tno_comment_timestamp( WP_Comment $comment ): int {
	return strtotime( $comment->comment_date_gmt . ' UTC' ) ?: time();
}
