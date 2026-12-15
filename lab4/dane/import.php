<?php
/**
 * Import produktów z produkty.csv importerem WooCommerce, potem zdjęcia,
 * pola ACF i baner kategorii.
 *
 * Uruchomienie (w „Open site shell” w Local):
 *   wp eval-file wp-content/lab4/dane/import.php --user=<login administratora>
 *
 * Skrypt można uruchomić ponownie: produkty z tym samym SKU są aktualizowane.
 */

defined( 'ABSPATH' ) || exit;

require_once WC_ABSPATH . 'includes/admin/importers/class-wc-product-csv-importer-controller.php';
require_once WC_ABSPATH . 'includes/import/class-wc-product-csv-importer.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = __DIR__;

// 1. Import CSV: te same nagłówki co w Produkty → Importuj.
$headers = array_map( 'trim', str_getcsv( preg_replace( '/^\xEF\xBB\xBF/', '', strtok( file_get_contents( "$dir/produkty.csv" ), "\n" ) ) ) );
// Mapowanie kolumn CSV na pola Woo (to samo robi kreator Produkty → Importuj).
$fields = array(
	'Type'                  => 'type',
	'SKU'                   => 'sku',
	'Name'                  => 'name',
	'Parent'                => 'parent_id',
	'Published'             => 'published',
	'Is featured?'          => 'featured',
	'Visibility in catalog' => 'catalog_visibility',
	'Short description'     => 'short_description',
	'Description'           => 'description',
	'Tax status'            => 'tax_status',
	'In stock?'             => 'stock_status',
	'Stock'                 => 'stock_quantity',
	'Sale price'            => 'sale_price',
	'Regular price'         => 'regular_price',
	'Categories'            => 'category_ids',
	'Attribute 1 name'      => 'attributes:name1',
	'Attribute 1 value(s)'  => 'attributes:value1',
	'Attribute 1 visible'   => 'attributes:visible1',
	'Attribute 1 global'    => 'attributes:taxonomy1',
	'Attribute 1 default'   => 'attributes:default1',
);
$to = array();
foreach ( $headers as $h ) {
	$to[] = $fields[ $h ] ?? ( str_starts_with( $h, 'Meta: ' ) ? 'meta:' . substr( $h, 6 ) : '' );
}
$importer = new WC_Product_CSV_Importer(
	"$dir/produkty.csv",
	array(
		'mapping'         => array(
			'from' => $headers,
			'to'   => array_values( $to ),
		),
		'update_existing' => false, // istniejące SKU są pomijane, więc skrypt można powtórzyć
		'parse'           => true,
	)
);
$result = $importer->import();
foreach ( array( 'imported', 'updated', 'skipped', 'failed' ) as $k ) {
	printf( "%s: %d\n", $k, count( $result[ $k ] ) );
	if ( in_array( $k, array( 'failed', 'skipped' ), true ) ) {
		foreach ( $result[ $k ] as $err ) {
			echo '  ' . ( is_wp_error( $err ) ? $err->get_error_message() : '' ) . "\n";
		}
	}
}

/**
 * Wgrywa plik do biblioteki mediów (raz) i zwraca ID załącznika.
 */
function bjt_media( string $file, string $alt ): int {
	$name     = basename( $file );
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'meta_key'    => '_bjt_source',
			'meta_value'  => $name,
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}
	$tmp = wp_tempnam( $name );
	copy( $file, $tmp );
	$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $alt );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_bjt_source', $name );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}

// 2. Zdjęcia, pola ACF i daty (połowa produktów starsza niż 30 dni, bez znaczka „Nowość”).
$rows = array_map( 'str_getcsv', file( "$dir/produkty.csv", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) );
array_shift( $rows );
$col = array_flip( $headers );
$n   = 0;
foreach ( $rows as $row ) {
	if ( 'variation' === $row[ $col['Type'] ] ) {
		continue;
	}
	$sku = $row[ $col['SKU'] ];
	$id  = wc_get_product_id_by_sku( $sku );
	if ( ! $id ) {
		WP_CLI::warning( "Brak produktu $sku" );
		continue;
	}
	$product = wc_get_product( $id );
	$img     = "$dir/zdjecia/" . strtolower( $sku ) . '.jpg';
	if ( is_file( $img ) ) {
		$product->set_image_id( bjt_media( $img, $product->get_name() ) );
	}
	$product->save();

	update_field( 'producent', $row[ $col['Meta: producent'] ], $id );
	update_field( 'gwarancja', (int) $row[ $col['Meta: gwarancja'] ], $id );
	update_field( 'czas_realizacji', $row[ $col['Meta: czas_realizacji'] ], $id );
	$spec = array();
	foreach ( array_filter( array_map( 'trim', explode( '|', $row[ $col['Meta: specyfikacja'] ] ) ) ) as $pair ) {
		list( $param, $value ) = array_map( 'trim', explode( ':', $pair, 2 ) );
		$spec[] = array( 'parametr' => $param, 'wartosc' => $value );
	}
	update_field( 'specyfikacja', $spec, $id );

	// Co drugi produkt „starszy” — znaczek Nowość dostaje tylko reszta.
	$days = ( $n++ % 2 ) ? 45 + $n : $n;
	$date = gmdate( 'Y-m-d H:i:s', strtotime( "-$days days" ) );
	wp_update_post( array( 'ID' => $id, 'post_date' => get_date_from_gmt( $date ), 'post_date_gmt' => $date ) );
	echo "OK $sku\n";
}

// 3. Banery kategorii (pola ACF termu).
$banners = array(
	'laptopy'    => 'Laptopy do pracy, nauki i gier — wysyłka w 24 h',
	'podzespoly' => 'Podzespoły: dyski, pamięć, zasilacze i karty graficzne',
	'peryferia'  => 'Klawiatury, myszy, monitory i słuchawki',
);
foreach ( $banners as $slug => $text ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term ) {
		WP_CLI::warning( "Brak kategorii $slug" );
		continue;
	}
	update_field( 'baner', bjt_media( "$dir/zdjecia/baner-$slug.jpg", $term->name ), $term );
	update_field( 'baner_tekst', $text, $term );
	echo "Baner: $slug\n";
}
