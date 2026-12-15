<?php
/**
 * Routing wiadomości na podstawie klasyfikacji.
 *
 * Decyzję podejmuje kod, nie model: model tylko opisuje wiadomość, a stała
 * tabela reguł mówi, do której kolejki i osoby trafia. Reguły da się przetestować
 * i zmienić bez ponownego uruchamiania modelu.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Router {

	/** Kolejki i osoby (fikcyjne) w zespole sklepu. */
	const QUEUES = array(
		'reklamacje'    => array( 'Reklamacje', 'Anna (serwis)' ),
		'zwroty'        => array( 'Zwroty', 'Piotr (magazyn)' ),
		'obsluga'       => array( 'Obsługa klienta', 'Kasia (BOK)' ),
		'miedzynarodowa' => array( 'Obsługa zagraniczna', 'Tomek (BOK, EN/DE)' ),
		'eskalacja'     => array( 'Eskalacja', 'Marta (kierownik sklepu)' ),
		'spam'          => array( 'Spam', '—' ),
	);

	/**
	 * @param array $c Wynik EmailClassifier::classify().
	 * @return array{kolejka: string, osoba: string, regula: string}
	 */
	public static function route( array $c ): array {
		$key  = 'obsluga';
		$rule = 'domyślna';

		if ( 'spam' === $c['kategoria'] ) {
			$key  = 'spam';
			$rule = 'kategoria = spam';
		} elseif ( 'pilny' === $c['priorytet'] && 'negatywny' === $c['sentyment'] ) {
			// Zdenerwowany klient z pilną sprawą idzie od razu do kierownika.
			$key  = 'eskalacja';
			$rule = 'priorytet pilny + sentyment negatywny';
		} elseif ( 'reklamacja' === $c['kategoria'] ) {
			$key  = 'reklamacje';
			$rule = 'kategoria = reklamacja';
		} elseif ( 'zwrot' === $c['kategoria'] ) {
			$key  = 'zwroty';
			$rule = 'kategoria = zwrot';
		} elseif ( ! in_array( $c['jezyk'], array( 'pl', '' ), true ) ) {
			$key  = 'miedzynarodowa';
			$rule = 'pytanie w języku obcym';
		}

		return array(
			'kolejka' => self::QUEUES[ $key ][0],
			'osoba'   => self::QUEUES[ $key ][1],
			'regula'  => $rule,
		);
	}
}
