<?php
/**
 * Eksport zamówień do arkusza po opłaceniu, w tle (Action Scheduler).
 *
 * Bez duplikatów na trzech poziomach: znacznik w zamówieniu, sprawdzenie kolejki
 * przed dodaniem zadania, sprawdzenie numeru w Apps Script (pod blokadą).
 * Do arkusza trafia minimum danych: miasto zamiast adresu, skrót HMAC e-maila
 * zamiast e-maila (do weryfikacji klienta w czatbocie).
 *
 * @package Bajtownia_Sheets
 */

namespace Bajtownia\Sheets;

defined( 'ABSPATH' ) || exit;

class OrderExporter {

	const HOOK        = 'bajtownia_sheets_export_order';
	const HOOK_STATUS = 'bajtownia_sheets_update_status';
	const GROUP       = 'bajtownia-sheets';
	const MAX_TRIES   = 5;

	public function __construct( private SheetsClient $client ) {}

	public function init(): void {
		// „Opłacone”: płatność online zakończona albo status przetwarzane/zrealizowane
		// (przelew po zaksięgowaniu, za pobraniem po złożeniu zamówienia).
		add_action( 'woocommerce_payment_complete', array( $this, 'queue' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'queue' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'queue' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'queue_status' ), 10, 3 );

		add_action( self::HOOK, array( $this, 'export' ), 10, 2 );
		add_action( self::HOOK_STATUS, array( $this, 'update_status' ) );
	}

	public function queue( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_bjt_sheets_exported' ) ) {
			return;
		}
		$args = array( 'order_id' => $order_id );
		if ( ! as_has_scheduled_action( self::HOOK, $args, self::GROUP ) ) {
			as_enqueue_async_action( self::HOOK, $args, self::GROUP );
		}
	}

	public function queue_status( int $order_id, string $from, string $to ): void {
		$order = wc_get_order( $order_id );
		if ( $order && $order->get_meta( '_bjt_sheets_exported' ) ) {
			as_enqueue_async_action( self::HOOK_STATUS, array( 'order_id' => $order_id ), self::GROUP );
		}
	}

	/** Zadanie w tle. Przy błędzie: notatka w zamówieniu i ponowienie z rosnącą przerwą. */
	public function export( int $order_id, int $attempt = 1 ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_bjt_sheets_exported' ) ) {
			return;
		}
		try {
			$result = $this->client->call( 'append_order', array( 'row' => self::row( $order ) ) );
		} catch ( \RuntimeException $e ) {
			if ( $attempt < self::MAX_TRIES ) {
				$delay = 5 * MINUTE_IN_SECONDS * 2 ** ( $attempt - 1 ); // 5, 10, 20, 40 min
				as_schedule_single_action( time() + $delay, self::HOOK, array( 'order_id' => $order_id, 'attempt' => $attempt + 1 ), self::GROUP );
				$order->add_order_note( sprintf( __( 'Arkusz Google: eksport nieudany (próba %1$d z %2$d): %3$s Ponowienie za %4$d min.', 'bajtownia-sheets' ), $attempt, self::MAX_TRIES, $e->getMessage(), $delay / 60 ) );
			} else {
				$order->update_meta_data( '_bjt_sheets_failed', current_time( 'mysql' ) );
				$order->save();
				$order->add_order_note( sprintf( __( 'Arkusz Google: eksport nieudany po %1$d próbach: %2$s Użyj „Eksportuj ponownie” w ustawieniach.', 'bajtownia-sheets' ), self::MAX_TRIES, $e->getMessage() ) );
			}
			throw $e; // zadanie oznaczone jako nieudane w Narzędzia → Zaplanowane działania
		}

		$order->update_meta_data( '_bjt_sheets_exported', current_time( 'mysql' ) );
		$order->delete_meta_data( '_bjt_sheets_failed' );
		$order->save();
		$order->add_order_note( ! empty( $result['duplicate'] ) ? __( 'Arkusz Google: zamówienie było już w arkuszu (duplikat pominięty).', 'bajtownia-sheets' ) : __( 'Arkusz Google: zamówienie zapisane.', 'bajtownia-sheets' ) );
	}

	public function update_status( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$this->client->call( 'update_status', array( 'number' => $order->get_order_number(), 'status' => wc_get_order_status_name( $order->get_status() ) ) );
		}
	}

	public static function row( \WC_Order $order ): array {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			$items[] = ( $product && $product->get_sku() ? $product->get_sku() : $item->get_name() ) . ' ×' . $item->get_quantity();
		}
		return array(
			$order->get_order_number(),
			$order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y-m-d H:i' ) : '',
			$order->get_billing_city(),
			implode( '; ', $items ),
			(float) $order->get_total(),
			wc_get_order_status_name( $order->get_status() ),
			self::verify_hash( $order->get_billing_email() ),
			current_time( 'Y-m-d H:i' ),
		);
	}

	/** Skrót e-maila z kluczem (HMAC): w arkuszu nie ma e-maila, a czatbot może zweryfikować klienta. */
	public static function verify_hash( string $email ): string {
		return substr( hash_hmac( 'sha256', strtolower( trim( $email ) ), (string) BAJTOWNIA_SHEETS_TOKEN ), 0, 24 );
	}

	/** Zamówienia opłacone, a nieobecne w arkuszu (do raportu i ponownego eksportu). */
	public static function pending(): array {
		return wc_get_orders(
			array(
				'status'       => array( 'processing', 'completed' ),
				'limit'        => 50,
				'meta_key'     => '_bjt_sheets_exported', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare' => 'NOT EXISTS',
			)
		);
	}
}
