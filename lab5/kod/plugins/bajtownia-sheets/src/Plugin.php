<?php
/**
 * Punkt startowy: składa moduły.
 *
 * @package Bajtownia_Sheets
 */

namespace Bajtownia\Sheets;

defined( 'ABSPATH' ) || exit;

class Plugin {

	public function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return; // nagłówek Requires Plugins i tak nie pozwoli aktywować bez WooCommerce
		}
		$client = new SheetsClient();

		( new OrderExporter( $client ) )->init();
		( new StockImporter( $client ) )->init();
		if ( is_admin() ) {
			( new Settings( $client ) )->init();
		}

		// Inne pluginy (np. bajtownia-ai) dopisują wiersze bez zależności w kodzie.
		add_filter(
			'bajtownia_sheets_append',
			static function ( $result, string $sheet, array $rows ) use ( $client ) {
				if ( ! $client->configured() ) {
					return $result;
				}
				try {
					$client->call( 'append', array( 'sheet' => $sheet, 'rows' => $rows ) );
					return true;
				} catch ( \RuntimeException $e ) {
					return new \WP_Error( 'bajtownia_sheets', $e->getMessage() );
				}
			},
			10,
			3
		);
		// Status zamówienia z arkusza (czatbot, etap IV).
		add_filter(
			'bajtownia_sheets_order_status',
			static function ( $result, string $number, string $email ) use ( $client ) {
				if ( ! $client->configured() ) {
					return new \WP_Error( 'bajtownia_sheets', 'Arkusz nie jest skonfigurowany.' );
				}
				try {
					return $client->call( 'order_status', array( 'number' => $number, 'verify' => OrderExporter::verify_hash( $email ) ) );
				} catch ( \RuntimeException $e ) {
					return new \WP_Error( 'bajtownia_sheets', $e->getMessage() );
				}
			},
			10,
			3
		);
	}

	public static function deactivate(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( StockImporter::HOOK );
		}
	}
}
