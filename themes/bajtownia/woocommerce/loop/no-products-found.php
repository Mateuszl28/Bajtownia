<?php
/**
 * Displayed when no products are found matching the current query
 *
 * Nadpisanie szablonu WooCommerce: zamiast samego komunikatu pokazujemy
 * podpowiedź i linki do kategorii sklepu, żeby klient nie trafił w ślepy zaułek.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.8.0
 */

defined( 'ABSPATH' ) || exit;

$bajtownia_categories = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	)
);
?>
<div class="woocommerce-no-products-found no-products">
	<p class="no-products__title"><?php esc_html_e( 'Nie znaleźliśmy takich produktów.', 'bajtownia' ); ?></p>
	<p><?php esc_html_e( 'Sprawdź pisownię albo zajrzyj do jednej z kategorii:', 'bajtownia' ); ?></p>

	<?php if ( ! is_wp_error( $bajtownia_categories ) && $bajtownia_categories ) : ?>
		<ul class="no-products__cats">
			<?php foreach ( $bajtownia_categories as $bajtownia_cat ) : ?>
				<li><a href="<?php echo esc_url( get_term_link( $bajtownia_cat ) ); ?>"><?php echo esc_html( $bajtownia_cat->name ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<p><a class="btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Wszystkie produkty', 'bajtownia' ); ?></a></p>
</div>
