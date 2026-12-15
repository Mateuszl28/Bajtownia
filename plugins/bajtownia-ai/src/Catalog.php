<?php
/**
 * Katalog produktów dla asystenta zakupowego: krótki tekst do promptu + lista ID.
 *
 * Buforowany na godzinę; czyszczony przy zapisie produktu i zmianie stanu
 * (także przy imporcie z arkusza).
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Catalog {

	const CACHE = 'bajtownia_ai_catalog';
	const LIMIT = 50;

	public static function init(): void {
		foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status' ) as $hook ) {
			add_action( $hook, array( self::class, 'flush' ) );
		}
	}

	public static function flush(): void {
		delete_transient( self::CACHE );
	}

	/** @return array{text: string, ids: int[]} */
	public static function get(): array {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$lines = array();
		$ids   = array();
		foreach ( wc_get_products( array( 'status' => 'publish', 'stock_status' => 'instock', 'limit' => self::LIMIT, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$ids[]   = $p->get_id();
			$cats    = wp_strip_all_tags( wc_get_product_category_list( $p->get_id(), ', ' ) );
			$price   = $p->is_type( 'variable' ) ? 'od ' . wc_format_localized_price( $p->get_variation_price( 'min' ) ) : wc_format_localized_price( $p->get_price() );
			$desc    = wp_trim_words( wp_strip_all_tags( $p->get_short_description() ?: $p->get_description() ), 22, '…' );
			$lines[] = sprintf( '%d | %s | %s zł | %s | %s', $p->get_id(), $p->get_name(), $price, $cats, $desc );
		}
		$catalog = array( 'text' => implode( "\n", $lines ), 'ids' => $ids );
		set_transient( self::CACHE, $catalog, HOUR_IN_SECONDS );
		return $catalog;
	}

	/** Karta produktu z bazy WordPressa (nazwa, cena, link, zdjęcie) — nigdy z tekstu modelu. */
	public static function card( int $id ): ?array {
		$p = wc_get_product( $id );
		if ( ! $p || 'publish' !== $p->get_status() ) {
			return null;
		}
		$price = $p->is_type( 'variable' ) ? 'od ' . wp_strip_all_tags( wc_price( $p->get_variation_price( 'min' ) ) ) : wp_strip_all_tags( wc_price( $p->get_price() ) );
		return array(
			'id'    => $id,
			'name'  => $p->get_name(),
			'price' => html_entity_decode( $price, ENT_QUOTES, 'UTF-8' ),
			'url'   => $p->get_permalink(),
			'image' => (string) wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ),
		);
	}
}
