<?php
/**
 * Czatbot obsługi klienta: RAG (baza wiedzy) + narzędzie statusu zamówienia
 * + przekazanie rozmowy człowiekowi.
 *
 * Model nie ma żadnych narzędzi zapisu. Jedyne narzędzie czyta status zamówienia
 * z arkusza i wymaga zgodności numeru z adresem e-mail.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Assistant {

	const MAX_TOOL_ROUNDS = 2;
	const LOOKUPS_PER_HOUR = 5; // ochrona przed zgadywaniem numerów zamówień

	private GeminiClient $client;
	private string $version;
	private string $ip;
	private array $trace = array(); // przebieg dla ewaluacji: wyszukiwanie, narzędzia, tokeny
	private string $customer = '';  // wszystko, co napisał klient (weryfikacja argumentów narzędzia)
	private int $lookups = 0;       // sprawdzenia zamówień w bieżącym pytaniu

	public function __construct( string $version = '', ?GeminiClient $client = null, string $ip = '' ) {
		$this->client  = $client ?? new GeminiClient();
		$this->version = $version ?: Settings::get( 'prompt_chat' );
		$this->ip      = $ip;
	}

	public static function schema(): array {
		return array(
			'type'             => 'object',
			'properties'       => array(
				'jezyk_klienta'        => array( 'type' => 'string', 'description' => 'Język ostatniej wiadomości klienta, np. polski, English, Deutsch. Odpowiedź pisz w tym języku.' ),
				'odpowiedz'            => array( 'type' => 'string' ),
				'zrodla'               => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
				'nastroj_klienta'      => array( 'type' => 'string', 'enum' => array( 'spokojny', 'zdenerwowany' ) ),
				'przekaz_do_czlowieka' => array( 'type' => 'boolean' ),
				'powod_przekazania'    => array( 'type' => 'string' ),
			),
			'required'         => array( 'odpowiedz', 'zrodla', 'nastroj_klienta', 'przekaz_do_czlowieka', 'powod_przekazania' ),
			'propertyOrdering' => array( 'jezyk_klienta', 'nastroj_klienta', 'odpowiedz', 'zrodla', 'przekaz_do_czlowieka', 'powod_przekazania' ),
		);
	}

	public static function tools(): array {
		return array(
			array(
				'functionDeclarations' => array(
					array(
						'name'        => 'sprawdz_status_zamowienia',
						'description' => 'Zwraca status, datę, kwotę i pozycje zamówienia. Działa tylko, gdy numer i e-mail pasują do tego samego zamówienia.',
						'parameters'  => array(
							'type'       => 'object',
							'properties' => array(
								'numer' => array( 'type' => 'string', 'description' => 'Numer zamówienia, same cyfry.' ),
								'email' => array( 'type' => 'string', 'description' => 'Adres e-mail podany przy zamówieniu.' ),
							),
							'required'   => array( 'numer', 'email' ),
						),
					),
				),
			),
		);
	}

	/**
	 * @param array $messages Historia: [ ['role' => 'user'|'assistant', 'content' => '…'], … ], ostatnia od klienta.
	 * @return array{answer: string, sources: array, handoff: bool, reason: string, mood: string, trace: array}
	 */
	public function respond( array $messages ): array {
		$this->trace    = array(); // jeden przebieg = jedno pytanie
		$this->lookups  = 0;
		$question       = end( $messages )['content'];
		$this->customer = implode( "\n", array_column( array_filter( $messages, static fn( $m ) => 'user' === $m['role'] ), 'content' ) );

		// 1. Wyszukanie w bazie wiedzy po ostatnim pytaniu i poprzednim pytaniu klienta
		//    (krótkie dopytania typu „a ile to kosztuje?” same nic nie znajdą).
		$asked  = array_values( array_filter( $messages, static fn( $m ) => 'user' === $m['role'] ) );
		$prev   = count( $asked ) >= 2 ? $asked[ count( $asked ) - 2 ]['content'] . "\n" : '';
		$chunks = KnowledgeBase::search( $prev . $question, 5, 0.55, $this->client );
		$this->trace['rag'] = array_map( static fn( $c ) => $c['id'] . ' (' . $c['wynik'] . ')', $chunks );

		$base = $chunks
			? implode( "\n\n", array_map( static fn( $c ) => "[{$c['id']}] {$c['tytul']}\n{$c['tekst']}", $chunks ) )
			: '(brak pasujących fragmentów)';
		$system = str_replace( '{{BAZA}}', $base, Prompts::get( 'chat', $this->version ) );

		// 2. Rozmowa w formacie Gemini (assistant → model).
		$contents = array();
		foreach ( $messages as $m ) {
			$contents[] = array(
				'role'  => 'assistant' === $m['role'] ? 'model' : 'user',
				'parts' => array( array( 'text' => $m['content'] ) ),
			);
		}

		// 3. Narzędzie tylko wtedy, gdy klient podał numer i e-mail: model nie ma czego wymyślać,
		//    a zwykłe pytania nie kosztują dodatkowej rundy.
		$offer = (bool) preg_match( '/(?<!\d)\d{2,10}(?!\d)/', $this->customer ) && (bool) preg_match( '/[^\s@]+@[^\s@]+\.[a-z]{2,}/i', $this->customer );
		$this->trace['narzedzie_dostepne'] = $offer;

		// 4. Pętla narzędzi: model może poprosić o status zamówienia (maks. 2 razy).
		$tokens = array( 0, 0 );
		for ( $round = 0; ; $round++ ) {
			$r = $this->client->generate(
				array_filter(
					array(
					'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
					'contents'          => $contents,
					'tools'             => $offer ? self::tools() : null,
					'generationConfig'  => array(
						'temperature'        => 0.2,
						'maxOutputTokens'    => 600,
						'responseMimeType'   => 'application/json',
						'responseJsonSchema' => self::schema(),
					),
					)
				),
				'czat-' . $this->version
			);
			$tokens[0] += $r['input_tokens'];
			$tokens[1] += $r['output_tokens'];

			if ( ! $r['calls'] || $round >= self::MAX_TOOL_ROUNDS ) {
				break;
			}
			$contents[] = array( 'role' => 'model', 'parts' => $r['parts'] ); // bez zmian: thoughtSignature
			$responses  = array();
			foreach ( $r['calls'] as $call ) {
				$result                = $this->run_tool( $call['name'], (array) ( $call['args'] ?? array() ) );
				$this->trace['tools'][] = array( 'narzedzie' => $call['name'], 'argumenty' => self::mask( (array) ( $call['args'] ?? array() ) ), 'wynik' => $result );
				$responses[]           = array(
					'functionResponse' => array_filter(
						array(
							'name'     => $call['name'],
							'id'       => $call['id'] ?? null,
							'response' => $result,
						)
					),
				);
			}
			$contents[] = array( 'role' => 'user', 'parts' => $responses );
		}
		$data = json_decode( $r['text'], true );
		if ( ! is_array( $data ) || ! isset( $data['odpowiedz'] ) ) {
			// Zdarza się pusta odpowiedź albo kolejne wywołanie narzędzia zamiast JSON-a:
			// ostatnia próba z wyłączonymi narzędziami wymusza odpowiedź zgodną ze schematem.
			$this->trace['ponowienie'] = $r['calls'] ? 'kolejne wywołanie narzędzia' : 'brak JSON (' . $r['finish'] . ')';
			$r = $this->client->generate(
				array(
					'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
					'contents'          => $contents,
					'tools'             => self::tools(),
					'toolConfig'        => array( 'functionCallingConfig' => array( 'mode' => 'NONE' ) ),
					'generationConfig'  => array(
						'temperature'        => 0.2,
						'maxOutputTokens'    => 600,
						'responseMimeType'   => 'application/json',
						'responseJsonSchema' => self::schema(),
					),
				),
				'czat-' . $this->version
			);
			$tokens[0] += $r['input_tokens'];
			$tokens[1] += $r['output_tokens'];
			$data       = json_decode( $r['text'], true );
		}
		$this->trace['tokens'] = $tokens;
		if ( ! is_array( $data ) || ! isset( $data['odpowiedz'] ) ) {
			throw new \RuntimeException( 'Model nie zwrócił odpowiedzi (finishReason: ' . $r['finish'] . ').' );
		}
		return $this->guard( $data, $chunks );
	}

	/** Zabezpieczenia po stronie kodu: niezależne od tego, co „uwierzył” model. */
	private function guard( array $data, array $chunks ): array {
		$answer = trim( wp_strip_all_tags( (string) $data['odpowiedz'] ) );
		$mood   = 'zdenerwowany' === ( $data['nastroj_klienta'] ?? '' ) ? 'zdenerwowany' : 'spokojny';

		// Linki tylko do własnej domeny (model nie poleci obcej strony po wstrzyknięciu polecenia).
		$host   = wp_parse_url( home_url(), PHP_URL_HOST );
		$answer = preg_replace_callback(
			'~https?://[^\s)]+~i',
			static fn( $m ) => wp_parse_url( $m[0], PHP_URL_HOST ) === $host ? $m[0] : '[link usunięty]',
			$answer
		);

		$known   = array_column( $chunks, 'tytul', 'id' );
		$sources = array();
		foreach ( (array) ( $data['zrodla'] ?? array() ) as $id ) {
			if ( isset( $known[ $id ] ) ) {
				$sources[] = array( 'id' => $id, 'tytul' => $known[ $id ] ); // tylko fragmenty, które naprawdę dostał
			}
		}

		// Jeśli model odsyła do konsultanta, klient powinien od razu dostać formularz przekazania.
		$refers  = (bool) preg_match( '/konsultant|consultant|berater/iu', $answer );
		$handoff = ! empty( $data['przekaz_do_czlowieka'] ) || 'zdenerwowany' === $mood || $refers;
		return array(
			'answer'  => mb_substr( $answer, 0, 1200 ),
			'sources' => $sources,
			'handoff' => $handoff,
			'reason'  => $handoff ? ( (string) ( $data['powod_przekazania'] ?? '' ) ?: ( $refers ? 'odpowiedź odsyła do konsultanta' : 'klient zdenerwowany' ) ) : '',
			'mood'    => $mood,
			'trace'   => $this->trace,
		);
	}

	private function run_tool( string $name, array $args ): array {
		if ( 'sprawdz_status_zamowienia' !== $name ) {
			return array( 'blad' => 'nieznane narzędzie' );
		}
		$number = preg_replace( '/\D/', '', (string) ( $args['numer'] ?? '' ) );
		$email  = sanitize_email( (string) ( $args['email'] ?? '' ) );
		if ( ! $number || strlen( $number ) > 10 || ! is_email( $email ) ) {
			return array( 'blad' => 'Potrzebny jest numer zamówienia (cyfry) i poprawny adres e-mail.' );
		}

		// Numer i e-mail muszą pochodzić od klienta: model nie może ich wymyślić ani wziąć z polecenia w treści.
		if ( ! preg_match( '/(?<!\d)' . preg_quote( $number, '/' ) . '(?!\d)/', $this->customer ) || false === mb_stripos( $this->customer, $email ) ) {
			return array( 'blad' => 'Numer zamówienia i e-mail muszą pochodzić z wiadomości klienta. Poproś klienta o te dane.' );
		}
		if ( ++$this->lookups > 1 ) {
			return array( 'blad' => 'Można sprawdzić jedno zamówienie na pytanie.' );
		}

		$key   = 'bajtownia_ai_lookup_' . md5( $this->ip );
		$count = (int) get_transient( $key );
		if ( $this->ip && $count >= self::LOOKUPS_PER_HOUR ) {
			return array( 'blad' => 'Przekroczono limit sprawdzeń zamówień. Spróbuj za godzinę albo skontaktuj się z obsługą.' );
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		$r = apply_filters( 'bajtownia_sheets_order_status', new \WP_Error( 'brak', 'Integracja z arkuszem jest wyłączona.' ), $number, $email );
		if ( is_wp_error( $r ) ) {
			return array( 'blad' => 'System statusów zamówień jest chwilowo niedostępny.' );
		}
		if ( empty( $r['found'] ) ) {
			return array( 'znaleziono' => false, 'uwaga' => 'Nie ma zamówienia o tym numerze z tym adresem e-mail.' );
		}
		return array(
			'znaleziono'  => true,
			'numer'       => $r['number'],
			'data'        => $r['date'],
			'status'      => $r['status'],
			'pozycje'     => $r['items'],
			'kwota_zl'    => $r['total'],
			'aktualizacja' => $r['updated'],
		);
	}

	/** W przebiegu (logi, ewaluacja) e-mail tylko w formie skróconej. */
	private static function mask( array $args ): array {
		if ( isset( $args['email'] ) ) {
			$args['email'] = preg_replace( '/^(.).*(@.*)$/', '$1***$2', (string) $args['email'] );
		}
		return $args;
	}
}
