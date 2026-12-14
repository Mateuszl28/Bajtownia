<?php
/**
 * Plugin Name: Bajtownia Sheets
 * Description: Integracja sklepu z Arkuszami Google: eksport zamówień, import cen i stanów.
 * Version: 0.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Author: Zespół Bajtownia
 * Text Domain: bajtownia-sheets
 *
 * @package Bajtownia_Sheets
 */

defined( 'ABSPATH' ) || exit;

define( 'BAJTOWNIA_SHEETS_VERSION', '0.1.0' );
define( 'BAJTOWNIA_SHEETS_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Uruchamia plugin, gdy wszystkie pluginy są wczytane.
 *
 * Bez aktywnego WooCommerce (włączamy je na zajęciach 3) plugin nic nie robi.
 */
function bajtownia_sheets_init(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Tu dojdą moduły: eksport zamówień oraz import cen i stanów.
}
add_action( 'plugins_loaded', 'bajtownia_sheets_init' );
