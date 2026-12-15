<?php
/**
 * Publiczne API czatu (REST) i widget na stronie.
 *
 * Endpoint jest publiczny, więc limity: 10 pytań na 10 minut z jednego IP,
 * dzienny limit tokenów (Usage), maks. 6 wiadomości historii po 500 znaków.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class ChatApi {

	const NS             = 'bajtownia-ai/v1';
	const RATE_LIMIT     = 10;
	const RATE_WINDOW    = 10 * MINUTE_IN_SECONDS;
	const HANDOFF_LIMIT  = 3; // przekazań na godzinę z jednego IP
	const MAX_MESSAGES   = 6;
	const MAX_CHARS      = 500;

	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		if ( '1' === Settings::get( 'chat_enabled' ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
			add_action( 'wp_footer', array( $this, 'widget' ) );
		}
	}

	public function routes(): void {
		register_rest_route(
			self::NS,
			'/chat',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'chat' ),
				'permission_callback' => '__return_true', // publiczny — dlatego limity niżej
				'args'                => array( 'messages' => array( 'required' => true, 'type' => 'array' ) ),
			)
		);
		register_rest_route(
			self::NS,
			'/handoff',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handoff' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'messages' => array( 'required' => true, 'type' => 'array' ),
					'email'    => array( 'required' => true, 'type' => 'string' ),
					'zgoda'    => array( 'required' => true, 'type' => 'boolean' ),
				),
			)
		);
	}

	private static function ip(): string {
		return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	}

	/** Licznik w transiencie: true, jeśli limit przekroczony. */
	private static function limited( string $name, int $max, int $window ): bool {
		$key   = 'bajtownia_ai_rl_' . $name . '_' . md5( self::ip() );
		$count = (int) get_transient( $key );
		if ( $count >= $max ) {
			return true;
		}
		set_transient( $key, $count + 1, $window );
		return false;
	}

	/** Podpis odpowiedzi asystenta: historia wraca od przeglądarki, więc nie można jej ufać. */
	public static function sign( string $text ): string {
		return substr( hash_hmac( 'sha256', $text, wp_salt( 'auth' ) . 'bajtownia-chat' ), 0, 32 );
	}

	/**
	 * Historia od klienta: tylko role user/assistant, ostatnie 6, maks. 500 znaków.
	 * Wiadomość „assistant” bez poprawnego podpisu jest odrzucana (wstrzyknięcie fałszywej odpowiedzi).
	 */
	public static function clean_messages( $raw ): array {
		$messages = array();
		foreach ( array_slice( (array) $raw, -self::MAX_MESSAGES ) as $m ) {
			$role    = is_array( $m ) ? ( $m['role'] ?? '' ) : '';
			$content = is_array( $m ) ? mb_substr( sanitize_textarea_field( (string) ( $m['content'] ?? '' ) ), 0, self::MAX_CHARS ) : '';
			if ( 'assistant' === $role && ! hash_equals( self::sign( (string) ( $m['content'] ?? '' ) ), (string) ( $m['sig'] ?? '' ) ) ) {
				continue;
			}
			if ( in_array( $role, array( 'user', 'assistant' ), true ) && '' !== trim( $content ) ) {
				$messages[] = array( 'role' => $role, 'content' => $content );
			}
		}
		while ( $messages && 'user' !== $messages[0]['role'] ) {
			array_shift( $messages ); // Gemini wymaga, żeby rozmowa zaczynała się od użytkownika
		}
		return $messages;
	}

	public function chat( \WP_REST_Request $request ) {
		if ( self::limited( 'chat', self::RATE_LIMIT, self::RATE_WINDOW ) ) {
			return new \WP_Error( 'rate_limited', __( 'Za dużo pytań w krótkim czasie — spróbuj za kilka minut.', 'bajtownia-ai' ), array( 'status' => 429 ) );
		}
		$messages = self::clean_messages( $request['messages'] );
		if ( ! $messages || 'user' !== end( $messages )['role'] ) {
			return new \WP_Error( 'bad_request', __( 'Napisz pytanie.', 'bajtownia-ai' ), array( 'status' => 400 ) );
		}

		try {
			$r = ( new Assistant( '', null, self::ip() ) )->respond( $messages );
		} catch ( LimitException $e ) {
			return new \WP_Error( 'daily_limit', __( 'Asystent jest dziś niedostępny. Napisz do nas: kontakt@bajtownia.example.com albo zadzwoń: +48 500 000 000.', 'bajtownia-ai' ), array( 'status' => 503 ) );
		} catch ( \Throwable $e ) {
			if ( function_exists( 'wc_get_logger' ) ) {
				wc_get_logger()->warning( $e->getMessage(), array( 'source' => 'bajtownia-ai' ) );
			}
			return new \WP_Error( 'llm_error', __( 'Asystent jest chwilowo niedostępny. Spróbuj za chwilę albo napisz do nas: kontakt@bajtownia.example.com.', 'bajtownia-ai' ), array( 'status' => 503 ) );
		}

		$answer = $r['answer'] ?: __( 'Przepraszam, nie zrozumiałem — spróbuj zapytać inaczej.', 'bajtownia-ai' );
		return array(
			'answer'   => $answer,
			'sig'      => self::sign( $answer ),
			'sources'  => array_column( $r['sources'], 'tytul' ),
			'handoff'  => $r['handoff'],
			'products' => $r['products'] ?? array(),
		);
	}

	/** Klient zgodził się przekazać rozmowę: trafia do skrzynki (klasyfikacja i routing z etapu III). */
	public function handoff( \WP_REST_Request $request ) {
		$email = sanitize_email( (string) $request['email'] );
		if ( ! is_email( $email ) || true !== $request['zgoda'] ) {
			return new \WP_Error( 'bad_request', __( 'Podaj poprawny adres e-mail i zaznacz zgodę.', 'bajtownia-ai' ), array( 'status' => 400 ) );
		}
		if ( self::limited( 'handoff', self::HANDOFF_LIMIT, HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'rate_limited', __( 'Twoja sprawa jest już u konsultanta. Odpowiemy na e-mail.', 'bajtownia-ai' ), array( 'status' => 429 ) );
		}
		$messages = self::clean_messages( $request['messages'] );
		$lines    = array();
		foreach ( $messages as $m ) {
			$lines[] = ( 'user' === $m['role'] ? 'Klient: ' : 'Asystent: ' ) . $m['content'];
		}
		$first = $messages ? wp_trim_words( $messages[0]['content'], 8, '…' ) : '';
		$id    = Inbox::add( $email, 'Czat: ' . $first, "Rozmowa z asystentem przekazana przez klienta.\n\n" . implode( "\n\n", $lines ) );
		if ( ! $id ) {
			return new \WP_Error( 'error', __( 'Nie udało się przekazać rozmowy. Napisz do nas: kontakt@bajtownia.example.com.', 'bajtownia-ai' ), array( 'status' => 500 ) );
		}
		update_post_meta( $id, '_bjt_source', 'czat' );
		return array( 'message' => sprintf( __( 'Przekazałem rozmowę konsultantowi. Odpowiemy na %s w ciągu 1 dnia roboczego.', 'bajtownia-ai' ), $email ) );
	}

	public function assets(): void {
		$base = plugin_dir_url( BAJTOWNIA_AI_PATH . 'bajtownia-ai.php' ) . 'assets/';
		wp_enqueue_style( 'bajtownia-ai-chat', $base . 'chat.css', array(), BAJTOWNIA_AI_VERSION );
		wp_enqueue_script( 'bajtownia-ai-chat', $base . 'chat.js', array(), BAJTOWNIA_AI_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'bajtownia-ai-chat',
			'bajtowniaAi',
			array(
				'chat'    => esc_url_raw( rest_url( self::NS . '/chat' ) ),
				'handoff' => esc_url_raw( rest_url( self::NS . '/handoff' ) ),
				'privacy' => esc_url_raw( get_privacy_policy_url() ),
			)
		);
	}

	public function widget(): void {
		?>
		<section id="bjt-chat" class="bjt-chat" hidden aria-label="<?php esc_attr_e( 'Asystent Bajtowni', 'bajtownia-ai' ); ?>">
			<header class="bjt-chat__head">
				<strong><?php esc_html_e( 'Asystent Bajtowni', 'bajtownia-ai' ); ?></strong>
				<button type="button" class="bjt-chat__close" aria-label="<?php esc_attr_e( 'Zamknij', 'bajtownia-ai' ); ?>">×</button>
			</header>
			<p class="bjt-chat__info"><?php esc_html_e( 'Rozmawiasz z asystentem AI. Może się mylić — w ważnych sprawach poproś o konsultanta. Nie podawaj haseł ani danych karty.', 'bajtownia-ai' ); ?></p>
			<div class="bjt-chat__log" aria-live="polite"></div>
			<form class="bjt-chat__form">
				<label class="screen-reader-text" for="bjt-chat-q"><?php esc_html_e( 'Twoje pytanie', 'bajtownia-ai' ); ?></label>
				<input id="bjt-chat-q" name="q" maxlength="500" autocomplete="off" placeholder="<?php esc_attr_e( 'Zapytaj o dostawę, zwrot, zamówienie…', 'bajtownia-ai' ); ?>" required>
				<button><?php esc_html_e( 'Wyślij', 'bajtownia-ai' ); ?></button>
			</form>
		</section>
		<button type="button" id="bjt-chat-toggle" class="bjt-chat__toggle" aria-controls="bjt-chat" aria-expanded="false"><?php esc_html_e( 'Pomoc', 'bajtownia-ai' ); ?></button>
		<?php
	}
}
