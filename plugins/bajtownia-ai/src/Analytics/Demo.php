<?php
/**
 * Dane demonstracyjne do pulpitu: 8 tygodni zgłoszeń i sprzedaży.
 *
 * Wszystko jest SYMULOWANE (powtarzalny generator z ziarnem) i trzymane w jednej
 * opcji `bajtownia_ai_demo` — nie trafia do zamówień, wiadomości ani produktów.
 * Usunięcie = jedna opcja (przycisk na pulpicie albo `wp bajtownia-ai demo usun`).
 *
 * Scenariusz: tygodnie 1–3 obsługa ręczna; od tygodnia 4 klasyfikacja i szkice AI
 * oraz czat; tydzień 6 to Black Friday; w tygodniu 8 opóźnienia kuriera
 * (więcej pytań o status i negatywnych wiadomości).
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Analytics;

defined( 'ABSPATH' ) || exit;

final class Demo {

	const OPTION = 'bajtownia_ai_demo';
	const WEEKS  = 8;
	const AI_WEEK = 4; // od którego tygodnia działa AI (1 = najstarszy)

	public static function exists(): bool {
		return (bool) get_option( self::OPTION );
	}

	public static function delete(): void {
		delete_option( self::OPTION );
	}

	public static function get(): array {
		return get_option( self::OPTION, array() ) ?: array( 'zgloszenia' => array(), 'sprzedaz' => array() );
	}

	/** Pierwszy dzień (poniedziałek) generowanego okresu: 8 pełnych tygodni przed bieżącym. */
	public static function start( ?\DateTimeImmutable $today = null ): \DateTimeImmutable {
		$today = $today ?? new \DateTimeImmutable( 'today', wp_timezone() );
		return $today->modify( 'monday this week' )->modify( '-' . self::WEEKS . ' weeks' );
	}

	public static function generate(): array {
		mt_srand( 2026 );
		$start    = self::start();
		$messages = array();
		$sales    = array();
		// Mnożniki ruchu per tydzień: przedświąteczny wzrost, Black Friday (6), kurier (8).
		$traffic  = array( 1 => 1.0, 1.0, 1.05, 1.1, 1.15, 1.7, 1.35, 1.45 );
		$revenue  = array( 1 => 1.0, 0.97, 1.05, 1.08, 1.12, 2.3, 1.45, 1.4 );

		for ( $d = 0; $d < self::WEEKS * 7; $d++ ) {
			$date = $start->modify( "+{$d} days" );
			$week = intdiv( $d, 7 ) + 1;
			$dow  = (int) $date->format( 'N' );
			$ai   = $week >= self::AI_WEEK;

			// Sprzedaż: ok. 9 zamówień dziennie, mniej w weekend, średnio ok. 640 zł.
			$orders = max( 1, (int) round( ( $dow >= 6 ? 6 : 9.5 ) * $revenue[ $week ] + self::noise( 2 ) ) );
			$value  = 0;
			for ( $i = 0; $i < $orders; $i++ ) {
				$value += self::lognormal( 640, 0.6 );
			}
			$sales[ $date->format( 'Y-m-d' ) ] = array( $orders, round( $value, 2 ) );

			// Zgłoszenia: ok. 11 dziennie w dni robocze.
			$count = max( 0, (int) round( ( $dow >= 6 ? 4 : 11 ) * $traffic[ $week ] + self::noise( 2 ) ) );
			for ( $i = 0; $i < $count; $i++ ) {
				$cat = self::pick(
					8 === $week
						? array( 'pytanie' => 30, 'status' => 38, 'zwrot' => 12, 'reklamacja' => 10, 'spam' => 10 )
						: array( 'pytanie' => 38, 'status' => 22, 'zwrot' => 15, 'reklamacja' => 10, 'spam' => 15 )
				);
				$neg  = array( 'pytanie' => 8, 'status' => 8 === $week ? 45 : 20, 'zwrot' => 25, 'reklamacja' => 65, 'spam' => 0 )[ $cat ];
				$sent = self::pick( array( 'negatywny' => $neg, 'neutralny' => 85 - $neg, 'pozytywny' => 15 ) );

				// Kanał: od wdrożenia część pytań przychodzi przez czat; bot zamyka ok. 70% z nich.
				$chat = $ai && 'spam' !== $cat && mt_rand( 1, 100 ) <= array( 'pytanie' => 55, 'status' => 60, 'zwrot' => 35, 'reklamacja' => 15 )[ $cat ];
				$bot  = $chat && mt_rand( 1, 100 ) <= array( 'pytanie' => 78, 'status' => 75, 'zwrot' => 55, 'reklamacja' => 10 )[ $cat ] && 'negatywny' !== $sent;

				$base = $ai ? Assumptions::AI_MIN[ $cat ] : Assumptions::MANUAL_MIN[ $cat ];
				$min  = $bot ? 0.0 : round( max( 0.2, $base * self::lognormal( 1, 0.35 ) ), 1 );
				$time = $date->setTime( mt_rand( 7, 21 ), mt_rand( 0, 59 ) );

				$messages[] = array( $time->format( 'Y-m-d H:i' ), $chat ? 'czat' : 'email', $cat, $sent, $min, $ai ? 1 : 0, $bot ? 1 : 0 );
			}
		}
		$data = array(
			'wygenerowano' => current_time( 'mysql' ),
			'opis'         => 'Dane SYMULOWANE do pulpitu (APPDB etap V). Nie są to prawdziwe zgłoszenia ani zamówienia.',
			'wdrozenie_ai' => $start->modify( '+' . ( self::AI_WEEK - 1 ) . ' weeks' )->format( 'Y-m-d' ),
			'zgloszenia'   => $messages,
			'sprzedaz'     => $sales,
		);
		update_option( self::OPTION, $data, false );
		return $data;
	}

	private static function pick( array $weights ): string {
		$r = mt_rand( 1, array_sum( $weights ) );
		foreach ( $weights as $key => $w ) {
			$r -= $w;
			if ( $r <= 0 ) {
				return $key;
			}
		}
		return array_key_first( $weights );
	}

	private static function noise( float $sd ): float {
		return $sd * sqrt( -2 * log( mt_rand( 1, PHP_INT_MAX ) / PHP_INT_MAX ) ) * cos( 2 * M_PI * mt_rand() / mt_getrandmax() );
	}

	private static function lognormal( float $median, float $sigma ): float {
		return $median * exp( $sigma * self::noise( 1 ) );
	}
}
