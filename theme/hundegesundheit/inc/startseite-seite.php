<?php
/**
 * Verwaltungsseite „Design → Startseite“: Abschnitte der Startseite ein- und ausblenden, ordnen und hinzufügen.
 *
 * Funktioniert ohne JavaScript (Positionsfelder); mit JavaScript ordnen „Nach oben“/„Nach unten“ die Zeilen
 * direkt um. Hat sich die Startseite seit dem Laden geändert (z. B. im Editor), wird nicht gespeichert.
 *
 * @package Hundegesundheit\Theme
 */

use Hundegesundheit\Theme\Startseite;

defined( 'ABSPATH' ) || exit;

/**
 * Menüeintrag unter „Design“.
 */
function hgt_startseite_seite_eintragen(): void {
	add_theme_page(
		__( 'Startseite', 'hundegesundheit' ),
		__( 'Startseite', 'hundegesundheit' ),
		'edit_theme_options',
		'hgt-startseite',
		'hgt_startseite_seite'
	);
}
add_action( 'admin_menu', 'hgt_startseite_seite_eintragen' );

/**
 * Skript zum Umordnen.
 *
 * @param string $seite Hook der Seite.
 */
function hgt_startseite_seite_skripte( string $seite ): void {
	if ( 'appearance_page_hgt-startseite' !== $seite ) {
		return;
	}
	$datei = get_theme_file_path( 'assets/js/startseite-seite.js' );
	wp_enqueue_script( 'hgt-startseite-seite', get_theme_file_uri( 'assets/js/startseite-seite.js' ), array( 'wp-a11y' ), HGT_VERSION . '-' . ( file_exists( $datei ) ? (string) filemtime( $datei ) : '0' ), true );
	wp_add_inline_style( 'common', '.hgt-startseite-knoepfe{display:flex;flex-wrap:wrap;gap:.25em}.hgt-startseite-neu li{margin-block-end:.6em}' );
}
add_action( 'admin_enqueue_scripts', 'hgt_startseite_seite_skripte' );

/**
 * Seite ausgeben.
 */
function hgt_startseite_seite(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$seite     = Startseite::seite();
	$meldung   = isset( $_GET['hgt_meldung'] ) ? sanitize_key( wp_unslash( $_GET['hgt_meldung'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
	$zustaende = array(
		Startseite::SICHTBAR     => __( 'Anzeigen', 'hundegesundheit' ),
		Startseite::AUSGEBLENDET => __( 'Ausblenden', 'hundegesundheit' ),
		Startseite::ENTFERNEN    => __( 'Entfernen', 'hundegesundheit' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Startseite', 'hundegesundheit' ); ?></h1>

		<?php if ( 'gespeichert' === $meldung || 'angelegt' === $meldung ) : ?>
			<div class="notice notice-success"><p>
				<?php
				echo 'angelegt' === $meldung
					? esc_html__( 'Die Startseite wurde angelegt und unter Einstellungen → Lesen als Startseite festgelegt.', 'hundegesundheit' )
					: esc_html__( 'Die Startseite wurde gespeichert.', 'hundegesundheit' );
				?>
				<?php if ( $seite ) : ?>
					<a href="<?php echo esc_url( get_permalink( $seite ) ); ?>"><?php esc_html_e( 'Startseite ansehen', 'hundegesundheit' ); ?></a>
				<?php endif; ?>
			</p></div>
			<?php if ( $seite && ! Startseite::hauptueberschrift_sichtbar() ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Die Startseite hat jetzt keine sichtbare Hauptüberschrift. Blenden Sie den Einstieg wieder ein; Suchmaschinen und Bildschirmleser nutzen diese Überschrift.', 'hundegesundheit' ); ?></p></div>
			<?php endif; ?>
		<?php elseif ( 'konflikt' === $meldung ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Nicht gespeichert: Die Startseite wurde inzwischen an anderer Stelle geändert, zum Beispiel im Editor. Unten sehen Sie den aktuellen Stand. Bitte nehmen Sie Ihre Änderung erneut vor.', 'hundegesundheit' ); ?></p></div>
		<?php elseif ( 'fehler' === $meldung ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Die Startseite konnte nicht gespeichert werden. Bitte versuchen Sie es erneut.', 'hundegesundheit' ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $seite ) : ?>
			<p>
				<?php
				echo 'posts' === get_option( 'show_on_front' )
					? esc_html__( 'Ihre Startseite zeigt zurzeit die neuesten Beiträge. Hier können Sie eine gestaltete Startseite mit Einstieg, Angeboten, Vorstellung, Ablauf, Galerie und Kontakt-Aufruf anlegen. Sie wird danach automatisch als Startseite verwendet; Ihre Beiträge bleiben erhalten.', 'hundegesundheit' )
					: esc_html__( 'Es ist keine Startseite eingerichtet. Hier können Sie eine gestaltete Startseite mit Einstieg, Angeboten, Vorstellung, Ablauf, Galerie und Kontakt-Aufruf anlegen.', 'hundegesundheit' );
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hgt_startseite_anlegen">
				<?php wp_nonce_field( 'hgt_startseite_anlegen' ); ?>
				<?php submit_button( __( 'Startseite anlegen', 'hundegesundheit' ), 'primary', 'submit', false ); ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Vorhandene Seite wählen (Einstellungen → Lesen)', 'hundegesundheit' ); ?></a>
			</form>
		</div>
			<?php
			return;
		endif;

		$abschnitte = Startseite::abschnitte();
		$vorlagen   = Startseite::vorlagen();
		?>
		<p>
			<?php
			/* translators: %s: Seitentitel */
			printf( esc_html__( 'Legen Sie fest, welche Abschnitte die Startseite „%s“ zeigt und in welcher Reihenfolge. Ausgeblendete Abschnitte behalten ihre Texte und Bilder und lassen sich jederzeit wieder einblenden. Texte und Bilder bearbeiten Sie im Editor.', 'hundegesundheit' ), esc_html( get_the_title( $seite ) ) );
			?>
		</p>
		<p>
			<a href="<?php echo esc_url( get_permalink( $seite ) ); ?>"><?php esc_html_e( 'Startseite ansehen', 'hundegesundheit' ); ?></a>
			<?php if ( current_user_can( 'edit_post', $seite->ID ) ) : ?>
				· <a href="<?php echo esc_url( (string) get_edit_post_link( $seite->ID ) ); ?>"><?php esc_html_e( 'Texte und Bilder im Editor bearbeiten', 'hundegesundheit' ); ?></a>
			<?php endif; ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-hgt-startseite>
			<input type="hidden" name="action" value="hgt_startseite_speichern">
			<input type="hidden" name="kennung" value="<?php echo esc_attr( Startseite::kennung() ); ?>">
			<?php wp_nonce_field( 'hgt_startseite_speichern' ); ?>

			<?php if ( ! $abschnitte ) : ?>
				<p><?php esc_html_e( 'Die Startseite ist noch leer. Fügen Sie unten Abschnitte hinzu.', 'hundegesundheit' ); ?></p>
			<?php else : ?>
				<table class="widefat striped hgt-startseite-tabelle">
					<caption class="screen-reader-text"><?php esc_html_e( 'Abschnitte der Startseite', 'hundegesundheit' ); ?></caption>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Position', 'hundegesundheit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Abschnitt', 'hundegesundheit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Anzeige', 'hundegesundheit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Reihenfolge', 'hundegesundheit' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $abschnitte as $nummer => $abschnitt ) : ?>
							<?php
							$id   = 'hgt-start-' . $abschnitt['schluessel'];
							$feld = 'abschnitte[' . $nummer . ']';
							?>
							<tr data-hgt-abschnitt>
								<td>
									<input type="hidden" name="<?php echo esc_attr( $feld ); ?>[schluessel]" value="<?php echo esc_attr( $abschnitt['schluessel'] ); ?>">
									<span data-hgt-nummer aria-hidden="true"><?php echo esc_html( (string) ( $nummer + 1 ) ); ?></span>
								</td>
								<td>
									<strong id="<?php echo esc_attr( $id ); ?>-name" data-hgt-name-text><?php echo esc_html( $abschnitt['name'] ); ?></strong>
									<br><span class="description"><?php echo esc_html( $abschnitt['art'] ); ?></span>
									<?php if ( '' !== $abschnitt['hinweis'] ) : ?>
										<br><span class="description" id="<?php echo esc_attr( $id ); ?>-hinweis"><?php echo esc_html( $abschnitt['hinweis'] ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-zustand">
										<?php
										/* translators: %s: Name des Abschnitts */
										printf( esc_html__( 'Anzeige von „%s“', 'hundegesundheit' ), esc_html( $abschnitt['name'] ) );
										?>
									</label>
									<select id="<?php echo esc_attr( $id ); ?>-zustand" name="<?php echo esc_attr( $feld ); ?>[zustand]" data-hgt-zustand<?php echo '' !== $abschnitt['hinweis'] ? ' aria-describedby="' . esc_attr( $id ) . '-hinweis"' : ''; ?>>
										<?php foreach ( $zustaende as $wert => $text ) : ?>
											<option value="<?php echo esc_attr( $wert ); ?>" <?php selected( $abschnitt['sichtbar'] ? Startseite::SICHTBAR : Startseite::AUSGEBLENDET, $wert ); ?>><?php echo esc_html( $text ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
								<td>
									<label for="<?php echo esc_attr( $id ); ?>-position" data-hgt-ohne-js><?php esc_html_e( 'Position', 'hundegesundheit' ); ?></label>
									<input type="number" class="small-text" id="<?php echo esc_attr( $id ); ?>-position" name="<?php echo esc_attr( $feld ); ?>[position]" value="<?php echo esc_attr( (string) ( $nummer + 1 ) ); ?>" step="1" data-hgt-position data-hgt-ohne-js>
									<span class="hgt-startseite-knoepfe" data-hgt-mit-js hidden>
										<button type="button" class="button" data-hgt-hoch><?php esc_html_e( 'Nach oben', 'hundegesundheit' ); ?><span class="screen-reader-text">: <?php echo esc_html( $abschnitt['name'] ); ?></span></button>
										<button type="button" class="button" data-hgt-runter><?php esc_html_e( 'Nach unten', 'hundegesundheit' ); ?><span class="screen-reader-text">: <?php echo esc_html( $abschnitt['name'] ); ?></span></button>
									</span>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( '„Entfernen“ löscht den Abschnitt samt Texten von der Startseite. Über die Revisionen der Seite im Editor lässt er sich zurückholen.', 'hundegesundheit' ); ?></p>
			<?php endif; ?>

			<?php if ( $vorlagen ) : ?>
				<h2><?php esc_html_e( 'Abschnitt hinzufügen', 'hundegesundheit' ); ?></h2>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Abschnitte, die am Ende der Startseite angefügt werden', 'hundegesundheit' ); ?></legend>
					<p><?php esc_html_e( 'Gewählte Abschnitte werden am Ende angefügt, mit Beispieltexten, die Sie im Editor anpassen. Danach können Sie sie hier verschieben.', 'hundegesundheit' ); ?></p>
					<ul class="hgt-startseite-neu">
						<?php foreach ( $vorlagen as $name => $vorlage ) : ?>
							<?php $id = 'hgt-neu-' . sanitize_html_class( str_replace( '/', '-', $name ) ); ?>
							<li>
								<label>
									<input type="checkbox" name="neu[]" value="<?php echo esc_attr( $name ); ?>"<?php echo '' !== $vorlage['beschreibung'] ? ' aria-describedby="' . esc_attr( $id ) . '"' : ''; ?>>
									<strong><?php echo esc_html( $vorlage['titel'] ); ?></strong>
								</label>
								<?php if ( '' !== $vorlage['beschreibung'] ) : ?>
									<br><span class="description" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $vorlage['beschreibung'] ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</fieldset>
			<?php endif; ?>

			<?php submit_button( __( 'Startseite speichern', 'hundegesundheit' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Zurück zur Seite mit Meldung.
 *
 * @param string $meldung Meldung.
 */
function hgt_startseite_zurueck( string $meldung ): void {
	wp_safe_redirect( add_query_arg( 'hgt_meldung', $meldung, admin_url( 'themes.php?page=hgt-startseite' ) ) );
	exit;
}

/**
 * Speichern (admin-post).
 */
function hgt_startseite_speichern(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sie dürfen die Startseite nicht ändern.', 'hundegesundheit' ), 403 );
	}
	check_admin_referer( 'hgt_startseite_speichern' );
	$seite = Startseite::seite();
	if ( $seite && ! current_user_can( 'edit_post', $seite->ID ) ) {
		wp_die( esc_html__( 'Sie dürfen die Startseite nicht ändern.', 'hundegesundheit' ), 403 );
	}
	$kennung = isset( $_POST['kennung'] ) ? sanitize_text_field( wp_unslash( $_POST['kennung'] ) ) : '';
	$auswahl = array();
	if ( isset( $_POST['abschnitte'] ) && is_array( $_POST['abschnitte'] ) ) {
		foreach ( wp_unslash( $_POST['abschnitte'] ) as $reihe => $eintrag ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- einzeln bereinigt.
			if ( ! is_array( $eintrag ) ) {
				continue;
			}
			$auswahl[] = array(
				'schluessel' => sanitize_key( (string) ( $eintrag['schluessel'] ?? '' ) ),
				'zustand'    => sanitize_key( (string) ( $eintrag['zustand'] ?? Startseite::SICHTBAR ) ),
				'position'   => isset( $eintrag['position'] ) && is_numeric( $eintrag['position'] ) ? (float) $eintrag['position'] : (float) $reihe + 1,
				'reihe'      => (int) $reihe,
			);
		}
	}
	usort( $auswahl, static fn( $a, $b ) => array( $a['position'], $a['reihe'] ) <=> array( $b['position'], $b['reihe'] ) );
	$neu = isset( $_POST['neu'] ) && is_array( $_POST['neu'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['neu'] ) ) : array();

	$ergebnis = Startseite::speichern( $auswahl, $neu, $kennung );
	if ( is_wp_error( $ergebnis ) ) {
		hgt_startseite_zurueck( 'hgt_konflikt' === $ergebnis->get_error_code() ? 'konflikt' : 'fehler' );
	}
	hgt_startseite_zurueck( 'gespeichert' );
}
add_action( 'admin_post_hgt_startseite_speichern', 'hgt_startseite_speichern' );

/**
 * Startseite anlegen (admin-post).
 */
function hgt_startseite_anlegen(): void {
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'Sie dürfen keine Startseite anlegen.', 'hundegesundheit' ), 403 );
	}
	check_admin_referer( 'hgt_startseite_anlegen' );
	$ergebnis = Startseite::anlegen();
	hgt_startseite_zurueck( is_wp_error( $ergebnis ) ? 'fehler' : 'angelegt' );
}
add_action( 'admin_post_hgt_startseite_anlegen', 'hgt_startseite_anlegen' );
