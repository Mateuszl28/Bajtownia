<?php
/**
 * Małe funkcje pomocnicze używane w szablonach.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wyświetla logo z Customizera, a gdy go brak — nazwę sklepu.
 */
function bajtownia_branding(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}

	printf(
		'<a class="site-brand" href="%1$s" rel="home"><span class="site-brand__mark" aria-hidden="true">&gt;_</span>%2$s</a>',
		esc_url( home_url( '/' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
}

/**
 * Wyświetla datę publikacji wpisu.
 */
function bajtownia_posted_on(): void {
	printf(
		'<time class="entry-date" datetime="%1$s">%2$s</time>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() )
	);
}
