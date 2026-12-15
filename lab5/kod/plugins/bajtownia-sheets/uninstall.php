<?php
/**
 * Usunięcie pluginu: opcje, zadania w kolejce i znaczniki eksportu w zamówieniach.
 * Dane w Arkuszu Google zostają (to dokumentacja sprzedaży, nie dane pluginu).
 *
 * @package Bajtownia_Sheets
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'bajtownia_sheets_last_import' );
delete_option( 'bajtownia_sheets_log' );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	foreach ( array( 'bajtownia_sheets_import', 'bajtownia_sheets_export_order', 'bajtownia_sheets_update_status' ) as $hook ) {
		as_unschedule_all_actions( $hook );
	}
}

global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\_bjt\_sheets\_%'" );
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}wc_orders_meta'" ) ) {
	$wpdb->query( "DELETE FROM {$wpdb->prefix}wc_orders_meta WHERE meta_key LIKE '\_bjt\_sheets\_%'" );
}
