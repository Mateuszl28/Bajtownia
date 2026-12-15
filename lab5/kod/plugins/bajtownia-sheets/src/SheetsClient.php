<?php
/**
 * Klient aplikacji Apps Script: POST z JSON-em { token, action, ... }.
 *
 * @package Bajtownia_Sheets
 */

namespace Bajtownia\Sheets;

defined( 'ABSPATH' ) || exit;

class SheetsClient {

	public function configured(): bool {
		return defined( 'BAJTOWNIA_SHEETS_WEBAPP_URL' ) && BAJTOWNIA_SHEETS_WEBAPP_URL
			&& defined( 'BAJTOWNIA_SHEETS_TOKEN' ) && BAJTOWNIA_SHEETS_TOKEN;
	}

	/**
	 * @throws \RuntimeException Opis błędu zrozumiały dla administratora.
	 */
	public function call( string $action, array $payload = array(), int $timeout = 20 ): array {
		if ( ! $this->configured() ) {
			throw new \RuntimeException( __( 'Brak adresu aplikacji lub tokenu (BAJTOWNIA_SHEETS_WEBAPP_URL, BAJTOWNIA_SHEETS_TOKEN w pliku z sekretami).', 'bajtownia-sheets' ) );
		}
		$start    = microtime( true );
		$response = wp_remote_post(
			BAJTOWNIA_SHEETS_WEBAPP_URL,
			array(
				'timeout'     => $timeout,
				'redirection' => 5, // Apps Script odpowiada przekierowaniem na googleusercontent.com
				'headers'     => array( 'Content-Type' => 'application/json' ),
				'body'        => wp_json_encode( array( 'token' => BAJTOWNIA_SHEETS_TOKEN, 'action' => $action ) + $payload ),
			)
		);
		$ms = (int) round( ( microtime( true ) - $start ) * 1000 );

		if ( is_wp_error( $response ) ) {
			$this->log( $action, 'błąd', $ms, $response->get_error_message() );
			throw new \RuntimeException( sprintf( __( 'Brak połączenia z arkuszem: %s', 'bajtownia-sheets' ), $response->get_error_message() ) );
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $data ) ) {
			$this->log( $action, 'błąd', $ms, "HTTP {$code}" );
			if ( 404 === $code ) {
				$msg = __( 'Arkusz nie odpowiada (HTTP 404) — sprawdź adres aplikacji /exec i czy wdrożenie jest aktywne.', 'bajtownia-sheets' );
			} elseif ( in_array( $code, array( 401, 403 ), true ) ) {
				$msg = sprintf( __( 'Brak dostępu do aplikacji (HTTP %d) — wdrożenie musi mieć dostęp „każdy”.', 'bajtownia-sheets' ), $code );
			} elseif ( $code >= 500 ) {
				$msg = sprintf( __( 'Serwer arkusza chwilowo niedostępny (HTTP %d).', 'bajtownia-sheets' ), $code );
			} elseif ( 200 === $code ) {
				$msg = __( 'Arkusz odpowiedział stroną zamiast danych JSON — prawdopodobnie zły adres albo wdrożenie wymaga logowania.', 'bajtownia-sheets' );
			} else {
				$msg = sprintf( __( 'Nieoczekiwana odpowiedź arkusza (HTTP %d).', 'bajtownia-sheets' ), $code );
			}
			throw new \RuntimeException( $msg );
		}
		if ( empty( $data['ok'] ) ) {
			$this->log( $action, 'błąd', $ms, (string) ( $data['error'] ?? '?' ) );
			$messages = array(
				'forbidden'         => __( 'Arkusz odrzucił token — wartość TOKEN w Apps Script musi być taka sama jak BAJTOWNIA_SHEETS_TOKEN.', 'bajtownia-sheets' ),
				'sheet_not_allowed' => __( 'Ta zakładka nie jest na liście dozwolonych w Apps Script.', 'bajtownia-sheets' ),
			);
			throw new \RuntimeException( $messages[ $data['error'] ?? '' ] ?? sprintf( __( 'Arkusz zwrócił błąd: %s', 'bajtownia-sheets' ), $data['error'] ?? '?' ) );
		}
		$this->log( $action, 'ok', $ms );
		return $data;
	}

	/** Ostatnie 50 wywołań (bez treści i tokenu) na stronę ustawień. */
	private function log( string $action, string $result, int $ms, string $detail = '' ): void {
		$log = get_option( 'bajtownia_sheets_log', array() );
		array_unshift( $log, array( current_time( 'mysql' ), $action, $result, $ms, $detail ) );
		update_option( 'bajtownia_sheets_log', array_slice( $log, 0, 50 ), false );
	}
}
