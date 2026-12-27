<?php
/**
 * Icons of the product page. Each shape is printed once as an SVG sprite and referenced with <use>,
 * so a long review list does not repeat the same paths.
 *
 * @package Trendino
 */

defined( 'ABSPATH' ) || exit;

function tno_pdp_icon( $name, $class = '' ) {
	static $icons = null;
	if ( null === $icons ) {
		$s     = 'fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"';
		$icons = array(
			'user'      => "<g $s><circle cx='12' cy='8.5' r='5.5'/><path d='M4 21.500c.6-4 2.500-6.300 5-7.600M20 21.500c-.6-4-2.500-6.300-5-7.6'/></g>",
			'left'      => "<g $s><path d='m14.500 5-6 7 6 7'/></g>",
			'right'     => "<g $s><path d='m9.500 5 6 7-6 7'/></g>",
			'down'      => "<g $s><path d='m5 9.500 7 6 7-6'/></g>",
			'home'      => "<g $s><path d='M3 21V10.500L12 3l9 7.500V21h-6v-6.500H9V21z'/></g>",
			'heart'     => "<g $s style='fill:var(--tno-pdp-heart,none)'><path d='M12 20.500C7 16.700 2.500 13.200 2.500 8.800 2.500 5.900 4.700 4 7.200 4c2 0 3.800 1.100 4.800 3 1-1.900 2.800-3 4.800-3 2.500 0 4.700 1.900 4.700 4.800 0 4.400-4.500 7.900-9.500 11.700z'/></g>",
			'share'     => "<g $s><circle cx='5.5' cy='12.5' r='3'/><circle cx='17.5' cy='5.5' r='3'/><circle cx='17.5' cy='18.5' r='3'/><path d='m8.200 11 6.600-4M8.200 14l6.600 3'/></g>",
			'chart'     => "<g $s><path d='M3 3v18h18.5'/><path d='m6.500 15 4-5.500 4.500 4.500 6-7'/></g>",
			'compare'   => "<g $s><path d='M2.500 6.500h3.200c5.300 0 6.500 11 12 11h3.300M2.500 17.500h3.200c2 0 3.400-1.500 4.500-3.300M13.500 9.800c1.100-1.800 2.400-3.300 4.300-3.300H21'/><path d='m18.500 3.500 3 3-3 3M18.500 14.500l3 3-3 3'/></g>",
			'video'     => "<g $s><rect x='2.5' y='4' width='19' height='13' rx='1'/><path d='M3 20.500h18M10.300 8v5l4-2.500z'/></g>",
			'upload'    => "<g $s><path d='M12 15.500V3.500M8 7l4-3.800L16 7M3 14.500v6h18v-6'/></g>",
			'bell'      => "<g $s><path d='M4 17.500c1.500-1.500 1.500-3 1.500-7a6.500 6.500 0 0 1 13 0c0 4 0 5.500 1.500 7zM9.500 17.500c0 3.500 5 3.500 5 0M10.200 8.500h3.600l-3.600 4.500h3.6'/></g>",
			'question'  => "<g $s><path d='m12 2 2.800 2 3.400-.1 1 3.300 2.800 2-1.200 3.200 1.200 3.200-2.800 2-1 3.300-3.400-.1L12 23l-2.800-2.200-3.400.1-1-3.300-2.800-2 1.200-3.200L2 9.200l2.800-2 1-3.300 3.400.1z' transform='translate(0 -.5)'/><path d='M9.800 9.700c0-3 4.600-3 4.600-.2 0 1.800-2.300 1.900-2.300 3.700M12.100 16v.1'/></g>",
			'truck'     => "<g $s><path d='M2 5.500h12.500V17H9.700M4.300 17H2V5.500M14.500 9h4.200L22 12.500V17h-1.200M16 17h-1.5'/><circle cx='7' cy='17.8' r='2.2'/><circle cx='18.3' cy='17.8' r='2.2'/></g>",
			'shield-on' => "<path fill='currentColor' d='M3.500 3.500h17c.6 0 1 .4 1 1v7c0 6-4.500 9-9.500 11-5-2-9.500-5-9.500-11v-7c0-.6.400-1 1-1z'/><path d='m8.500 11.800 2.600 2.500 4.600-4.7' fill='none' stroke='#fff' stroke-width='1.9' stroke-linecap='round' stroke-linejoin='round'/>",
			'shield'    => "<g $s><path d='M3.500 4c3.500 0 6-.5 8.500-1.500 2.500 1 5 1.500 8.500 1.500v7.500c0 5.500-4 8.500-8.500 10-4.500-1.500-8.500-4.500-8.500-10z'/><path d='m8.500 11.800 2.600 2.500 4.600-4.7'/></g>",
			'fire'      => "<path fill='#F9731633' stroke='#EA6A1E' stroke-width='1.5' stroke-linejoin='round' d='M12.500 2c.3 3 3 4.300 5 7 3.600 4.800 1 13-5.500 13S2.500 15 5.500 9.500c.5 1.500 1.200 2.300 2.300 2.800C7.800 8 9.500 4.300 12.500 2z'/><path d='M9 17c1.500 1.800 5 1.600 6.300-1' fill='none' stroke='#EA6A1E' stroke-width='1.5' stroke-linecap='round'/>",
			'coin'      => "<g stroke='#F0A422' stroke-width='1.6' stroke-linecap='round'><ellipse cx='15' cy='12' rx='6.5' ry='9.5' fill='#FBE3B2'/><ellipse cx='9.5' cy='12' rx='6.5' ry='9.5' fill='#FDF3DC'/><path d='M15.500 7.500h5M16 12h5.300M15.500 16.500h5'/></g>",
			'warning'   => "<path fill='currentColor' d='M10.500 3.500 1.700 19c-.6 1.100.2 2.500 1.500 2.500h16.600c1.300 0 2.100-1.400 1.500-2.500L13.500 3.500c-.7-1.200-2.300-1.200-3 0z'/><path d='M12 9v5.500M12 17.700v.1' stroke='#fff' stroke-width='2' stroke-linecap='round'/>",
			'money'     => "<g $s stroke-width='1.8'><rect x='1.5' y='5' width='21' height='14' rx='.5'/><circle cx='12' cy='12' r='2.8'/><path d='M1.500 9c2.300 0 4-1.700 4-4M22.500 9c-2.300 0-4-1.700-4-4M1.500 15c2.300 0 4 1.700 4 4M22.500 15c-2.300 0-4 1.700-4 4'/></g>",
			'refresh'   => "<g $s stroke-width='2'><path d='M3 4.500v5h5M21 19.500v-5h-5'/><path d='M3.800 9C6 4.800 11 3.300 15 5M20.200 15c-2.200 4.200-7.200 5.700-11.200 4'/></g>",
			'up'        => "<g $s stroke-width='1.9'><path d='M2.500 10.500H7v10H2.500zM7 11.500 10.500 4c3.200-.3 3.300 2 2.500 5.500h5.500c1.800 0 2.900 1.300 2.500 3l-1.400 6c-.3 1.300-1.200 2-2.600 2H7'/></g>",
			'thumbdown' => "<g $s stroke-width='1.9' transform='rotate(180 12 12)'><path d='M2.500 10.500H7v10H2.500zM7 11.500 10.500 4c3.200-.3 3.300 2 2.500 5.500h5.500c1.800 0 2.900 1.300 2.500 3l-1.400 6c-.3 1.300-1.200 2-2.600 2H7'/></g>",
			'dots'      => "<g fill='currentColor'><circle cx='12' cy='4' r='2'/><circle cx='12' cy='12' r='2'/><circle cx='12' cy='20' r='2'/></g>",
			'plus'      => "<g $s><path d='M12 3.500v17M3.500 12h17'/></g>",
			'star'      => "<path fill='currentColor' stroke='currentColor' stroke-width='2' stroke-linejoin='round' d='m12 3 2.800 5.800 6.200.9-4.500 4.400 1.100 6.200L12 17.400l-5.600 2.900 1.100-6.200L3 9.700l6.200-.9z'/>",
			'percent'   => "<path fill='#EA1123' stroke='#EA1123' stroke-width='1.5' stroke-linejoin='round' d='m12 1.500 2.300 2.200 3-.9 1 3 3.100.8-.6 3.100 2.200 2.300-2.200 2.300.6 3.100-3.100.8-1 3-3-.9L12 22.500l-2.300-2.200-3 .9-1-3-3.100-.8.600-3.100L1 12l2.200-2.300-.6-3.100 3.100-.8 1-3 3 .9z'/><path d='m8.500 15.500 7-7M9 9.200v.1M15 14.700v.1' stroke='#fff' stroke-width='2' stroke-linecap='round'/>",
			'check'     => "<path d='m6 12.500 4 4 8-8' fill='none' stroke='currentColor' stroke-width='4' stroke-linecap='round' stroke-linejoin='round'/>",
			'cross'     => "<path d='m7 7 10 10M17 7 7 17' fill='none' stroke='currentColor' stroke-width='4.5' stroke-linecap='butt'/>",
		);
	}
	if ( null === $name ) {
		return $icons;
	}
	return isset( $icons[ $name ] ) ? '<svg class="tno-pdp-icon' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" aria-hidden="true" focusable="false"><use href="#tno-i-' . $name . '"/></svg>' : '';
}

/** Prints the sprite. Called once at the top of the product page. */
function tno_pdp_icon_sprite() {
	echo '<svg width="0" height="0" style="position:absolute" aria-hidden="true">';
	foreach ( tno_pdp_icon( null ) as $name => $shape ) {
		echo '<symbol id="tno-i-' . esc_attr( $name ) . '" viewBox="0 0 24 24">' . $shape . '</symbol>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
	}
	echo '</svg>';
}
