<?php
/**
 * Bloki ACF i lista bloków dostępnych w edytorze.
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rejestruje każdy blok z katalogu blocks/.
 */
function bajtownia_register_blocks(): void {
	foreach ( glob( get_theme_file_path( 'blocks/*/block.json' ) ) as $file ) {
		register_block_type( dirname( $file ) );
	}
}
add_action( 'init', 'bajtownia_register_blocks' );

/**
 * Zostawia w edytorze treści tylko nasze bloki i kilka podstawowych.
 *
 * Edytor widgetów i inne ekrany bez wpisu dostają pełną listę.
 *
 * @param bool|string[]           $allowed Dozwolone bloki.
 * @param WP_Block_Editor_Context $context Kontekst edytora.
 * @return bool|string[]
 */
function bajtownia_allowed_blocks( $allowed, $context ) {
	if ( empty( $context->post ) ) {
		return $allowed;
	}

	return array(
		'acf/hero',
		'acf/usp',
		'acf/opinie',
		'acf/faq',
		'acf/wpisy',
		'core/paragraph',
		'core/heading',
		'core/list',
		'core/list-item',
		'core/image',
	);
}
add_filter( 'allowed_block_types_all', 'bajtownia_allowed_blocks', 10, 2 );

/**
 * Zwraca atrybuty id i class dla sekcji bloku.
 *
 * @param array  $block Ustawienia bloku od ACF.
 * @param string $base  Główna klasa CSS bloku.
 */
function bajtownia_block_attrs( array $block, string $base ): string {
	$id      = ! empty( $block['anchor'] ) ? $block['anchor'] : $base . '-' . $block['id'];
	$classes = trim( 'block ' . $base . ' ' . ( $block['className'] ?? '' ) );

	return sprintf( 'id="%1$s" class="%2$s"', esc_attr( $id ), esc_attr( $classes ) );
}

/**
 * Komunikat w edytorze, gdy blok nie ma jeszcze treści.
 *
 * @param bool   $is_preview Czy to podgląd w edytorze.
 * @param string $message    Treść komunikatu.
 */
function bajtownia_block_placeholder( bool $is_preview, string $message ): void {
	if ( $is_preview ) {
		printf( '<p class="block-placeholder">%s</p>', esc_html( $message ) );
	}
}
