<?php
/**
 * Panel: menu, strona faktur, ustawienia z kosztami, metabox szkicu odpowiedzi.
 *
 * Każda akcja: uprawnienia (current_user_can) + nonce (check_admin_referer)
 * + sanityzacja na wejściu + escapowanie na wyjściu.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Admin {

	const MENU   = 'bajtownia-ai';
	const NOTICE = 'bajtownia_ai_notice_';

	public function init(): void {
		( new Invoices() )->init();
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'add_meta_boxes_' . Inbox::TYPE, array( $this, 'meta_boxes' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'admin_head', array( $this, 'styles' ) );

		foreach ( array( 'classify', 'draft', 'send', 'reject', 'invoice_upload', 'invoice_export' ) as $action ) {
			add_action( 'admin_post_bajtownia_ai_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	public function menu(): void {
		add_menu_page( 'Bajtownia AI', 'Bajtownia AI', 'manage_woocommerce', self::MENU, array( $this, 'render_settings' ), 'dashicons-format-chat', 57 );
		add_submenu_page( self::MENU, __( 'Faktury', 'bajtownia-ai' ), __( 'Faktury', 'bajtownia-ai' ), 'manage_woocommerce', 'bajtownia-ai-faktury', array( $this, 'render_invoices' ) );
		add_submenu_page( self::MENU, __( 'Ustawienia i koszty', 'bajtownia-ai' ), __( 'Ustawienia i koszty', 'bajtownia-ai' ), 'manage_woocommerce', self::MENU, array( $this, 'render_settings' ) );
	}

	/* ---------------------------------------------------------------- *
	 * Wiadomość: klasyfikacja i szkic odpowiedzi
	 * ---------------------------------------------------------------- */

	public function meta_boxes(): void {
		add_meta_box( 'bjt-ai-class', __( 'Klasyfikacja AI i routing', 'bajtownia-ai' ), array( $this, 'box_classification' ), Inbox::TYPE, 'side', 'high' );
		add_meta_box( 'bjt-ai-draft', __( 'Szkic odpowiedzi (wymaga zatwierdzenia)', 'bajtownia-ai' ), array( $this, 'box_draft' ), Inbox::TYPE, 'normal', 'high' );
	}

	public function box_classification( \WP_Post $post ): void {
		$ai    = get_post_meta( $post->ID, '_bjt_ai', true );
		$route = get_post_meta( $post->ID, '_bjt_route', true );

		if ( $ai ) {
			echo '<table class="bjt-kv">';
			foreach ( array( 'kategoria', 'priorytet', 'sentyment', 'jezyk', 'numer_zamowienia' ) as $k ) {
				printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( str_replace( '_', ' ', $k ) ), esc_html( (string) ( $ai[ $k ] ?? '—' ) ) );
			}
			printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'kolejka', 'bajtownia-ai' ), esc_html( $route['kolejka'] . ' → ' . $route['osoba'] ) );
			echo '</table>';
			printf( '<p class="description">%s<br>%s: %s · prompt %s</p>', esc_html( $ai['uzasadnienie'] ?? '' ), esc_html__( 'reguła', 'bajtownia-ai' ), esc_html( $route['regula'] ), esc_html( $ai['_prompt'] ?? '' ) );
		} else {
			echo '<p>' . esc_html__( 'Wiadomość czeka na klasyfikację.', 'bajtownia-ai' ) . '</p>';
		}
		$this->action_button( 'classify', $post->ID, $ai ? __( 'Klasyfikuj ponownie', 'bajtownia-ai' ) : __( 'Klasyfikuj teraz', 'bajtownia-ai' ) );
	}

	public function box_draft( \WP_Post $post ): void {
		$draft  = get_post_meta( $post->ID, '_bjt_draft', true );
		$status = get_post_meta( $post->ID, '_bjt_draft_status', true );
		$log    = get_post_meta( $post->ID, '_bjt_draft_log', true ) ?: array();

		if ( ! $draft ) {
			echo '<p>' . esc_html__( 'Brak szkicu. Model przygotuje propozycję, którą sprawdzisz i poprawisz przed wysłaniem.', 'bajtownia-ai' ) . '</p>';
			$this->action_button( 'draft', $post->ID, __( 'Wygeneruj szkic', 'bajtownia-ai' ), 'primary' );
			return;
		}

		if ( ! empty( $draft['wymaga_uwagi'] ) ) {
			printf( '<div class="notice notice-warning inline"><p><strong>%s</strong> %s</p></div>', esc_html__( 'Wymaga decyzji człowieka:', 'bajtownia-ai' ), esc_html( $draft['uwagi'] ) );
		}
		printf( '<p><strong>%s</strong> %s</p>', esc_html__( 'Status:', 'bajtownia-ai' ), esc_html( ReplyDrafter::status_label( $post->ID ) ) );

		$locked = in_array( $status, array( 'wyslany', 'odrzucony' ), true );
		// Formularz w metaboxie byłby zagnieżdżony w formularzu wpisu, więc przycisk wysyła pola przez atrybut form.
		printf( '<form id="bjt-send" method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		echo '</form>';
		printf(
			'<p><label>%1$s<br><input form="bjt-send" type="text" class="large-text" name="temat" value="%2$s"%4$s></label></p>
			<p><label>%3$s<br><textarea form="bjt-send" name="tresc" rows="12" class="large-text"%4$s>%5$s</textarea></label></p>',
			esc_html__( 'Temat', 'bajtownia-ai' ),
			esc_attr( $draft['temat'] ),
			esc_html__( 'Treść (możesz poprawić przed wysłaniem)', 'bajtownia-ai' ),
			$locked ? ' readonly' : '',
			esc_textarea( $draft['tresc'] )
		);

		if ( ! $locked ) {
			printf( '<input form="bjt-send" type="hidden" name="action" value="bajtownia_ai_send"><input form="bjt-send" type="hidden" name="post_id" value="%d">', (int) $post->ID );
			echo str_replace( '<input ', '<input form="bjt-send" ', wp_nonce_field( 'bajtownia_ai_send_' . $post->ID, '_wpnonce', true, false ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<p class="bjt-actions">';
			printf( '<button form="bjt-send" class="button button-primary">%s</button> ', esc_html__( 'Zatwierdź i wyślij do klienta', 'bajtownia-ai' ) );
			echo '</p>';
			echo '<p class="bjt-actions">';
			$this->action_button( 'draft', $post->ID, __( 'Wygeneruj ponownie', 'bajtownia-ai' ) );
			$this->action_button( 'reject', $post->ID, __( 'Odrzuć szkic', 'bajtownia-ai' ) );
			echo '</p>';
		}

		if ( $log ) {
			echo '<details><summary>' . esc_html__( 'Dziennik', 'bajtownia-ai' ) . '</summary><ul>';
			foreach ( $log as $entry ) {
				echo '<li>' . esc_html( $entry ) . '</li>';
			}
			echo '</ul></details>';
		}
	}

	/** Przycisk z linkiem do admin-post.php z nonce (poza formularzem wpisu). */
	private function action_button( string $action, int $post_id, string $label, string $class = 'secondary' ): void {
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'bajtownia_ai_' . $action,
					'post_id' => $post_id,
				),
				admin_url( 'admin-post.php' )
			),
			'bajtownia_ai_' . $action . '_' . $post_id
		);
		printf( '<a class="button button-%1$s" href="%2$s">%3$s</a> ', esc_attr( $class ), esc_url( $url ), esc_html( $label ) );
	}

	/** Wspólne sprawdzenie dla akcji na wiadomości: ID, uprawnienia, nonce. */
	private function message_from_request( string $action ): int {
		$post_id = absint( $_REQUEST['post_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- weryfikacja niżej.
		if ( ! $post_id || Inbox::TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'bajtownia-ai' ), 403 );
		}
		check_admin_referer( 'bajtownia_ai_' . $action . '_' . $post_id );
		return $post_id;
	}

	private function back( int $post_id, string $message ): void {
		set_transient( self::NOTICE . get_current_user_id(), $message, 60 );
		wp_safe_redirect( get_edit_post_link( $post_id, 'url' ) );
		exit;
	}

	public function handle_classify(): void {
		$id = $this->message_from_request( 'classify' );
		try {
			$r = ( new Inbox() )->classify( $id );
			$this->back( $id, sprintf( __( 'Sklasyfikowano: %1$s, priorytet %2$s → %3$s.', 'bajtownia-ai' ), $r['kategoria'], $r['priorytet'], $r['routing']['kolejka'] ) );
		} catch ( \Throwable $e ) {
			$this->back( $id, __( 'Błąd: ', 'bajtownia-ai' ) . $e->getMessage() );
		}
	}

	public function handle_draft(): void {
		$id = $this->message_from_request( 'draft' );
		try {
			( new ReplyDrafter() )->draft( $id );
			$this->back( $id, __( 'Szkic gotowy. Sprawdź go przed wysłaniem.', 'bajtownia-ai' ) );
		} catch ( \Throwable $e ) {
			$this->back( $id, __( 'Błąd: ', 'bajtownia-ai' ) . $e->getMessage() );
		}
	}

	public function handle_send(): void {
		$id      = $this->message_from_request( 'send' );
		$subject = sanitize_text_field( wp_unslash( $_POST['temat'] ?? '' ) );
		$body    = sanitize_textarea_field( wp_unslash( $_POST['tresc'] ?? '' ) );
		if ( ! $subject || ! $body ) {
			$this->back( $id, __( 'Temat i treść nie mogą być puste.', 'bajtownia-ai' ) );
		}
		$ok = ReplyDrafter::approve_and_send( $id, $subject, $body );
		$this->back( $id, $ok ? __( 'Odpowiedź wysłana.', 'bajtownia-ai' ) : __( 'Nie udało się wysłać e-maila.', 'bajtownia-ai' ) );
	}

	public function handle_reject(): void {
		$id = $this->message_from_request( 'reject' );
		ReplyDrafter::reject( $id );
		$this->back( $id, __( 'Szkic odrzucony.', 'bajtownia-ai' ) );
	}

	/* ---------------------------------------------------------------- *
	 * Faktury
	 * ---------------------------------------------------------------- */

	public function handle_invoice_upload(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'bajtownia-ai' ), 403 );
		}
		check_admin_referer( 'bajtownia_ai_invoice_upload' );

		$file = $_FILES['faktura'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sprawdzane niżej.
		$msg  = __( 'Nie wybrano pliku.', 'bajtownia-ai' );
		if ( $file && UPLOAD_ERR_OK === $file['error'] && is_uploaded_file( $file['tmp_name'] ) ) {
			$type = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array( 'pdf' => 'application/pdf' ) );
			if ( 'application/pdf' !== $type['type'] ) {
				$msg = __( 'Dozwolone są tylko pliki PDF.', 'bajtownia-ai' );
			} else {
				try {
					$id  = Invoices::process( $file['tmp_name'], $file['name'] );
					$msg = Invoices::has_errors( $id )
						? __( 'Faktura odczytana, ale walidacja znalazła błędy — sprawdź przed zapisem.', 'bajtownia-ai' )
						: __( 'Faktura odczytana, sumy się zgadzają.', 'bajtownia-ai' );
				} catch ( \Throwable $e ) {
					$msg = __( 'Błąd: ', 'bajtownia-ai' ) . $e->getMessage();
				}
			}
		}
		set_transient( self::NOTICE . get_current_user_id(), $msg, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=bajtownia-ai-faktury' ) );
		exit;
	}

	public function handle_invoice_export(): void {
		$id = absint( $_GET['invoice'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- weryfikacja niżej.
		if ( ! current_user_can( 'manage_woocommerce' ) || Invoices::TYPE !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'bajtownia-ai' ), 403 );
		}
		check_admin_referer( 'bajtownia_ai_invoice_export_' . $id );
		set_transient( self::NOTICE . get_current_user_id(), __( 'Arkusz: ', 'bajtownia-ai' ) . Invoices::export( $id ), 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=bajtownia-ai-faktury' ) );
		exit;
	}

	public function render_invoices(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$invoices = get_posts(
			array(
				'post_type'   => Invoices::TYPE,
				'numberposts' => 30,
			)
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Faktury kosztowe', 'bajtownia-ai' ); ?></h1>
			<p><?php esc_html_e( 'Model odczytuje dane z PDF, a program sprawdza NIP, sumy pozycji i terminy. Do arkusza trafia faktura po sprawdzeniu.', 'bajtownia-ai' ); ?></p>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bjt-upload">
				<input type="hidden" name="action" value="bajtownia_ai_invoice_upload">
				<?php wp_nonce_field( 'bajtownia_ai_invoice_upload' ); ?>
				<input type="file" name="faktura" accept="application/pdf" required>
				<?php submit_button( __( 'Odczytaj fakturę', 'bajtownia-ai' ), 'primary', 'submit', false ); ?>
			</form>

			<?php foreach ( $invoices as $inv ) : ?>
				<?php
				$d      = get_post_meta( $inv->ID, '_bjt_invoice', true );
				$issues = get_post_meta( $inv->ID, '_bjt_validation', true ) ?: array();
				$meta   = get_post_meta( $inv->ID, '_bjt_extract', true );
				$errors = Invoices::has_errors( $inv->ID );
				?>
				<div class="bjt-invoice <?php echo $errors ? 'has-errors' : 'is-ok'; ?>">
					<h2><?php echo esc_html( $d['numer'] ); ?> <span><?php echo esc_html( get_post_meta( $inv->ID, '_bjt_file', true ) ); ?></span></h2>
					<table class="bjt-kv">
						<tr><th><?php esc_html_e( 'Sprzedawca', 'bajtownia-ai' ); ?></th><td><?php echo esc_html( $d['sprzedawca']['nazwa'] . ', NIP ' . $d['sprzedawca']['nip'] ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Nabywca', 'bajtownia-ai' ); ?></th><td><?php echo esc_html( $d['nabywca']['nazwa'] . ( $d['nabywca']['nip'] ? ', NIP ' . $d['nabywca']['nip'] : '' ) ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Wystawiona / termin', 'bajtownia-ai' ); ?></th><td><?php echo esc_html( $d['data_wystawienia'] . ' / ' . ( $d['termin_platnosci'] ?? '—' ) ); ?></td></tr>
					</table>
					<table class="widefat striped bjt-items">
						<thead><tr><th><?php esc_html_e( 'Pozycja', 'bajtownia-ai' ); ?></th><th>Ilość</th><th>Cena netto</th><th>VAT</th><th>Netto</th><th>VAT zł</th><th>Brutto</th></tr></thead>
						<tbody>
						<?php foreach ( $d['pozycje'] as $p ) : ?>
							<tr><td><?php echo esc_html( $p['nazwa'] ); ?></td><td><?php echo esc_html( $p['ilosc'] ); ?></td><td><?php echo esc_html( self::money( $p['cena_netto'] ) ); ?></td><td><?php echo esc_html( $p['stawka_vat'] . ( is_numeric( $p['stawka_vat'] ) ? '%' : '' ) ); ?></td><td><?php echo esc_html( self::money( $p['wartosc_netto'] ) ); ?></td><td><?php echo esc_html( self::money( $p['wartosc_vat'] ) ); ?></td><td><?php echo esc_html( self::money( $p['wartosc_brutto'] ) ); ?></td></tr>
						<?php endforeach; ?>
						</tbody>
						<tfoot><tr><th colspan="4"><?php esc_html_e( 'Razem na fakturze', 'bajtownia-ai' ); ?></th><th><?php echo esc_html( self::money( $d['suma_netto'] ) ); ?></th><th><?php echo esc_html( self::money( $d['suma_vat'] ) ); ?></th><th><?php echo esc_html( self::money( $d['suma_brutto'] ) . ' ' . $d['waluta'] ); ?></th></tr></tfoot>
					</table>
					<ul class="bjt-issues">
						<?php if ( ! $issues ) : ?>
							<li class="ok"><?php esc_html_e( 'Walidacja: NIP, sumy pozycji, VAT i terminy się zgadzają.', 'bajtownia-ai' ); ?></li>
						<?php endif; ?>
						<?php foreach ( $issues as [ $level, $text ] ) : ?>
							<li class="<?php echo esc_attr( $level ); ?>"><?php echo esc_html( $text ); ?></li>
						<?php endforeach; ?>
					</ul>
					<p class="description">
						<?php
						printf(
							/* translators: 1: model, 2: tokeny wejścia, 3: tokeny wyjścia, 4: czas, 5: stan arkusza */
							esc_html__( 'Model %1$s · %2$d + %3$d tokenów · %4$s s · arkusz: %5$s', 'bajtownia-ai' ),
							esc_html( $meta['model'] ),
							(int) $meta['tokens'][0],
							(int) $meta['tokens'][1],
							esc_html( $meta['seconds'] ),
							esc_html( get_post_meta( $inv->ID, '_bjt_sheet', true ) )
						);
						?>
					</p>
					<?php
					$url = wp_nonce_url( add_query_arg( array( 'action' => 'bajtownia_ai_invoice_export', 'invoice' => $inv->ID ), admin_url( 'admin-post.php' ) ), 'bajtownia_ai_invoice_export_' . $inv->ID );
					printf( '<a class="button" href="%s">%s</a>', esc_url( $url ), $errors ? esc_html__( 'Zapisz w arkuszu z flagą „do sprawdzenia”', 'bajtownia-ai' ) : esc_html__( 'Zapisz w arkuszu', 'bajtownia-ai' ) );
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private static function money( $v ): string {
		return null === $v ? '—' : number_format( (float) $v, 2, ',', ' ' );
	}

	/* ---------------------------------------------------------------- *
	 * Ustawienia i koszty
	 * ---------------------------------------------------------------- */

	public function render_settings(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Bajtownia AI', 'bajtownia-ai' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( Settings::OPTION ); ?>
				<?php do_settings_sections( Settings::PAGE ); ?>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Limit dzienny', 'bajtownia-ai' ); ?></h2>
			<p>
				<?php
				$used  = Usage::today();
				$limit = Usage::daily_limit();
				printf( esc_html__( 'Dziś zużyto %1$s z %2$s tokenów (%3$d%%). Po przekroczeniu limitu asystent i generator wyłączają się do północy.', 'bajtownia-ai' ), esc_html( number_format_i18n( $used ) ), esc_html( number_format_i18n( $limit ) ), (int) round( 100 * $used / max( 1, $limit ) ) );
				?>
			</p>

			<h2><?php esc_html_e( 'Dziennik zapytań (ostatnie 100)', 'bajtownia-ai' ); ?></h2>
			<div style="max-height:22rem;overflow:auto;max-width:52rem">
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Czas', 'bajtownia-ai' ); ?></th><th><?php esc_html_e( 'Typ', 'bajtownia-ai' ); ?></th><th><?php esc_html_e( 'Zadanie', 'bajtownia-ai' ); ?></th><th><?php esc_html_e( 'Tokeny we', 'bajtownia-ai' ); ?></th><th><?php esc_html_e( 'Tokeny wy', 'bajtownia-ai' ); ?></th><th>USD</th></tr></thead>
				<tbody>
				<?php foreach ( Usage::recent() as [ $time, $type, $task, $in, $out, $cost ] ) : ?>
					<tr><td><?php echo esc_html( $time ); ?></td><td><?php echo esc_html( $type ); ?></td><td><?php echo esc_html( $task ); ?></td><td><?php echo (int) $in; ?></td><td><?php echo (int) $out; ?></td><td><?php echo esc_html( number_format( (float) $cost, 5 ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>

			<h2><?php esc_html_e( 'Zużycie tokenów i koszt', 'bajtownia-ai' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Koszt liczony według cennika płatnego poziomu Gemini API (USD za 1 mln tokenów); na poziomie darmowym wywołania są bezpłatne.', 'bajtownia-ai' ); ?></p>
			<table class="widefat striped" style="max-width:52rem">
				<thead><tr><th><?php esc_html_e( 'Zadanie', 'bajtownia-ai' ); ?></th><th><?php esc_html_e( 'Wywołania', 'bajtownia-ai' ); ?></th><th><?php esc_html_e( 'Tokeny we', 'bajtownia-ai' ); ?></th><th><?php esc_html_e( 'Tokeny wy', 'bajtownia-ai' ); ?></th><th>USD</th><th><?php esc_html_e( 'USD / 1000 wywołań', 'bajtownia-ai' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( Usage::all() as $task => $u ) : ?>
					<tr><td><?php echo esc_html( $task ); ?></td><td><?php echo (int) $u['calls']; ?></td><td><?php echo (int) $u['input']; ?></td><td><?php echo (int) $u['output']; ?></td><td><?php echo esc_html( number_format( $u['cost'], 4 ) ); ?></td><td><?php echo esc_html( number_format( $u['calls'] ? $u['cost'] / $u['calls'] * 1000 : 0, 3 ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public function notice(): void {
		$key = self::NOTICE . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			$type = str_starts_with( $msg, __( 'Błąd: ', 'bajtownia-ai' ) ) ? 'error' : 'success';
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $type ), esc_html( $msg ) );
		}
	}

	public function styles(): void {
		$screen = get_current_screen();
		if ( ! $screen || ( Inbox::TYPE !== $screen->post_type && ! str_contains( $screen->id, 'bajtownia-ai' ) ) ) {
			return;
		}
		?>
		<style>
			.bjt-kv th { text-align: left; padding: 2px 12px 2px 0; color: #50575e; font-weight: 500; }
			.bjt-tag, .bjt-pri { display: inline-block; padding: 1px 8px; border-radius: 10px; background: #f0f0f1; font-size: 12px; }
			.bjt-tag--reklamacja { background: #fcf0f1; color: #8a2424; }
			.bjt-tag--zwrot { background: #fcf9e8; color: #6b4e00; }
			.bjt-tag--pytanie { background: #e7f5ee; color: #0b5c3f; }
			.bjt-tag--spam { background: #f0f0f1; color: #646970; text-decoration: line-through; }
			.bjt-pri--pilny { background: #d63638; color: #fff; }
			.bjt-pri--wysoki { background: #f6d6d7; color: #8a2424; }
			.bjt-actions .button { margin-right: 4px; }
			.bjt-upload { display: flex; gap: 8px; align-items: center; margin: 1em 0 2em; }
			.bjt-invoice { max-width: 60rem; margin: 0 0 24px; padding: 16px 20px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid #00a32a; }
			.bjt-invoice.has-errors { border-left-color: #d63638; }
			.bjt-invoice h2 { margin-top: 0; }
			.bjt-invoice h2 span { color: #646970; font-size: 13px; font-weight: 400; }
			.bjt-items { margin: 10px 0; }
			.bjt-items td:not(:first-child), .bjt-items th:not(:first-child) { text-align: right; }
			.bjt-issues li.blad { color: #b32d2e; }
			.bjt-issues li.blad::before { content: "✗ "; }
			.bjt-issues li.ostrzezenie { color: #8a6100; }
			.bjt-issues li.ostrzezenie::before { content: "! "; }
			.bjt-issues li.ok { color: #007017; }
			.bjt-issues li.ok::before { content: "✓ "; }
		</style>
		<?php
	}
}
