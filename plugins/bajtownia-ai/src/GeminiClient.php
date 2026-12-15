<?php
/**
 * Klient Gemini API: jedno wywołanie generateContent z wymuszonym JSON-em.
 *
 * Nic nie wie o e-mailach ani fakturach: dostaje prompt systemowy, treść,
 * schemat odpowiedzi i temperaturę, a zwraca zdekodowany JSON i zużycie tokenów.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class GeminiClient {

	const ENDPOINT      = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';
	const DEFAULT_MODEL = 'gemini-3.5-flash-lite';

	private string $model;

	public function __construct( string $model = '' ) {
		if ( ! defined( 'BAJTOWNIA_GEMINI_KEY' ) || ! BAJTOWNIA_GEMINI_KEY ) {
			throw new \RuntimeException( 'Brak stałej BAJTOWNIA_GEMINI_KEY (plik z sekretami poza katalogiem publicznym).' );
		}
		$this->model = $model ?: ( Settings::get( 'model' ) ?: self::DEFAULT_MODEL );
	}

	public function model(): string {
		return $this->model;
	}

	/**
	 * Wywołuje model i zwraca odpowiedź zgodną ze schematem.
	 *
	 * @param string $system      Prompt systemowy (rola, zasady, format).
	 * @param array  $parts       Części wiadomości użytkownika: ['text' => …] albo ['inline_data' => [mime_type, data]].
	 * @param array  $schema      JSON Schema odpowiedzi (structured output).
	 * @param float  $temperature 0 = powtarzalne odpowiedzi (klasyfikacja, ekstrakcja).
	 * @param string $task        Nazwa zadania do statystyk kosztów.
	 * @return array{data: array, input_tokens: int, output_tokens: int, seconds: float, model: string}
	 */
	public function json( string $system, array $parts, array $schema, float $temperature = 0.0, string $task = 'inne' ): array {
		$r = $this->generate(
			array(
				'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
				'contents'          => array( array( 'role' => 'user', 'parts' => $parts ) ),
				'generationConfig'  => array(
					'temperature'        => $temperature,
					'responseMimeType'   => 'application/json',
					'responseJsonSchema' => $schema,
				),
			),
			$task
		);
		$data = json_decode( $r['text'], true );
		if ( ! is_array( $data ) ) {
			throw new \RuntimeException( 'Gemini zwrócił niepoprawny JSON (finishReason: ' . $r['finish'] . ').' );
		}
		return array( 'data' => $data ) + $r;
	}

	/**
	 * Surowe wywołanie generateContent (rozmowa, narzędzia, dowolna konfiguracja).
	 *
	 * @return array{parts: array, text: string, calls: array, finish: string, input_tokens: int, output_tokens: int, seconds: float, model: string}
	 */
	public function generate( array $body, string $task = 'inne' ): array {
		Usage::check();
		$start   = microtime( true );
		$decoded = $this->post( sprintf( self::ENDPOINT, rawurlencode( $this->model ) ), $body );

		$parts = $decoded['candidates'][0]['content']['parts'] ?? array();
		$text  = '';
		$calls = array();
		foreach ( $parts as $part ) {
			if ( isset( $part['functionCall'] ) ) {
				$calls[] = $part['functionCall'];
			} elseif ( empty( $part['thought'] ) ) {
				$text .= $part['text'] ?? '';
			}
		}

		$usage  = $decoded['usageMetadata'] ?? array();
		$result = array(
			'parts'         => $parts, // do odesłania modelowi bez zmian (thoughtSignature przy narzędziach)
			'text'          => $text,
			'calls'         => $calls,
			'finish'        => (string) ( $decoded['candidates'][0]['finishReason'] ?? 'brak' ),
			'input_tokens'  => (int) ( $usage['promptTokenCount'] ?? 0 ),
			// Tokeny „myślenia” są płatne jak wyjściowe.
			'output_tokens' => (int) ( $usage['candidatesTokenCount'] ?? 0 ) + (int) ( $usage['thoughtsTokenCount'] ?? 0 ),
			'seconds'       => round( microtime( true ) - $start, 2 ),
			'model'         => $decoded['modelVersion'] ?? $this->model,
		);
		Usage::record( $task, $result['model'], $result['input_tokens'], $result['output_tokens'] );

		return $result;
	}

	/**
	 * Wektory (embeddingi) dla listy tekstów — do wyszukiwania w bazie wiedzy.
	 *
	 * @param string $type RETRIEVAL_DOCUMENT (fragmenty bazy) albo RETRIEVAL_QUERY (pytanie).
	 * @return array<int, float[]>
	 */
	public function embed( array $texts, string $type = 'RETRIEVAL_DOCUMENT', string $model = 'gemini-embedding-2', int $dims = 768 ): array {
		Usage::check();
		$requests = array();
		foreach ( $texts as $text ) {
			$requests[] = array(
				'model'                => 'models/' . $model,
				'content'              => array( 'parts' => array( array( 'text' => $text ) ) ),
				'taskType'             => $type,
				'outputDimensionality' => $dims,
			);
		}
		$decoded = $this->post( sprintf( 'https://generativelanguage.googleapis.com/v1beta/models/%s:batchEmbedContents', rawurlencode( $model ) ), array( 'requests' => $requests ) );

		$vectors = array_map( static fn( $e ) => $e['values'], $decoded['embeddings'] ?? array() );
		if ( count( $vectors ) !== count( $texts ) ) {
			throw new \RuntimeException( 'Gemini: niepełna odpowiedź embeddingów.' );
		}
		// Embeddingi rozliczane tylko za wejście; liczba tokenów ≈ znaki / 4 (API jej nie zwraca).
		Usage::record( 'embedding', $model, (int) ( array_sum( array_map( 'mb_strlen', $texts ) ) / 4 ), 0 );
		return $vectors;
	}

	/** POST z ponawianiem 429/5xx; zwraca zdekodowany JSON albo rzuca wyjątek. */
	private function post( string $url, array $body ): array {
		for ( $attempt = 1; ; $attempt++ ) {
			$response = wp_remote_post(
				$url,
				array(
					'headers' => array(
						'x-goog-api-key' => BAJTOWNIA_GEMINI_KEY,
						'Content-Type'   => 'application/json',
					),
					'body'    => wp_json_encode( $body ),
					'timeout' => 90,
				)
			);
			if ( is_wp_error( $response ) ) {
				throw new \RuntimeException( 'Gemini: ' . $response->get_error_message() );
			}
			$code    = wp_remote_retrieve_response_code( $response );
			$decoded = json_decode( wp_remote_retrieve_body( $response ), true );

			// 503 (przeciążenie) i krótkie 429 ponawiamy; dłuższy limit zgłaszamy wyżej.
			if ( in_array( $code, array( 429, 500, 503 ), true ) && $attempt < 4 ) {
				$wait = $this->retry_delay( $decoded ) ?? ( 2 ** $attempt );
				if ( $wait <= 60 ) {
					sleep( (int) ceil( $wait ) );
					continue;
				}
			}
			break;
		}
		if ( 200 !== $code ) {
			$message = $decoded['error']['message'] ?? 'HTTP ' . $code;
			throw new \RuntimeException( 'Gemini (' . $code . '): ' . strtok( $message, "\n" ) );
		}
		return (array) $decoded;
	}

	/** Czas oczekiwania z odpowiedzi 429 (RetryInfo), w sekundach. */
	private function retry_delay( $decoded ): ?float {
		foreach ( $decoded['error']['details'] ?? array() as $detail ) {
			if ( isset( $detail['retryDelay'] ) ) {
				return (float) rtrim( $detail['retryDelay'], 's' );
			}
		}
		return null;
	}
}
