<?php
/**
 * Plugin Name: Bajtownia AI
 * Description: Model językowy w obsłudze sklepu: klasyfikacja i routing e-maili, ekstrakcja danych z faktur PDF, szkice odpowiedzi zatwierdzane przez człowieka.
 * Version: 0.3.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * Author: Zespół Bajtownia
 * Text Domain: bajtownia-ai
 *
 * Klucz API: stała BAJTOWNIA_GEMINI_KEY w wp-config.php (nigdy w bazie ani w Git).
 *
 * @package Bajtownia_AI
 */

defined( 'ABSPATH' ) || exit;

define( 'BAJTOWNIA_AI_VERSION', '0.3.0' );
define( 'BAJTOWNIA_AI_PATH', plugin_dir_path( __FILE__ ) );

// Autoload z Composera; bez `composer install` ten sam podział PSR-4 obsługuje prosty autoloader.
if ( is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	require __DIR__ . '/vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( string $class ): void {
			$prefix = 'Bajtownia\\AI\\';
			if ( str_starts_with( $class, $prefix ) ) {
				$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( is_readable( $file ) ) {
					require $file;
				}
			}
		}
	);
}

add_action( 'plugins_loaded', array( new Bajtownia\AI\Plugin(), 'init' ) );
