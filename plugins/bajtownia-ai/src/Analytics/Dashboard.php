<?php
/**
 * Pulpit zarządczy: Bajtownia AI → Pulpit. Wykresy SVG renderowane w PHP
 * (bez zewnętrznych bibliotek), podpowiedzi przez <title>, tabela danych pod wykresami.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Analytics;

use Bajtownia\AI\Admin;

defined( 'ABSPATH' ) || exit;

final class Dashboard {

	const PAGE = 'bajtownia-ai-pulpit';
	/** Paleta kategorialna (kolejność stała) i rozbieżna dla sentymentu. */
	const SERIES = array( '#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac' );
	const SENT   = array( 'negatywny' => '#ec4647', 'neutralny' => '#c9c9c9', 'pozytywny' => '#257de0' );

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		foreach ( array( 'demo_generate', 'demo_delete', 'report_send', 'report_view' ) as $action ) {
			add_action( 'admin_post_bajtownia_ai_' . $action, array( $this, $action ) );
		}
	}

	public function menu(): void {
		add_submenu_page( Admin::MENU, __( 'Pulpit', 'bajtownia-ai' ), __( 'Pulpit', 'bajtownia-ai' ), 'manage_woocommerce', self::PAGE, array( $this, 'render' ), 0 );
	}

	/* ---------------------------------------------------------------- akcje */

	private function guard( string $action ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'bajtownia-ai' ), 403 );
		}
		check_admin_referer( 'bajtownia_ai_' . $action );
	}

	private function back( string $msg ): void {
		set_transient( 'bajtownia_ai_dash_notice_' . get_current_user_id(), $msg, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	public function demo_generate(): void {
		$this->guard( 'demo_generate' );
		$d = Demo::generate();
		$this->back( sprintf( 'Wygenerowano dane demo: %d zgłoszeń i %d dni sprzedaży.', count( $d['zgloszenia'] ), count( $d['sprzedaz'] ) ) );
	}

	public function demo_delete(): void {
		$this->guard( 'demo_delete' );
		Demo::delete();
		$this->back( 'Usunięto dane demo. Pulpit pokazuje tylko dane rzeczywiste.' );
	}

	public function report_send(): void {
		$this->guard( 'report_send' );
		$r = ( new WeeklyReport() )->run( '', true );
		$this->back( sprintf( 'Raport za tydzień od %s: %s, komentarz %s.', $r['tydzien'], $r['wyslano'] ? 'wysłany e-mailem' : 'NIE wysłany (sprawdź pocztę WordPressa)', $r['weryfikacja']['status'] ) );
	}

	public function report_view(): void {
		$this->guard( 'report_view' );
		$week = sanitize_text_field( wp_unslash( $_GET['tydzien'] ?? '' ) );
		$all  = WeeklyReport::archived();
		if ( ! isset( $all[ $week ] ) ) {
			wp_die( esc_html__( 'Nie ma takiego raportu.', 'bajtownia-ai' ), 404 );
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $all[ $week ]['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML złożony z escapowanych wartości w WeeklyReport::html().
		exit;
	}

	/* ---------------------------------------------------------------- widok */

	public function render(): void {
		$n     = absint( $_GET['tygodnie'] ?? 8 ); // phpcs:ignore WordPress.Security.NonceVerification -- filtr widoku.
		$n     = in_array( $n, array( 4, 8, 12 ), true ) ? $n : 8;
		$weeks = Metrics::weeks( $n );
		$last  = end( $weeks );
		$prev  = $weeks[ count( $weeks ) - 2 ] ?? $last;
		$stock = Metrics::stock();
		$demo  = Demo::exists() ? Demo::get() : null;
		$label = static fn( $w ) => wp_date( 'd.m', strtotime( $w['od'] ) );
		$notice = get_transient( 'bajtownia_ai_dash_notice_' . get_current_user_id() );
		delete_transient( 'bajtownia_ai_dash_notice_' . get_current_user_id() );

		// Okres po wdrożeniu AI (do ROI): tygodnie z zgłoszeniami obsłużonymi przez AI.
		$after = array_filter( $weeks, static fn( $w ) => $w['ai'] > 0 );
		$save  = array_sum( array_column( $after, 'oszczednosc_zl' ) );
		$api   = array_sum( array_column( $after, 'koszt_api_zl' ) );
		$upk   = count( $after ) * Assumptions::UPKEEP_PLN_WEEK;
		$net_w = $after ? ( $save - $api - $upk ) / count( $after ) : 0;
		?>
		<div class="wrap bjt-dash">
			<h1><?php esc_html_e( 'Pulpit obsługi klienta i sprzedaży', 'bajtownia-ai' ); ?></h1>
			<?php if ( $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
			<?php endif; ?>
			<?php if ( $demo ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Dane demonstracyjne (symulowane).', 'bajtownia-ai' ); ?></strong>
				<?php printf( esc_html__( 'Pulpit łączy dane rzeczywiste ze sklepu z %1$d symulowanymi zgłoszeniami i sprzedażą z 8 tygodni (wygenerowano %2$s; „wdrożenie AI” w danych demo: %3$s). Stany magazynowe są zawsze rzeczywiste.', 'bajtownia-ai' ), count( $demo['zgloszenia'] ), esc_html( $demo['wygenerowano'] ), esc_html( wp_date( 'd.m.Y', strtotime( $demo['wdrozenie_ai'] ) ) ) ); ?></p></div>
			<?php endif; ?>

			<form method="get" class="bjt-dash__filters">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<label for="bjt-weeks"><?php esc_html_e( 'Okres:', 'bajtownia-ai' ); ?></label>
				<select name="tygodnie" id="bjt-weeks" onchange="this.form.submit()">
					<?php foreach ( array( 4, 8, 12 ) as $opt ) : ?>
						<option value="<?php echo (int) $opt; ?>" <?php selected( $n, $opt ); ?>><?php echo esc_html( sprintf( 'ostatnie %d tygodni', $opt ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php printf( esc_html__( 'Pełne tygodnie (pon.–niedz.) do %s.', 'bajtownia-ai' ), esc_html( wp_date( 'd.m.Y', strtotime( $last['do'] ) ) ) ); ?></span>
			</form>

			<h2 class="bjt-dash__h"><?php printf( esc_html__( 'Ostatni tydzień (%1$s–%2$s) w porównaniu z poprzednim', 'bajtownia-ai' ), esc_html( $label( $last ) ), esc_html( wp_date( 'd.m', strtotime( $last['do'] ) ) ) ); ?></h2>
			<div class="bjt-tiles">
				<?php
				$this->tile( 'Zgłoszenia', $last['zgloszenia'], $prev['zgloszenia'], '', 0, null, sprintf( '%d e-mail, %d czat', $last['email'], $last['czat'] ) );
				$this->tile( 'Średni czas obsługi', $last['czas_sredni_min'], $prev['czas_sredni_min'], ' min', 1, true );
				$this->tile( 'Czat bez człowieka', $last['czat_bez_czlowieka_proc'], $prev['czat_bez_czlowieka_proc'], '%', 0, false, sprintf( '%d rozmów', $last['czat'] ) );
				$this->tile( 'Negatywne wiadomości', $last['negatywne_proc'], $prev['negatywne_proc'], '%', 1, true );
				$this->tile( 'Przychód', $last['przychod'], $prev['przychod'], ' zł', 0, false, sprintf( '%d zamówień', $last['zamowienia'] ) );
				$this->tile( 'Oszczędność pracy', $last['oszczednosc_zl'], $prev['oszczednosc_zl'], ' zł', 0, false, sprintf( '%s h; koszt API %s zł', number_format_i18n( $last['oszczednosc_h'], 1 ), number_format_i18n( $last['koszt_api_zl'], 2 ) ) );
				?>
			</div>

			<div class="bjt-grid">
				<section class="bjt-card">
					<h3><?php esc_html_e( 'Zgłoszenia według kategorii', 'bajtownia-ai' ); ?></h3>
					<?php
					$series = array();
					foreach ( Assumptions::CATEGORIES as $i => $cat ) {
						$series[ Assumptions::LABELS[ $cat ] ] = array( self::SERIES[ $i ], array_map( static fn( $w ) => $w['kategorie'][ $cat ], $weeks ) );
					}
					echo $this->stacked( array_map( $label, $weeks ), $series, '', $this->ai_index( $weeks ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG z escapowanymi wartościami.
					?>
				</section>
				<section class="bjt-card">
					<h3><?php esc_html_e( 'Średni czas obsługi zgłoszenia (min)', 'bajtownia-ai' ); ?></h3>
					<?php echo $this->line( array_map( $label, $weeks ), array_column( $weeks, 'czas_sredni_min' ), ' min', $this->ai_index( $weeks ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="description"><?php esc_html_e( 'Czat zamknięty przez bota = 0 min pracy. Przed AI: czas z ewidencji; po AI: e-mail z klasyfikacją i szkicem.', 'bajtownia-ai' ); ?></p>
				</section>
				<section class="bjt-card">
					<h3><?php esc_html_e( 'Sentyment wiadomości (udział)', 'bajtownia-ai' ); ?></h3>
					<?php
					$series = array();
					foreach ( self::SENT as $s => $color ) {
						$series[ ucfirst( $s ) ] = array( $color, array_map( static fn( $w ) => $w['zgloszenia'] ? round( 100 * $w['sentyment'][ $s ] / $w['zgloszenia'], 1 ) : 0, $weeks ) );
					}
					echo $this->stacked( array_map( $label, $weeks ), $series, '%', null, 100 ); // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</section>
				<section class="bjt-card">
					<h3><?php esc_html_e( 'Sprzedaż tygodniowa (zł)', 'bajtownia-ai' ); ?></h3>
					<?php echo $this->stacked( array_map( $label, $weeks ), array( 'Przychód' => array( self::SERIES[0], array_column( $weeks, 'przychod' ) ) ), ' zł', null, null, array_map( static fn( $w ) => $w['zamowienia'] . ' zamówień', $weeks ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</section>
			</div>

			<details class="bjt-card bjt-table">
				<summary><?php esc_html_e( 'Tabela danych (wszystkie tygodnie)', 'bajtownia-ai' ); ?></summary>
				<table class="widefat striped">
					<thead><tr><th>Tydzień od</th><th>Zgłoszenia</th><th>E-mail</th><th>Czat</th><th>Czat bez człowieka</th><?php foreach ( Assumptions::CATEGORIES as $c ) : ?><th><?php echo esc_html( Assumptions::LABELS[ $c ] ); ?></th><?php endforeach; ?><th>Negatywne</th><th>Śr. czas, min</th><th>Praca, h</th><th>Bez AI, h</th><th>Zamówienia</th><th>Przychód, zł</th><th>API, zł</th></tr></thead>
					<tbody>
					<?php foreach ( $weeks as $w ) : ?>
						<tr><td><?php echo esc_html( $w['od'] ); ?></td><td><?php echo (int) $w['zgloszenia']; ?></td><td><?php echo (int) $w['email']; ?></td><td><?php echo (int) $w['czat']; ?></td><td><?php echo esc_html( $w['czat_bez_czlowieka_proc'] ); ?>%</td>
						<?php foreach ( Assumptions::CATEGORIES as $c ) : ?><td><?php echo (int) $w['kategorie'][ $c ]; ?></td><?php endforeach; ?>
						<td><?php echo esc_html( $w['negatywne_proc'] ); ?>%</td><td><?php echo esc_html( $w['czas_sredni_min'] ); ?></td><td><?php echo esc_html( $w['czas_obslugi_h'] ); ?></td><td><?php echo esc_html( $w['czas_recznie_h'] ); ?></td><td><?php echo (int) $w['zamowienia']; ?></td><td><?php echo esc_html( number_format_i18n( $w['przychod'], 0 ) ); ?></td><td><?php echo esc_html( number_format_i18n( $w['koszt_api_zl'], 2 ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</details>

			<div class="bjt-grid">
				<section class="bjt-card">
					<h3><?php esc_html_e( 'Efekt AI w wybranym okresie', 'bajtownia-ai' ); ?></h3>
					<?php if ( $after ) : ?>
					<table class="widefat">
						<tr><td><?php esc_html_e( 'Tygodnie z AI', 'bajtownia-ai' ); ?></td><td><?php echo count( $after ); ?></td></tr>
						<tr><td><?php esc_html_e( 'Zaoszczędzony czas pracy', 'bajtownia-ai' ); ?></td><td><?php echo esc_html( number_format_i18n( array_sum( array_column( $after, 'oszczednosc_h' ) ), 1 ) ); ?> h → <?php echo esc_html( number_format_i18n( $save, 0 ) ); ?> zł</td></tr>
						<tr><td><?php esc_html_e( 'Koszt API', 'bajtownia-ai' ); ?></td><td><?php echo esc_html( number_format_i18n( $api, 2 ) ); ?> zł</td></tr>
						<tr><td><?php esc_html_e( 'Utrzymanie (2 h/mies.)', 'bajtownia-ai' ); ?></td><td><?php echo esc_html( number_format_i18n( $upk, 0 ) ); ?> zł</td></tr>
						<tr><td><strong><?php esc_html_e( 'Zysk netto tygodniowo', 'bajtownia-ai' ); ?></strong></td><td><strong><?php echo esc_html( number_format_i18n( $net_w, 0 ) ); ?> zł</strong></td></tr>
						<tr><td><?php esc_html_e( 'Zwrot wdrożenia (4 800 zł)', 'bajtownia-ai' ); ?></td><td><?php echo $net_w > 0 ? esc_html( sprintf( 'po ok. %s tygodniach', number_format_i18n( Assumptions::SETUP_PLN / $net_w, 0 ) ) ) : '—'; ?></td></tr>
					</table>
					<p class="description"><?php esc_html_e( 'Założenia: obsługa ręczna 5–10 min na zgłoszenie (średnio ok. 6), 35 zł/h, 4 zł/USD, wdrożenie 40 h × 120 zł.', 'bajtownia-ai' ); ?></p>
					<?php else : ?>
					<p><?php esc_html_e( 'Brak tygodni z obsługą przez AI w wybranym okresie.', 'bajtownia-ai' ); ?></p>
					<?php endif; ?>
				</section>
				<section class="bjt-card">
					<h3><?php printf( esc_html__( 'Stany magazynowe (dane rzeczywiste, %d pozycji)', 'bajtownia-ai' ), (int) $stock['produkty'] ); ?></h3>
					<table class="widefat striped">
						<thead><tr><th>Produkt</th><th>SKU</th><th>Stan</th></tr></thead>
						<tbody>
						<?php foreach ( array_merge( $stock['brak'], $stock['malo'] ) as $row ) : ?>
							<tr><td><?php echo esc_html( $row['nazwa'] ); ?></td><td><code><?php echo esc_html( $row['sku'] ); ?></code></td><td><?php echo $row['stan'] <= 0 ? '<span class="bjt-status bjt-status--bad">✕ ' . esc_html__( 'brak', 'bajtownia-ai' ) . '</span>' : '<span class="bjt-status bjt-status--warn">! ' . esc_html( $row['stan'] ) . ' ' . esc_html__( 'szt.', 'bajtownia-ai' ) . '</span>'; ?></td></tr>
						<?php endforeach; ?>
						<?php if ( ! $stock['brak'] && ! $stock['malo'] ) : ?>
							<tr><td colspan="3"><?php esc_html_e( 'Wszystkie produkty dostępne (powyżej 3 szt.).', 'bajtownia-ai' ); ?></td></tr>
						<?php endif; ?>
						</tbody>
					</table>
				</section>
			</div>

			<section class="bjt-card">
				<h3><?php esc_html_e( 'Raport tygodniowy', 'bajtownia-ai' ); ?></h3>
				<p><?php
				$next = as_next_scheduled_action( WeeklyReport::HOOK );
				printf( esc_html__( 'Wysyłany automatycznie w poniedziałek o 7:00 na adres administratora. Następny: %s.', 'bajtownia-ai' ), $next ? esc_html( wp_date( 'd.m.Y H:i', $next ) ) : '—' );
				?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
					<input type="hidden" name="action" value="bajtownia_ai_report_send"><?php wp_nonce_field( 'bajtownia_ai_report_send' ); ?>
					<?php submit_button( __( 'Wygeneruj i wyślij raport za ostatni tydzień', 'bajtownia-ai' ), 'primary', 'submit', false ); ?>
				</form>
				<?php $archive = WeeklyReport::archived(); if ( $archive ) : ?>
				<table class="widefat striped" style="margin-top:12px">
					<thead><tr><th>Tydzień od</th><th>Utworzono</th><th>Weryfikacja liczb</th><th>Wysłano</th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $archive as $week => $r ) : ?>
						<tr><td><?php echo esc_html( $week ); ?></td><td><?php echo esc_html( $r['utworzono'] ); ?></td>
						<td><?php echo esc_html( $r['weryfikacja']['status'] . ( $r['weryfikacja']['niezgodne'] ? ' (' . implode( ', ', $r['weryfikacja']['niezgodne'] ) . ')' : '' ) ); ?></td>
						<td><?php echo $r['wyslano'] ? '✓' : '—'; ?></td>
						<td><a target="_blank" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bajtownia_ai_report_view&tydzien=' . $week ), 'bajtownia_ai_report_view' ) ); ?>"><?php esc_html_e( 'Otwórz', 'bajtownia-ai' ); ?></a></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php endif; ?>
			</section>

			<section class="bjt-card">
				<h3><?php esc_html_e( 'Dane demonstracyjne', 'bajtownia-ai' ); ?></h3>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
					<input type="hidden" name="action" value="bajtownia_ai_demo_generate"><?php wp_nonce_field( 'bajtownia_ai_demo_generate' ); ?>
					<?php submit_button( $demo ? __( 'Wygeneruj ponownie', 'bajtownia-ai' ) : __( 'Wygeneruj dane demo (8 tygodni)', 'bajtownia-ai' ), 'secondary', 'submit', false ); ?>
				</form>
				<?php if ( $demo ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
					<input type="hidden" name="action" value="bajtownia_ai_demo_delete"><?php wp_nonce_field( 'bajtownia_ai_demo_delete' ); ?>
					<?php submit_button( __( 'Usuń dane demo', 'bajtownia-ai' ), 'delete', 'submit', false ); ?>
				</form>
				<?php endif; ?>
				<p class="description"><?php esc_html_e( 'Dane demo leżą w jednej opcji (bajtownia_ai_demo); nie tworzą zamówień, wiadomości ani produktów.', 'bajtownia-ai' ); ?></p>
			</section>
		</div>
		<style>
			.bjt-dash{--ink:#191919;--ink-2:#666;--grid:#e6e6e6}
			.bjt-dash__filters{margin:12px 0 4px;display:flex;gap:8px;align-items:center}
			.bjt-dash__h{margin-top:18px}
			.bjt-tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin:10px 0 18px}
			.bjt-tile{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px 14px}
			.bjt-tile__label{color:var(--ink-2);font-size:12px}
			.bjt-tile__value{font-size:24px;font-weight:600;color:var(--ink);margin:2px 0}
			.bjt-tile__delta{font-size:12px;color:var(--ink-2)}
			.bjt-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(440px,1fr));gap:16px;margin-bottom:16px}
			.bjt-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 16px;margin-bottom:16px}
			.bjt-grid .bjt-card{margin-bottom:0}
			.bjt-card h3{margin:0 0 8px;font-size:14px}
			.bjt-legend{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:12px;color:var(--ink);margin:0 0 6px;padding:0;list-style:none}
			.bjt-legend i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:5px;vertical-align:-1px}
			.bjt-chart{width:100%;height:auto;display:block}
			.bjt-chart text{font-size:11px;fill:var(--ink-2)}
			.bjt-chart .bjt-hit:hover + .bjt-mark,.bjt-chart rect.bjt-seg:hover{opacity:.8}
			.bjt-table{overflow:auto}
			.bjt-table summary{cursor:pointer;font-weight:600}
			.bjt-status--bad{color:#b42318;font-weight:600}.bjt-status--warn{color:#8a6100;font-weight:600}
		</style>
		<?php
	}

	private function tile( string $label, float $value, float $prev, string $unit, int $dec, ?bool $lower_is_better, string $sub = '' ): void {
		$diff  = $value - $prev;
		$arrow = abs( $diff ) < 1e-9 ? '→' : ( $diff > 0 ? '▲' : '▼' );
		$good  = abs( $diff ) < 1e-9 || null === $lower_is_better ? '' : ( ( $diff < 0 ) === $lower_is_better ? ' (lepiej)' : ' (gorzej)' );
		printf(
			'<div class="bjt-tile"><div class="bjt-tile__label">%1$s</div><div class="bjt-tile__value">%2$s</div><div class="bjt-tile__delta">%3$s %4$s vs poprz. tydz.%5$s%6$s</div></div>',
			esc_html( $label ),
			esc_html( number_format_i18n( $value, $dec ) . $unit ),
			esc_html( $arrow ),
			esc_html( ( $diff > 0 ? '+' : '' ) . number_format_i18n( $diff, $dec ) . $unit ),
			esc_html( $good ),
			$sub ? '<br>' . esc_html( $sub ) : ''
		);
	}

	/** Indeks pierwszego tygodnia z AI (linia „Start AI”), jeśli wcześniej były tygodnie bez AI. */
	private function ai_index( array $weeks ): ?int {
		foreach ( $weeks as $i => $w ) {
			if ( $w['ai'] > 0 ) {
				return $i > 0 && 0 === $weeks[ $i - 1 ]['ai'] ? $i : null;
			}
		}
		return null;
	}

	/* ---------------------------------------------------------------- SVG */

	private function legend( array $series ): string {
		if ( count( $series ) < 2 ) {
			return '';
		}
		$out = '<ul class="bjt-legend">';
		foreach ( $series as $name => [ $color ] ) {
			$out .= sprintf( '<li><i style="background:%s"></i>%s</li>', esc_attr( $color ), esc_html( $name ) );
		}
		return $out . '</ul>';
	}

	private static function nice_max( float $v ): float {
		if ( $v <= 0 ) {
			return 1;
		}
		$exp  = 10 ** floor( log10( $v ) );
		foreach ( array( 1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10 ) as $m ) {
			if ( $m * $exp >= $v ) {
				return $m * $exp;
			}
		}
		return 10 * $exp;
	}

	/**
	 * Słupki skumulowane (albo pojedyncze, gdy jedna seria).
	 *
	 * @param array $series nazwa => [kolor, wartości]
	 */
	private function stacked( array $labels, array $series, string $unit, ?int $ai = null, ?float $max = null, array $extra = array() ): string {
		$w = 520; $h = 220; $l = 52; $r = 8; $t = 14; $b = 24;
		$n      = count( $labels );
		$totals = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$totals[ $i ] = array_sum( array_map( static fn( $s ) => $s[1][ $i ], $series ) );
		}
		$max   = $max ?? self::nice_max( max( $totals ?: array( 1 ) ) );
		$pw    = $w - $l - $r;
		$ph    = $h - $t - $b;
		$band  = $pw / max( 1, $n );
		$bw    = min( 36, $band * 0.6 );
		$y     = static fn( $v ) => $t + $ph - $ph * $v / $max;
		$svg   = sprintf( '<svg class="bjt-chart" viewBox="0 0 %d %d" role="img" aria-label="%s">', $w, $h, esc_attr( implode( ', ', array_keys( $series ) ) ) );
		for ( $g = 0; $g <= 4; $g++ ) {
			$v    = $max * $g / 4;
			$svg .= sprintf( '<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" stroke="#e6e6e6"/><text x="%d" y="%.1f" text-anchor="end">%s</text>', $l, $w - $r, $y( $v ), $y( $v ), $l - 6, $y( $v ) + 4, esc_html( number_format_i18n( $v, $v >= 1000 || floor( $v ) == $v ? 0 : 1 ) ) );
		}
		$single = 1 === count( $series );
		for ( $i = 0; $i < $n; $i++ ) {
			$x    = $l + $band * $i + ( $band - $bw ) / 2;
			$base = 0;
			$tip  = $labels[ $i ] . ( isset( $extra[ $i ] ) ? ' · ' . $extra[ $i ] : '' );
			$keys = array_keys( $series );
			foreach ( $series as $name => [ $color, $values ] ) {
				$v = $values[ $i ];
				if ( $v <= 0 ) {
					continue;
				}
				$y1  = $y( $base + $v );
				$y0  = $y( $base );
				$gap = $base > 0 ? 2 : 0; // 2 px odstępu między segmentami
				$hgt = max( 0, $y0 - $y1 - $gap );
				$top = $name === end( $keys ) || $single;
				$svg .= sprintf(
					'<rect class="bjt-seg" x="%.1f" y="%.1f" width="%.1f" height="%.1f" fill="%s" rx="%d"><title>%s — %s: %s%s</title></rect>',
					$x, $y1, $bw, $hgt, esc_attr( $color ), $top ? 3 : 0,
					esc_html( $tip ), esc_html( $name ), esc_html( number_format_i18n( $v, floor( $v ) == $v ? 0 : 1 ) ), esc_html( $unit )
				);
				$base += $v;
			}
			$svg .= sprintf( '<text x="%.1f" y="%d" text-anchor="middle">%s</text>', $l + $band * $i + $band / 2, $h - 6, esc_html( $labels[ $i ] ) );
		}
		$svg .= $this->ai_marker( $ai, $l, $band, $t, $ph );
		return $this->legend( $series ) . $svg . '</svg>';
	}

	private function line( array $labels, array $values, string $unit, ?int $ai ): string {
		$w = 520; $h = 220; $l = 52; $r = 12; $t = 14; $b = 24;
		$n    = count( $labels );
		$max  = self::nice_max( max( $values ?: array( 1 ) ) );
		$pw   = $w - $l - $r;
		$ph   = $h - $t - $b;
		$band = $pw / max( 1, $n );
		$x    = static fn( $i ) => $l + $band * $i + $band / 2;
		$y    = static fn( $v ) => $t + $ph - $ph * $v / $max;
		$svg  = sprintf( '<svg class="bjt-chart" viewBox="0 0 %d %d" role="img" aria-label="%s">', $w, $h, esc_attr__( 'Średni czas obsługi', 'bajtownia-ai' ) );
		for ( $g = 0; $g <= 4; $g++ ) {
			$v    = $max * $g / 4;
			$svg .= sprintf( '<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" stroke="#e6e6e6"/><text x="%d" y="%.1f" text-anchor="end">%s</text>', $l, $w - $r, $y( $v ), $y( $v ), $l - 6, $y( $v ) + 4, esc_html( number_format_i18n( $v, floor( $v ) == $v ? 0 : 1 ) ) );
		}
		$points = array();
		foreach ( $values as $i => $v ) {
			$points[] = sprintf( '%.1f,%.1f', $x( $i ), $y( $v ) );
		}
		$svg .= sprintf( '<polyline points="%s" fill="none" stroke="%s" stroke-width="2" stroke-linejoin="round"/>', implode( ' ', $points ), self::SERIES[0] );
		foreach ( $values as $i => $v ) {
			$svg .= sprintf( '<g><circle cx="%.1f" cy="%.1f" r="12" fill="transparent"><title>%s: %s%s</title></circle><circle cx="%.1f" cy="%.1f" r="4" fill="%s" stroke="#fff" stroke-width="2" pointer-events="none"/></g>', $x( $i ), $y( $v ), esc_html( $labels[ $i ] ), esc_html( number_format_i18n( $v, 1 ) ), esc_html( $unit ), $x( $i ), $y( $v ), self::SERIES[0] );
			$svg .= sprintf( '<text x="%.1f" y="%d" text-anchor="middle">%s</text>', $x( $i ), $h - 6, esc_html( $labels[ $i ] ) );
		}
		// Etykiety bezpośrednie tylko na pierwszym i ostatnim punkcie.
		foreach ( array( 0, $n - 1 ) as $i ) {
			if ( isset( $values[ $i ] ) ) {
				$svg .= sprintf( '<text x="%.1f" y="%.1f" text-anchor="middle" style="fill:#191919;font-weight:600">%s</text>', $x( $i ), $y( $values[ $i ] ) - 9, esc_html( number_format_i18n( $values[ $i ], 1 ) ) );
			}
		}
		$svg .= $this->ai_marker( $ai, $l, $band, $t, $ph );
		return $svg . '</svg>';
	}

	private function ai_marker( ?int $ai, float $l, float $band, float $t, float $ph ): string {
		if ( null === $ai ) {
			return '';
		}
		$x = $l + $band * $ai;
		return sprintf( '<line x1="%1$.1f" x2="%1$.1f" y1="%2$.1f" y2="%3$.1f" stroke="#191919" stroke-dasharray="3 3"/><text x="%4$.1f" y="%5$.1f" style="fill:#191919">Start AI</text>', $x, $t, $t + $ph, $x + 4, $t + 8 );
	}
}
