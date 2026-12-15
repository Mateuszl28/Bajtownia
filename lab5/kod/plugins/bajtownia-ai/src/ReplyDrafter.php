<?php
/**
 * Szkic odpowiedzi do klienta z zatwierdzeniem przez człowieka (human-in-the-loop).
 *
 * Model tylko pisze szkic. Wysyłka wymaga kliknięcia „Zatwierdź i wyślij” przez
 * pracownika z uprawnieniem do edycji wiadomości; w dzienniku zostaje, kto i kiedy.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class ReplyDrafter {

	const STATUSES = array(
		'szkic'       => 'szkic do sprawdzenia',
		'zatwierdzony' => 'zatwierdzony',
		'wyslany'     => 'wysłany',
		'odrzucony'   => 'odrzucony',
	);

	public static function schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'temat'        => array( 'type' => 'string' ),
				'tresc'        => array( 'type' => 'string' ),
				'wymaga_uwagi' => array( 'type' => 'boolean' ),
				'uwagi'        => array( 'type' => 'string' ),
			),
			'required'   => array( 'temat', 'tresc', 'wymaga_uwagi', 'uwagi' ),
		);
	}

	public function draft( int $post_id ): array {
		$post = get_post( $post_id );
		$ai   = get_post_meta( $post_id, '_bjt_ai', true ) ?: array();

		$text = sprintf(
			"Klasyfikacja: %s, priorytet %s, sentyment %s.\n<email>\nOd: %s\nTemat: %s\n\n%s\n</email>",
			$ai['kategoria'] ?? '?',
			$ai['priorytet'] ?? '?',
			$ai['sentyment'] ?? '?',
			get_post_meta( $post_id, '_bjt_from', true ),
			$post->post_title,
			$post->post_content
		);

		$result = ( new GeminiClient() )->json(
			Prompts::get( 'reply', 'v1' ),
			array( array( 'text' => $text ) ),
			self::schema(),
			(float) Settings::get( 'draft_temperature' ),
			'szkic'
		);

		$draft = $result['data'] + array(
			'model' => $result['model'],
			'czas'  => current_time( 'mysql' ),
		);
		update_post_meta( $post_id, '_bjt_draft', $draft );
		update_post_meta( $post_id, '_bjt_draft_status', 'szkic' );
		self::log( $post_id, 'szkic wygenerowany przez ' . $result['model'] );

		return $draft;
	}

	/** Wysyła zatwierdzoną (i ewentualnie poprawioną przez człowieka) odpowiedź. */
	public static function approve_and_send( int $post_id, string $subject, string $body ): bool {
		$to = get_post_meta( $post_id, '_bjt_from', true );
		if ( ! is_email( $to ) ) {
			return false;
		}
		$draft          = get_post_meta( $post_id, '_bjt_draft', true ) ?: array();
		$draft['temat'] = $subject;
		$draft['tresc'] = $body;
		update_post_meta( $post_id, '_bjt_draft', $draft );
		update_post_meta( $post_id, '_bjt_draft_status', 'zatwierdzony' );
		self::log( $post_id, 'zatwierdzony przez ' . wp_get_current_user()->user_login );

		$sent = wp_mail( $to, $subject, $body );
		if ( $sent ) {
			update_post_meta( $post_id, '_bjt_draft_status', 'wyslany' );
			self::log( $post_id, 'wysłany do ' . $to );
		}
		return $sent;
	}

	public static function reject( int $post_id ): void {
		update_post_meta( $post_id, '_bjt_draft_status', 'odrzucony' );
		self::log( $post_id, 'odrzucony przez ' . wp_get_current_user()->user_login );
	}

	public static function status_label( int $post_id ): string {
		$status = get_post_meta( $post_id, '_bjt_draft_status', true );
		return self::STATUSES[ $status ] ?? '—';
	}

	public static function log( int $post_id, string $entry ): void {
		$log   = get_post_meta( $post_id, '_bjt_draft_log', true ) ?: array();
		$log[] = current_time( 'Y-m-d H:i' ) . ' ' . $entry;
		update_post_meta( $post_id, '_bjt_draft_log', $log );
	}
}
