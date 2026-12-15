<?php
/**
 * Konfiguracja WooCommerce dla Bajtowni (zamiast kreatora).
 *
 *   wp plugin activate woocommerce
 *   wp eval-file wp-content/lab4/dane/konfiguracja.php
 */

defined( 'ABSPATH' ) || exit;

// Kreator pomijamy.
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
update_option( 'woocommerce_task_list_hidden', 'yes' );
update_option( 'woocommerce_show_marketplace_suggestions', 'no' );
update_option( 'woocommerce_allow_tracking', 'no' );

// Sklep, waluta i format cen: 1 234,56 zł.
update_option( 'woocommerce_store_address', 'ul. Przykładowa 1' );
update_option( 'woocommerce_store_city', 'Warszawa' );
update_option( 'woocommerce_store_postcode', '00-001' );
update_option( 'woocommerce_default_country', 'PL' );
update_option( 'woocommerce_allowed_countries', 'specific' );
update_option( 'woocommerce_specific_allowed_countries', array( 'PL' ) );
update_option( 'woocommerce_ship_to_countries', '' );
update_option( 'woocommerce_currency', 'PLN' );
update_option( 'woocommerce_currency_pos', 'right_space' );
update_option( 'woocommerce_price_thousand_sep', ' ' );
update_option( 'woocommerce_price_decimal_sep', ',' );
update_option( 'woocommerce_price_num_decimals', 2 );
update_option( 'woocommerce_weight_unit', 'kg' );
update_option( 'woocommerce_dimension_unit', 'cm' );
// Ceny w katalogu są cenami brutto, bez osobnego naliczania VAT.
update_option( 'woocommerce_calc_taxes', 'no' );

// AJAX-owe dodawanie do koszyka z listy, bez przekierowania do koszyka.
update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
update_option( 'woocommerce_cart_redirect_after_add', 'no' );
update_option( 'woocommerce_enable_reviews', 'no' );
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
update_option( 'woocommerce_coming_soon', 'no' );

// Strefa wysyłki „Polska”: kurier 15 zł i darmowa dostawa od 200 zł.
$zone_id = 0;
foreach ( WC_Shipping_Zones::get_zones() as $z ) {
	if ( 'Polska' === $z['zone_name'] ) {
		$zone_id = $z['id'];
	}
}
$zone = new WC_Shipping_Zone( $zone_id ?: null );
if ( ! $zone_id ) {
	$zone->set_zone_name( 'Polska' );
	$zone->add_location( 'PL', 'country' );
	$zone->save();
	$flat = $zone->add_shipping_method( 'flat_rate' );
	$free = $zone->add_shipping_method( 'free_shipping' );
	update_option(
		"woocommerce_flat_rate_{$flat}_settings",
		array(
			'title'      => 'Kurier',
			'tax_status' => 'none',
			'cost'       => '15',
		)
	);
	update_option(
		"woocommerce_free_shipping_{$free}_settings",
		array(
			'title'      => 'Darmowa dostawa',
			'requires'   => 'min_amount',
			'min_amount' => '200',
			'ignore_discounts' => 'no',
		)
	);
}
echo 'Strefa: ' . $zone->get_zone_name() . ', metody: ' . count( $zone->get_shipping_methods() ) . "\n";

// Płatności: przelew bankowy i za pobraniem; pozostałe wyłączone.
foreach ( array( 'bacs', 'cod', 'cheque' ) as $gw ) {
	$settings            = get_option( "woocommerce_{$gw}_settings", array() );
	$settings['enabled'] = 'cheque' === $gw ? 'no' : 'yes';
	if ( 'bacs' === $gw ) {
		$settings['title']       = 'Przelew bankowy';
		$settings['description'] = 'Dane do przelewu otrzymasz w e-mailu z potwierdzeniem. Wysyłamy po zaksięgowaniu wpłaty.';
	}
	if ( 'cod' === $gw ) {
		$settings['title']       = 'Płatność przy odbiorze';
		$settings['description'] = 'Płacisz kurierowi gotówką lub kartą.';
	}
	update_option( "woocommerce_{$gw}_settings", $settings );
}
update_option(
	'woocommerce_bacs_accounts',
	array(
		array(
			'account_name'   => 'Bajtownia sp. z o.o.',
			'account_number' => 'PL61 1090 1014 0000 0712 1981 2874',
			'bank_name'      => 'Bank Przykładowy',
			'sort_code'      => '',
			'iban'           => '',
			'bic'            => '',
		),
	)
);

// Strony sklepu: koszyk i zamówienie jako klasyczne shortcody (działają hooki PHP).
$pages = array(
	'shop'      => array( 'Sklep', 'sklep', '' ),
	'cart'      => array( 'Koszyk', 'koszyk', '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->' ),
	'checkout'  => array( 'Zamówienie', 'zamowienie', '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->' ),
	'myaccount' => array( 'Moje konto', 'moje-konto', '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->' ),
);
foreach ( $pages as $key => list( $title, $slug, $content ) ) {
	$id = (int) wc_get_page_id( $key );
	$data = array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);
	if ( $id > 0 && get_post( $id ) ) {
		$data['ID'] = $id;
		wp_update_post( $data );
	} else {
		$id = wp_insert_post( $data );
	}
	update_option( "woocommerce_{$key}_page_id", $id );
	echo "Strona $key: $id /$slug/\n";
}
// Regulamin nie jest wymagany na laboratorium.
update_option( 'woocommerce_terms_page_id', '' );

flush_rewrite_rules();
echo "Gotowe\n";
