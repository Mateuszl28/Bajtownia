<?php
/**
 * Baza wiedzy dla czatbota (RAG): fragmenty dokumentów firmy + embeddingi.
 *
 * Indeks: każda sekcja „## …” dokumentu Markdown to jeden fragment (z tytułem
 * dokumentu na początku, żeby fragment był zrozumiały bez reszty).
 * Wyszukiwanie: podobieństwo kosinusowe wektora pytania do wektorów fragmentów.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class KnowledgeBase {

	const OPTION = 'bajtownia_ai_kb';

	/** Buduje indeks z plików *.md w katalogu. @return int liczba fragmentów */
	public static function index( string $dir, ?GeminiClient $client = null ): int {
		$chunks = array();
		foreach ( glob( trailingslashit( $dir ) . '*.md' ) as $file ) {
			$text  = str_replace( "\r\n", "\n", file_get_contents( $file ) );
			$title = preg_match( '/^# (.+)$/m', $text, $m ) ? trim( $m[1] ) : basename( $file, '.md' );
			$parts = preg_split( '/^## /m', $text );
			$intro = trim( preg_replace( '/^# .+$/m', '', array_shift( $parts ) ) );
			if ( $intro ) {
				$chunks[] = self::chunk( $file, $title, $title, $intro );
			}
			foreach ( $parts as $part ) {
				[ $heading, $body ] = array_pad( explode( "\n", $part, 2 ), 2, '' );
				$chunks[]           = self::chunk( $file, $title, trim( $heading ), trim( $body ) );
			}
		}
		if ( ! $chunks ) {
			throw new \RuntimeException( 'Brak plików .md w ' . $dir );
		}

		$client  = $client ?? new GeminiClient();
		$vectors = $client->embed( array_map( static fn( $c ) => $c['tytul'] . "\n" . $c['tekst'], $chunks ), 'RETRIEVAL_DOCUMENT' );
		foreach ( $chunks as $i => &$c ) {
			$c['v'] = self::normalize( $vectors[ $i ] );
		}
		unset( $c );

		update_option(
			self::OPTION,
			array(
				'czas'      => current_time( 'mysql' ),
				'fragmenty' => $chunks,
			),
			false
		);
		return count( $chunks );
	}

	private static function chunk( string $file, string $doc, string $heading, string $body ): array {
		$slug = basename( $file, '.md' );
		return array(
			'id'       => $slug . '#' . sanitize_title( $heading ),
			'dokument' => $doc,
			'tytul'    => $doc === $heading ? $doc : $doc . ' › ' . $heading,
			'tekst'    => $body,
		);
	}

	/**
	 * Najbliższe fragmenty dla pytania.
	 *
	 * @return array<int, array{id: string, tytul: string, tekst: string, wynik: float}>
	 */
	public static function search( string $query, int $k = 4, float $min = 0.45, ?GeminiClient $client = null ): array {
		$kb = get_option( self::OPTION );
		if ( empty( $kb['fragmenty'] ) ) {
			return array();
		}
		$client = $client ?? new GeminiClient();
		$q      = self::normalize( $client->embed( array( $query ), 'RETRIEVAL_QUERY' )[0] );

		$scored = array();
		foreach ( $kb['fragmenty'] as $c ) {
			$score = 0.0;
			foreach ( $q as $i => $x ) {
				$score += $x * $c['v'][ $i ];
			}
			if ( $score >= $min ) {
				$scored[] = array(
					'id'    => $c['id'],
					'tytul' => $c['tytul'],
					'tekst' => $c['tekst'],
					'wynik' => round( $score, 3 ),
				);
			}
		}
		usort( $scored, static fn( $a, $b ) => $b['wynik'] <=> $a['wynik'] );
		return array_slice( $scored, 0, $k );
	}

	public static function stats(): array {
		$kb = get_option( self::OPTION );
		return array(
			'czas'      => $kb['czas'] ?? null,
			'fragmenty' => count( $kb['fragmenty'] ?? array() ),
		);
	}

	/** Wektory skrócone do 768 wymiarów trzeba znormalizować przed liczeniem podobieństwa. */
	private static function normalize( array $v ): array {
		$norm = sqrt( array_sum( array_map( static fn( $x ) => $x * $x, $v ) ) ) ?: 1.0;
		return array_map( static fn( $x ) => $x / $norm, $v );
	}
}
