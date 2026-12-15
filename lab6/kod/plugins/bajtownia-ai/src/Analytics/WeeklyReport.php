<?php
/**
 * Raport tygodniowy: liczby liczy kod, model pisze tylko komentarz,
 * a kod sprawdza, czy każda liczba z komentarza występuje w danych.
 * Wysyłka e-mailem (HTML) w poniedziałek o 7:00 przez Action Scheduler.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI\Analytics;

use Bajtownia\AI\Llm\Factory;
use Bajtownia\AI\Llm\LlmProvider;
use Bajtownia\AI\Prompts;
use Bajtownia\AI\Settings;

defined( 'ABSPATH' ) || exit;

final class WeeklyReport {

	const HOOK    = 'bajtownia_ai_weekly_report';
	const ARCHIVE = 'bajtownia_ai_reports';

	public function __construct( private ?LlmProvider $llm = null ) {}

	public static function init(): void {
		add_action(
			self::HOOK,
			static function () {
				self::schedule_next();
				( new self() )->run( '', true );
			}
		);
		add_action(
			'action_scheduler_init',
			static function () {
				if ( ! as_has_scheduled_action( self::HOOK ) ) {
					self::schedule_next();
				}
			}
		);
	}

	/** Poniedziałek 7:00 czasu sklepu (pojedyncze zadanie; harmonogram cron AS liczy w UTC i myli się o 1–2 h). */
	public static function schedule_next(): void {
		$next = new \DateTimeImmutable( 'monday 07:00', wp_timezone() );
		if ( $next->getTimestamp() <= time() ) {
			$next = $next->modify( '+1 week' );
		}
		as_unschedule_all_actions( self::HOOK );
		as_schedule_single_action( $next->getTimestamp(), self::HOOK, array(), 'bajtownia-ai' );
	}

	public static function schema(): array {
		return array(
			'type'             => 'object',
			'properties'       => array(
				'podsumowanie' => array( 'type' => 'string' ),
				'obserwacje'   => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'maxItems' => 4 ),
				'rekomendacje' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'maxItems' => 3 ),
				'ryzyka'       => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'maxItems' => 2 ),
			),
			'required'         => array( 'podsumowanie', 'obserwacje', 'rekomendacje', 'ryzyka' ),
			'propertyOrdering' => array( 'podsumowanie', 'obserwacje', 'rekomendacje', 'ryzyka' ),
		);
	}

	/**
	 * Raport za tydzień zaczynający się w $monday (domyślnie: ostatni pełny tydzień).
	 *
	 * @return array{tydzien: string, fakty: array, komentarz: ?array, weryfikacja: array, html: string, wyslano: bool}
	 */
	public function run( string $monday = '', bool $send = false ): array {
		$start  = $monday ? new \DateTimeImmutable( $monday, wp_timezone() ) : new \DateTimeImmutable( 'monday last week', wp_timezone() );
		$facts  = self::facts( $start );
		$report = array(
			'tydzien'     => $start->format( 'Y-m-d' ),
			'fakty'       => $facts,
			'komentarz'   => null,
			'weryfikacja' => array( 'status' => 'brak', 'proby' => 0, 'niezgodne' => array() ),
			'tokeny'      => array( 0, 0 ),
		);

		$llm      = $this->llm ?? Factory::make();
		$messages = array( array( 'role' => 'user', 'content' => "FAKTY:\n" . wp_json_encode( $facts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ) );
		try {
			for ( $try = 1; $try <= 2; $try++ ) {
				$r = $llm->complete( Prompts::get( 'report', 'v1' ), $messages, 900, 0.3, array( 'schema' => self::schema(), 'task' => 'raport-tygodniowy' ) );
				$report['tokeny'][0] += $r['input_tokens'];
				$report['tokeny'][1] += $r['output_tokens'];
				$comment = json_decode( $r['text'], true );
				if ( ! is_array( $comment ) || empty( $comment['podsumowanie'] ) ) {
					continue;
				}
				$wrong                 = self::verify( $comment, $facts );
				$report['komentarz']   = $comment;
				$report['weryfikacja'] = array( 'status' => $wrong ? 'niezweryfikowany' : 'zweryfikowany', 'proby' => $try, 'niezgodne' => $wrong );
				if ( ! $wrong ) {
					break;
				}
				// Druga próba: wskazujemy liczby spoza danych.
				$messages[] = array( 'role' => 'assistant', 'content' => $r['text'] );
				$messages[] = array( 'role' => 'user', 'content' => 'Te liczby nie występują w FAKTACH: ' . implode( ', ', $wrong ) . '. Popraw komentarz: użyj tylko liczb z FAKTÓW albo opisz zmianę słowami.' );
			}
		} catch ( \RuntimeException $e ) {
			$report['weryfikacja']['status'] = 'blad';
			$report['weryfikacja']['blad']   = $e->getMessage(); // raport z samymi liczbami i tak wychodzi
		}

		$report['html']    = self::html( $report );
		$report['wyslano'] = $send && self::send( $report );
		self::archive( $report );
		return $report;
	}

	/** Fakty dla modelu i tabeli raportu: bieżący tydzień, poprzedni i gotowe zmiany. */
	public static function facts( \DateTimeImmutable $start ): array {
		$cur  = Metrics::period( $start->format( 'Y-m-d' ), $start->modify( '+6 days' )->format( 'Y-m-d' ) );
		$prev = Metrics::period( $start->modify( '-7 days' )->format( 'Y-m-d' ), $start->modify( '-1 day' )->format( 'Y-m-d' ) );
		$keys = array(
			'zgloszenia'              => 'Zgłoszenia',
			'czat'                    => 'Rozmowy na czacie',
			'czat_bez_czlowieka_proc' => 'Czat bez udziału człowieka, %',
			'negatywne_proc'          => 'Negatywne wiadomości, %',
			'czas_sredni_min'         => 'Średni czas obsługi, min',
			'czas_obslugi_h'          => 'Czas pracy obsługi, h',
			'oszczednosc_h'           => 'Zaoszczędzony czas, h',
			'oszczednosc_zl'          => 'Oszczędność, zł',
			'koszt_api_zl'            => 'Koszt API, zł',
			'zamowienia'              => 'Zamówienia',
			'przychod'                => 'Przychód, zł',
			'srednia_wartosc'         => 'Średnia wartość zamówienia, zł',
		);
		$rows = array();
		foreach ( $keys as $key => $label ) {
			$diff = round( $cur[ $key ] - $prev[ $key ], 2 );
			$rows[ $key ] = array(
				'nazwa'     => $label,
				'biezacy'   => $cur[ $key ],
				'poprzedni' => $prev[ $key ],
				'zmiana'    => $diff,
				'zmiana_proc' => $prev[ $key ] ? round( 100 * $diff / $prev[ $key ], 1 ) : null,
			);
		}
		$stock = Metrics::stock();
		return array(
			'wskazniki'           => $rows,
			'kategorie_biezacy'   => $cur['kategorie'],
			'kategorie_poprzedni' => $prev['kategorie'],
			'braki_w_magazynie'   => array_column( $stock['brak'], 'nazwa' ),
			'konczace_sie'        => array_map( static fn( $r ) => $r['nazwa'] . ' (' . $r['stan'] . ' szt.)', $stock['malo'] ),
			'demo'                => $cur['demo_zgloszenia'] > 0 || $cur['demo_zamowienia'] > 0,
		);
	}

	/**
	 * Liczby z komentarza, których nie ma w faktach (z dokładnością do zaokrąglenia).
	 *
	 * @return string[]
	 */
	public static function verify( array $comment, array $facts ): array {
		$allowed = array();
		array_walk_recursive(
			$facts,
			static function ( $v ) use ( &$allowed ) {
				if ( is_int( $v ) || is_float( $v ) ) {
					$allowed[] = abs( (float) $v );
				} elseif ( is_string( $v ) && preg_match_all( '/\d+(?:[.,]\d+)?/', $v, $m ) ) {
					foreach ( $m[0] as $n ) {
						$allowed[] = (float) str_replace( ',', '.', $n );
					}
				}
			}
		);
		$text = implode( ' ', array_merge( array( $comment['podsumowanie'] ?? '' ), (array) ( $comment['obserwacje'] ?? array() ), (array) ( $comment['rekomendacje'] ?? array() ), (array) ( $comment['ryzyka'] ?? array() ) ) );
		// Liczby z separatorem tysięcy („51 974”, „51 974,20”) i bez.
		preg_match_all( '/(?<![\d,.])\d{1,3}(?:[ \x{00A0}]\d{3})+(?:,\d+)?|(?<![\d,.])\d+(?:[.,]\d+)?/u', $text, $m );
		$wrong = array();
		foreach ( $m[0] as $raw ) {
			$num      = str_replace( array( ' ', "\u{00A0}", ',' ), array( '', '', '.' ), $raw );
			$decimals = strpos( $num, '.' ) === false ? 0 : strlen( $num ) - strpos( $num, '.' ) - 1;
			$x        = (float) $num;
			$ok       = false;
			foreach ( $allowed as $v ) {
				if ( abs( round( $v, $decimals ) - $x ) < 1e-9 ) {
					$ok = true;
					break;
				}
			}
			if ( ! $ok ) {
				$wrong[] = $raw;
			}
		}
		return array_values( array_unique( $wrong ) );
	}

	public static function html( array $r ): string {
		$f     = $r['fakty'];
		$start = new \DateTimeImmutable( $r['tydzien'] );
		$title = sprintf( 'Raport tygodniowy Bajtowni: %s–%s', $start->format( 'd.m' ), $start->modify( '+6 days' )->format( 'd.m.Y' ) );
		$num   = static fn( $v, $dec = 0 ) => null === $v ? '—' : number_format( (float) $v, $dec, ',', "\u{00A0}" );
		$td    = 'padding:6px 10px;border-bottom:1px solid #e5e7eb;';
		ob_start();
		?>
<!DOCTYPE html>
<html lang="pl"><head><meta charset="utf-8"><title><?php echo esc_html( $title ); ?></title></head>
<body style="margin:0;background:#f4f5f7;font-family:Segoe UI,Arial,sans-serif;color:#191919">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;background:#fff;border-radius:8px;overflow:hidden">
<tr><td style="background:#0f2a3d;color:#fff;padding:18px 24px"><div style="font-size:13px;opacity:.8">Bajtownia · raport automatyczny</div><div style="font-size:20px;font-weight:600"><?php echo esc_html( $title ); ?></div></td></tr>
<?php if ( ! empty( $f['demo'] ) ) : ?>
<tr><td style="padding:10px 24px;background:#fff6e0;font-size:13px">Uwaga: raport zawiera <strong>dane demonstracyjne (symulowane)</strong> — patrz pulpit Bajtownia AI.</td></tr>
<?php endif; ?>
<tr><td style="padding:16px 24px 4px">
<h2 style="font-size:16px;margin:0 0 8px">Najważniejsze liczby</h2>
<table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse">
<tr style="color:#666;text-align:left"><th style="<?php echo esc_attr( $td ); ?>">Wskaźnik</th><th style="<?php echo esc_attr( $td ); ?>text-align:right">Ten tydzień</th><th style="<?php echo esc_attr( $td ); ?>text-align:right">Poprzedni</th><th style="<?php echo esc_attr( $td ); ?>text-align:right">Zmiana</th></tr>
<?php foreach ( $f['wskazniki'] as $key => $w ) : $dec = is_float( $w['biezacy'] ) && floor( $w['biezacy'] ) != $w['biezacy'] ? 1 : 0; ?>
<tr><td style="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $w['nazwa'] ); ?></td>
<td style="<?php echo esc_attr( $td ); ?>text-align:right;font-weight:600"><?php echo esc_html( $num( $w['biezacy'], $dec ) ); ?></td>
<td style="<?php echo esc_attr( $td ); ?>text-align:right;color:#666"><?php echo esc_html( $num( $w['poprzedni'], $dec ) ); ?></td>
<td style="<?php echo esc_attr( $td ); ?>text-align:right"><?php echo esc_html( ( $w['zmiana'] > 0 ? '+' : '' ) . $num( $w['zmiana'], $dec ) . ( null !== $w['zmiana_proc'] ? ' (' . ( $w['zmiana_proc'] > 0 ? '+' : '' ) . $num( $w['zmiana_proc'], 1 ) . '%)' : '' ) ); ?></td></tr>
<?php endforeach; ?>
</table>
<p style="font-size:13px;color:#666;margin:10px 0 0">Zgłoszenia wg kategorii: <?php echo esc_html( implode( ', ', array_map( static fn( $k, $v ) => Assumptions::LABELS[ $k ] . ' ' . $v, array_keys( $f['kategorie_biezacy'] ), $f['kategorie_biezacy'] ) ) ); ?>.</p>
<p style="font-size:13px;color:#666;margin:4px 0 0">Magazyn: brak — <?php echo esc_html( $f['braki_w_magazynie'] ? implode( ', ', $f['braki_w_magazynie'] ) : 'nic' ); ?>; kończą się — <?php echo esc_html( $f['konczace_sie'] ? implode( ', ', $f['konczace_sie'] ) : 'nic' ); ?>.</p>
</td></tr>
<tr><td style="padding:16px 24px">
<h2 style="font-size:16px;margin:0 0 8px">Komentarz AI</h2>
<?php if ( $r['komentarz'] ) : $c = $r['komentarz']; ?>
<p style="font-size:14px;line-height:1.5;margin:0 0 10px"><?php echo esc_html( $c['podsumowanie'] ); ?></p>
<?php foreach ( array( 'obserwacje' => 'Obserwacje', 'rekomendacje' => 'Rekomendacje', 'ryzyka' => 'Ryzyka' ) as $key => $label ) : if ( empty( $c[ $key ] ) ) { continue; } ?>
<div style="font-size:14px;font-weight:600;margin-top:8px"><?php echo esc_html( $label ); ?></div>
<ul style="font-size:14px;line-height:1.5;margin:4px 0;padding-left:20px"><?php foreach ( $c[ $key ] as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?></ul>
<?php endforeach; ?>
<?php else : ?>
<p style="font-size:14px;color:#666">Komentarz niedostępny<?php echo isset( $r['weryfikacja']['blad'] ) ? ': ' . esc_html( $r['weryfikacja']['blad'] ) : ''; ?>. Liczby powyżej są kompletne.</p>
<?php endif; ?>
<?php
$v = $r['weryfikacja'];
if ( 'zweryfikowany' === $v['status'] ) {
	$box = array( '#e7f6ec', '✓ Wszystkie liczby w komentarzu zgadzają się z danymi (sprawdzenie automatyczne, próba ' . $v['proby'] . ').' );
} elseif ( 'niezweryfikowany' === $v['status'] ) {
	$box = array( '#fdecec', '! Liczby spoza danych w komentarzu: ' . implode( ', ', $v['niezgodne'] ) . '. Traktuj komentarz ostrożnie — tabela powyżej jest poprawna.' );
} else {
	$box = null;
}
if ( $box ) :
	?>
<p style="font-size:13px;background:<?php echo esc_attr( $box[0] ); ?>;padding:8px 10px;border-radius:6px;margin:12px 0 0"><?php echo esc_html( $box[1] ); ?></p>
<?php endif; ?>
</td></tr>
<tr><td style="padding:12px 24px;font-size:12px;color:#666;border-top:1px solid #e5e7eb">Liczby policzył plugin Bajtownia AI z danych sklepu; komentarz napisał model językowy i może zawierać błędne wnioski. Oszczędność czasu wynika z przyjętych założeń (patrz sprawozdanie). <a href="<?php echo esc_url( admin_url( 'admin.php?page=bajtownia-ai-pulpit' ) ); ?>">Otwórz pulpit</a></td></tr>
</table></td></tr></table></body></html>
		<?php
		return (string) ob_get_clean();
	}

	private static function send( array $r ): bool {
		$to    = Settings::get( 'report_email' ) ?: get_option( 'admin_email' );
		$start = new \DateTimeImmutable( $r['tydzien'] );
		return wp_mail(
			$to,
			sprintf( 'Bajtownia: raport tygodniowy %s–%s', $start->format( 'd.m' ), $start->modify( '+6 days' )->format( 'd.m.Y' ) ),
			$r['html'],
			array( 'Content-Type: text/html; charset=UTF-8' )
		);
	}

	private static function archive( array $r ): void {
		$all                  = get_option( self::ARCHIVE, array() );
		$all[ $r['tydzien'] ] = array( 'utworzono' => current_time( 'mysql' ) ) + $r;
		krsort( $all );
		update_option( self::ARCHIVE, array_slice( $all, 0, 12, true ), false );
	}

	public static function archived(): array {
		return get_option( self::ARCHIVE, array() );
	}
}
