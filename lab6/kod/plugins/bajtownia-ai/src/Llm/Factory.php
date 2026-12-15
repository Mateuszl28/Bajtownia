<?php
/**
 * Wybór dostawcy według ustawienia „Dostawca modelu”.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Llm;

use Bajtownia\AI\Settings;

defined( 'ABSPATH' ) || exit;

class Factory {

	public static function make( string $provider = '' ): LlmProvider {
		return match ( $provider ?: Settings::get( 'provider' ) ) {
			'ollama' => new OllamaProvider(),
			default  => new GeminiProvider(),
		};
	}
}
