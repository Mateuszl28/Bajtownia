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

use Bajtownia\AI\Llm\Factory;
use Bajtownia\AI\Llm\LlmProvider;

defined( 'ABSPATH' ) || exit;

class Assistant {

	const LOOKUPS_PER_HOUR = 5; // ochrona przed zgadywaniem numerów zamówień

	private LlmProvider $llm;
	private ?GeminiClient $embedder = null; // embeddingi bazy wiedzy (Gemini)
	private string $version;
	private string $ip;
	private array $trace = array(); // przebieg dla ewaluacji: wyszukiwanie, narzędzia, tokeny
	private string $customer = '';  // wszystko, co napisał klient (weryfikacja argumentów narzędzia)
	private int $lookups = 0;       // sprawdzenia zamówień w bieżącym pytaniu
	private array $catalog_ids = array();

	public function __construct( string $version = '', ?LlmProvider $llm = null, string $ip = '' ) {
		$this->llm     = $llm ?? Factory::make();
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
				'produkty'             => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'maxItems' => 3, 'description' => 'ID polecanych produktów z KATALOGU (0–3).' ),
				'nastroj_klienta'      => array( 'type' => 'string', 'enum' => array( 'spokojny', 'zdenerwowany' ) ),
				'przekaz_do_czlowieka' => array( 'type' => 'boolean' ),
				'powod_przekazania'    => array( 'type' => 'string' ),
			),
			'required'         => array( 'odpowiedz', 'zrodla', 'produkty', 'nastroj_klienta', 'przekaz_do_czlowieka', 'powod_przekazania' ),
			'propertyOrdering' => array( 'jezyk_klienta', 'nastroj_klienta', 'odpowiedz', 'zrodla', 'produkty', 'przekaz_do_czlowieka', 'powod_przekazania' ),
		);
	}

	public static function tools(): array {
		return array(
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
		$chunks = KnowledgeBase::search( $prev . $question, 5, 0.55 );
		$this->trace['rag'] = array_map( static fn( $c ) => $c['id'] . ' (' . $c['wynik'] . ')', $chunks );

		$base = $chunks
			? implode( "\n\n", array_map( static fn( $c ) => "[{$c['id']}] {$c['tytul']}\n{$c['tekst']}", $chunks ) )
			: '(brak pasujących fragmentów)';
		$catalog = Catalog::get();
		$system  = str_replace( array( '{{BAZA}}', '{{KATALOG}}' ), array( $base, $catalog['text'] ), Prompts::get( 'chat', $this->version ) );

		// 2. Narzędzie tylko wtedy, gdy klient podał numer i e-mail: model nie ma czego wymyślać,
		//    a zwykłe pytania nie kosztują dodatkowej rundy.
		$offer = (bool) preg_match( '/(?<!\\d)\\d{2,10}(?!\\d)/', $this->customer ) && (bool) preg_match( '/[^\\s@]+@[^\\s@]+\\.[a-z]{2,}/i', $this->customer );
		$this->trace['narzedzie_dostepne'] = $offer;

		// 3. Model (przez interfejs LlmProvider — dostawca z ustawień).
		$r = $this->llm->complete(
			$system,
			array_map( static fn( $m ) => array( 'role' => $m['role'], 'content' => $m['content'] ), $messages ),
			600,
			0.2,
			array(
				'schema'  => self::schema(),
				'tools'   => $offer ? self::tools() : array(),
				'on_tool' => fn( $name, $args ) => $this->run_tool( $name, $args ),
				'task'    => 'czat-' . $this->version,
			)
		);
		foreach ( $r['tool_calls'] as $call ) {
			$this->trace['tools'][] = array( 'narzedzie' => $call['name'], 'argumenty' => self::mask( $call['args'] ), 'wynik' => $call['result'] );
		}
		$this->trace['tokens'] = array( $r['input_tokens'], $r['output_tokens'] );
		$this->trace['model']  = $r['model'];

		$data = json_decode( $r['text'], true );
		if ( ! is_array( $data ) || ! isset( $data['odpowiedz'] ) ) {
			throw new \RuntimeException( 'Model nie zwrócił poprawnej odpowiedzi.' );
		}
		$this->catalog_ids = $catalog['ids'];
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

		// Produkty: tylko ID, które są w katalogu wysłanym modelowi; karty z bazy, maks. 3.
		$products = array();
		foreach ( array_slice( array_unique( array_map( 'intval', (array) ( $data['produkty'] ?? array() ) ) ), 0, 3 ) as $id ) {
			if ( in_array( $id, $this->catalog_ids, true ) && ( $card = Catalog::card( $id ) ) ) {
				$products[] = $card;
			} elseif ( $id ) {
				$this->trace['odrzucone_id'][] = $id;
			}
		}
		return array(
			'answer'  => mb_substr( $answer, 0, 1200 ),
			'sources'  => $sources,
			'products' => $products,
			'handoff'  => $handoff,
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
