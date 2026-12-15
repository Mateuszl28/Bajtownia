<?php
/**
 * Interfejs dostawcy modelu językowego. Reszta pluginu zależy tylko od niego:
 * zmiana dostawcy (Gemini, Ollama, …) to jedna nowa klasa i jedno ustawienie.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Llm;

defined( 'ABSPATH' ) || exit;

interface LlmProvider {

	/**
	 * @param string $system      Prompt systemowy (rola, zasady, format).
	 * @param array  $messages    [ ['role' => 'user'|'assistant', 'content' => '…'], … ]
	 * @param int    $max_tokens  Limit długości odpowiedzi.
	 * @param float  $temperature 0 = powtarzalnie, 0,7–1 = twórczo.
	 * @param array  $options     Opcjonalnie:
	 *                            'schema'  => JSON Schema odpowiedzi (wymuszony JSON),
	 *                            'tools'   => [ ['name', 'description', 'parameters'], … ],
	 *                            'on_tool' => callable( string $name, array $args ): array — wykonanie narzędzia,
	 *                            'task'    => nazwa zadania do statystyk.
	 * @return array{text: string, input_tokens: int, output_tokens: int, model: string, tool_calls: array}
	 * @throws \RuntimeException Przy błędzie API (komunikat dla administratora).
	 */
	public function complete( string $system, array $messages, int $max_tokens = 1024, float $temperature = 0.5, array $options = array() ): array;

	/** Nazwa do wyświetlenia w panelu i dzienniku, np. „gemini-3.5-flash-lite”. */
	public function name(): string;
}
