<?php
/**
 * Faktury kosztowe: PDF → JSON (model) → walidacja (kod) → arkusz.
 *
 * Plik PDF trafia do biblioteki mediów jako prywatny załącznik, a wynik ekstrakcji
 * i walidacji do wpisu typu bjt_faktura.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Invoices {

	const TYPE = 'bjt_faktura';

	public function init(): void {
		add_action(
			'init',
			fn() => register_post_type(
				self::TYPE,
				array(
					'label'   => __( 'Faktury', 'bajtownia-ai' ),
					'public'  => false,
					'show_ui' => false,
				)
			)
		);
	}

	/** Przetwarza plik PDF: ekstrakcja, walidacja, zapis. */
	public static function process( string $file, string $name ): int {
		$out    = ( new InvoiceExtractor() )->extract( $file );
		$issues = InvoiceValidator::check( $out['data'] );

		$id = wp_insert_post(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'publish',
				'post_title'  => sanitize_text_field( $out['data']['numer'] ?? $name ),
				'meta_input'  => array(
					'_bjt_file'       => sanitize_file_name( $name ),
					'_bjt_invoice'    => $out['data'],
					'_bjt_validation' => $issues,
					'_bjt_extract'    => array(
						'model'   => $out['model'],
						'tokens'  => $out['tokens'],
						'seconds' => $out['seconds'],
					),
					'_bjt_sheet'      => 'nie wysłano',
				),
			)
		);
		return (int) $id;
	}

	public static function has_errors( int $id ): bool {
		foreach ( get_post_meta( $id, '_bjt_validation', true ) ?: array() as [ $level ] ) {
			if ( 'blad' === $level ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Zapis do arkusza przez plugin bajtownia-sheets (filtr), bez zależności w kodzie.
	 * Faktura z błędami walidacji trafia do arkusza tylko z flagą „DO SPRAWDZENIA”.
	 */
	public static function export( int $id ): string {
		$d      = get_post_meta( $id, '_bjt_invoice', true );
		$issues = get_post_meta( $id, '_bjt_validation', true ) ?: array();
		$status = self::has_errors( $id ) ? 'DO SPRAWDZENIA: ' . implode( ' ', array_column( $issues, 1 ) ) : 'OK';

		$header = array(
			$d['numer'],
			$d['data_wystawienia'],
			$d['termin_platnosci'],
			$d['sprzedawca']['nazwa'],
			$d['sprzedawca']['nip'],
			$d['suma_netto'],
			$d['suma_vat'],
			$d['suma_brutto'],
			$d['waluta'],
			count( $d['pozycje'] ),
			$status,
		);
		$items = array();
		foreach ( $d['pozycje'] as $p ) {
			$items[] = array( $d['numer'], $p['nazwa'], $p['ilosc'], $p['cena_netto'], $p['stawka_vat'], $p['wartosc_netto'], $p['wartosc_vat'], $p['wartosc_brutto'] );
		}

		$r1 = apply_filters( 'bajtownia_sheets_append', null, 'Faktury', array( $header ) );
		$r2 = ( true === $r1 ) ? apply_filters( 'bajtownia_sheets_append', null, 'FakturyPozycje', $items ) : $r1;

		if ( null === $r1 ) {
			$msg = 'brak połączenia z arkuszem (plugin Bajtownia Sheets nieaktywny lub nieskonfigurowany)';
		} elseif ( is_wp_error( $r1 ) || is_wp_error( $r2 ) ) {
			$msg = 'błąd: ' . ( is_wp_error( $r1 ) ? $r1->get_error_message() : $r2->get_error_message() );
		} else {
			$msg = 'zapisano ' . current_time( 'Y-m-d H:i' );
		}
		update_post_meta( $id, '_bjt_sheet', $msg );

		return $msg;
	}
}
