<?php
/**
 * Strona opcji „Ustawienia sklepu” i odczyt danych globalnych.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dodaje stronę opcji, jeśli wtyczka pól ją obsługuje.
 */
function bajtownia_options_page(): void {
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page(
			array(
				'page_title' => __( 'Ustawienia sklepu', 'bajtownia' ),
				'menu_slug'  => 'ustawienia-sklepu',
				'capability' => 'manage_options',
				'icon_url'   => 'dashicons-store',
				'position'   => 59,
			)
		);
	}
}
add_action( 'acf/init', 'bajtownia_options_page' );

/**
 * Zwraca pole ze strony opcji albo pusty tekst, gdy wtyczka pól jest wyłączona.
 *
 * @param string $name Nazwa pola.
 */
function bajtownia_option( string $name ): string {
	return function_exists( 'get_field' ) ? (string) get_field( $name, 'option' ) : '';
}
