<?php
/**
 * Strona WooCommerce → Arkusz Google: stan konfiguracji, test połączenia,
 * import na żądanie, raport ostatniego importu, zaległe eksporty, dziennik.
 *
 * Akcje przez admin-post.php: uprawnienie manage_woocommerce + nonce.
 *
 * @package Bajtownia_Sheets
 */

namespace Bajtownia\Sheets;

defined( 'ABSPATH' ) || exit;

class Settings {

	const PAGE   = 'bajtownia-sheets';
	const NOTICE = 'bajtownia_sheets_notice_';

	public function __construct( private SheetsClient $client ) {}

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		foreach ( array( 'test', 'import', 'export' ) as $action ) {
			add_action( 'admin_post_bajtownia_sheets_' . $action, array( $this, 'handle_' . $action ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( BAJTOWNIA_SHEETS_FILE ), array( $this, 'link' ) );
	}

	public function menu(): void {
		add_submenu_page( 'woocommerce', __( 'Arkusz Google', 'bajtownia-sheets' ), __( 'Arkusz Google', 'bajtownia-sheets' ), 'manage_woocommerce', self::PAGE, array( $this, 'render' ) );
	}

	public function link( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Ustawienia', 'bajtownia-sheets' ) . '</a>' );
		return $links;
	}

	private function guard( string $action ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'bajtownia-sheets' ), 403 );
		}
		check_admin_referer( 'bajtownia_sheets_' . $action );
	}

	private function back( string $type, string $message ): void {
		set_transient( self::NOTICE . get_current_user_id(), array( $type, $message ), 120 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	public function handle_test(): void {
		$this->guard( 'test' );
		try {
			$start = microtime( true );
			$data  = $this->client->call( 'ping' );
			$this->back( 'success', sprintf( __( 'Połączenie działa: arkusz „%1$s”, odpowiedź w %2$d ms.', 'bajtownia-sheets' ), $data['title'] ?? '?', ( microtime( true ) - $start ) * 1000 ) );
		} catch ( \RuntimeException $e ) {
			$this->back( 'error', __( 'Test połączenia nieudany: ', 'bajtownia-sheets' ) . $e->getMessage() );
		}
	}

	public function handle_import(): void {
		$this->guard( 'import' );
		$r = ( new StockImporter( $this->client ) )->run( 'ręcznie: ' . wp_get_current_user()->user_login );
		if ( $r['blad_ogolny'] ) {
			$this->back( 'error', __( 'Import nieudany: ', 'bajtownia-sheets' ) . $r['blad_ogolny'] );
		}
		$this->back( $r['bledy'] ? 'warning' : 'success', sprintf( __( 'Import zakończony: %1$d wierszy, zmienione %2$d, bez zmian %3$d, błędy %4$d.', 'bajtownia-sheets' ), $r['wierszy'], $r['zmienione'], $r['bez_zmian'], count( $r['bledy'] ) ) );
	}

	public function handle_export(): void {
		$this->guard( 'export' );
		$exporter = new OrderExporter( $this->client );
		$n        = 0;
		foreach ( OrderExporter::pending() as $order ) {
			$exporter->queue( $order->get_id() );
			++$n;
		}
		$this->back( 'success', sprintf( __( 'Dodano do kolejki eksportu: %d zamówień.', 'bajtownia-sheets' ), $n ) );
	}

	public function notices(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$key  = self::NOTICE . get_current_user_id();
		$note = get_transient( $key );
		if ( $note ) {
			delete_transient( $key );
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $note[0] ), esc_html( $note[1] ) );
			return;
		}
		// Ostrzeżenie widoczne w całym panelu, jeśli ostatni import się nie udał.
		$report = get_option( StockImporter::REPORT );
		if ( $report && $report['blad_ogolny'] ) {
			printf(
				'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
				esc_html__( 'Arkusz Google: ostatni import cen i stanów nieudany.', 'bajtownia-sheets' ),
				esc_html( $report['czas'] . ' — ' . $report['blad_ogolny'] ),
				esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
				esc_html__( 'Szczegóły', 'bajtownia-sheets' )
			);
		}
	}

	private function button( string $action, string $label, string $class = 'secondary' ): void {
		printf( '<form method="post" action="%s" style="display:inline-block;margin-right:6px">', esc_url( admin_url( 'admin-post.php' ) ) );
		printf( '<input type="hidden" name="action" value="bajtownia_sheets_%s">', esc_attr( $action ) );
		wp_nonce_field( 'bajtownia_sheets_' . $action );
		printf( '<button class="button button-%1$s">%2$s</button></form>', esc_attr( $class ), esc_html( $label ) );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$report  = get_option( StockImporter::REPORT );
		$next    = as_next_scheduled_action( StockImporter::HOOK );
		$pending = OrderExporter::pending();
		$log     = get_option( 'bajtownia_sheets_log', array() );
		$url     = defined( 'BAJTOWNIA_SHEETS_WEBAPP_URL' ) ? (string) BAJTOWNIA_SHEETS_WEBAPP_URL : '';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Arkusz Google', 'bajtownia-sheets' ); ?></h1>

			<table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Aplikacja Apps Script', 'bajtownia-sheets' ); ?></th>
					<td><?php echo $url ? '<code>' . esc_html( preg_replace( '#/s/(.{6}).+?(.{4})/exec#', '/s/$1…$2/exec', $url ) ) . '</code>' : '<span style="color:#b32d2e">' . esc_html__( 'brak — dodaj BAJTOWNIA_SHEETS_WEBAPP_URL w pliku z sekretami', 'bajtownia-sheets' ) . '</span>'; ?></td></tr>
				<tr><th><?php esc_html_e( 'Token', 'bajtownia-sheets' ); ?></th>
					<td><?php echo defined( 'BAJTOWNIA_SHEETS_TOKEN' ) && BAJTOWNIA_SHEETS_TOKEN ? esc_html__( 'ustawiony (wartość niewidoczna w panelu)', 'bajtownia-sheets' ) : '<span style="color:#b32d2e">' . esc_html__( 'brak', 'bajtownia-sheets' ) . '</span>'; ?></td></tr>
				<tr><th><?php esc_html_e( 'Następny import', 'bajtownia-sheets' ); ?></th>
					<td><?php echo $next ? esc_html( wp_date( 'Y-m-d H:i', $next ) . ' (' . human_time_diff( $next ) . ')' ) : '—'; ?> · <?php esc_html_e( 'co 15 minut', 'bajtownia-sheets' ); ?></td></tr>
			</table>
			<p>
				<?php $this->button( 'test', __( 'Testuj połączenie', 'bajtownia-sheets' ) ); ?>
				<?php $this->button( 'import', __( 'Importuj teraz', 'bajtownia-sheets' ), 'primary' ); ?>
			</p>

			<h2><?php esc_html_e( 'Ostatni import cen i stanów', 'bajtownia-sheets' ); ?></h2>
			<?php if ( ! $report ) : ?>
				<p><?php esc_html_e( 'Jeszcze nie było importu.', 'bajtownia-sheets' ); ?></p>
			<?php else : ?>
				<p>
					<?php
					printf(
						/* translators: 1: czas, 2: źródło */
						esc_html__( '%1$s (%2$s).', 'bajtownia-sheets' ),
						esc_html( $report['czas'] ),
						esc_html( $report['zrodlo'] )
					);
					?>
					<?php if ( $report['blad_ogolny'] ) : ?>
						<strong style="color:#b32d2e"><?php echo esc_html( $report['blad_ogolny'] ); ?></strong> <?php esc_html_e( 'Ceny i stany w sklepie zostały bez zmian.', 'bajtownia-sheets' ); ?>
					<?php else : ?>
						<?php printf( esc_html__( 'Wierszy: %1$d · zmienione: %2$d · bez zmian: %3$d · błędy: %4$d', 'bajtownia-sheets' ), (int) $report['wierszy'], (int) $report['zmienione'], (int) $report['bez_zmian'], count( $report['bledy'] ) ); ?>
					<?php endif; ?>
				</p>
				<?php if ( $report['bledy'] ) : ?>
					<table class="widefat striped" style="max-width:60rem"><thead><tr><th><?php esc_html_e( 'Wiersz', 'bajtownia-sheets' ); ?></th><th>SKU</th><th><?php esc_html_e( 'Problem (wiersz pominięty)', 'bajtownia-sheets' ); ?></th></tr></thead><tbody>
					<?php foreach ( $report['bledy'] as [ $line, $sku, $error ] ) : ?>
						<tr><td><?php echo (int) $line; ?></td><td><code><?php echo esc_html( $sku ); ?></code></td><td><?php echo esc_html( $error ); ?></td></tr>
					<?php endforeach; ?>
					</tbody></table>
				<?php endif; ?>
				<?php if ( $report['zmiany'] ) : ?>
					<details style="margin-top:8px"><summary><?php esc_html_e( 'Zmiany', 'bajtownia-sheets' ); ?></summary><ul>
					<?php foreach ( $report['zmiany'] as $change ) : ?>
						<li><?php echo esc_html( $change ); ?></li>
					<?php endforeach; ?>
					</ul></details>
				<?php endif; ?>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Eksport zamówień', 'bajtownia-sheets' ); ?></h2>
			<p><?php esc_html_e( 'Opłacone zamówienia trafiają do arkusza w tle, przy najbliższym uruchomieniu WP-Cron (przy ruchu na stronie zwykle do minuty; na serwerze produkcyjnym WP-Cron uruchamia systemowy cron). Przy błędzie eksport ponawia się 4 razy (po 5, 10, 20, 40 minutach), a w notatkach zamówienia jest opis problemu.', 'bajtownia-sheets' ); ?></p>
			<?php if ( $pending ) : ?>
				<p><strong><?php printf( esc_html__( 'Opłacone, jeszcze nie w arkuszu: %d', 'bajtownia-sheets' ), count( $pending ) ); ?></strong>
				(<?php echo esc_html( implode( ', ', array_map( static fn( $o ) => '#' . $o->get_order_number() . ( $o->get_meta( '_bjt_sheets_failed' ) ? ' ✗' : '' ), $pending ) ) ); ?>)</p>
				<?php $this->button( 'export', __( 'Eksportuj zaległe', 'bajtownia-sheets' ) ); ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Wszystkie opłacone zamówienia są w arkuszu.', 'bajtownia-sheets' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Ostatnie połączenia z arkuszem', 'bajtownia-sheets' ); ?></h2>
			<table class="widefat striped" style="max-width:60rem"><thead><tr><th><?php esc_html_e( 'Czas', 'bajtownia-sheets' ); ?></th><th><?php esc_html_e( 'Akcja', 'bajtownia-sheets' ); ?></th><th><?php esc_html_e( 'Wynik', 'bajtownia-sheets' ); ?></th><th>ms</th><th><?php esc_html_e( 'Szczegóły', 'bajtownia-sheets' ); ?></th></tr></thead><tbody>
			<?php foreach ( array_slice( $log, 0, 15 ) as [ $time, $action, $result, $ms, $detail ] ) : ?>
				<tr><td><?php echo esc_html( $time ); ?></td><td><?php echo esc_html( $action ); ?></td><td><?php echo esc_html( $result ); ?></td><td><?php echo (int) $ms; ?></td><td><?php echo esc_html( $detail ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		</div>
		<?php
	}
}
