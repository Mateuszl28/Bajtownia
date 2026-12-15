<?php
/**
 * Wskaźniki dla pulpitu i raportu: dane rzeczywiste (wiadomości, zamówienia,
 * stany, koszt API) + dane demonstracyjne, jeśli istnieją. Każdy wynik mówi,
 * ile w nim danych demo.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Analytics;

use Bajtownia\AI\Inbox;
use Bajtownia\AI\Usage;

defined( 'ABSPATH' ) || exit;

final class Metrics {

	/**
	 * Wskaźniki w przedziale dat (Y-m-d, włącznie).
	 */
	public static function period( string $from, string $to ): array {
		$rows = array_merge( self::demo_messages( $from, $to ), self::real_messages( $from, $to ) );
		[ $orders, $revenue, $demo_orders ] = self::sales( $from, $to );

		$m = array(
			'od'                  => $from,
			'do'                  => $to,
			'zgloszenia'          => count( $rows ),
			'email'               => 0,
			'czat'                => 0,
			'czat_bez_czlowieka'  => 0,
			'kategorie'           => array_fill_keys( Assumptions::CATEGORIES, 0 ),
			'sentyment'           => array( 'negatywny' => 0, 'neutralny' => 0, 'pozytywny' => 0 ),
			'czas_obslugi_h'      => 0.0,
			'czas_recznie_h'      => 0.0, // ten sam wolumen bez AI (założenia z klasy Assumptions)
			'ai'                  => 0,
			'koszt_api_usd'       => 0.0,
			'zamowienia'          => $orders,
			'przychod'            => $revenue,
			'demo_zgloszenia'     => 0,
			'demo_zamowienia'     => $demo_orders,
		);
		foreach ( $rows as [ $time, $channel, $cat, $sent, $min, $ai, $bot, $demo ] ) {
			$m[ $channel ]++;
			$m['czat_bez_czlowieka'] += $bot;
			$m['kategorie'][ $cat ]   = ( $m['kategorie'][ $cat ] ?? 0 ) + 1;
			$m['sentyment'][ $sent ]  = ( $m['sentyment'][ $sent ] ?? 0 ) + 1;
			$m['czas_obslugi_h']     += $min / 60;
			// Bez AI: zgłoszenia obsłużone ręcznie liczą się z rzeczywistym czasem, a te z AI — z założonym czasem ręcznym.
			$m['czas_recznie_h']     += ( $ai ? Assumptions::MANUAL_MIN[ $cat ] : $min ) / 60;
			$m['ai']                 += $ai;
			$m['demo_zgloszenia']    += $demo;
			if ( $demo && $ai ) {
				$m['koszt_api_usd'] += 'czat' === $channel ? Assumptions::API_USD_CHAT : Assumptions::API_USD_EMAIL;
			}
		}
		$m['koszt_api_usd'] += Usage::cost_between( $from, $to ); // rzeczywiste wywołania

		$n                         = max( 1, $m['zgloszenia'] );
		$m['czas_sredni_min']      = round( 60 * $m['czas_obslugi_h'] / $n, 1 );
		$m['czas_obslugi_h']       = round( $m['czas_obslugi_h'], 1 );
		$m['czas_recznie_h']       = round( $m['czas_recznie_h'], 1 );
		$m['oszczednosc_h']        = round( $m['czas_recznie_h'] - $m['czas_obslugi_h'], 1 );
		$m['negatywne_proc']       = round( 100 * $m['sentyment']['negatywny'] / $n, 1 );
		$m['czat_bez_czlowieka_proc'] = $m['czat'] ? round( 100 * $m['czat_bez_czlowieka'] / $m['czat'], 1 ) : 0.0;
		$m['srednia_wartosc']      = $orders ? round( $revenue / $orders, 2 ) : 0.0;
		$m['koszt_api_zl']         = round( $m['koszt_api_usd'] * Assumptions::USD_PLN, 2 );
		$m['koszt_api_usd']        = round( $m['koszt_api_usd'], 4 );
		$m['oszczednosc_zl']       = round( $m['oszczednosc_h'] * Assumptions::HOURLY_PLN, 2 );
		$m['przychod']             = round( $revenue, 2 );
		return $m;
	}

	/** Wskaźniki dla ostatnich $n pełnych tygodni (od najstarszego). */
	public static function weeks( int $n = 8 ): array {
		$monday = new \DateTimeImmutable( 'monday this week', wp_timezone() );
		$out    = array();
		for ( $i = $n; $i >= 1; $i-- ) {
			$start = $monday->modify( "-{$i} weeks" );
			$out[] = self::period( $start->format( 'Y-m-d' ), $start->modify( '+6 days' )->format( 'Y-m-d' ) );
		}
		return $out;
	}

	/** Stany magazynowe (zawsze dane rzeczywiste ze sklepu). */
	public static function stock(): array {
		$out = array( 'brak' => array(), 'malo' => array(), 'produkty' => 0 );
		foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'type' => array( 'simple', 'variable' ) ) ) as $p ) {
			$items = $p->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $p->get_children() ) ) : array( $p );
			foreach ( $items as $item ) {
				if ( ! $item->managing_stock() ) {
					continue;
				}
				$out['produkty']++;
				$qty = (int) $item->get_stock_quantity();
				$row = array( 'nazwa' => $item->get_name(), 'sku' => $item->get_sku(), 'stan' => $qty );
				if ( $qty <= 0 ) {
					$out['brak'][] = $row;
				} elseif ( $qty <= 3 ) {
					$out['malo'][] = $row;
				}
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------- źródła */

	private static function demo_messages( string $from, string $to ): array {
		$out = array();
		foreach ( Demo::get()['zgloszenia'] as $r ) {
			$day = substr( $r[0], 0, 10 );
			if ( $day >= $from && $day <= $to ) {
				$out[] = array_merge( $r, array( 1 ) );
			}
		}
		return $out;
	}

	/** Wiadomości ze skrzynki (etap III) i przekazane z czatu (etap IV). Czas obsługi szacowany z założeń. */
	private static function real_messages( string $from, string $to ): array {
		$map = array( 'pytanie' => 'pytanie', 'zwrot' => 'zwrot', 'reklamacja' => 'reklamacja', 'spam' => 'spam' );
		$out = array();
		$ids = get_posts(
			array(
				'post_type'   => Inbox::TYPE,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'date_query'  => array( array( 'after' => $from . ' 00:00:00', 'before' => $to . ' 23:59:59', 'inclusive' => true ) ),
			)
		);
		foreach ( $ids as $id ) {
			$ai   = get_post_meta( $id, '_bjt_ai', true ) ?: array();
			$cat  = $map[ $ai['kategoria'] ?? '' ] ?? 'pytanie';
			$sent = $ai['sentyment'] ?? 'neutralny';
			$out[] = array( get_the_date( 'Y-m-d H:i', $id ), 'czat' === get_post_meta( $id, '_bjt_source', true ) ? 'czat' : 'email', $cat, $sent, $ai ? Assumptions::AI_MIN[ $cat ] : Assumptions::MANUAL_MIN[ $cat ], $ai ? 1 : 0, 0, 0 );
		}
		return $out;
	}

	/** @return array{0:int,1:float,2:int} zamówienia, przychód, w tym zamówień demo */
	private static function sales( string $from, string $to ): array {
		$orders  = 0;
		$revenue = 0.0;
		$demo    = 0;
		foreach ( Demo::get()['sprzedaz'] as $day => [ $n, $value ] ) {
			if ( $day >= $from && $day <= $to ) {
				$orders  += $n;
				$revenue += $value;
				$demo    += $n;
			}
		}
		$real = wc_get_orders(
			array(
				'status'       => array( 'wc-processing', 'wc-completed' ),
				'date_created' => strtotime( $from . ' 00:00:00 ' . wp_timezone_string() ) . '...' . strtotime( $to . ' 23:59:59 ' . wp_timezone_string() ),
				'limit'        => -1,
			)
		);
		foreach ( $real as $order ) {
			$orders++;
			$revenue += (float) $order->get_total();
		}
		return array( $orders, $revenue, $demo );
	}
}
