<?php
/**
 * Założenia do analizy efektów (etap I nie zawierał pomiarów — wartości przyjęte
 * i opisane w sprawozdaniu). Zmiana założenia = zmiana w jednym miejscu.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Analytics;

defined( 'ABSPATH' ) || exit;

final class Assumptions {

	/** Minuty pracownika na zgłoszenie obsłużone ręcznie (przed AI); średnio ok. 6 min. */
	const MANUAL_MIN = array(
		'pytanie'    => 5.0,
		'status'     => 4.0,
		'zwrot'      => 6.0,
		'reklamacja' => 10.0,
		'spam'       => 1.0,
	);

	/** Minuty z AI: klasyfikacja + gotowy szkic (e-mail) albo rozmowa przekazana z czatu. */
	const AI_MIN = array(
		'pytanie'    => 2.0,
		'status'     => 1.5,
		'zwrot'      => 3.0,
		'reklamacja' => 7.0,
		'spam'       => 0.2,
	);

	/** Koszt godziny pracy pracownika obsługi (brutto pracodawcy), zł. */
	const HOURLY_PLN = 35.0;

	/** Kurs do przeliczania kosztów API, zł/USD (jak w etapie III). */
	const USD_PLN = 4.0;

	/** Koszt API na zgłoszenie (USD), z pomiarów etapów III i IV. */
	const API_USD_EMAIL = 0.00125; // klasyfikacja + szkic odpowiedzi
	const API_USD_CHAT  = 0.0023;  // średnio 3 pytania po 0,00076 USD

	/** Koszt wdrożenia: 40 h pracy programisty po 120 zł (jednorazowo). */
	const SETUP_PLN = 4800.0;

	/** Utrzymanie: 2 h miesięcznie (aktualizacja bazy wiedzy, przegląd rozmów), zł/tydzień. */
	const UPKEEP_PLN_WEEK = 2 * 35.0 * 12 / 52;

	const CATEGORIES = array( 'pytanie', 'status', 'zwrot', 'reklamacja', 'spam' );
	const LABELS     = array(
		'pytanie'    => 'Pytanie o produkt',
		'status'     => 'Status zamówienia',
		'zwrot'      => 'Zwrot',
		'reklamacja' => 'Reklamacja',
		'spam'       => 'Spam',
	);
}
