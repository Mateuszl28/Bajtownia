<?php
/**
 * Filtry zmieniające domyślne wartości WordPressa.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Skraca zajawkę wpisu z 55 do 20 słów.
 */
function bajtownia_excerpt_length(): int {
	return 20;
}
add_filter( 'excerpt_length', 'bajtownia_excerpt_length' );

/**
 * Zamienia końcówkę zajawki „[…]” na wielokropek.
 */
function bajtownia_excerpt_more(): string {
	return '…';
}
add_filter( 'excerpt_more', 'bajtownia_excerpt_more' );
