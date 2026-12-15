<?php
/**
 * Plugin Name: Bajtownia Sheets
 * Description: Integracja sklepu z Arkuszem Google: eksport opłaconych zamówień, import cen i stanów co 15 minut.
 * Version: 0.2.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * Author: Zespół Bajtownia
 * Text Domain: bajtownia-sheets
 *
 * Adres aplikacji Apps Script i token są w pliku z sekretami poza katalogiem
 * publicznym (stałe BAJTOWNIA_SHEETS_WEBAPP_URL i BAJTOWNIA_SHEETS_TOKEN).
 *
 * @package Bajtownia_Sheets
 */

defined( 'ABSPATH' ) || exit;

define( 'BAJTOWNIA_SHEETS_VERSION', '0.2.0' );
define( 'BAJTOWNIA_SHEETS_FILE', __FILE__ );

if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php'; // composer install (vendor/ poza repozytorium)
} else {
	// Zapasowy autoloader PSR-4, gdy ktoś nie uruchomił composer install.
	spl_autoload_register(
		static function ( string $class ): void {
			$prefix = 'Bajtownia\\Sheets\\';
			if ( str_starts_with( $class, $prefix ) ) {
				$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( is_readable( $file ) ) {
					require_once $file;
				}
			}
		}
	);
}

add_action( 'plugins_loaded', array( new Bajtownia\Sheets\Plugin(), 'init' ) );
register_deactivation_hook( __FILE__, array( Bajtownia\Sheets\Plugin::class, 'deactivate' ) );
