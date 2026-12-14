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

/**
 * Wyświetla datę, autora i kategorie wpisu.
 */
function bajtownia_entry_meta(): void {
	echo '<p class="entry-meta">';
	bajtownia_posted_on();

	printf(
		'<span>%1$s <a href="%2$s">%3$s</a></span>',
		esc_html__( 'Autor:', 'bajtownia' ),
		esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ),
		esc_html( get_the_author() )
	);

	$categories = get_the_category_list( ', ' );
	if ( $categories ) {
		printf( '<span>%1$s %2$s</span>', esc_html__( 'Kategorie:', 'bajtownia' ), wp_kses_post( $categories ) );
	}
	echo '</p>';
}
