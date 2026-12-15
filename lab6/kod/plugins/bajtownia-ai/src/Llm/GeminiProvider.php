<?php
/**
 * Implementacja LlmProvider dla Gemini API (generateContent).
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Llm;

use Bajtownia\AI\GeminiClient;

defined( 'ABSPATH' ) || exit;

class GeminiProvider implements LlmProvider {

	const MAX_TOOL_ROUNDS = 2;

	private GeminiClient $client;

	public function __construct( ?GeminiClient $client = null ) {
		$this->client = $client ?? new GeminiClient();
	}

	public function name(): string {
		return $this->client->model();
	}

	public function complete( string $system, array $messages, int $max_tokens = 1024, float $temperature = 0.5, array $options = array() ): array {
		$contents = array();
		foreach ( $messages as $m ) {
			$contents[] = array(
				'role'  => 'assistant' === $m['role'] ? 'model' : 'user',
				'parts' => array( array( 'text' => $m['content'] ) ),
			);
		}

		$config = array(
			'temperature'     => $temperature,
			'maxOutputTokens' => $max_tokens,
		);
		if ( ! empty( $options['schema'] ) ) {
			$config['responseMimeType']   = 'application/json';
			$config['responseJsonSchema'] = $options['schema'];
		}
		$body = array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
			'generationConfig'  => $config,
		);
		if ( ! empty( $options['tools'] ) ) {
			$body['tools'] = array( array( 'functionDeclarations' => array_values( $options['tools'] ) ) );
		}
		$task   = $options['task'] ?? 'inne';
		$tokens = array( 0, 0 );
		$calls  = array();

		for ( $round = 0; ; $round++ ) {
			$r = $this->client->generate( $body + array( 'contents' => $contents ), $task );
			$tokens[0] += $r['input_tokens'];
			$tokens[1] += $r['output_tokens'];
			if ( ! $r['calls'] || empty( $options['on_tool'] ) || $round >= self::MAX_TOOL_ROUNDS ) {
				break;
			}
			$contents[] = array( 'role' => 'model', 'parts' => $r['parts'] ); // bez zmian: thoughtSignature
			$responses  = array();
			foreach ( $r['calls'] as $call ) {
				$args        = (array) ( $call['args'] ?? array() );
				$result      = (array) call_user_func( $options['on_tool'], $call['name'], $args );
				$calls[]     = array( 'name' => $call['name'], 'args' => $args, 'result' => $result );
				$responses[] = array( 'functionResponse' => array_filter( array( 'name' => $call['name'], 'id' => $call['id'] ?? null, 'response' => $result ) ) );
			}
			$contents[] = array( 'role' => 'user', 'parts' => $responses );
		}

		// Zamiast JSON-a bywa puste pole albo kolejne wywołanie narzędzia: ostatnia próba bez narzędzi.
		if ( ! empty( $options['schema'] ) && ! is_array( json_decode( $r['text'], true ) ) ) {
			$retry = $body + array( 'contents' => $contents );
			if ( isset( $retry['tools'] ) ) {
				$retry['toolConfig'] = array( 'functionCallingConfig' => array( 'mode' => 'NONE' ) );
			}
			$r          = $this->client->generate( $retry, $task );
			$tokens[0] += $r['input_tokens'];
			$tokens[1] += $r['output_tokens'];
		}

		return array(
			'text'          => $r['text'],
			'input_tokens'  => $tokens[0],
			'output_tokens' => $tokens[1],
			'model'         => $r['model'],
			'tool_calls'    => $calls,
		);
	}
}
