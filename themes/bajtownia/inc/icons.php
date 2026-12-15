<?php
/**
 * Ikony SVG używane w blokach.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wyświetla ikonę z listy. Nazwa spoza listy nic nie wyświetla.
 *
 * @param string $name Nazwa ikony.
 */
function bajtownia_icon( string $name ): void {
	$paths = array(
		'dostawa'    => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
		'zwrot'      => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-4"/>',
		'gwarancja'  => '<path d="M12 3 5 6v6c0 4 3 7 7 9 4-2 7-5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
		'doradztwo'  => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>',
		'platnosc'   => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/>',
		'serwis'     => '<path d="M14 6a4 4 0 0 0-5 5l-6 6 3 3 6-6a4 4 0 0 0 5-5l-3 3-3-3z"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return;
	}

	echo '<svg class="icon" viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput -- stały kod SVG z tablicy powyżej.
}
