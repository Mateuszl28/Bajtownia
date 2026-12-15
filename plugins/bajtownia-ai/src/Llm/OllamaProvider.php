<?php
/**
 * Implementacja LlmProvider dla modelu lokalnego w Ollamie
 * (endpoint zgodny z OpenAI: /v1/chat/completions). Model lokalny nic nie kosztuje,
 * a dane klientów nie opuszczają serwera.
 *
 * Konfiguracja (plik z sekretami): BAJTOWNIA_OLLAMA_URL (domyślnie http://localhost:11434),
 * BAJTOWNIA_OLLAMA_MODEL (np. llama3.2).
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Llm;

use Bajtownia\AI\Usage;

defined( 'ABSPATH' ) || exit;

class OllamaProvider implements LlmProvider {

	const MAX_TOOL_ROUNDS = 2;

	private string $url;
	private string $model;

	public function __construct() {
		$this->url   = rtrim( defined( 'BAJTOWNIA_OLLAMA_URL' ) ? BAJTOWNIA_OLLAMA_URL : 'http://localhost:11434', '/' );
		$this->model = defined( 'BAJTOWNIA_OLLAMA_MODEL' ) ? BAJTOWNIA_OLLAMA_MODEL : 'llama3.2';
	}

	public function name(): string {
		return 'ollama/' . $this->model;
	}

	public function complete( string $system, array $messages, int $max_tokens = 1024, float $temperature = 0.5, array $options = array() ): array {
		Usage::check();
		$chat = array_merge( array( array( 'role' => 'system', 'content' => $system ) ), $messages );
		$body = array(
			'model'       => $this->model,
			'max_tokens'  => $max_tokens,
			'temperature' => $temperature,
		);
		if ( ! empty( $options['schema'] ) ) {
			$body['response_format'] = array(
				'type'        => 'json_schema',
				'json_schema' => array( 'name' => 'odpowiedz', 'schema' => $options['schema'] ),
			);
		}
		if ( ! empty( $options['tools'] ) ) {
			$body['tools'] = array_map( static fn( $t ) => array( 'type' => 'function', 'function' => $t ), array_values( $options['tools'] ) );
		}
		$tokens = array( 0, 0 );
		$calls  = array();

		for ( $round = 0; ; $round++ ) {
			$data       = $this->post( $body + array( 'messages' => $chat ) );
			$message    = $data['choices'][0]['message'] ?? array();
			$tokens[0] += (int) ( $data['usage']['prompt_tokens'] ?? 0 );
			$tokens[1] += (int) ( $data['usage']['completion_tokens'] ?? 0 );
			if ( empty( $message['tool_calls'] ) || empty( $options['on_tool'] ) || $round >= self::MAX_TOOL_ROUNDS ) {
				break;
			}
			$chat[] = $message;
			foreach ( $message['tool_calls'] as $call ) {
				$args    = json_decode( $call['function']['arguments'] ?? '{}', true ) ?: array();
				$result  = (array) call_user_func( $options['on_tool'], $call['function']['name'], $args );
				$calls[] = array( 'name' => $call['function']['name'], 'args' => $args, 'result' => $result );
				$chat[]  = array( 'role' => 'tool', 'tool_call_id' => $call['id'] ?? '', 'content' => wp_json_encode( $result ) );
			}
		}

		Usage::record( $options['task'] ?? 'inne', $this->name(), $tokens[0], $tokens[1] ); // cennik: 0 zł
		return array(
			'text'          => (string) ( $message['content'] ?? '' ),
			'input_tokens'  => $tokens[0],
			'output_tokens' => $tokens[1],
			'model'         => $this->name(),
			'tool_calls'    => $calls,
		);
	}

	private function post( array $body ): array {
		$response = wp_remote_post(
			$this->url . '/v1/chat/completions',
			array(
				'timeout' => 120, // model lokalny na CPU bywa wolny
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			throw new \RuntimeException( 'Ollama: brak połączenia (' . $response->get_error_message() . ') — czy Ollama działa?' );
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code ) {
			throw new \RuntimeException( 'Ollama (' . $code . '): ' . ( $data['error']['message'] ?? 'nieznany błąd' ) );
		}
		return (array) $data;
	}
}
