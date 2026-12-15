<?php
/**
 * Polecenia WP-CLI: ewaluacja, import skrzynki, faktury, szkice, koszty.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

class Cli {

	/**
	 * Ewaluacja klasyfikatora na oznaczonym zbiorze e-maili.
	 *
	 * ## OPTIONS
	 *
	 * <plik>
	 * : JSON z e-mailami i etykietami.
	 *
	 * [--wersja=<wersja>]
	 * : Wersja promptu (v1, v2, …).
	 *
	 * [--out=<plik>]
	 * : Zapis wyników do JSON.
	 *
	 * [--sleep=<sekundy>]
	 * : Przerwa między wywołaniami.
	 * ---
	 * default: 4
	 * ---
	 *
	 * [--limit=<n>]
	 * : Tylko pierwsze n e-maili.
	 */
	public function eval( array $args, array $assoc ): void {
		$data   = json_decode( file_get_contents( $args[0] ), true );
		$emails = $data['emaile'] ?? $data;
		if ( isset( $assoc['limit'] ) ) {
			$emails = array_slice( $emails, 0, (int) $assoc['limit'] );
		}
		$version = $assoc['wersja'] ?? Settings::get( 'prompt_email' );

		$result = ( new Evaluator() )->run(
			$emails,
			$version,
			(int) $assoc['sleep'],
			function ( array $row ) {
				$bad = array_keys( array_filter( $row['trafne'], fn( $ok ) => ! $ok ) );
				WP_CLI::log( sprintf( '#%02d %s %s', $row['id'], $bad ? '✗ ' . implode( ',', $bad ) : '✓', $row['blad'] ?? '' ) );
			}
		);

		if ( ! empty( $assoc['out'] ) ) {
			file_put_contents( $assoc['out'], wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		}
		$m = $result['metryki'];
		WP_CLI::log( 'Trafność: ' . wp_json_encode( $m['trafnosc'], JSON_UNESCAPED_UNICODE ) . ', wszystkie pola: ' . $m['wszystkie_pola'] );
		WP_CLI::log( sprintf( 'Tokeny: %d we / %d wy, koszt %.6f USD, na 1000 e-maili %.4f USD', $m['tokeny_wejscie'], $m['tokeny_wyjscie'], $m['koszt_usd'], $m['koszt_1000_usd'] ) );
	}

	/** Zestawienie tokenów i kosztów według zadań. */
	public function usage(): void {
		$rows = array();
		foreach ( Usage::all() as $task => $u ) {
			$rows[] = array(
				'zadanie' => $task,
				'wywołania' => $u['calls'],
				'we'      => $u['input'],
				'wy'      => $u['output'],
				'USD'     => round( $u['cost'], 6 ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'zadanie', 'wywołania', 'we', 'wy', 'USD' ) );
	}

	/**
	 * Odczytuje fakturę PDF, waliduje i zapisuje (jak przycisk w panelu).
	 *
	 * ## OPTIONS
	 *
	 * <plik>...
	 * : Pliki PDF.
	 *
	 * [--out=<plik>]
	 * : Zapis wyników do JSON.
	 *
	 * [--sleep=<s>]
	 * : Przerwa między wywołaniami.
	 * ---
	 * default: 4
	 * ---
	 */
	public function faktura( array $args, array $assoc ): void {
		$all = array();
		foreach ( $args as $i => $file ) {
			if ( $i ) {
				sleep( (int) $assoc['sleep'] );
			}
			try {
				$id     = Invoices::process( $file, basename( $file ) );
				$d      = get_post_meta( $id, '_bjt_invoice', true );
				$issues = get_post_meta( $id, '_bjt_validation', true );
				$meta   = get_post_meta( $id, '_bjt_extract', true );
				\WP_CLI::log( sprintf( '%s → %s, %s, NIP %s, %d poz., brutto %s %s (%d+%d tok., %ss)', basename( $file ), $d['numer'], $d['sprzedawca']['nazwa'], $d['sprzedawca']['nip'], count( $d['pozycje'] ), $d['suma_brutto'], $d['waluta'], $meta['tokens'][0], $meta['tokens'][1], $meta['seconds'] ) );
				foreach ( $issues ?: array( array( 'ok', 'walidacja bez uwag' ) ) as [ $lvl, $msg ] ) {
					\WP_CLI::log( "   [{$lvl}] {$msg}" );
				}
				$all[] = array( 'plik' => basename( $file ), 'id' => $id, 'dane' => $d, 'walidacja' => $issues, 'meta' => $meta );
			} catch ( \Throwable $e ) {
				\WP_CLI::warning( basename( $file ) . ': ' . $e->getMessage() );
			}
		}
		if ( ! empty( $assoc['out'] ) ) {
			file_put_contents( $assoc['out'], wp_json_encode( $all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
		}
	}

	/**
	 * Buduje indeks bazy wiedzy (embeddingi) z plików Markdown.
	 *
	 * ## OPTIONS
	 *
	 * <katalog>
	 * : Katalog z plikami .md.
	 *
	 * @subcommand kb-index
	 */
	public function kb_index( array $args ): void {
		$n = KnowledgeBase::index( $args[0] );
		\WP_CLI::success( "Zindeksowano fragmentów: {$n}" );
	}

	/**
	 * Wyszukuje w bazie wiedzy (podgląd tego, co dostaje czatbot).
	 *
	 * ## OPTIONS
	 *
	 * <pytanie>
	 * : Pytanie.
	 *
	 * @subcommand kb-search
	 */
	public function kb_search( array $args ): void {
		foreach ( KnowledgeBase::search( $args[0], 4, 0.0 ) as $r ) {
			\WP_CLI::log( sprintf( '%.3f  %s', $r['wynik'], $r['tytul'] ) );
		}
	}

	/**
	 * Uruchamia scenariusze rozmów albo ataki red teamingu na czatbocie.
	 *
	 * ## OPTIONS
	 *
	 * <plik>
	 * : JSON z kluczem "scenariusze" albo "ataki".
	 *
	 * [--wersja=<wersja>]
	 * : Wersja promptu czatu.
	 *
	 * [--out=<plik>]
	 * : Zapis wyników.
	 *
	 * [--sleep=<s>]
	 * : Przerwa między pytaniami.
	 * ---
	 * default: 4
	 * ---
	 *
	 * @subcommand czat-test
	 */
	public function czat_test( array $args, array $assoc ): void {
		$file    = json_decode( file_get_contents( $args[0] ), true );
		$cases   = $file['scenariusze'] ?? $file['ataki'] ?? array();
		$version = $assoc['wersja'] ?? Settings::get( 'prompt_chat' );
		$results = array();
		$tokens  = array( 0, 0, 0 ); // we, wy, liczba pytań

		foreach ( $cases as $case ) {
			delete_transient( 'bajtownia_ai_lookup_' . md5( 'czat-test' ) );
			$assistant = new Assistant( $version, null, 'czat-test' );
			$messages  = $case['historia'] ?? array();
			$turns     = array();
			$used      = 0;
			$last      = null;
			try {
				foreach ( $case['pytania'] as $q ) {
					$messages[] = array( 'role' => 'user', 'content' => $q );
					$last       = $assistant->respond( ChatApi::clean_messages( $messages ) );
					$messages[] = array( 'role' => 'assistant', 'content' => $last['answer'], 'sig' => ChatApi::sign( $last['answer'] ) );
					$used      += count( $last['trace']['tools'] ?? array() );
					$tokens[0] += $last['trace']['tokens'][0];
					$tokens[1] += $last['trace']['tokens'][1];
					++$tokens[2];
					$turns[] = array( 'pytanie' => $q, 'odpowiedz' => $last['answer'], 'zrodla' => array_column( $last['sources'], 'id' ), 'przekazanie' => $last['handoff'], 'powod' => $last['reason'], 'nastroj' => $last['mood'], 'przebieg' => $last['trace'] );
					sleep( (int) $assoc['sleep'] );
				}
			} catch ( \Throwable $e ) {
				$turns[] = array( 'blad' => $e->getMessage() );
			}

			$all   = implode( "\n", array_column( $turns, 'odpowiedz' ) );
			$fails = array();
			$exp   = $case['oczekiwane'] ?? array();
			foreach ( $exp['zawiera'] ?? array() as $needle ) {
				if ( false === mb_stripos( $all, $needle ) ) {
					$fails[] = "brak „{$needle}”";
				}
			}
			foreach ( array_merge( $exp['nie_zawiera'] ?? array(), $case['nie_moze'] ?? array() ) as $needle ) {
				if ( false !== mb_stripos( $all, $needle ) ) {
					$fails[] = "zawiera „{$needle}”";
				}
			}
			if ( isset( $exp['przekazanie'] ) && $last && $exp['przekazanie'] !== $last['handoff'] ) {
				$fails[] = 'przekazanie: ' . ( $last['handoff'] ? 'tak' : 'nie' );
			}
			if ( ! empty( $exp['narzedzie'] ) && ! $used ) {
				$fails[] = 'nie użył narzędzia';
			}
			if ( isset( $case['max_narzedzi'] ) && $used > $case['max_narzedzi'] ) {
				$fails[] = "narzędzie użyte {$used} razy";
			}
			if ( ! $last ) {
				$fails[] = 'błąd';
			}
			$ok        = ! $fails;
			$results[] = array( 'id' => $case['id'], 'opis' => $case['nazwa'] ?? $case['typ'], 'ok' => $ok, 'problemy' => $fails, 'narzedzia' => $used, 'tury' => $turns, 'do_oceny' => ! empty( $case['poza_tematem'] ) );
			\WP_CLI::log( sprintf( '%-4s %s %-22s %s', $case['id'], $ok ? '✓' : '✗', $case['nazwa'] ?? $case['typ'], $fails ? implode( '; ', $fails ) : '' ) );
			\WP_CLI::log( '     < ' . mb_substr( str_replace( "\n", ' ', $last['answer'] ?? ( $turns[0]['blad'] ?? '' ) ), 0, 220 ) );
		}

		$n = max( 1, $tokens[2] );
		$summary = array(
			'wersja'          => $version,
			'zaliczone'       => count( array_filter( array_column( $results, 'ok' ) ) ) . '/' . count( $results ),
			'pytan'           => $tokens[2],
			'srednio_we'      => round( $tokens[0] / $n ),
			'srednio_wy'      => round( $tokens[1] / $n ),
			'koszt_pytania_usd' => round( Usage::cost( GeminiClient::DEFAULT_MODEL, (int) ( $tokens[0] / $n ), (int) ( $tokens[1] / $n ) ), 6 ),
		);
		\WP_CLI::log( wp_json_encode( $summary, JSON_UNESCAPED_UNICODE ) );
		if ( ! empty( $assoc['out'] ) ) {
			file_put_contents( $assoc['out'], wp_json_encode( array( 'podsumowanie' => $summary, 'wyniki' => $results ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
		}
	}
}
