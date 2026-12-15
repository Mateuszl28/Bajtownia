<?php
/**
 * Ewaluacja klasyfikatora na ręcznie oznaczonym zbiorze e-maili.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Evaluator {

	const FIELDS = array( 'kategoria', 'priorytet', 'sentyment', 'jezyk' );

	/**
	 * @param array    $emails   Lista e-maili z kluczem 'etykiety'.
	 * @param string   $version  Wersja promptu.
	 * @param int      $sleep    Przerwa między wywołaniami (limit zapytań na minutę).
	 * @param callable $progress Wywoływana po każdym e-mailu.
	 */
	public function run( array $emails, string $version, int $sleep = 0, ?callable $progress = null ): array {
		$classifier = new EmailClassifier( $version );
		$rows       = array();

		foreach ( $emails as $i => $email ) {
			if ( $i > 0 && $sleep ) {
				sleep( $sleep );
			}
			try {
				$pred  = $classifier->classify( $email );
				$error = null;
			} catch ( \Throwable $e ) {
				$pred  = array();
				$error = $e->getMessage();
			}

			$row = array(
				'id'        => $email['id'],
				'subject'   => $email['subject'],
				'oczekiwane' => $email['etykiety'],
				'model'     => array_intersect_key( $pred, array_flip( array_merge( self::FIELDS, array( 'numer_zamowienia', 'uzasadnienie' ) ) ) ),
				'trafne'    => array(),
				'tokeny'    => $pred['_tokens'] ?? array( 0, 0 ),
				'blad'      => $error,
			);
			foreach ( self::FIELDS as $f ) {
				$row['trafne'][ $f ] = isset( $pred[ $f ] ) && $pred[ $f ] === $email['etykiety'][ $f ];
			}
			if ( ! $error ) {
				$row['routing'] = Router::route( $pred );
			}
			$rows[] = $row;

			if ( $progress ) {
				$progress( $row );
			}
		}

		return array(
			'prompt'  => $version,
			'model'   => ( new GeminiClient() )->model(),
			'data'    => gmdate( 'Y-m-d H:i' ) . ' UTC',
			'metryki' => self::metrics( $rows ),
			'wyniki'  => $rows,
		);
	}

	public static function metrics( array $rows ): array {
		$n       = count( $rows );
		$acc     = array();
		$all_ok  = 0;
		$in      = 0;
		$out     = 0;
		$errors  = 0;
		$confusion = array();

		foreach ( self::FIELDS as $f ) {
			$acc[ $f ] = 0;
		}
		foreach ( $rows as $r ) {
			$ok = true;
			foreach ( self::FIELDS as $f ) {
				$acc[ $f ] += $r['trafne'][ $f ] ? 1 : 0;
				$ok         = $ok && $r['trafne'][ $f ];
			}
			$all_ok += $ok ? 1 : 0;
			$in     += $r['tokeny'][0];
			$out    += $r['tokeny'][1];
			$errors += $r['blad'] ? 1 : 0;

			$expected = $r['oczekiwane']['kategoria'];
			$got      = $r['model']['kategoria'] ?? 'błąd';
			$confusion[ $expected ][ $got ] = ( $confusion[ $expected ][ $got ] ?? 0 ) + 1;
		}

		$model = ( new GeminiClient() )->model();
		$cost  = Usage::cost( $model, $in, $out );

		return array(
			'n'                  => $n,
			'trafnosc'           => array_map( fn( $v ) => $n ? round( $v / $n, 3 ) : 0, $acc ),
			'wszystkie_pola'     => $n ? round( $all_ok / $n, 3 ) : 0,
			'bledy_api'          => $errors,
			'tokeny_wejscie'     => $in,
			'tokeny_wyjscie'     => $out,
			'koszt_usd'          => round( $cost, 6 ),
			'koszt_1000_usd'     => $n ? round( $cost / $n * 1000, 4 ) : 0,
			'macierz_kategorii'  => $confusion,
		);
	}
}
