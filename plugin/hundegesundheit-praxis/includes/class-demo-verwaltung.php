<?php
/**
 * Verwaltung „Praxis → Beispielinhalte“: Status je Element, Import, Aktualisieren, Entfernen.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Beispielinhalte verwalten.
 */
final class Demo_Verwaltung {

	public const SEITE = 'hgp-beispielinhalte';

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'admin_menu', array( self::class, 'menue' ), 12 );
		add_action( 'admin_post_hgp_beispielinhalte', array( self::class, 'aktion' ) );
	}

	/**
	 * Unterseite.
	 */
	public static function menue(): void {
		add_submenu_page( Anfrage_Verwaltung::SEITE, __( 'Beispielinhalte', 'hundegesundheit-praxis' ), __( 'Beispielinhalte', 'hundegesundheit-praxis' ), 'manage_options', self::SEITE, array( self::class, 'seite' ) );
	}

	/**
	 * Status aller Beispielelemente.
	 *
	 * @return array<int, array{art: string, titel: string, status: string, id: int}>
	 */
	public static function status(): array {
		$daten = Demo_Import::daten();
		if ( ! $daten ) {
			return array();
		}
		$gruppen = array(
			'seiten'   => __( 'Seite', 'hundegesundheit-praxis' ),
			'angebote' => __( 'Angebot', 'hundegesundheit-praxis' ),
			'kurse'    => __( 'Kurs', 'hundegesundheit-praxis' ),
			'artikel'  => __( 'Beispielartikel', 'hundegesundheit-praxis' ),
			'galerien' => __( 'Galerie', 'hundegesundheit-praxis' ),
			'menues'   => __( 'Menü', 'hundegesundheit-praxis' ),
		);
		$zeilen  = array();
		foreach ( $gruppen as $schluessel => $art ) {
			foreach ( (array) ( $daten[ $schluessel ] ?? array() ) as $eintrag ) {
				$id   = Demo_Import::finden( $eintrag['id'] );
				$post = $id ? get_post( $id ) : null;
				if ( ! $post ) {
					$status = 'fehlt';
				} elseif ( 'menues' !== $schluessel && 'galerien' !== $schluessel && Demo_Import::wurde_bearbeitet( $post ) ) {
					$status = 'bearbeitet';
				} else {
					$status = 'unveraendert';
				}
				$zeilen[] = array(
					'art'    => $art,
					'titel'  => (string) $eintrag['titel'],
					'status' => $status,
					'id'     => (int) $id,
				);
			}
		}
		return $zeilen;
	}

	/**
	 * Seite ausgeben.
	 */
	public static function seite(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$status  = self::status();
		$texte   = array(
			'fehlt'        => __( 'nicht vorhanden', 'hundegesundheit-praxis' ),
			'unveraendert' => __( 'unverändert', 'hundegesundheit-praxis' ),
			'bearbeitet'   => __( 'von Ihnen bearbeitet', 'hundegesundheit-praxis' ),
		);
		$bericht = get_transient( 'hgp_demo_bericht_' . get_current_user_id() );
		delete_transient( 'hgp_demo_bericht_' . get_current_user_id() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Beispielinhalte', 'hundegesundheit-praxis' ); ?></h1>
			<?php if ( is_array( $bericht ) ) : ?>
				<div class="notice notice-success" role="status">
					<p><strong><?php echo esc_html( $bericht['titel'] ); ?></strong></p>
					<?php if ( $bericht['zeilen'] ) : ?>
						<ul class="ul-disc">
							<?php foreach ( array_slice( $bericht['zeilen'], 0, 40 ) as $zeile ) : ?>
								<li><?php echo esc_html( $zeile ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Beispielinhalte helfen beim Einstieg. Sie werden nie über Ihre eigenen Inhalte geschrieben. Von Ihnen bearbeitete Beispielinhalte bleiben beim Aktualisieren und Entfernen erhalten, sofern Sie nichts anderes wählen.', 'hundegesundheit-praxis' ); ?></p>

			<table class="widefat striped" style="max-width:56rem">
				<thead><tr><th scope="col"><?php esc_html_e( 'Art', 'hundegesundheit-praxis' ); ?></th><th scope="col"><?php esc_html_e( 'Titel', 'hundegesundheit-praxis' ); ?></th><th scope="col"><?php esc_html_e( 'Status', 'hundegesundheit-praxis' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $status as $zeile ) : ?>
						<tr>
							<td><?php echo esc_html( $zeile['art'] ); ?></td>
							<td>
								<?php if ( $zeile['id'] && get_edit_post_link( $zeile['id'] ) ) : ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( $zeile['id'] ) ); ?>"><?php echo esc_html( $zeile['titel'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $zeile['titel'] ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $texte[ $zeile['status'] ] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Aktionen', 'hundegesundheit-praxis' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center">
				<input type="hidden" name="action" value="hgp_beispielinhalte">
				<?php wp_nonce_field( 'hgp_beispielinhalte' ); ?>
				<?php $hgp_startseite_frei = self::startseite_frei(); ?>
				<p style="flex-basis:100%;margin:0">
					<label><input type="checkbox" name="startseite" value="1" aria-describedby="hgp-startseite-hinweis" <?php checked( $hgp_startseite_frei ); ?> <?php disabled( ! $hgp_startseite_frei ); ?>> <?php esc_html_e( 'Beispiel-Startseite als Startseite festlegen', 'hundegesundheit-praxis' ); ?></label>
					<br><span class="description" id="hgp-startseite-hinweis">
						<?php
						echo esc_html(
							$hgp_startseite_frei
								? __( 'Wirkt auch, wenn alle Beispielinhalte schon vorhanden sind. Sonst zeigt die Startseite die neuesten Beiträge.', 'hundegesundheit-praxis' )
								: __( 'Es ist bereits eine Startseite festgelegt – sie bleibt unverändert (Einstellungen → Lesen).', 'hundegesundheit-praxis' )
						);
						?>
					</span>
				</p>
				<button class="button button-primary" name="aufgabe" value="importieren"><?php esc_html_e( 'Fehlende Beispielinhalte anlegen', 'hundegesundheit-praxis' ); ?></button>
				<button class="button" name="aufgabe" value="aktualisieren"><?php esc_html_e( 'Unveränderte auf den neuesten Stand bringen', 'hundegesundheit-praxis' ); ?></button>
			</form>

			<h2><?php esc_html_e( 'Beispielinhalte entfernen', 'hundegesundheit-praxis' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hgp_beispielinhalte">
				<input type="hidden" name="aufgabe" value="entfernen">
				<?php wp_nonce_field( 'hgp_beispielinhalte' ); ?>
				<p><?php esc_html_e( 'Seiten, Angebote, Kurse und Artikel kommen in den Papierkorb, Menüs und Galerien werden gelöscht. Beispielbilder werden nur gelöscht, wenn sie nirgends mehr verwendet werden.', 'hundegesundheit-praxis' ); ?></p>
				<p><label><input type="checkbox" name="auch_bearbeitete" value="1" aria-describedby="hgp-bearbeitete-hinweis"> <?php esc_html_e( 'Auch von mir bearbeitete Beispielinhalte entfernen', 'hundegesundheit-praxis' ); ?></label>
				<br><span class="description" id="hgp-bearbeitete-hinweis"><?php esc_html_e( 'Dazu zur Bestätigung unten „ENTFERNEN“ eingeben.', 'hundegesundheit-praxis' ); ?></span></p>
				<p><label for="hgp-bestaetigung"><?php esc_html_e( 'Bestätigung (nur für bearbeitete Inhalte nötig)', 'hundegesundheit-praxis' ); ?></label><br><input type="text" id="hgp-bestaetigung" name="bestaetigung" autocomplete="off"></p>
				<p><button class="button button-link-delete"><?php esc_html_e( 'Beispielinhalte entfernen', 'hundegesundheit-praxis' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Ist noch keine statische Startseite festgelegt (WordPress zeigt die neuesten Beiträge)?
	 */
	public static function startseite_frei(): bool {
		return ! ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) );
	}

	/**
	 * Aktion ausführen.
	 */
	public static function aktion(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'hundegesundheit-praxis' ), 403 );
		}
		check_admin_referer( 'hgp_beispielinhalte' );
		$aufgabe = isset( $_POST['aufgabe'] ) ? sanitize_key( wp_unslash( $_POST['aufgabe'] ) ) : '';
		$zeilen  = array();
		switch ( $aufgabe ) {
			case 'importieren':
				$b      = ( new Demo_Import() )->importieren( array( 'startseite_setzen' => ! empty( $_POST['startseite'] ) ) );
				$titel  = sprintf( /* translators: %d: Anzahl */ __( '%d Beispielelemente angelegt.', 'hundegesundheit-praxis' ), count( $b['erstellt'] ) );
				$zeilen = array_merge( $b['erstellt'], $b['fehler'] );
				break;
			case 'aktualisieren':
				$b      = ( new Demo_Import() )->aktualisieren();
				$titel  = sprintf( /* translators: %d: Anzahl */ __( '%d Beispielelemente aktualisiert.', 'hundegesundheit-praxis' ), count( $b['erstellt'] ) );
				$zeilen = array_merge( $b['erstellt'], $b['uebersprungen'] );
				break;
			case 'entfernen':
				$auch   = ! empty( $_POST['auch_bearbeitete'] ) && 'ENTFERNEN' === trim( sanitize_text_field( wp_unslash( $_POST['bestaetigung'] ?? '' ) ) );
				$b      = Demo_Import::entfernen( $auch );
				$titel  = sprintf( /* translators: %d: Anzahl */ __( '%d Beispielelemente entfernt.', 'hundegesundheit-praxis' ), count( $b['entfernt'] ) );
				$zeilen = $b['behalten'];
				if ( ! empty( $_POST['auch_bearbeitete'] ) && ! $auch ) {
					array_unshift( $zeilen, __( 'Bearbeitete Inhalte wurden behalten, weil die Bestätigung fehlte.', 'hundegesundheit-praxis' ) );
				}
				break;
			default:
				$titel = '';
		}
		set_transient(
			'hgp_demo_bericht_' . get_current_user_id(),
			array(
				'titel'  => $titel,
				'zeilen' => $zeilen,
			),
			MINUTE_IN_SECONDS * 10
		);
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SEITE ) );
		exit;
	}
}
