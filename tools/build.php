<?php
/**
 * Packs the theme for rtl-theme.com.
 *
 *   php tools/build.php source               dist/trendino-source.zip: readable copy for the quality check
 *                                            dist/trendino-encode.zip: only the files to encode with ionCube
 *   php tools/build.php final <encoded.zip>  dist/trendino.zip: the theme to sell, with the encoded files in place
 *
 * Put the licence file of the product (inc/RTL_License_*.php) in place first. It is not kept in Git.
 */
declare(strict_types=1);

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

const LICENSE = 'inc/RTL_License_2d3758bd234fcc3b.php';
const ENCODE  = array(
	'inc/admin-settings.php',
	'inc/club-settings.php',
	'inc/sms-settings.php',
	'inc/elementor/class-tno-widget-base.php',
);
/** Only for development, or not used by any page. */
const LEAVE_OUT = '~^(
	\..*|AGENTS\.md|docs/.*|tools/.*|dist/.*|node_modules/.*|index2\.html|indexx\.html|logo\.png|.*\.patch|.*\.log|
	inc/theme-updater\.php|
	template-parts/components/header\.php|
	assets/fonts/rokh/(eot|woff|woff2)/.*|
	assets/fonts/yekanbakh/(YekanBakh-VF|YekanBakhNoEnVF)\.ttf|
	assets/fonts/yekanbakh/webfonts/YekanBakh-VF\.woff2?|
	assets/svg/.*|assets/img/(image|logo-footer)\.png|assets/img/social/.*
)$~x';

$root = dirname( __DIR__ );
$fail = static function ( string $text ): void {
	fwrite( STDERR, "خطا: $text\n" );
	exit( 1 );
};
$mode = $argv[1] ?? '';
if ( ! in_array( $mode, array( 'source', 'final' ), true ) || ( 'final' === $mode && ! is_file( $argv[2] ?? '' ) ) ) {
	$fail( 'php tools/build.php source | final <encoded.zip>' );
}

$gate = (string) file_get_contents( "$root/inc/admin-settings.php" );
preg_match( "/hash_equals\('([0-9a-f]{40})'/", $gate, $hash );
$has_license = is_file( "$root/" . LICENSE );
if ( $has_license && sha1_file( "$root/" . LICENSE ) !== ( $hash[1] ?? '' ) ) {
	$fail( 'فایل لایسنس با کد داخل inc/admin-settings.php یکی نیست. هر دو را دوباره از پنل راست‌چین بردارید و فایل را ویرایش نکنید.' );
}
if ( ! $has_license ) {
	'final' === $mode ? $fail( LICENSE . ' پیدا نشد.' ) : print( 'هشدار: ' . LICENSE . " نیست؛ آن را خودتان کنار inc/admin-settings.php بگذارید.\n" );
}

$files = array();
$tree  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $tree as $file ) {
	$path = str_replace( '\\', '/', substr( (string) $file, strlen( $root ) + 1 ) );
	if ( preg_match( LEAVE_OUT, $path ) ) {
		continue;
	}
	$text = (string) file_get_contents( (string) $file );
	if ( '.php' === substr( $path, -4 ) && LICENSE !== $path ) {
		$text = (string) preg_replace( '~^[ \t]*// build:dev-start.*?// build:dev-end\R~ms', '', $text );
		if ( false !== strpos( $text, 'build:dev' ) ) {
			$fail( "کد ویژه توسعه در $path مانده است." );
		}
	}
	if ( preg_match( '~\.(php|js|css|json|xml)$~', $path ) && preg_match( '~mojtabagh|https?://[\w.]*ghazinejad~i', $text ) ) {
		$fail( "لینک شخصی در $path هست." );
	}
	$files[ $path ] = $text;
}
if ( preg_match( '~//\s*build:dev|\$status = \'active\';\s*return \$status;~', $files['inc/admin-settings.php'] ) ) {
	$fail( 'لایسنس در بسته باز می‌ماند.' );
}

if ( 'final' === $mode ) {
	$encoded = new ZipArchive();
	$encoded->open( $argv[2] ) === true || $fail( 'فایل کدگذاری‌شده باز نشد.' );
	$found = array();
	for ( $i = 0; $i < $encoded->numFiles; $i++ ) {
		foreach ( ENCODE as $path ) {
			$name = '/' . $encoded->getNameIndex( $i );
			if ( substr( $name, -strlen( "/$path" ) ) === "/$path" ) {
				$found[ $path ] = (string) $encoded->getFromIndex( $i );
			}
		}
	}
	foreach ( ENCODE as $path ) {
		if ( false === stripos( $found[ $path ] ?? '', 'ioncube' ) ) {
			$fail( "$path در فایل ZIP نیست یا کدگذاری نشده است." );
		}
		$files[ $path ] = $found[ $path ];
	}
}

$write = static function ( string $name, array $paths ) use ( $root, &$files, $fail ): void {
	is_dir( "$root/dist" ) || mkdir( "$root/dist" );
	$zip = new ZipArchive();
	$zip->open( "$root/dist/$name", ZipArchive::CREATE | ZipArchive::OVERWRITE ) === true || $fail( "dist/$name ساخته نشد." );
	sort( $paths );
	foreach ( $paths as $path ) {
		$zip->addFromString( "trendino/$path", $files[ $path ] );
	}
	$zip->close();
	printf( "dist/%s  %d فایل، %.1f مگابایت\n", $name, count( $paths ), filesize( "$root/dist/$name" ) / 1048576 );
};
if ( 'source' === $mode ) {
	$write( 'trendino-source.zip', array_keys( $files ) );
	$write( 'trendino-encode.zip', ENCODE );
} else {
	$write( 'trendino.zip', array_keys( $files ) );
}
