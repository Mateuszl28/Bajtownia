<?php
/**
 * Skrzynka wiadomości od klientów: typ treści, klasyfikacja w tle i routing.
 *
 * Tytuł wpisu = temat, treść = treść e-maila, nadawca w polu `_bjt_from`.
 * Wynik modelu i routing zapisują się w meta, więc lista w panelu działa bez API.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Inbox {

	const TYPE = 'bjt_wiadomosc';
	const HOOK = 'bajtownia_ai_classify';

	public function init(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'wp_after_insert_post', array( $this, 'queue' ), 10, 3 );
		add_action( self::HOOK, array( $this, 'classify' ) );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'queue_filter' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_query' ) );
	}

	public function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Wiadomości', 'bajtownia-ai' ),
					'singular_name' => __( 'Wiadomość', 'bajtownia-ai' ),
					'add_new_item'  => __( 'Dodaj wiadomość', 'bajtownia-ai' ),
					'edit_item'     => __( 'Wiadomość od klienta', 'bajtownia-ai' ),
				),
				'public'          => false, // dane klientów: brak adresów na stronie i w REST
				'show_ui'         => true,
				'show_in_menu'    => Admin::MENU,
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'shop_order', // te same uprawnienia co zamówienia WooCommerce
				'map_meta_cap'    => true,
			)
		);
	}

	/** Dodaje wiadomość (import skrzynki, formularz kontaktowy, test). */
	public static function add( string $from, string $subject, string $body ): int {
		$id = wp_insert_post(
			array(
				'post_type'    => self::TYPE,
				'post_status'  => 'publish',
				'post_title'   => wp_strip_all_tags( $subject ),
				'post_content' => sanitize_textarea_field( $body ),
				'meta_input'   => array( '_bjt_from' => sanitize_email( $from ) ),
			),
			true
		);
		return is_wp_error( $id ) ? 0 : $id;
	}

	/** Nowa wiadomość → zadanie klasyfikacji w kolejce (odpowiedź API nie blokuje zapisu). */
	public function queue( int $post_id, \WP_Post $post, bool $update ): void {
		if ( self::TYPE !== $post->post_type || $update || 'publish' !== $post->post_status ) {
			return;
		}
		if ( '1' === Settings::get( 'auto_classify' ) && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK, array( 'post_id' => $post_id ), 'bajtownia-ai' );
		}
	}

	/** Zadanie w tle: klasyfikacja i routing jednej wiadomości. */
	public function classify( int $post_id ): array {
		$post = get_post( $post_id );
		if ( ! $post || self::TYPE !== $post->post_type ) {
			return array();
		}

		$result = ( new EmailClassifier() )->classify(
			array(
				'from'    => get_post_meta( $post_id, '_bjt_from', true ),
				'subject' => $post->post_title,
				'body'    => $post->post_content,
			)
		);
		$route = Router::route( $result );

		update_post_meta( $post_id, '_bjt_ai', $result );
		update_post_meta( $post_id, '_bjt_route', $route );
		update_post_meta( $post_id, '_bjt_queue', $route['kolejka'] );

		return $result + array( 'routing' => $route );
	}

	public function columns( array $cols ): array {
		return array(
			'cb'        => $cols['cb'],
			'title'     => __( 'Temat', 'bajtownia-ai' ),
			'bjt_from'  => __( 'Nadawca', 'bajtownia-ai' ),
			'bjt_cat'   => __( 'Kategoria', 'bajtownia-ai' ),
			'bjt_pri'   => __( 'Priorytet', 'bajtownia-ai' ),
			'bjt_sent'  => __( 'Sentyment', 'bajtownia-ai' ),
			'bjt_lang'  => __( 'Język', 'bajtownia-ai' ),
			'bjt_route' => __( 'Kolejka → osoba', 'bajtownia-ai' ),
			'bjt_draft' => __( 'Szkic', 'bajtownia-ai' ),
			'date'      => $cols['date'],
		);
	}

	public function column( string $col, int $post_id ): void {
		$ai    = get_post_meta( $post_id, '_bjt_ai', true ) ?: array();
		$route = get_post_meta( $post_id, '_bjt_route', true ) ?: array();

		switch ( $col ) {
			case 'bjt_from':
				echo esc_html( get_post_meta( $post_id, '_bjt_from', true ) );
				break;
			case 'bjt_cat':
				echo $ai ? '<span class="bjt-tag bjt-tag--' . esc_attr( $ai['kategoria'] ) . '">' . esc_html( $ai['kategoria'] ) . '</span>' : '<em>' . esc_html__( 'w kolejce', 'bajtownia-ai' ) . '</em>';
				break;
			case 'bjt_pri':
				echo $ai ? '<span class="bjt-pri bjt-pri--' . esc_attr( $ai['priorytet'] ) . '">' . esc_html( $ai['priorytet'] ) . '</span>' : '';
				break;
			case 'bjt_sent':
				echo esc_html( $ai['sentyment'] ?? '' );
				break;
			case 'bjt_lang':
				echo esc_html( strtoupper( $ai['jezyk'] ?? '' ) );
				break;
			case 'bjt_route':
				echo $route ? esc_html( $route['kolejka'] . ' → ' . $route['osoba'] ) : '';
				break;
			case 'bjt_draft':
				echo esc_html( ReplyDrafter::status_label( $post_id ) );
				break;
		}
	}

	/** Filtr listy po kolejce. */
	public function queue_filter( string $post_type ): void {
		if ( self::TYPE !== $post_type ) {
			return;
		}
		$current = sanitize_text_field( wp_unslash( $_GET['bjt_queue'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- filtr listy, tylko odczyt.
		echo '<select name="bjt_queue"><option value="">' . esc_html__( 'Wszystkie kolejki', 'bajtownia-ai' ) . '</option>';
		foreach ( Router::QUEUES as [ $name ] ) {
			printf( '<option value="%1$s"%2$s>%1$s</option>', esc_attr( $name ), selected( $current, $name, false ) );
		}
		echo '</select>';
	}

	public function filter_query( \WP_Query $q ): void {
		if ( ! is_admin() || ! $q->is_main_query() || self::TYPE !== $q->get( 'post_type' ) ) {
			return;
		}
		$queue = sanitize_text_field( wp_unslash( $_GET['bjt_queue'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $queue ) {
			$q->set( 'meta_key', '_bjt_queue' );
			$q->set( 'meta_value', $queue );
		}
	}
}
