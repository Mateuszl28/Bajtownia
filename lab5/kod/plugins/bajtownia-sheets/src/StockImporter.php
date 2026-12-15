<?php
/**
 * Import cen i stanów z zakładki „Produkty” (SKU, Cena, Stan) co 15 minut.
 *
 * Każdy wiersz jest sprawdzany osobno: błędny wiersz trafia do raportu
 * i nie zatrzymuje pozostałych. Zmieniamy tylko to, co się różni.
 *
 * @package Bajtownia_Sheets
 */

namespace Bajtownia\Sheets;

defined( 'ABSPATH' ) || exit;

class StockImporter {

	const HOOK     = 'bajtownia_sheets_import';
	const INTERVAL = 15 * MINUTE_IN_SECONDS;
	const REPORT   = 'bajtownia_sheets_last_import';
	const MAX_ROWS = 2000;

	public function __construct( private SheetsClient $client ) {}

	public function init(): void {
		add_action( self::HOOK, array( $this, 'run_scheduled' ) );
		add_action( 'action_scheduler_init', array( $this, 'schedule' ) );
	}

	public function schedule(): void {
		if ( ! as_has_scheduled_action( self::HOOK ) ) {
			as_schedule_recurring_action( time() + MINUTE_IN_SECONDS, self::INTERVAL, self::HOOK, array(), OrderExporter::GROUP );
		}
	}

	public function run_scheduled(): void {
		if ( $this->client->configured() ) { // przed konfiguracją nie ma czego importować ani zgłaszać
			$this->run( 'harmonogram' );
		}
	}

	/** @return array Raport importu (zapisywany też w opcji). */
	public function run( string $source ): array {
		$report = array(
			'czas'        => current_time( 'mysql' ),
			'zrodlo'      => $source,
			'wierszy'     => 0,
			'zmienione'   => 0,
			'bez_zmian'   => 0,
			'bledy'       => array(),
			'zmiany'      => array(),
			'blad_ogolny' => '',
		);

		try {
			$rows = $this->client->call( 'products', array(), 30 )['rows'] ?? array();
		} catch ( \RuntimeException $e ) {
			$report['blad_ogolny'] = $e->getMessage();
			update_option( self::REPORT, $report, false );
			return $report; // sklep działa dalej na ostatnich znanych cenach
		}

		$seen = array();
		foreach ( array_slice( $rows, 0, self::MAX_ROWS ) as $i => $row ) {
			$line = $i + 2; // numer wiersza w arkuszu (1 = nagłówek)
			[ $sku, $price_raw, $stock_raw ] = array_map( 'trim', array_pad( (array) $row, 3, '' ) );
			if ( '' === $sku && '' === $price_raw && '' === $stock_raw ) {
				continue; // pusty wiersz
			}
			++$report['wierszy'];
			$error = $this->apply_row( $sku, $price_raw, $stock_raw, $seen, $report );
			if ( $error ) {
				$report['bledy'][] = array( $line, $sku, $error );
			}
		}

		update_option( self::REPORT, $report, false );
		return $report;
	}

	private function apply_row( string $sku, string $price_raw, string $stock_raw, array &$seen, array &$report ): string {
		if ( '' === $sku ) {
			return __( 'brak SKU', 'bajtownia-sheets' );
		}
		if ( isset( $seen[ $sku ] ) ) {
			return __( 'SKU powtórzone w arkuszu — użyto pierwszego wiersza', 'bajtownia-sheets' );
		}
		$seen[ $sku ] = true;

		$product_id = wc_get_product_id_by_sku( $sku );
		$product    = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product ) {
			return __( 'nie ma produktu o tym SKU w sklepie', 'bajtownia-sheets' );
		}
		if ( $product->is_type( 'variable' ) ) {
			return __( 'produkt z wariantami — ceny i stany ustaw w wierszach wariantów', 'bajtownia-sheets' );
		}

		$price = self::parse_price( $price_raw );
		if ( null === $price ) {
			return sprintf( __( 'cena „%s” nie jest liczbą', 'bajtownia-sheets' ), $price_raw );
		}
		if ( $price <= 0 || $price > 1000000 ) {
			return sprintf( __( 'cena %s poza zakresem (0; 1 000 000]', 'bajtownia-sheets' ), $price_raw );
		}
		if ( ! preg_match( '/^\d{1,6}$/', $stock_raw ) ) {
			return sprintf( __( 'stan „%s” nie jest liczbą całkowitą ≥ 0', 'bajtownia-sheets' ), $stock_raw );
		}
		$stock = (int) $stock_raw;

		$old_price = (float) $product->get_regular_price();
		$old_stock = $product->get_manage_stock() ? (int) $product->get_stock_quantity() : null;
		if ( abs( $old_price - $price ) < 0.005 && $old_stock === $stock ) {
			++$report['bez_zmian'];
			return '';
		}

		$product->set_regular_price( wc_format_decimal( $price, 2 ) );
		$product->set_manage_stock( true );
		$product->set_stock_quantity( $stock ); // WooCommerce sam ustawi „brak w magazynie” przy 0
		$product->save();

		++$report['zmienione'];
		$report['zmiany'][] = sprintf( '%s: cena %s → %s, stan %s → %d', $sku, wc_format_localized_price( $old_price ), wc_format_localized_price( $price ), null === $old_stock ? '—' : $old_stock, $stock );
		return '';
	}

	/** „1 299,00”, „1299.00”, „1 299 zł” → 1299.0; tekst → null. */
	public static function parse_price( string $raw ): ?float {
		$clean = str_replace( array( ' ', "\u{00A0}", "\u{202F}", 'zł', 'PLN' ), '', $raw );
		$clean = str_replace( ',', '.', $clean );
		return preg_match( '/^\d+(\.\d{1,2})?$/', $clean ) ? (float) $clean : null;
	}
}
