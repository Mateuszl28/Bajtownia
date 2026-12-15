<?php
/**
 * Ustawienia pluginu (Settings API): model, wersja promptu, temperatura szkiców.
 *
 * Klucz API celowo nie jest ustawieniem: leży w wp-config.php, poza bazą danych.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Settings {

	const OPTION = 'bajtownia_ai';
	const PAGE   = 'bajtownia-ai';

	const DEFAULTS = array(
		'model'             => GeminiClient::DEFAULT_MODEL,
		'prompt_email'      => 'v4',
		'draft_temperature' => '0.4',
		'auto_classify'     => '1',
		'prompt_chat'       => 'v2',
		'chat_enabled'      => '1',
		'provider'          => 'gemini',
	);

	public function init(): void {
		add_action( 'admin_init', array( $this, 'register' ) );
		add_filter( 'option_page_capability_' . self::OPTION, fn() => 'manage_woocommerce' );
	}

	public static function get( string $key ): string {
		$options = get_option( self::OPTION, array() );
		return (string) ( $options[ $key ] ?? self::DEFAULTS[ $key ] ?? '' );
	}

	public function register(): void {
		register_setting(
			self::OPTION,
			self::OPTION,
			array(
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::DEFAULTS,
			)
		);
		add_settings_section( 'main', __( 'Model językowy', 'bajtownia-ai' ), array( $this, 'section' ), self::PAGE );
		add_settings_field( 'provider', __( 'Dostawca modelu', 'bajtownia-ai' ), array( $this, 'field_provider' ), self::PAGE, 'main' );
		add_settings_field( 'model', __( 'Model Gemini', 'bajtownia-ai' ), array( $this, 'field_model' ), self::PAGE, 'main' );
		add_settings_field( 'prompt_email', __( 'Prompt klasyfikacji', 'bajtownia-ai' ), array( $this, 'field_prompt' ), self::PAGE, 'main', array( 'name' => 'email' ) );
		add_settings_field( 'prompt_chat', __( 'Prompt czatbota', 'bajtownia-ai' ), array( $this, 'field_prompt' ), self::PAGE, 'main', array( 'name' => 'chat' ) );
		add_settings_field( 'draft_temperature', __( 'Temperatura szkiców', 'bajtownia-ai' ), array( $this, 'field_temperature' ), self::PAGE, 'main' );
		add_settings_field( 'auto_classify', __( 'Klasyfikacja nowych wiadomości', 'bajtownia-ai' ), array( $this, 'field_auto' ), self::PAGE, 'main' );
		add_settings_field( 'chat_enabled', __( 'Czat na stronie', 'bajtownia-ai' ), array( $this, 'field_chat' ), self::PAGE, 'main' );
	}

	public function sanitize( $input ): array {
		$input   = is_array( $input ) ? $input : array();
		$prompts = Prompts::versions( 'email' );
		$chats   = Prompts::versions( 'chat' );

		return array(
			'model'             => preg_replace( '/[^a-z0-9.\-]/', '', strtolower( $input['model'] ?? '' ) ) ?: self::DEFAULTS['model'],
			'prompt_email'      => in_array( $input['prompt_email'] ?? '', $prompts, true ) ? $input['prompt_email'] : end( $prompts ),
			'draft_temperature' => (string) min( 1, max( 0, round( (float) ( $input['draft_temperature'] ?? 0.4 ), 1 ) ) ),
			'auto_classify'     => empty( $input['auto_classify'] ) ? '0' : '1',
			'prompt_chat'       => in_array( $input['prompt_chat'] ?? '', $chats, true ) ? $input['prompt_chat'] : end( $chats ),
			'chat_enabled'      => empty( $input['chat_enabled'] ) ? '0' : '1',
			'provider'          => in_array( $input['provider'] ?? '', array( 'gemini', 'ollama' ), true ) ? $input['provider'] : 'gemini',
		);
	}

	public function section(): void {
		$ok = defined( 'BAJTOWNIA_GEMINI_KEY' ) && BAJTOWNIA_GEMINI_KEY;
		printf(
			'<p>%s</p>',
			$ok
				? esc_html__( 'Klucz API: ustawiony w pliku z sekretami poza katalogiem publicznym (BAJTOWNIA_GEMINI_KEY).', 'bajtownia-ai' )
				: esc_html__( 'Brak klucza API: dodaj stałą BAJTOWNIA_GEMINI_KEY do pliku z sekretami.', 'bajtownia-ai' )
		);
	}

	public function field_provider(): void {
		printf( '<select name="%s[provider]">', esc_attr( self::OPTION ) );
		foreach ( array( 'gemini' => 'Gemini API (Google)', 'ollama' => 'Ollama (model lokalny)' ) as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( self::get( 'provider' ), $value, false ), esc_html( $label ) );
		}
		echo '</select><p class="description">' . esc_html__( 'Opisy produktów i czat korzystają z wybranego dostawcy (interfejs LlmProvider). Klasyfikacja e-maili, faktury PDF i embeddingi zostają na Gemini.', 'bajtownia-ai' ) . '</p>';
	}

	public function field_model(): void {
		printf( '<input type="text" class="regular-text" name="%1$s[model]" value="%2$s">', esc_attr( self::OPTION ), esc_attr( self::get( 'model' ) ) );
	}

	public function field_prompt( array $args ): void {
		$key = 'prompt_' . $args['name'];
		printf( '<select name="%1$s[%2$s]">', esc_attr( self::OPTION ), esc_attr( $key ) );
		foreach ( Prompts::versions( $args['name'] ) as $v ) {
			printf( '<option value="%1$s"%2$s>%1$s</option>', esc_attr( $v ), selected( self::get( $key ), $v, false ) );
		}
		echo '</select>';
	}

	public function field_temperature(): void {
		printf(
			'<input type="number" min="0" max="1" step="0.1" name="%1$s[draft_temperature]" value="%2$s"><p class="description">%3$s</p>',
			esc_attr( self::OPTION ),
			esc_attr( self::get( 'draft_temperature' ) ),
			esc_html__( 'Klasyfikacja i ekstrakcja zawsze działają z temperaturą 0.', 'bajtownia-ai' )
		);
	}

	public function field_chat(): void {
		printf(
			'<label><input type="checkbox" name="%1$s[chat_enabled]" value="1"%2$s> %3$s</label>',
			esc_attr( self::OPTION ),
			checked( self::get( 'chat_enabled' ), '1', false ),
			esc_html__( 'Pokazuj asystenta w prawym dolnym rogu sklepu', 'bajtownia-ai' )
		);
	}

	public function field_auto(): void {
		printf(
			'<label><input type="checkbox" name="%1$s[auto_classify]" value="1"%2$s> %3$s</label>',
			esc_attr( self::OPTION ),
			checked( self::get( 'auto_classify' ), '1', false ),
			esc_html__( 'Klasyfikuj w tle (Action Scheduler) każdą nową wiadomość', 'bajtownia-ai' )
		);
	}
}
