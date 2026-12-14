<?php
/**
 * Style i skrypty motywu.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wersja pliku: lokalnie czas modyfikacji (omija cache), na produkcji wersja motywu.
 *
 * @param string $path Ścieżka względem katalogu motywu.
 */
function bajtownia_asset_version( string $path ): string {
	$file = get_theme_file_path( $path );

	return 'local' === wp_get_environment_type() && file_exists( $file )
		? (string) filemtime( $file )
		: BAJTOWNIA_VERSION;
}

/**
 * Ładuje CSS i JS na stronie.
 */
function bajtownia_enqueue_assets(): void {
	wp_enqueue_style(
		'bajtownia-main',
		get_theme_file_uri( 'assets/css/main.css' ),
		array(),
		bajtownia_asset_version( 'assets/css/main.css' )
	);

	wp_enqueue_script(
		'bajtownia-main',
		get_theme_file_uri( 'assets/js/main.js' ),
		array(),
		bajtownia_asset_version( 'assets/js/main.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'bajtownia_enqueue_assets' );
