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
			throw new \RuntimeException( 'Brak stałej BAJTOWNIA_GEMINI_KEY w wp-config.php.' );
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
		$body = array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
			'contents'          => array(
				array(
					'role'  => 'user',
					'parts' => $parts,
				),
			),
			'generationConfig'  => array(
				'temperature'        => $temperature,
				'responseMimeType'   => 'application/json',
				'responseJsonSchema' => $schema,
			),
		);

		$start = microtime( true );
		for ( $attempt = 1; ; $attempt++ ) {
			$response = wp_remote_post(
				sprintf( self::ENDPOINT, rawurlencode( $this->model ) ),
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

		$text = '';
		foreach ( $decoded['candidates'][0]['content']['parts'] ?? array() as $part ) {
			$text .= $part['text'] ?? '';
		}
		$data = json_decode( $text, true );
		if ( ! is_array( $data ) ) {
			$reason = $decoded['candidates'][0]['finishReason'] ?? 'brak';
			throw new \RuntimeException( 'Gemini zwrócił niepoprawny JSON (finishReason: ' . $reason . ').' );
		}

		$usage  = $decoded['usageMetadata'] ?? array();
		$result = array(
			'data'          => $data,
			'input_tokens'  => (int) ( $usage['promptTokenCount'] ?? 0 ),
			// Tokeny „myślenia” są płatne jak wyjściowe.
			'output_tokens' => (int) ( $usage['candidatesTokenCount'] ?? 0 ) + (int) ( $usage['thoughtsTokenCount'] ?? 0 ),
			'seconds'       => round( microtime( true ) - $start, 2 ),
			'model'         => $decoded['modelVersion'] ?? $this->model,
		);

		Usage::record( $task, $result['model'], $result['input_tokens'], $result['output_tokens'] );

		return $result;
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
