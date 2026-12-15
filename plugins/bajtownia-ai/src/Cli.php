<?php
/**
 * Polecenia WP-CLI: ewaluacja, import skrzynki, faktury, szkice, koszty.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

class Cli {

	/**
	 * Ewaluacja klasyfikatora na oznaczonym zbiorze e-maili.
	 *
	 * ## OPTIONS
	 *
	 * <plik>
	 * : JSON z e-mailami i etykietami.
	 *
	 * [--wersja=<wersja>]
	 * : Wersja promptu (v1, v2, …).
	 *
	 * [--out=<plik>]
	 * : Zapis wyników do JSON.
	 *
	 * [--sleep=<sekundy>]
	 * : Przerwa między wywołaniami.
	 * ---
	 * default: 4
	 * ---
	 *
	 * [--limit=<n>]
	 * : Tylko pierwsze n e-maili.
	 */
	public function eval( array $args, array $assoc ): void {
		$data   = json_decode( file_get_contents( $args[0] ), true );
		$emails = $data['emaile'] ?? $data;
		if ( isset( $assoc['limit'] ) ) {
			$emails = array_slice( $emails, 0, (int) $assoc['limit'] );
		}
		$version = $assoc['wersja'] ?? Settings::get( 'prompt_email' );

		$result = ( new Evaluator() )->run(
			$emails,
			$version,
			(int) $assoc['sleep'],
			function ( array $row ) {
				$bad = array_keys( array_filter( $row['trafne'], fn( $ok ) => ! $ok ) );
				WP_CLI::log( sprintf( '#%02d %s %s', $row['id'], $bad ? '✗ ' . implode( ',', $bad ) : '✓', $row['blad'] ?? '' ) );
			}
		);

		if ( ! empty( $assoc['out'] ) ) {
			file_put_contents( $assoc['out'], wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		}
		$m = $result['metryki'];
		WP_CLI::log( 'Trafność: ' . wp_json_encode( $m['trafnosc'], JSON_UNESCAPED_UNICODE ) . ', wszystkie pola: ' . $m['wszystkie_pola'] );
		WP_CLI::log( sprintf( 'Tokeny: %d we / %d wy, koszt %.6f USD, na 1000 e-maili %.4f USD', $m['tokeny_wejscie'], $m['tokeny_wyjscie'], $m['koszt_usd'], $m['koszt_1000_usd'] ) );
	}

	/** Zestawienie tokenów i kosztów według zadań. */
	public function usage(): void {
		$rows = array();
		foreach ( Usage::all() as $task => $u ) {
			$rows[] = array(
				'zadanie' => $task,
				'wywołania' => $u['calls'],
				'we'      => $u['input'],
				'wy'      => $u['output'],
				'USD'     => round( $u['cost'], 6 ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'zadanie', 'wywołania', 'we', 'wy', 'USD' ) );
	}

	/**
	 * Odczytuje fakturę PDF, waliduje i zapisuje (jak przycisk w panelu).
	 *
	 * ## OPTIONS
	 *
	 * <plik>...
	 * : Pliki PDF.
	 *
	 * [--out=<plik>]
	 * : Zapis wyników do JSON.
	 *
	 * [--sleep=<s>]
	 * : Przerwa między wywołaniami.
	 * ---
	 * default: 4
	 * ---
	 */
	public function faktura( array $args, array $assoc ): void {
		$all = array();
		foreach ( $args as $i => $file ) {
			if ( $i ) {
				sleep( (int) $assoc['sleep'] );
			}
			try {
				$id     = Invoices::process( $file, basename( $file ) );
				$d      = get_post_meta( $id, '_bjt_invoice', true );
				$issues = get_post_meta( $id, '_bjt_validation', true );
				$meta   = get_post_meta( $id, '_bjt_extract', true );
				\WP_CLI::log( sprintf( '%s → %s, %s, NIP %s, %d poz., brutto %s %s (%d+%d tok., %ss)', basename( $file ), $d['numer'], $d['sprzedawca']['nazwa'], $d['sprzedawca']['nip'], count( $d['pozycje'] ), $d['suma_brutto'], $d['waluta'], $meta['tokens'][0], $meta['tokens'][1], $meta['seconds'] ) );
				foreach ( $issues ?: array( array( 'ok', 'walidacja bez uwag' ) ) as [ $lvl, $msg ] ) {
					\WP_CLI::log( "   [{$lvl}] {$msg}" );
				}
				$all[] = array( 'plik' => basename( $file ), 'id' => $id, 'dane' => $d, 'walidacja' => $issues, 'meta' => $meta );
			} catch ( \Throwable $e ) {
				\WP_CLI::warning( basename( $file ) . ': ' . $e->getMessage() );
			}
		}
		if ( ! empty( $assoc['out'] ) ) {
			file_put_contents( $assoc['out'], wp_json_encode( $all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
		}
	}
}
