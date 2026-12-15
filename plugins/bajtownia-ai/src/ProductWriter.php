<?php
/**
 * Generator opisów produktów dla administratora: propozycja od modelu,
 * podgląd w metaboxie, zapis dopiero po zatwierdzeniu przez człowieka.
 *
 * Ta sama logika (generate()) obsługuje endpoint REST i zadania w tle
 * (akcja masowa „Generuj opisy AI” na liście produktów).
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

use Bajtownia\AI\Llm\Factory;
use Bajtownia\AI\Llm\LlmProvider;

defined( 'ABSPATH' ) || exit;

class ProductWriter {

	const HOOK     = 'bajtownia_ai_describe';
	const PROPOSAL = '_bjt_ai_proposal';
	const META     = '_bjt_meta_description';
	const ALLOWED  = array(
		'p'      => array(),
		'ul'     => array(),
		'li'     => array(),
		'strong' => array(),
	);

	public function __construct( private ?LlmProvider $llm = null ) {}

	public function init(): void {
		add_action( 'add_meta_boxes_product', array( $this, 'metabox' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'apply' ) );
		add_action( self::HOOK, array( $this, 'generate_in_background' ) );
		add_filter( 'bulk_actions-edit-product', array( $this, 'bulk_action' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle_bulk' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'bulk_notice' ) );
		add_action( 'template_redirect', array( $this, 'meta_tag' ) );
	}

	public static function schema(): array {
		return array(
			'type'             => 'object',
			'properties'       => array(
				'description'       => array( 'type' => 'string' ),
				'short_description' => array( 'type' => 'string' ),
				'meta_description'  => array( 'type' => 'string' ),
				'tags'              => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'maxItems' => 5 ),
			),
			'required'         => array( 'description', 'short_description', 'meta_description', 'tags' ),
			'propertyOrdering' => array( 'description', 'short_description', 'meta_description', 'tags' ),
		);
	}

	/**
	 * Propozycja opisu: wywołanie modelu, walidacja i czyszczenie odpowiedzi.
	 * Treść od modelu traktujemy jak dane od użytkownika.
	 *
	 * @throws \RuntimeException Błąd API albo niepoprawna struktura.
	 */
	public function generate( \WC_Product $product ): array {
		$context = self::context( $product );
		$llm     = $this->llm ?? Factory::make();
		$result  = $llm->complete(
			Prompts::get( 'product', 'v1' ),
			array( array( 'role' => 'user', 'content' => $context ) ),
			1200,
			0.7, // tekst twórczy: wyższa temperatura
			array( 'schema' => self::schema(), 'task' => 'opis-produktu' )
		);

		$json = json_decode( trim( $result['text'] ), true );
		if ( ! is_array( $json ) || empty( $json['description'] ) ) {
			throw new \RuntimeException( __( 'Model zwrócił niepoprawny format — spróbuj ponownie.', 'bajtownia-ai' ) );
		}
		$proposal = array(
			'description'       => wp_kses( (string) $json['description'], self::ALLOWED ),
			'short_description' => sanitize_text_field( (string) ( $json['short_description'] ?? '' ) ),
			'meta_description'  => mb_substr( sanitize_text_field( (string) ( $json['meta_description'] ?? '' ) ), 0, 160 ),
			'tags'              => array_values( array_filter( array_map( 'sanitize_text_field', array_slice( (array) ( $json['tags'] ?? array() ), 0, 5 ) ) ) ),
			'model'             => $result['model'],
			'tokens'            => array( $result['input_tokens'], $result['output_tokens'] ),
			'czas'              => current_time( 'mysql' ),
		);
		$proposal['ostrzezenia'] = self::check_facts( $proposal['description'] . ' ' . $proposal['short_description'] . ' ' . $proposal['meta_description'], $context );
		return $proposal;
	}

	/**
	 * Prosta kontrola zmyśleń: liczby z jednostką w propozycji, których nie ma w danych produktu.
	 *
	 * @return string[]
	 */
	public static function check_facts( string $text, string $context ): array {
		$norm = static fn( $s ) => strtolower( str_replace( array( ' ', "\u{00A0}", ',' ), array( '', '', '.' ), $s ) );
		$ctx  = $norm( wp_strip_all_tags( $context ) );
		preg_match_all( '/\d+(?:[.,]\d+)?\s?(?:gb|tb|mb\/s|mb|ghz|hz|w|mah|h|godz\w*|cali|"|mm|kg|g|dpi|mies\w*|lat\w*|rdzeni\w*|%)(?![a-ząćęłńóśźż])/iu', wp_strip_all_tags( str_replace( '<', ' <', $text ) ), $m );
		$warnings = array();
		// Liczby w danych produktu jako całe tokeny („12” nie pasuje do „512 GB”).
		preg_match_all( '/\d+(?:\.\d+)?/', $ctx, $known );
		$known = array_flip( $known[0] );
		foreach ( array_unique( $m[0] ) as $value ) {
			$num = rtrim( str_replace( ',', '.', preg_replace( '/[^\d.,]/', '', $value ) ), '.' );
			if ( false === strpos( $ctx, $norm( $value ) ) && ! isset( $known[ $num ] ) ) {
				$warnings[] = sprintf( __( '„%s” nie występuje w danych produktu — sprawdź, czy to prawda.', 'bajtownia-ai' ), $value );
			}
		}
		return $warnings;
	}

	/** Dane produktu dla modelu: nazwa, kategorie, atrybuty, pola ACF, obecny krótki opis. */
	public static function context( \WC_Product $product ): string {
		$id    = $product->get_id();
		$lines = array( 'Nazwa: ' . $product->get_name() );
		if ( $product->get_sku() ) {
			$lines[] = 'SKU: ' . $product->get_sku();
		}
		$lines[] = 'Kategorie: ' . wp_strip_all_tags( wc_get_product_category_list( $id, ', ' ) );
		foreach ( $product->get_attributes() as $attribute ) {
			$values  = $attribute->is_taxonomy() ? wc_get_product_terms( $id, $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
			$lines[] = wc_attribute_label( $attribute->get_name() ) . ': ' . implode( ', ', $values );
		}
		if ( function_exists( 'get_field' ) ) {
			foreach ( array( 'producent' => 'Producent', 'czas_realizacji' => 'Czas realizacji' ) as $field => $label ) {
				$value = get_field( $field, $id );
				if ( $value ) {
					$lines[] = $label . ': ' . wp_strip_all_tags( (string) $value );
				}
			}
			$warranty = (int) get_field( 'gwarancja', $id );
			if ( $warranty ) {
				$lines[] = 'Gwarancja: ' . $warranty . ' miesięcy';
			}
			foreach ( (array) get_field( 'specyfikacja', $id ) as $row ) {
				if ( ! empty( $row['parametr'] ) ) {
					$lines[] = wp_strip_all_tags( $row['parametr'] ) . ': ' . wp_strip_all_tags( (string) $row['wartosc'] );
				}
			}
		}
		$short = wp_strip_all_tags( $product->get_short_description() );
		if ( $short ) {
			$lines[] = 'Obecny krótki opis: ' . $short;
		}
		return "Dane produktu:\n" . implode( "\n", $lines );
	}

	/* ------------------------------------------------------------ REST */

	public function routes(): void {
		register_rest_route(
			ChatApi::NS,
			'/describe/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'describe' ),
				'permission_callback' => static fn( $request ) => current_user_can( 'edit_post', (int) $request['id'] ),
			)
		);
	}

	public function describe( \WP_REST_Request $request ) {
		$product = wc_get_product( (int) $request['id'] );
		if ( ! $product ) {
			return new \WP_Error( 'not_found', __( 'Nie znaleziono produktu.', 'bajtownia-ai' ), array( 'status' => 404 ) );
		}
		try {
			return $this->generate( $product );
		} catch ( LimitException $e ) {
			return new \WP_Error( 'daily_limit', __( 'Dzienny limit tokenów wyczerpany — generowanie wróci jutro.', 'bajtownia-ai' ), array( 'status' => 429 ) );
		} catch ( \RuntimeException $e ) {
			return new \WP_Error( 'llm_error', $e->getMessage(), array( 'status' => 502 ) );
		}
	}

	/* ------------------------------------------------------------ metabox */

	public function metabox(): void {
		add_meta_box( 'bajtownia-ai-writer', __( 'Asystent AI — opis produktu', 'bajtownia-ai' ), array( $this, 'render_metabox' ), 'product', 'normal', 'high' );
	}

	public function render_metabox( \WP_Post $post ): void {
		$proposal = get_post_meta( $post->ID, self::PROPOSAL, true ) ?: array();
		$meta     = get_post_meta( $post->ID, self::META, true );
		wp_nonce_field( 'bajtownia_ai_apply', 'bajtownia_ai_nonce' );
		?>
		<p>
			<button type="button" class="button" id="bjt-ai-generate" data-id="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Generuj propozycję', 'bajtownia-ai' ); ?></button>
			<span class="description"><?php esc_html_e( 'Model pisze tylko na podstawie danych produktu (nazwa, kategorie, atrybuty, pola Producent, Gwarancja, Specyfikacja). Sprawdź propozycję przed zapisem — model potrafi zmyślić cechę.', 'bajtownia-ai' ); ?></span>
		</p>
		<div id="bjt-ai-status" aria-live="polite">
			<?php if ( $proposal ) : ?>
				<div class="notice notice-info inline"><p><?php printf( esc_html__( 'Propozycja z generowania w tle (%1$s, %2$s) — sprawdź i zaznacz „Zastosuj”.', 'bajtownia-ai' ), esc_html( $proposal['czas'] ), esc_html( $proposal['model'] ) ); ?></p></div>
			<?php endif; ?>
		</div>
		<ul id="bjt-ai-warnings" class="bjt-ai-warnings">
			<?php foreach ( $proposal['ostrzezenia'] ?? array() as $w ) : ?>
				<li><?php echo esc_html( $w ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p><label for="bjt-ai-description"><strong><?php esc_html_e( 'Opis', 'bajtownia-ai' ); ?></strong></label><br>
			<textarea name="bajtownia_ai[description]" id="bjt-ai-description" rows="9" class="large-text"><?php echo esc_textarea( $proposal['description'] ?? '' ); ?></textarea></p>
		<p><label for="bjt-ai-short"><strong><?php esc_html_e( 'Krótki opis', 'bajtownia-ai' ); ?></strong></label><br>
			<textarea name="bajtownia_ai[short_description]" id="bjt-ai-short" rows="2" class="large-text"><?php echo esc_textarea( $proposal['short_description'] ?? '' ); ?></textarea></p>
		<p><label for="bjt-ai-meta"><strong><?php esc_html_e( 'Meta description', 'bajtownia-ai' ); ?></strong> <span class="description" id="bjt-ai-meta-count"></span></label><br>
			<input type="text" name="bajtownia_ai[meta_description]" id="bjt-ai-meta" class="large-text" maxlength="160" value="<?php echo esc_attr( $proposal['meta_description'] ?? $meta ); ?>"></p>
		<p><label for="bjt-ai-tags"><strong><?php esc_html_e( 'Tagi', 'bajtownia-ai' ); ?></strong> <span class="description"><?php esc_html_e( '(oddzielone przecinkami)', 'bajtownia-ai' ); ?></span></label><br>
			<input type="text" name="bajtownia_ai[tags]" id="bjt-ai-tags" class="large-text" value="<?php echo esc_attr( implode( ', ', $proposal['tags'] ?? array() ) ); ?>"></p>
		<p><label><input type="checkbox" name="bajtownia_ai[apply]" value="1"> <strong><?php esc_html_e( 'Zastosuj przy zapisie produktu', 'bajtownia-ai' ); ?></strong></label>
			<span class="description"><?php esc_html_e( '(zastępuje opis, krótki opis, meta description i dodaje tagi)', 'bajtownia-ai' ); ?></span></p>
		<?php
	}

	/** Zapis po zatwierdzeniu: WooCommerce woła ten hak przed zapisem produktu (bez pętli save_post). */
	public function apply( \WC_Product $product ): void {
		if ( empty( $_POST['bajtownia_ai']['apply'] ) // phpcs:ignore WordPress.Security.NonceVerification -- weryfikacja niżej.
			|| ! isset( $_POST['bajtownia_ai_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['bajtownia_ai_nonce'] ), 'bajtownia_ai_apply' )
			|| ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		$data = wp_unslash( $_POST['bajtownia_ai'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- czyszczone niżej pole po polu.
		if ( ! empty( $data['description'] ) ) {
			$product->set_description( wp_kses( $data['description'], self::ALLOWED ) );
		}
		if ( ! empty( $data['short_description'] ) ) {
			$product->set_short_description( sanitize_text_field( $data['short_description'] ) );
		}
		$product->update_meta_data( self::META, mb_substr( sanitize_text_field( $data['meta_description'] ?? '' ), 0, 160 ) );
		$tags = array_filter( array_map( 'trim', explode( ',', sanitize_text_field( $data['tags'] ?? '' ) ) ) );
		if ( $tags ) {
			$ids = array();
			foreach ( array_slice( $tags, 0, 5 ) as $tag ) {
				$term  = term_exists( $tag, 'product_tag' ) ?: wp_insert_term( $tag, 'product_tag' );
				$ids[] = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
			}
			$product->set_tag_ids( array_unique( array_merge( $product->get_tag_ids(), array_filter( $ids ) ) ) );
		}
		$product->delete_meta_data( self::PROPOSAL );
	}

	public function assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_script( 'bajtownia-ai-admin', plugin_dir_url( BAJTOWNIA_AI_PATH . 'bajtownia-ai.php' ) . 'assets/admin.js', array( 'wp-api-fetch' ), BAJTOWNIA_AI_VERSION, true );
		wp_add_inline_style( 'wp-admin', '.bjt-ai-warnings li{color:#8a6100}.bjt-ai-warnings li::before{content:"! "}' );
	}

	/* ------------------------------------------------------------ akcja masowa */

	public function bulk_action( array $actions ): array {
		$actions['bajtownia_ai_generate'] = __( 'Generuj opisy AI', 'bajtownia-ai' );
		return $actions;
	}

	public function handle_bulk( string $redirect, string $action, array $ids ): string {
		if ( 'bajtownia_ai_generate' !== $action || ! current_user_can( 'edit_products' ) ) {
			return $redirect;
		}
		foreach ( $ids as $id ) {
			as_enqueue_async_action( self::HOOK, array( 'product_id' => (int) $id ), 'bajtownia-ai' );
		}
		return add_query_arg( 'bajtownia_ai_queued', count( $ids ), $redirect );
	}

	public function bulk_notice(): void {
		$n = absint( $_GET['bajtownia_ai_queued'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- tylko komunikat.
		if ( $n ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( sprintf( __( 'Dodano do kolejki generowania opisów: %d. Propozycje pojawią się w edycji produktów (nic nie zostanie nadpisane bez zatwierdzenia).', 'bajtownia-ai' ), $n ) ) );
		}
	}

	/** Zadanie w tle: propozycja zapisana w meta, opis produktu bez zmian. */
	public function generate_in_background( int $product_id ): void {
		$product = wc_get_product( $product_id );
		if ( $product ) {
			update_post_meta( $product_id, self::PROPOSAL, $this->generate( $product ) );
		}
	}

	/* ------------------------------------------------------------ <head> */

	/** Meta description z pluginu na karcie produktu; zastępuje ogólny opis z motywu. */
	public function meta_tag(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}
		$meta = get_post_meta( get_queried_object_id(), self::META, true );
		if ( ! $meta ) {
			return;
		}
		remove_action( 'wp_head', 'bajtownia_meta_description', 1 ); // motyw Bajtownia wypisałby drugi znacznik
		add_action( 'wp_head', static fn() => printf( '<meta name="description" content="%s">' . "\n", esc_attr( $meta ) ), 1 );
	}
}
