<?php
/**
 * Klasyfikacja e-maila: kategoria, priorytet, sentyment, język.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class EmailClassifier {

	const CATEGORIES = array( 'reklamacja', 'zwrot', 'pytanie', 'spam' );
	const PRIORITIES = array( 'niski', 'normalny', 'wysoki', 'pilny' );
	const SENTIMENTS = array( 'negatywny', 'neutralny', 'pozytywny' );

	private string $version;

	public function __construct( string $version = '', private ?GeminiClient $client = null ) {
		$this->version  = $version ?: Settings::get( 'prompt_email' );
		$this->client ??= new GeminiClient();
	}

	/** Schemat odpowiedzi: model nie może zwrócić kategorii spoza listy ani pominąć pola. */
	public static function schema(): array {
		return array(
			'type'             => 'object',
			'properties'       => array(
				'kategoria'        => array( 'type' => 'string', 'enum' => self::CATEGORIES ),
				'priorytet'        => array( 'type' => 'string', 'enum' => self::PRIORITIES ),
				'sentyment'        => array( 'type' => 'string', 'enum' => self::SENTIMENTS ),
				'jezyk'            => array(
					'type'        => 'string',
					'description' => 'Kod ISO 639-1, małe litery.',
				),
				'numer_zamowienia' => array( 'type' => array( 'string', 'null' ) ),
				'uzasadnienie'     => array( 'type' => 'string' ),
			),
			'required'         => array( 'kategoria', 'priorytet', 'sentyment', 'jezyk', 'numer_zamowienia', 'uzasadnienie' ),
			'propertyOrdering' => array( 'uzasadnienie', 'kategoria', 'priorytet', 'sentyment', 'jezyk', 'numer_zamowienia' ),
		);
	}

	/**
	 * @param array{from?: string, subject?: string, body: string} $email
	 * @return array Wynik modelu + 'tokens' i 'model'.
	 */
	public function classify( array $email ): array {
		// Treść klienta trafia do modelu jako dane w znacznikach, nie jako polecenia.
		$text = sprintf(
			"<email>\nOd: %s\nTemat: %s\n\n%s\n</email>",
			$email['from'] ?? '',
			$email['subject'] ?? '',
			$email['body']
		);

		$result = $this->client->json(
			Prompts::get( 'email', $this->version ),
			array( array( 'text' => $text ) ),
			self::schema(),
			0.0,
			'email-' . $this->version
		);

		$data              = $result['data'];
		$data['jezyk']     = strtolower( substr( (string) ( $data['jezyk'] ?? '' ), 0, 2 ) );
		$data['_tokens']   = array( $result['input_tokens'], $result['output_tokens'] );
		$data['_model']    = $result['model'];
		$data['_seconds']  = $result['seconds'];
		$data['_prompt']   = $this->version;

		return $data;
	}
}
