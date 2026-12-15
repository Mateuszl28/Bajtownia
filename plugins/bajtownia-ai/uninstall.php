<?php
/**
 * Usunięcie pluginu: opcje, liczniki, bufor katalogu, zadania w kolejce i meta produktów.
 * Wiadomości i faktury (typy treści) zostają — to dokumentacja obsługi klientów;
 * usuwa się je ręcznie zgodnie z okresem przechowywania.
 *
 * @package Bajtownia_AI
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'bajtownia_ai', 'bajtownia_ai_usage', 'bajtownia_ai_log', 'bajtownia_ai_kb', 'bajtownia_ai_usage_days', 'bajtownia_ai_demo', 'bajtownia_ai_reports' ) as $option ) {
	delete_option( $option );
}
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'bajtownia\_ai\_tokens\_%' OR option_name LIKE '\_transient\_bajtownia\_ai\_%' OR option_name LIKE '\_transient\_timeout\_bajtownia\_ai\_%'" );
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ('_bjt_ai_proposal', '_bjt_meta_description')" );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	foreach ( array( 'bajtownia_ai_classify', 'bajtownia_ai_describe', 'bajtownia_ai_weekly_report' ) as $hook ) {
		as_unschedule_all_actions( $hook );
	}
}
