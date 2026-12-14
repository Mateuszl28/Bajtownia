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

	register_nav_menus(
		array(
			'primary' => __( 'Menu główne', 'bajtownia' ),
			'footer'  => __( 'Menu w stopce', 'bajtownia' ),
		)
	);
}
add_action( 'after_setup_theme', 'bajtownia_setup' );
