<?php
/**
 * Walidacja danych faktury w PHP: model odczytuje, kod sprawdza.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class InvoiceValidator {

	const TOLERANCE = 0.02; // grosze z zaokrągleń

	/** @return array<int, array{0: string, 1: string}> Lista [poziom, komunikat]; poziom: blad|ostrzezenie. */
	public static function check( array $d ): array {
		$issues = array();

		foreach ( array( 'sprzedawca', 'nabywca' ) as $side ) {
			$nip = $d[ $side ]['nip'] ?? null;
			if ( null === $nip || '' === $nip ) {
				$issues[] = array( 'sprzedawca' === $side ? 'blad' : 'ostrzezenie', "Brak NIP: {$side}." );
			} elseif ( ! self::valid_nip( $nip ) ) {
				$issues[] = array( 'blad', "Niepoprawny NIP ({$side}): {$nip} — zła suma kontrolna." );
			}
		}

		$sum = array( 'netto' => 0.0, 'vat' => 0.0, 'brutto' => 0.0 );
		foreach ( $d['pozycje'] ?? array() as $i => $p ) {
			$n = $i + 1;
			if ( null !== $p['cena_netto'] && null !== $p['wartosc_netto'] && ! self::eq( $p['ilosc'] * $p['cena_netto'], $p['wartosc_netto'] ) ) {
				$issues[] = array( 'blad', sprintf( 'Pozycja %d: %s × %s ≠ %s netto.', $n, $p['ilosc'], self::f( $p['cena_netto'] ), self::f( $p['wartosc_netto'] ) ) );
			}
			if ( is_numeric( $p['stawka_vat'] ) && null !== $p['wartosc_netto'] && null !== $p['wartosc_vat'] && ! self::eq( $p['wartosc_netto'] * $p['stawka_vat'] / 100, $p['wartosc_vat'] ) ) {
				$issues[] = array( 'blad', sprintf( 'Pozycja %d: VAT %s%% od %s ≠ %s.', $n, $p['stawka_vat'], self::f( $p['wartosc_netto'] ), self::f( $p['wartosc_vat'] ) ) );
			}
			if ( null !== $p['wartosc_brutto'] && ! self::eq( (float) $p['wartosc_netto'] + (float) $p['wartosc_vat'], $p['wartosc_brutto'] ) ) {
				$issues[] = array( 'blad', sprintf( 'Pozycja %d: netto + VAT ≠ brutto.', $n ) );
			}
			$sum['netto']  += (float) $p['wartosc_netto'];
			$sum['vat']    += (float) $p['wartosc_vat'];
			$sum['brutto'] += (float) $p['wartosc_brutto'];
		}

		foreach ( $sum as $key => $value ) {
			$total = $d[ 'suma_' . $key ] ?? null;
			if ( null === $total ) {
				$issues[] = array( 'blad', "Brak sumy {$key}." );
			} elseif ( ! self::eq( $value, $total ) ) {
				$issues[] = array( 'blad', sprintf( 'Suma %s pozycji %s ≠ %s na fakturze (różnica %s).', $key, self::f( $value ), self::f( $total ), self::f( $total - $value ) ) );
			}
		}
		if ( isset( $d['suma_netto'], $d['suma_vat'], $d['suma_brutto'] ) && ! self::eq( $d['suma_netto'] + $d['suma_vat'], $d['suma_brutto'] ) ) {
			$issues[] = array( 'blad', 'Razem: netto + VAT ≠ brutto.' );
		}

		$issued = strtotime( (string) ( $d['data_wystawienia'] ?? '' ) );
		$due    = strtotime( (string) ( $d['termin_platnosci'] ?? '' ) );
		if ( ! $issued ) {
			$issues[] = array( 'blad', 'Brak albo niepoprawna data wystawienia.' );
		}
		if ( ! $due ) {
			$issues[] = array( 'ostrzezenie', 'Brak terminu płatności.' );
		} elseif ( $issued && $due < $issued ) {
			$issues[] = array( 'blad', 'Termin płatności jest wcześniejszy niż data wystawienia.' );
		}

		return $issues;
	}

	/** Suma kontrolna NIP: wagi 6,5,7,2,3,4,5,6,7, reszta z dzielenia przez 11 = ostatnia cyfra. */
	public static function valid_nip( string $nip ): bool {
		$nip = preg_replace( '/\D/', '', $nip );
		if ( 10 !== strlen( $nip ) ) {
			return false;
		}
		$weights = array( 6, 5, 7, 2, 3, 4, 5, 6, 7 );
		$sum     = 0;
		foreach ( $weights as $i => $w ) {
			$sum += $w * (int) $nip[ $i ];
		}
		return $sum % 11 === (int) $nip[9];
	}

	private static function eq( $a, $b ): bool {
		return abs( (float) $a - (float) $b ) <= self::TOLERANCE;
	}

	private static function f( $v ): string {
		return number_format( (float) $v, 2, ',', ' ' );
	}
}
