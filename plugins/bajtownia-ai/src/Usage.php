<?php
/**
 * Licznik tokenów i kosztów wywołań modelu, osobno dla każdego zadania.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Usage {

	const OPTION        = 'bajtownia_ai_usage';
	const LOG           = 'bajtownia_ai_log';
	const DAILY_DEFAULT = 200000; // tokenów dziennie, nadpisanie: stała BAJTOWNIA_AI_DAILY_TOKENS

	/**
	 * Cennik w USD za 1 mln tokenów (płatny poziom, standard). Na darmowym poziomie
	 * Gemini API wywołania nic nie kosztują, ale liczymy koszt tak, jakby sklep płacił.
	 * Zmiana cennika: filtr `bajtownia_ai_pricing`.
	 */
	const PRICING = array(
		'gemini-3.5-flash-lite' => array( 0.30, 2.50 ),
		'gemini-embedding'      => array( 0.15, 0.0 ),
	);

	/** Cena wejścia i wyjścia za 1 mln tokenów dla modelu (dopasowanie po prefiksie). */
	public static function price( string $model ): array {
		$pricing = apply_filters( 'bajtownia_ai_pricing', self::PRICING );
		foreach ( $pricing as $name => $price ) {
			if ( str_starts_with( $model, $name ) ) {
				return $price;
			}
		}
		return array( 0.0, 0.0 );
	}

	public static function cost( string $model, int $input, int $output ): float {
		[ $in, $out ] = self::price( $model );
		return ( $input * $in + $output * $out ) / 1_000_000;
	}

	public static function record( string $task, string $model, int $input, int $output ): void {
		$all          = get_option( self::OPTION, array() );
		$row          = $all[ $task ] ?? array( 'calls' => 0, 'input' => 0, 'output' => 0, 'cost' => 0.0 );
		$row['calls']++;
		$row['input']  += $input;
		$row['output'] += $output;
		$row['cost']   += self::cost( $model, $input, $output );
		$row['model']   = $model;
		$all[ $task ]   = $row;
		update_option( self::OPTION, $all, false );
		update_option( self::day_key(), self::today() + $input + $output, false );
		self::log( $task, $input, $output, self::cost( $model, $input, $output ) );
	}

	private static function day_key(): string {
		return 'bajtownia_ai_tokens_' . wp_date( 'Ymd' );
	}

	public static function daily_limit(): int {
		return defined( 'BAJTOWNIA_AI_DAILY_TOKENS' ) ? (int) BAJTOWNIA_AI_DAILY_TOKENS : self::DAILY_DEFAULT;
	}

	public static function today(): int {
		return (int) get_option( self::day_key(), 0 );
	}

	/** Blokada budżetu: po przekroczeniu dziennego limitu tokenów model nie jest wywoływany do północy. */
	public static function check(): void {
		if ( self::today() >= self::daily_limit() ) {
			throw new LimitException( 'Dzienny limit tokenów został wyczerpany.' );
		}
	}

	/** Dziennik ostatnich 100 wywołań: czas, zadanie, typ (admin/klient/system), tokeny. */
	private static function log( string $task, int $input, int $output, float $cost ): void {
		$type = str_starts_with( $task, 'czat' ) ? 'klient' : ( is_admin() || ( defined( 'REST_REQUEST' ) && current_user_can( 'edit_posts' ) ) ? 'admin' : 'system' );
		$log  = get_option( self::LOG, array() );
		array_unshift( $log, array( current_time( 'mysql' ), $type, $task, $input, $output, round( $cost, 6 ) ) );
		update_option( self::LOG, array_slice( $log, 0, 100 ), false );
	}

	public static function recent(): array {
		return get_option( self::LOG, array() );
	}

	public static function all(): array {
		return get_option( self::OPTION, array() );
	}
}
