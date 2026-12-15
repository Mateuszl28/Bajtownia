<?php
/**
 * Licznik tokenów i kosztów wywołań modelu, osobno dla każdego zadania.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Usage {

	const OPTION = 'bajtownia_ai_usage';

	/**
	 * Cennik w USD za 1 mln tokenów (płatny poziom, standard). Na darmowym poziomie
	 * Gemini API wywołania nic nie kosztują, ale liczymy koszt tak, jakby sklep płacił.
	 * Zmiana cennika: filtr `bajtownia_ai_pricing`.
	 */
	const PRICING = array(
		'gemini-3.5-flash-lite' => array( 0.30, 2.50 ),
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
	}

	public static function all(): array {
		return get_option( self::OPTION, array() );
	}
}
