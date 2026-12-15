<?php
/**
 * Integracja z WooCommerce: obudowa stron sklepu, karta produktu, pola ACF,
 * znaczek „Nowość”, baner kategorii i mini-koszyk.
 *
 * Zmiany robimy przez hooki; szablon nadpisujemy tylko wtedy, gdy zmiana HTML
 * jest za duża na hook (woocommerce/loop/no-products-found.php).
 *
 * @package Bajtownia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Polska odmiana po liczbie: 1 produkt, 2 produkty, 5 produktów.
 * _n() bez pliku tłumaczeń zna tylko dwie formy.
 *
 * @param int    $n     Liczba.
 * @param string $one   Forma dla 1.
 * @param string $few   Forma dla 2–4, 22–24…
 * @param string $many  Pozostałe.
 */
function bajtownia_plural( int $n, string $one, string $few, string $many ): string {
	if ( 1 === $n ) {
		return $one;
	}

	return ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 12 || $n % 100 > 14 ) ) ? $few : $many;
}

/* -------------------------------------------------------------------------
 * 1. Obudowa stron sklepu
 * ---------------------------------------------------------------------- */

// Domyślne <div id="primary"> i pasek boczny Woo nie pasują do HTML motywu.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * Otwiera kontener motywu wokół treści sklepu.
 */
function bajtownia_shop_wrapper_start(): void {
	echo '<div class="container shop">';
}
add_action( 'woocommerce_before_main_content', 'bajtownia_shop_wrapper_start', 10 );

/**
 * Zamyka kontener sklepu.
 */
function bajtownia_shop_wrapper_end(): void {
	echo '</div>';
}
add_action( 'woocommerce_after_main_content', 'bajtownia_shop_wrapper_end', 10 );

/**
 * Style sklepu motywu, ładowane po stylach WooCommerce, które nadpisują.
 *
 * Zostawiamy style Woo (formularze, koszyk, komunikaty) i zmieniamy tylko
 * kolory, odstępy i układ, żeby pasowały do motywu.
 */
function bajtownia_shop_assets(): void {
	wp_enqueue_style(
		'bajtownia-shop',
		get_theme_file_uri( 'assets/css/shop.css' ),
		array( 'bajtownia-main', 'woocommerce-general' ),
		bajtownia_asset_version( 'assets/css/shop.css' )
	);

	// Od WooCommerce 7.8 skrypt fragmentów nie ładuje się sam na każdej stronie.
	wp_enqueue_script( 'wc-cart-fragments' );
}
add_action( 'wp_enqueue_scripts', 'bajtownia_shop_assets', 20 );

/**
 * Trzy produkty w rzędzie i 12 na stronie listy.
 */
add_filter( 'loop_shop_columns', fn() => 3 );
add_filter( 'loop_shop_per_page', fn() => 12 );

/* -------------------------------------------------------------------------
 * 2. Karta produktu: kolejność elementów w podsumowaniu
 * ---------------------------------------------------------------------- */

// Cena przechodzi pod krótki opis: klient najpierw czyta, co kupuje.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 25 );

/**
 * Informacja o darmowej dostawie i czasie realizacji nad przyciskiem „Dodaj do koszyka”.
 */
function bajtownia_single_shipping_note(): void {
	global $product;

	echo '<p class="shipping-note">' . esc_html__( 'Darmowa dostawa od 200 zł', 'bajtownia' ) . '</p>';

	$lead_time = get_field( 'czas_realizacji', $product->get_id() );
	if ( $lead_time ) {
		printf(
			'<p class="lead-time">%1$s <strong>%2$s</strong></p>',
			esc_html__( 'Wysyłka:', 'bajtownia' ),
			esc_html( $lead_time )
		);
	}
}
add_action( 'woocommerce_single_product_summary', 'bajtownia_single_shipping_note', 28 );

/**
 * Gdy koszyk spełnia warunek darmowej dostawy, płatny kurier znika z listy,
 * więc klient nie musi sam wybierać tańszej opcji.
 *
 * @param array $rates Dostępne metody wysyłki.
 * @return array
 */
function bajtownia_hide_paid_shipping( array $rates ): array {
	$free = array_filter( $rates, fn( $rate ) => 'free_shipping' === $rate->get_method_id() );

	return $free ?: $rates;
}
add_filter( 'woocommerce_package_rates', 'bajtownia_hide_paid_shipping', 100 );

/* -------------------------------------------------------------------------
 * 3. Pola ACF w zakładce pod produktem
 * ---------------------------------------------------------------------- */

/**
 * Dodaje zakładkę „Specyfikacja i gwarancja” i usuwa zakładkę opinii Woo
 * (opinie klientów sklep zbiera w typie treści „opinia”).
 *
 * @param array $tabs Zakładki produktu.
 * @return array
 */
function bajtownia_product_tabs( array $tabs ): array {
	global $product;
	$id = $product->get_id();

	if ( get_field( 'specyfikacja', $id ) || get_field( 'gwarancja', $id ) || get_field( 'producent', $id ) ) {
		$tabs['specyfikacja'] = array(
			'title'    => __( 'Specyfikacja i gwarancja', 'bajtownia' ),
			'priority' => 15,
			'callback' => 'bajtownia_tab_specyfikacja',
		);
	}

	unset( $tabs['reviews'] );

	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'bajtownia_product_tabs' );

/**
 * Treść zakładki: producent, gwarancja i tabela parametrów z pola Repeater.
 */
function bajtownia_tab_specyfikacja(): void {
	global $product;
	$id = $product->get_id();

	$producer = get_field( 'producent', $id );
	$warranty = (int) get_field( 'gwarancja', $id );
	$specs    = get_field( 'specyfikacja', $id );

	echo '<h2>' . esc_html__( 'Specyfikacja i gwarancja', 'bajtownia' ) . '</h2>';
	echo '<table class="spec-table"><tbody>';

	if ( $producer ) {
		printf( '<tr><th scope="row">%1$s</th><td>%2$s</td></tr>', esc_html__( 'Producent', 'bajtownia' ), esc_html( $producer ) );
	}

	if ( $warranty ) {
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Gwarancja', 'bajtownia' ),
			esc_html( $warranty . ' ' . bajtownia_plural( $warranty, __( 'miesiąc', 'bajtownia' ), __( 'miesiące', 'bajtownia' ), __( 'miesięcy', 'bajtownia' ) ) )
		);
	}

	if ( is_array( $specs ) ) {
		foreach ( $specs as $row ) {
			printf( '<tr><th scope="row">%1$s</th><td>%2$s</td></tr>', esc_html( $row['parametr'] ), esc_html( $row['wartosc'] ) );
		}
	}

	echo '</tbody></table>';
}

/* -------------------------------------------------------------------------
 * 4. Lista produktów: znaczek „Nowość” i baner kategorii
 * ---------------------------------------------------------------------- */

/**
 * Znaczek dla produktów dodanych w ciągu ostatnich 30 dni.
 * Priorytet 9: przed znaczkiem promocji (woocommerce_show_product_loop_sale_flash, 10).
 */
function bajtownia_new_badge(): void {
	global $product;
	$created = $product->get_date_created();

	if ( $created && $created->getTimestamp() > strtotime( '-30 days' ) ) {
		echo '<span class="badge badge--new">' . esc_html__( 'Nowość', 'bajtownia' ) . '</span>';
	}
}
add_action( 'woocommerce_before_shop_loop_item_title', 'bajtownia_new_badge', 9 );

/**
 * Baner kategorii z pól ACF termu, nad opisem kategorii.
 */
function bajtownia_category_banner(): void {
	if ( ! is_product_category() ) {
		return;
	}

	$term  = get_queried_object();
	$image = get_field( 'baner', $term );
	$text  = get_field( 'baner_tekst', $term );

	if ( ! $image && ! $text ) {
		return;
	}

	echo '<div class="category-banner">';
	if ( $image ) {
		echo wp_get_attachment_image( $image, 'full', false, array( 'class' => 'category-banner__img', 'loading' => 'eager', 'fetchpriority' => 'high' ) );
	}
	if ( $text ) {
		echo '<p class="category-banner__text">' . esc_html( $text ) . '</p>';
	}
	echo '</div>';
}
add_action( 'woocommerce_archive_description', 'bajtownia_category_banner', 5 );

/* -------------------------------------------------------------------------
 * 5. Mini-koszyk w nagłówku
 * ---------------------------------------------------------------------- */

/**
 * Licznik produktów w koszyku.
 */
function bajtownia_cart_count_html(): string {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;

	$label = $count . ' ' . bajtownia_plural( $count, __( 'produkt', 'bajtownia' ), __( 'produkty', 'bajtownia' ), __( 'produktów', 'bajtownia' ) ) . ' ' . __( 'w koszyku', 'bajtownia' );

	return '<span class="cart-count" aria-label="' . esc_attr( $label ) . '">' . esc_html( $count ) . '</span>';
}

/**
 * Link do koszyka z licznikiem, wywoływany w header.php.
 */
function bajtownia_cart_link(): void {
	printf(
		'<a class="cart-link" href="%1$s"><svg class="cart-link__icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 8H6.2M9 20.5h.01M17 20.5h.01"/></svg><span class="cart-link__label">%2$s</span> %3$s</a>',
		esc_url( wc_get_cart_url() ),
		esc_html__( 'Koszyk', 'bajtownia' ),
		bajtownia_cart_count_html() // phpcs:ignore WordPress.Security.EscapeOutput -- escapowane w funkcji.
	);
}

/**
 * Po dodaniu do koszyka przez AJAX WooCommerce podmienia w stronie fragmenty
 * HTML wskazane selektorem CSS; tu: licznik w nagłówku.
 *
 * @param array $fragments Selektor => nowy HTML.
 * @return array
 */
function bajtownia_cart_fragments( array $fragments ): array {
	$fragments['span.cart-count'] = bajtownia_cart_count_html();

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'bajtownia_cart_fragments' );
