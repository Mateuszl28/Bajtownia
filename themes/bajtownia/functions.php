<?php
/**
 * Punkt startowy motywu: tylko stała z wersją i ładowanie modułów z inc/.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

define( 'BAJTOWNIA_VERSION', wp_get_theme( 'bajtownia' )->get( 'Version' ) );

foreach ( array( 'setup', 'assets', 'widgets', 'filters', 'template-tags', 'post-types', 'blocks', 'options', 'icons' ) as $bajtownia_module ) {
	require_once get_theme_file_path( "inc/{$bajtownia_module}.php" );
}
