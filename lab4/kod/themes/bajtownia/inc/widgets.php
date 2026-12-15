<?php
/**
 * Obszary widgetów.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rejestruje obszar widgetów w stopce.
 */
function bajtownia_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => __( 'Stopka', 'bajtownia' ),
			'id'            => 'footer-1',
			'description'   => __( 'Widgety wyświetlane w stopce każdej strony.', 'bajtownia' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widget__title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'bajtownia_widgets_init' );
