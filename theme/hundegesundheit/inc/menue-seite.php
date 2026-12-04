<?php
/**
 * Verwaltungsseite „Design → Menü“: Seiten im Menü auswählen, ordnen und benennen.
 *
 * Funktioniert ohne JavaScript (Positionsfelder); mit JavaScript ordnen Schaltflächen „Nach oben“ und
 * „Nach unten“ die Zeilen direkt um. Hat sich das Menü seit dem Laden geändert (z. B. im Website-Editor),
 * wird nicht gespeichert.
 *
 * @package Hundegesundheit\Theme
 */

use Hundegesundheit\Theme\Menue;

defined( 'ABSPATH' ) || exit;

/**
 * Menüeintrag unter „Design“.
 */
function hgt_menue_seite_eintragen(): void {
	add_theme_page(
		__( 'Menü', 'hundegesundheit' ),
		__( 'Menü', 'hundegesundheit' ),
		'edit_theme_options',
		'hgt-menue',
		'hgt_menue_seite'
	);
}
add_action( 'admin_menu', 'hgt_menue_seite_eintragen' );

/**
 * Skript zum Umordnen.
 *
 * @param string $seite Hook der Seite.
 */
function hgt_menue_seite_skripte( string $seite ): void {
	if ( 'appearance_page_hgt-menue' !== $seite ) {
		return;
	}
	$datei = get_theme_file_path( 'assets/js/menue-seite.js' );
	wp_add_inline_style( 'common', '.hgt-menue-tabelle tr[data-hgt-ebene="1"] td:nth-child(2){padding-inline-start:2.5em}.hgt-menue-unterpunkt{margin-inline-end:.4em}.hgt-menue-knoepfe{display:flex;flex-wrap:wrap;gap:.25em}' );
	wp_enqueue_script( 'hgt-menue-seite', get_theme_file_uri( 'assets/js/menue-seite.js' ), array( 'wp-a11y' ), HGT_VERSION . '-' . ( file_exists( $datei ) ? (string) filemtime( $datei ) : '0' ), true );
}
add_action( 'admin_enqueue_scripts', 'hgt_menue_seite_skripte' );

/**
 * Gewähltes Menü aus der Adresse.
 */
function hgt_menue_seite_wahl(): string {
	$wahl = isset( $_GET['menue'] ) ? sanitize_key( wp_unslash( $_GET['menue'] ) ) : 'hauptmenue'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Auswahl der Ansicht.
	return array_key_exists( $wahl, Menue::menues() ) ? $wahl : 'hauptmenue';
}

/**
 * Seite ausgeben.
 */
function hgt_menue_seite(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$wahl      = hgt_menue_seite_wahl();
	$menues    = Menue::menues();
	$eintraege = Menue::eintraege( $wahl );
	$meldung   = isset( $_GET['hgt_meldung'] ) ? sanitize_key( wp_unslash( $_GET['hgt_meldung'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
	$angezeigt = count( array_filter( $eintraege, static fn( $e ) => $e['anzeigen'] ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Menü', 'hundegesundheit' ); ?></h1>

		<?php if ( 'gespeichert' === $meldung ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Das Menü wurde gespeichert.', 'hundegesundheit' ); ?></p></div>
			<?php $verworfen = get_transient( 'hgt_menue_verworfen_' . get_current_user_id() ); ?>
			<?php if ( $verworfen ) : ?>
				<?php delete_transient( 'hgt_menue_verworfen_' . get_current_user_id() ); ?>
				<div class="notice notice-warning"><p>
					<?php
					/* translators: %s: Bezeichnungen */
					printf( esc_html__( 'Nicht übernommen: %s. Eine Überschrift ohne eigene Seite braucht mindestens einen Unterpunkt. Rücken Sie dazu Seiten direkt darunter ein.', 'hundegesundheit' ), esc_html( implode( ', ', array_map( static fn( $n ) => '„' . $n . '“', (array) $verworfen ) ) ) );
					?>
				</p></div>
			<?php endif; ?>
		<?php elseif ( 'konflikt' === $meldung ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Nicht gespeichert: Das Menü wurde inzwischen an anderer Stelle geändert, zum Beispiel im Website-Editor. Unten sehen Sie den aktuellen Stand. Bitte nehmen Sie Ihre Änderung erneut vor.', 'hundegesundheit' ); ?></p></div>
		<?php elseif ( 'fehler' === $meldung ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Das Menü konnte nicht gespeichert werden. Bitte versuchen Sie es erneut.', 'hundegesundheit' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Legen Sie fest, welche Seiten im Menü erscheinen, in welcher Reihenfolge und unter welcher Bezeichnung. Neue Seiten erscheinen hier, sobald sie veröffentlicht sind. Mit „Einrücken“ wird ein Eintrag zum Unterpunkt des Hauptpunkts darüber; so entsteht ein Untermenü (eine Ebene). Links zu anderen Websites pflegen Sie im Website-Editor unter „Navigation“; hier bleiben sie erhalten.', 'hundegesundheit' ); ?></p>

		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Menü wählen', 'hundegesundheit' ); ?>">
			<?php foreach ( $menues as $kurzname => $titel ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'menue', $kurzname, admin_url( 'themes.php?page=hgt-menue' ) ) ); ?>" class="nav-tab<?php echo $kurzname === $wahl ? ' nav-tab-active' : ''; ?>"<?php echo $kurzname === $wahl ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $titel ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<p class="description">
			<?php
			echo 'hauptmenue' === $wahl
				? esc_html__( 'Das Hauptmenü steht im Kopfbereich jeder Seite, auf dem Handy hinter der Menü-Schaltfläche.', 'hundegesundheit' )
				: esc_html__( 'Das Menü „Rechtliches“ steht im Fußbereich jeder Seite, zum Beispiel mit Impressum und Datenschutz.', 'hundegesundheit' );
			?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hgt-menue-formular" data-hgt-menue>
			<input type="hidden" name="action" value="hgt_menue_speichern">
			<input type="hidden" name="menue" value="<?php echo esc_attr( $wahl ); ?>">
			<input type="hidden" name="kennung" value="<?php echo esc_attr( Menue::kennung( $wahl ) ); ?>">
			<?php wp_nonce_field( 'hgt_menue_speichern' ); ?>

			<?php if ( ! $eintraege ) : ?>
				<p><?php esc_html_e( 'Es gibt noch keine veröffentlichten Seiten.', 'hundegesundheit' ); ?></p>
			<?php else : ?>
				<table class="widefat striped hgt-menue-tabelle">
					<caption class="screen-reader-text"><?php echo esc_html( $menues[ $wahl ] ); ?></caption>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Im Menü', 'hundegesundheit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Bezeichnung im Menü', 'hundegesundheit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Ziel', 'hundegesundheit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Reihenfolge', 'hundegesundheit' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $eintraege as $nummer => $eintrag ) : ?>
							<?php
							$id     = 'hgt-menue-' . $eintrag['schluessel'];
							$feld   = 'eintraege[' . $nummer . ']';
							$beschr = array( $id . '-art' );
							if ( '' !== $eintrag['hinweis'] ) {
								$beschr[] = $id . '-hinweis';
							}
							?>
							<tr data-hgt-eintrag data-hgt-ebene="<?php echo esc_attr( (string) $eintrag['ebene'] ); ?>"<?php echo $eintrag['ohne_ziel'] ? ' data-hgt-ohne-ziel' : ''; ?><?php echo $eintrag['bearbeitbar'] ? '' : ' data-hgt-fest'; ?>>
								<td>
									<input type="hidden" name="<?php echo esc_attr( $feld ); ?>[schluessel]" value="<?php echo esc_attr( $eintrag['schluessel'] ); ?>">
									<input type="checkbox" id="<?php echo esc_attr( $id ); ?>-an" name="<?php echo esc_attr( $feld ); ?>[anzeigen]" value="1" <?php checked( $eintrag['anzeigen'] ); ?> data-hgt-anzeigen>
									<label for="<?php echo esc_attr( $id ); ?>-an"><span class="screen-reader-text">
										<?php
										/* translators: %s: Bezeichnung */
										printf( esc_html__( '„%s“ im Menü anzeigen', 'hundegesundheit' ), esc_html( $eintrag['bezeichnung'] ) );
										?>
									</span></label>
								</td>
								<td>
									<?php if ( $eintrag['bearbeitbar'] ) : ?>
										<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-text"><?php esc_html_e( 'Bezeichnung im Menü', 'hundegesundheit' ); ?></label>
										<span class="hgt-menue-unterpunkt" data-hgt-unterpunkt-zeichen aria-hidden="true"<?php echo 1 === $eintrag['ebene'] ? '' : ' hidden'; ?>>↳</span>
										<input type="text" class="regular-text" id="<?php echo esc_attr( $id ); ?>-text" name="<?php echo esc_attr( $feld ); ?>[bezeichnung]" value="<?php echo esc_attr( $eintrag['bezeichnung'] ); ?>" maxlength="80" aria-describedby="<?php echo esc_attr( implode( ' ', $beschr ) ); ?>" data-hgt-bezeichnung<?php echo 'neu-ueberschrift' === $eintrag['schluessel'] ? ' placeholder="' . esc_attr__( 'z. B. Über uns', 'hundegesundheit' ) . '"' : ''; ?>>
									<?php else : ?>
										<strong data-hgt-bezeichnung-text><?php echo esc_html( $eintrag['bezeichnung'] ); ?></strong>
									<?php endif; ?>
									<br><span class="description" id="<?php echo esc_attr( $id ); ?>-art"><?php echo esc_html( $eintrag['art'] ); ?><span data-hgt-ebene-text><?php echo 1 === $eintrag['ebene'] ? esc_html( ' · ' . __( 'Unterpunkt', 'hundegesundheit' ) ) : ''; ?></span></span>
									<?php if ( '' !== $eintrag['hinweis'] ) : ?>
										<br><span class="description" id="<?php echo esc_attr( $id ); ?>-hinweis"><?php echo esc_html( $eintrag['hinweis'] ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( '' !== $eintrag['ziel'] ) : ?>
										<code><?php echo esc_html( (string) wp_make_link_relative( $eintrag['ziel'] ) ); ?></code>
									<?php else : ?>
										–
									<?php endif; ?>
								</td>
								<td class="hgt-menue-reihenfolge">
									<label for="<?php echo esc_attr( $id ); ?>-position" data-hgt-ohne-js><?php esc_html_e( 'Position', 'hundegesundheit' ); ?></label>
									<input type="number" class="small-text" id="<?php echo esc_attr( $id ); ?>-position" name="<?php echo esc_attr( $feld ); ?>[position]" value="<?php echo esc_attr( (string) ( $nummer + 1 ) ); ?>" step="1" data-hgt-position data-hgt-ohne-js>
									<br data-hgt-ohne-js>
									<label for="<?php echo esc_attr( $id ); ?>-ebene" data-hgt-ohne-js><?php esc_html_e( 'Ebene', 'hundegesundheit' ); ?></label>
									<select id="<?php echo esc_attr( $id ); ?>-ebene" name="<?php echo esc_attr( $feld ); ?>[ebene]" data-hgt-ebene-feld data-hgt-ohne-js>
										<option value="0" <?php selected( $eintrag['ebene'], 0 ); ?>><?php esc_html_e( 'Hauptpunkt', 'hundegesundheit' ); ?></option>
										<?php if ( $eintrag['bearbeitbar'] && ! $eintrag['ohne_ziel'] ) : ?>
											<option value="1" <?php selected( $eintrag['ebene'], 1 ); ?>><?php esc_html_e( 'Unterpunkt des Hauptpunkts darüber', 'hundegesundheit' ); ?></option>
										<?php endif; ?>
									</select>
									<span class="hgt-menue-knoepfe" data-hgt-mit-js hidden>
										<button type="button" class="button" data-hgt-hoch><?php esc_html_e( 'Nach oben', 'hundegesundheit' ); ?><span class="screen-reader-text">: <span data-hgt-name><?php echo esc_html( $eintrag['bezeichnung'] ); ?></span></span></button>
										<button type="button" class="button" data-hgt-runter><?php esc_html_e( 'Nach unten', 'hundegesundheit' ); ?><span class="screen-reader-text">: <span data-hgt-name><?php echo esc_html( $eintrag['bezeichnung'] ); ?></span></span></button>
										<?php if ( $eintrag['bearbeitbar'] && ! $eintrag['ohne_ziel'] ) : ?>
											<button type="button" class="button" data-hgt-einruecken><?php esc_html_e( 'Einrücken', 'hundegesundheit' ); ?><span class="screen-reader-text">: <span data-hgt-name><?php echo esc_html( $eintrag['bezeichnung'] ); ?></span></span></button>
											<button type="button" class="button" data-hgt-ausruecken><?php esc_html_e( 'Ausrücken', 'hundegesundheit' ); ?><span class="screen-reader-text">: <span data-hgt-name><?php echo esc_html( $eintrag['bezeichnung'] ); ?></span></span></button>
										<?php endif; ?>
									</span>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description">
					<?php
					/* translators: %d: Anzahl der Einträge */
					printf( esc_html( _n( 'Zurzeit steht %d Eintrag im Menü.', 'Zurzeit stehen %d Einträge im Menü.', $angezeigt, 'hundegesundheit' ) ), (int) $angezeigt );
					echo ' ';
					esc_html_e( 'Ein ausgeblendeter eigener Link oder ein ausgeblendetes Untermenü wird aus dem Menü entfernt; Seiten und Übersichten lassen sich jederzeit wieder einblenden.', 'hundegesundheit' );
					?>
				</p>
				<?php submit_button( __( 'Menü speichern', 'hundegesundheit' ) ); ?>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

/**
 * Speichern (admin-post).
 */
function hgt_menue_speichern(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sie dürfen das Menü nicht ändern.', 'hundegesundheit' ), 403 );
	}
	check_admin_referer( 'hgt_menue_speichern' );
	$wahl    = isset( $_POST['menue'] ) ? sanitize_key( wp_unslash( $_POST['menue'] ) ) : '';
	$kennung = isset( $_POST['kennung'] ) ? sanitize_text_field( wp_unslash( $_POST['kennung'] ) ) : '';
	$auswahl = array();
	if ( isset( $_POST['eintraege'] ) && is_array( $_POST['eintraege'] ) ) {
		foreach ( wp_unslash( $_POST['eintraege'] ) as $reihe => $eintrag ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- einzeln bereinigt.
			if ( ! is_array( $eintrag ) || empty( $eintrag['anzeigen'] ) ) {
				continue;
			}
			$auswahl[] = array(
				'schluessel'  => sanitize_key( (string) ( $eintrag['schluessel'] ?? '' ) ),
				'bezeichnung' => sanitize_text_field( (string) ( $eintrag['bezeichnung'] ?? '' ) ),
				'ebene'       => 1 === (int) ( $eintrag['ebene'] ?? 0 ) ? 1 : 0,
				'position'    => isset( $eintrag['position'] ) && is_numeric( $eintrag['position'] ) ? (float) $eintrag['position'] : (float) $reihe + 1,
				'reihe'       => (int) $reihe,
			);
		}
	}
	// Nach Position; bei gleicher Position bleibt die Reihenfolge des Formulars.
	usort( $auswahl, static fn( $a, $b ) => array( $a['position'], $a['reihe'] ) <=> array( $b['position'], $b['reihe'] ) );

	$ergebnis = Menue::speichern( $wahl, $auswahl, $kennung );
	if ( is_wp_error( $ergebnis ) ) {
		$meldung = 'hgt_konflikt' === $ergebnis->get_error_code() ? 'konflikt' : 'fehler';
	} else {
		$meldung = 'gespeichert';
		if ( Menue::$verworfen ) {
			set_transient( 'hgt_menue_verworfen_' . get_current_user_id(), Menue::$verworfen, 10 * MINUTE_IN_SECONDS );
		}
	}
	wp_safe_redirect(
		add_query_arg(
			array(
				'menue'       => array_key_exists( $wahl, Menue::menues() ) ? $wahl : 'hauptmenue',
				'hgt_meldung' => $meldung,
			),
			admin_url( 'themes.php?page=hgt-menue' )
		)
	);
	exit;
}
add_action( 'admin_post_hgt_menue_speichern', 'hgt_menue_speichern' );
