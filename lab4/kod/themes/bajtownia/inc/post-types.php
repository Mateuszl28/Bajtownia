<?php
/**
 * Własne typy treści: opinie klientów i pytania FAQ.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rejestruje typy treści.
 */
function bajtownia_register_post_types(): void {
	register_post_type(
		'opinia',
		array(
			'labels'       => array(
				'name'          => __( 'Opinie', 'bajtownia' ),
				'singular_name' => __( 'Opinia', 'bajtownia' ),
				'add_new_item'  => __( 'Dodaj opinię', 'bajtownia' ),
				'edit_item'     => __( 'Edytuj opinię', 'bajtownia' ),
				'all_items'     => __( 'Wszystkie opinie', 'bajtownia' ),
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'opinie' ),
			'menu_icon'    => 'dashicons-format-quote',
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	// Pytania wyświetla tylko blok FAQ, więc nie mają własnych adresów.
	register_post_type(
		'faq',
		array(
			'labels'       => array(
				'name'          => __( 'FAQ', 'bajtownia' ),
				'singular_name' => __( 'Pytanie', 'bajtownia' ),
				'add_new_item'  => __( 'Dodaj pytanie', 'bajtownia' ),
				'edit_item'     => __( 'Edytuj pytanie', 'bajtownia' ),
				'all_items'     => __( 'Wszystkie pytania', 'bajtownia' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_icon'    => 'dashicons-editor-help',
			'supports'     => array( 'title', 'editor', 'page-attributes' ),
			'show_in_rest' => true,
		)
	);
}
add_action( 'init', 'bajtownia_register_post_types' );
