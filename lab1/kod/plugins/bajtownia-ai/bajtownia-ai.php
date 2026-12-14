<?php
/**
 * Plugin Name: Bajtownia AI
 * Description: Generator opisów produktów i asystent zakupowy oparte na modelu językowym.
 * Version: 0.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Author: Zespół Bajtownia
 * Text Domain: bajtownia-ai
 *
 * @package Bajtownia_AI
 */

defined( 'ABSPATH' ) || exit;

define( 'BAJTOWNIA_AI_VERSION', '0.1.0' );
define( 'BAJTOWNIA_AI_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Uruchamia plugin, gdy wszystkie pluginy są wczytane.
 *
 * Bez aktywnego WooCommerce (włączamy je na zajęciach 3) plugin nic nie robi.
 */
function bajtownia_ai_init(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Tu dojdą moduły: generator opisów i asystent zakupowy.
}
add_action( 'plugins_loaded', 'bajtownia_ai_init' );
