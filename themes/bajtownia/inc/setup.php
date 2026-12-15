<?php
/**
 * Funkcje motywu i lokalizacje menu.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Deklaruje, co obsługuje motyw.
 */
function bajtownia_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 48,
			'width'       => 200,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// Ten sam wygląd treści w edytorze i na stronie.
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/main.css' );

	// WooCommerce: bez tej deklaracji sklep włącza tryb zgodności i własne opakowanie stron.
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600, // miniatury w liście produktów
			'single_image_width'    => 900, // główne zdjęcie w karcie produktu
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary' => __( 'Menu główne', 'bajtownia' ),
			'footer'  => __( 'Menu w stopce', 'bajtownia' ),
		)
	);
}
add_action( 'after_setup_theme', 'bajtownia_setup' );

/**
 * Meta description dla wyszukiwarek: zajawka wpisu, krótki opis produktu,
 * opis kategorii albo opis strony. Poprawka po audycie Lighthouse (SEO).
 */
function bajtownia_meta_description(): void {
	$text = '';

	if ( is_singular() ) {
		$post = get_queried_object();
		$text = 'product' === $post->post_type && $post->post_excerpt ? $post->post_excerpt : get_the_excerpt( $post );
	} elseif ( is_category() || is_tax() ) {
		$text = term_description();
	}

	if ( ! $text ) {
		$text = get_bloginfo( 'description' );
	}

	$text = wp_trim_words( wp_strip_all_tags( $text ), 30, '…' );

	if ( $text ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $text ) );
	}
}
add_action( 'wp_head', 'bajtownia_meta_description', 1 );
