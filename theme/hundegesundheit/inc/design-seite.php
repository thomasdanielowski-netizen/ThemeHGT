<?php
/**
 * Verwaltungsseite „Design → Design & Farben“: Design, wichtigste Farben, Farbgedächtnis, Textkarte.
 *
 * Schreibt ausschließlich über den Farbdienst in die globalen Stile. Hat sich der Eintrag seit dem
 * Laden der Seite geändert, wird nicht gespeichert; Ihre Eingabe und der aktuelle Stand werden
 * gegenübergestellt.
 *
 * @package Hundegesundheit\Theme
 */

use Hundegesundheit\Theme\Einstieg_Hintergrund;
use Hundegesundheit\Theme\Einstieg_Logo;
use Hundegesundheit\Theme\Farbgedaechtnis;
use Hundegesundheit\Theme\Globale_Stile;
use Hundegesundheit\Theme\Textkarte;

defined( 'ABSPATH' ) || exit;

/**
 * Menüeintrag unter „Design“.
 */
function hgt_design_menue(): void {
	add_theme_page(
		__( 'Design & Farben', 'hundegesundheit' ),
		__( 'Design & Farben', 'hundegesundheit' ),
		'edit_theme_options',
		'hgt-design',
		'hgt_design_seite'
	);
}
add_action( 'admin_menu', 'hgt_design_menue' );

/**
 * Medienauswahl und Regler für das Logo im Einstieg.
 *
 * @param string $seite Hook der Seite.
 */
function hgt_design_skripte( string $seite ): void {
	if ( 'appearance_page_hgt-design' !== $seite ) {
		return;
	}
	wp_enqueue_media();
	$datei = get_theme_file_path( 'assets/js/design-seite.js' );
	wp_enqueue_script( 'hgt-design-seite', get_theme_file_uri( 'assets/js/design-seite.js' ), array(), HGT_VERSION . '-' . ( file_exists( $datei ) ? (string) filemtime( $datei ) : '0' ), true );
}
add_action( 'admin_enqueue_scripts', 'hgt_design_skripte' );

/**
 * Schlüssel für eine zurückgehaltene Eingabe nach einem Konflikt.
 */
function hgt_design_eingabe_schluessel(): string {
	return 'hgt_design_eingabe_' . get_current_user_id();
}

/**
 * Farbfeld mit Vorlagenwert.
 *
 * @param string $slug    Slug.
 * @param string $name    Beschriftung.
 * @param string $wert    Angezeigter Wert.
 * @param string $vorlage Vorlagenwert.
 */
function hgt_design_farbfeld( string $slug, string $name, string $wert, string $vorlage ): void {
	$id = 'hgt-farbe-' . $slug;
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></label></th>
		<td>
			<input type="color" id="<?php echo esc_attr( $id ); ?>" name="farben[<?php echo esc_attr( $slug ); ?>]" value="<?php echo esc_attr( strtolower( $wert ) ); ?>"<?php echo '' !== $vorlage ? ' aria-describedby="' . esc_attr( $id ) . '-vorlage"' : ''; ?>>
			<?php if ( '' !== $vorlage ) : ?>
				<span class="description" id="<?php echo esc_attr( $id ); ?>-vorlage">
					<?php
					/* translators: %s: Farbwert */
					printf( esc_html__( 'Vorlage: %s', 'hundegesundheit' ), '<code>' . esc_html( strtolower( $vorlage ) ) . '</code>' );
					if ( strtolower( $wert ) !== strtolower( $vorlage ) ) {
						echo ' – ' . esc_html__( 'angepasst', 'hundegesundheit' );
					}
					?>
				</span>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Seite ausgeben.
 */
function hgt_design_seite(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$designs      = (array) apply_filters( 'hgt_designs', array() );
	$farben       = hgt_farben();
	$aktiv        = Farbgedaechtnis::design_von( Globale_Stile::daten() );
	$titel        = array_column( $designs, 'titel', 'slug' );
	$aktuell      = Textkarte::aktuell();
	$kartenfarbe  = Globale_Stile::farbe( 'textkarte' );
	$aenderung    = Globale_Stile::letzte_aenderung();
	$meldung      = isset( $_GET['hgt_meldung'] ) ? sanitize_key( wp_unslash( $_GET['hgt_meldung'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
	$eingabe      = 'konflikt' === $meldung ? get_transient( hgt_design_eingabe_schluessel() ) : false;
	$eingabe      = is_array( $eingabe ) ? $eingabe : null;
	$varianten    = Textkarte::varianten();
	$auswahl      = $eingabe['variante'] ?? $aktuell;
	$design_wahl  = $eingabe['design'] ?? $aktiv;
	$farbe_karte  = $eingabe['farbe'] ?? $kartenfarbe;
	$schrift      = $eingabe['schrift'] ?? Textkarte::schriftfarbe();
	$deckkraft    = (int) ( $eingabe['deckkraft'] ?? Textkarte::deckkraft() );
	$hg_wahl      = $eingabe['hintergrund'] ?? Einstieg_Hintergrund::aktuell();
	$logo         = isset( $eingabe['logo'] ) && is_array( $eingabe['logo'] ) ? $eingabe['logo'] : Einstieg_Logo::aktuell();
	$logo_id      = $logo['id'] ? (int) $logo['id'] : Einstieg_Logo::website_logo();
	$farbeingabe  = $eingabe['farben'] ?? array();
	$wiederholbar = Farbgedaechtnis::wiederherstellen_moeglich();
	$hinweise     = (array) apply_filters( 'hgt_farb_hinweise', array(), $farbeingabe );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Design & Farben', 'hundegesundheit' ); ?></h1>

		<?php if ( 'gespeichert' === $meldung ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Die Gestaltung wurde gespeichert.', 'hundegesundheit' ); ?></p></div>
		<?php elseif ( 'design' === $meldung ) : ?>
			<div class="notice notice-success"><p>
				<?php
				/* translators: %s: Name des Designs */
				printf( esc_html__( 'Das Design „%s“ ist jetzt aktiv. Inhalte wurden nicht verändert.', 'hundegesundheit' ), esc_html( (string) ( $titel[ $aktiv ] ?? $aktiv ) ) );
				?>
			</p></div>
		<?php elseif ( 'konflikt' === $meldung ) : ?>
			<div class="notice notice-warning">
				<p><strong><?php esc_html_e( 'Nicht gespeichert:', 'hundegesundheit' ); ?></strong>
				<?php esc_html_e( 'Die Gestaltung wurde inzwischen an anderer Stelle geändert, zum Beispiel im Website-Editor. Damit nichts unbemerkt überschrieben wird, prüfen Sie bitte den aktuellen Stand und speichern Sie erneut.', 'hundegesundheit' ); ?></p>
				<?php if ( $eingabe ) : ?>
					<table class="widefat striped" style="max-width:40rem">
						<thead><tr><th></th><th><?php esc_html_e( 'Ihre Eingabe', 'hundegesundheit' ); ?></th><th><?php esc_html_e( 'Aktueller Stand', 'hundegesundheit' ); ?></th></tr></thead>
						<tbody>
							<tr><th scope="row"><?php esc_html_e( 'Design', 'hundegesundheit' ); ?></th><td><?php echo esc_html( (string) ( $titel[ $eingabe['design'] ] ?? $eingabe['design'] ) ); ?></td><td><?php echo esc_html( (string) ( $titel[ $aktiv ] ?? $aktiv ) ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Textkarte', 'hundegesundheit' ); ?></th><td><?php echo esc_html( $varianten[ $eingabe['variante'] ]['titel'] ?? '' ); ?></td><td><?php echo esc_html( $varianten[ $aktuell ]['titel'] ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Farbe der Karte', 'hundegesundheit' ); ?></th><td><code><?php echo esc_html( $eingabe['farbe'] ); ?></code></td><td><code><?php echo esc_html( $kartenfarbe ); ?></code></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Schriftfarbe der Karte', 'hundegesundheit' ); ?></th><td><code><?php echo esc_html( (string) ( $eingabe['schrift'] ?? '' ) ); ?></code></td><td><code><?php echo esc_html( Textkarte::schriftfarbe() ); ?></code></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Deckkraft der Karte', 'hundegesundheit' ); ?></th><td><?php echo esc_html( (int) ( $eingabe['deckkraft'] ?? 100 ) . ' %' ); ?></td><td><?php echo esc_html( Textkarte::deckkraft() . ' %' ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Logo im Einstieg', 'hundegesundheit' ); ?></th><td><?php echo esc_html( ! empty( $eingabe['logo']['an'] ) ? __( 'an', 'hundegesundheit' ) : __( 'aus', 'hundegesundheit' ) ); ?></td><td><?php echo esc_html( Einstieg_Logo::aktuell()['an'] ? __( 'an', 'hundegesundheit' ) : __( 'aus', 'hundegesundheit' ) ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Hintergrund des Einstiegs', 'hundegesundheit' ); ?></th><td><?php echo esc_html( Einstieg_Hintergrund::wahlen()[ $eingabe['hintergrund'] ?? Einstieg_Hintergrund::DESIGN ]['titel'] ?? '' ); ?></td><td><?php echo esc_html( Einstieg_Hintergrund::wahlen()[ Einstieg_Hintergrund::aktuell() ]['titel'] ); ?></td></tr>
							<?php foreach ( $farben['farben'] as $slug => $farbe ) : ?>
								<?php if ( isset( $farbeingabe[ $slug ] ) && strtolower( $farbeingabe[ $slug ] ) !== strtolower( $farbe['farbe'] ) ) : ?>
									<tr><th scope="row"><?php echo esc_html( $farbe['name'] ); ?></th><td><code><?php echo esc_html( $farbeingabe[ $slug ] ); ?></code></td><td><code><?php echo esc_html( $farbe['farbe'] ); ?></code></td></tr>
								<?php endif; ?>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p><?php esc_html_e( 'Das Formular zeigt unten Ihre Eingabe. Speichern übernimmt sie; Neu laden verwirft sie.', 'hundegesundheit' ); ?>
						<a href="<?php echo esc_url( admin_url( 'themes.php?page=hgt-design' ) ); ?>"><?php esc_html_e( 'Aktuellen Stand neu laden', 'hundegesundheit' ); ?></a></p>
				<?php endif; ?>
			</div>
		<?php elseif ( 'logo_fehlt' === $meldung ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Gespeichert – aber das Logo im Einstieg wird nicht angezeigt, weil kein Bild gewählt ist und die Website kein Logo hat. Bitte wählen Sie ein Bild aus der Mediathek.', 'hundegesundheit' ); ?></p></div>
		<?php elseif ( 'fehler' === $meldung ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Die Gestaltung konnte nicht gespeichert werden. Bitte versuchen Sie es erneut.', 'hundegesundheit' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Diese Einstellungen gelten für die ganze Website. Sie werden an derselben Stelle gespeichert wie die Stile im Website-Editor; Seiteninhalte werden nicht verändert.', 'hundegesundheit' ); ?></p>
		<?php if ( $aenderung ) : ?>
			<p class="description">
				<?php
				if ( '' !== $aenderung['person'] ) {
					/* translators: 1: Datum und Uhrzeit, 2: Name */
					printf( esc_html__( 'Zuletzt geändert am %1$s von %2$s.', 'hundegesundheit' ), esc_html( $aenderung['datum'] ), esc_html( $aenderung['person'] ) );
				} else {
					/* translators: %s: Datum und Uhrzeit */
					printf( esc_html__( 'Zuletzt geändert am %s.', 'hundegesundheit' ), esc_html( $aenderung['datum'] ) );
				}
				?>
			</p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hgt-design-formular">
			<input type="hidden" name="action" value="hgt_design_speichern">
			<input type="hidden" name="kennung" value="<?php echo esc_attr( Globale_Stile::kennung() ); ?>">
			<?php wp_nonce_field( 'hgt_design_speichern' ); ?>

			<?php if ( $designs ) : ?>
				<h2><?php esc_html_e( 'Design', 'hundegesundheit' ); ?></h2>
				<p><?php esc_html_e( 'Das Design bestimmt Farben, Schriften und die Anordnung von Bildern und Text. Beim Wechsel bleiben alle Inhalte unverändert. Ihre angepassten Farben des bisherigen Designs werden gemerkt.', 'hundegesundheit' ); ?></p>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Design wählen', 'hundegesundheit' ); ?></legend>
					<?php foreach ( $designs as $design ) : ?>
						<p>
							<label>
								<input type="radio" name="design" value="<?php echo esc_attr( $design['slug'] ); ?>" <?php checked( $design_wahl, $design['slug'] ); ?> aria-describedby="hgt-design-<?php echo esc_attr( $design['slug'] ); ?>">
								<strong><?php echo esc_html( $design['titel'] ); ?></strong>
								<?php if ( ! empty( $design['aktiv'] ) ) : ?>
									<em>(<?php esc_html_e( 'aktiv', 'hundegesundheit' ); ?>)</em>
								<?php endif; ?>
							</label>
							<br><span class="description" id="hgt-design-<?php echo esc_attr( $design['slug'] ); ?>">
								<?php echo esc_html( $design['beschreibung'] ); ?>
								<?php if ( ! empty( $design['gespeicherte_farben'] ) ) : ?>
									<?php
									$anzahl = count( (array) $design['gespeicherte_farben'] );
									/* translators: %d: Anzahl Farben */
									echo esc_html( sprintf( _n( 'Gespeichert: %d angepasste Farbe.', 'Gespeichert: %d angepasste Farben.', $anzahl, 'hundegesundheit' ), $anzahl ) );
									?>
								<?php endif; ?>
							</span>
						</p>
					<?php endforeach; ?>
					<p>
						<label>
							<input type="checkbox" name="gespeicherte_farben" value="1" checked>
							<?php esc_html_e( 'Meine gespeicherten Farben für dieses Design verwenden (falls vorhanden)', 'hundegesundheit' ); ?>
						</label>
					</p>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Wählen Sie ein anderes Design, wird beim Speichern nur das Design gewechselt. Farben und Textkarte können Sie danach anpassen.', 'hundegesundheit' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Farben', 'hundegesundheit' ); ?></h2>
			<p><?php esc_html_e( 'Die wichtigsten Farben des aktiven Designs. Alle Farben finden Sie auch im Website-Editor unter Stile → Farben → Palette.', 'hundegesundheit' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				foreach ( $farben['farben'] as $slug => $farbe ) {
					hgt_design_farbfeld( $slug, $farbe['name'], (string) ( $farbeingabe[ $slug ] ?? $farbe['farbe'] ), $farbe['vorlage'] );
				}
				?>
			</table>
			<?php if ( $hinweise ) : ?>
				<div class="notice notice-warning inline" id="hgt-farb-hinweise">
					<p><strong><?php esc_html_e( 'Bitte prüfen Sie die Lesbarkeit:', 'hundegesundheit' ); ?></strong></p>
					<ul style="list-style:disc;padding-inline-start:1.5em">
						<?php foreach ( $hinweise as $hinweis ) : ?>
							<li><?php echo esc_html( $hinweis ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<p>
				<button type="submit" class="button" name="aktion" value="vorlage"><?php esc_html_e( 'Vorlagenfarben wiederherstellen', 'hundegesundheit' ); ?></button>
				<?php if ( $wiederholbar ) : ?>
					<button type="submit" class="button" name="aktion" value="gedaechtnis"><?php esc_html_e( 'Gespeicherte Farben wiederherstellen', 'hundegesundheit' ); ?></button>
				<?php endif; ?>
			</p>
			<?php if ( $wiederholbar ) : ?>
				<p class="description"><?php esc_html_e( 'Für dieses Design sind Farben gespeichert, die Sie früher angepasst hatten (zum Beispiel vor einem Designwechsel im Website-Editor).', 'hundegesundheit' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Einstieg auf der Startseite', 'hundegesundheit' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Hintergrund des Einstiegs', 'hundegesundheit' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Hintergrund des Einstiegs', 'hundegesundheit' ); ?></legend>
							<?php foreach ( Einstieg_Hintergrund::wahlen() as $schluessel => $wahl ) : ?>
								<p>
									<label>
										<input type="radio" name="hintergrund" value="<?php echo esc_attr( $schluessel ); ?>" <?php checked( $hg_wahl, $schluessel ); ?> aria-describedby="hgt-hintergrund-<?php echo esc_attr( $schluessel ); ?>">
										<strong><?php echo esc_html( $wahl['titel'] ); ?></strong>
									</label>
									<br><span class="description" id="hgt-hintergrund-<?php echo esc_attr( $schluessel ); ?>"><?php echo esc_html( $wahl['beschreibung'] ); ?></span>
								</p>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Logo im Einstieg', 'hundegesundheit' ); ?></th>
					<td class="hgt-logo-einstieg" data-hgt-logo>
						<input type="hidden" name="logo_an_gesendet" value="1">
						<p><label><input type="checkbox" name="logo_an" value="1" <?php checked( (bool) $logo['an'] ); ?> aria-describedby="hgt-logo-hinweis"> <?php esc_html_e( 'Logo auf dem Hintergrund des Einstiegs anzeigen', 'hundegesundheit' ); ?></label></p>
						<p class="description" id="hgt-logo-hinweis"><?php esc_html_e( 'Auf der Fläche des Designs ebenso wie auf einem Foto. Die Textkarte liegt immer darüber. Der Name der Website im Kopfbereich bleibt unverändert.', 'hundegesundheit' ); ?></p>
						<input type="hidden" name="logo_id" value="<?php echo esc_attr( (string) $logo_id ); ?>" data-hgt-logo-url="<?php echo esc_url( $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'full' ) : '' ); ?>">
						<div data-hgt-logo-vorschau style="margin:0.5rem 0;max-width:240px;padding:0.5rem;border:1px dashed currentColor"><?php echo $logo_id ? wp_get_attachment_image( $logo_id, 'medium', false, array( 'style' => 'display:block;max-width:100%;height:auto' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress maskiert. ?></div>
						<p>
							<button type="button" class="button" data-hgt-logo-waehlen><?php esc_html_e( 'Bild wählen', 'hundegesundheit' ); ?></button>
							<?php if ( Einstieg_Logo::website_logo() ) : ?>
								<button type="button" class="button-link" data-hgt-logo-website="<?php echo esc_attr( (string) Einstieg_Logo::website_logo() ); ?>" data-hgt-logo-website-url="<?php echo esc_url( (string) wp_get_attachment_image_url( Einstieg_Logo::website_logo(), 'full' ) ); ?>"><?php esc_html_e( 'Website-Logo verwenden', 'hundegesundheit' ); ?></button>
							<?php endif; ?>
						</p>
						<p class="description"><?php esc_html_e( 'Voreinstellung ist das Logo der Website. Für dunkle Fotos eignet sich oft eine helle Fassung des Logos.', 'hundegesundheit' ); ?></p>
						<?php
						$hgt_gruppen = array(
							''       => array( __( 'Desktop (ab 900 px Fensterbreite)', 'hundegesundheit' ), $logo['x'], $logo['y'], $logo['breite'] ),
							'_mobil' => array( __( 'Handy und Tablet hochkant (unter 900 px)', 'hundegesundheit' ), $logo['x_mobil'] ?? $logo['x'], $logo['y_mobil'] ?? $logo['y'], $logo['breite_mobil'] ),
						);
						foreach ( $hgt_gruppen as $hgt_endung => $hgt_gruppe ) :
							$hgt_id = 'hgt-logo' . str_replace( '_', '-', $hgt_endung );
							?>
							<fieldset class="hgt-logo-gruppe">
								<legend><strong><?php echo esc_html( $hgt_gruppe[0] ); ?></strong></legend>
								<?php if ( '' === $hgt_endung && Einstieg_Logo::kreis_verfuegbar() ) : ?>
									<p>
										<label><input type="radio" name="logo_modus" value="<?php echo esc_attr( Einstieg_Logo::FREI ); ?>" <?php checked( Einstieg_Logo::KREIS !== ( $logo['modus'] ?? '' ) ); ?>> <?php esc_html_e( 'Frei platzieren (Regler unten)', 'hundegesundheit' ); ?></label><br>
										<label><input type="radio" name="logo_modus" value="<?php echo esc_attr( Einstieg_Logo::KREIS ); ?>" <?php checked( Einstieg_Logo::KREIS === ( $logo['modus'] ?? '' ) ); ?> aria-describedby="hgt-logo-kreis-hinweis"> <?php esc_html_e( 'Mittig im Kreis des Designs', 'hundegesundheit' ); ?></label>
										<br><span class="description" id="hgt-logo-kreis-hinweis"><?php esc_html_e( 'Das Logo steht bei jeder Bildschirmbreite mittig im hellen Kreis und wächst mit ihm. Die Regler für Position und Breite gelten dann nur auf dem Handy.', 'hundegesundheit' ); ?></span>
									</p>
									<p>
										<label for="hgt-logo-kreis-anteil"><?php esc_html_e( 'Größe im Kreis', 'hundegesundheit' ); ?></label><br>
										<input type="range" id="hgt-logo-kreis-anteil" name="logo_kreis_anteil" min="20" max="100" step="1" value="<?php echo esc_attr( (string) ( $logo['kreis_anteil'] ?? 70 ) ); ?>" aria-describedby="hgt-logo-kreis-anteil-wert" data-hgt-ausgabe="hgt-logo-kreis-anteil-wert">
										<output id="hgt-logo-kreis-anteil-wert" for="hgt-logo-kreis-anteil"><?php echo esc_html( ( $logo['kreis_anteil'] ?? 70 ) . ' %' ); ?></output>
										<span class="description"><?php esc_html_e( '(Anteil am Kreisdurchmesser)', 'hundegesundheit' ); ?></span>
									</p>
								<?php endif; ?>
								<p>
									<label for="<?php echo esc_attr( $hgt_id ); ?>-x"><?php esc_html_e( 'Position waagerecht', 'hundegesundheit' ); ?></label><br>
									<input type="range" id="<?php echo esc_attr( $hgt_id ); ?>-x" name="logo_x<?php echo esc_attr( $hgt_endung ); ?>" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $hgt_gruppe[1] ); ?>" aria-describedby="<?php echo esc_attr( $hgt_id ); ?>-x-wert" data-hgt-ausgabe="<?php echo esc_attr( $hgt_id ); ?>-x-wert">
									<output id="<?php echo esc_attr( $hgt_id ); ?>-x-wert" for="<?php echo esc_attr( $hgt_id ); ?>-x"><?php echo esc_html( $hgt_gruppe[1] . ' %' ); ?></output>
									<span class="description"><?php esc_html_e( '(0 % = links, 100 % = rechts)', 'hundegesundheit' ); ?></span>
								</p>
								<p>
									<label for="<?php echo esc_attr( $hgt_id ); ?>-y"><?php esc_html_e( 'Position senkrecht', 'hundegesundheit' ); ?></label><br>
									<input type="range" id="<?php echo esc_attr( $hgt_id ); ?>-y" name="logo_y<?php echo esc_attr( $hgt_endung ); ?>" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $hgt_gruppe[2] ); ?>" aria-describedby="<?php echo esc_attr( $hgt_id ); ?>-y-wert" data-hgt-ausgabe="<?php echo esc_attr( $hgt_id ); ?>-y-wert">
									<output id="<?php echo esc_attr( $hgt_id ); ?>-y-wert" for="<?php echo esc_attr( $hgt_id ); ?>-y"><?php echo esc_html( $hgt_gruppe[2] . ' %' ); ?></output>
									<span class="description"><?php esc_html_e( '(0 % = oben, 100 % = unten)', 'hundegesundheit' ); ?></span>
								</p>
								<p>
									<label for="<?php echo esc_attr( $hgt_id ); ?>-breite"><?php esc_html_e( 'Breite', 'hundegesundheit' ); ?></label>
									<input type="number" id="<?php echo esc_attr( $hgt_id ); ?>-breite" name="logo_breite<?php echo esc_attr( $hgt_endung ); ?>" class="small-text" min="<?php echo esc_attr( (string) Einstieg_Logo::BREITE_MIN ); ?>" max="<?php echo esc_attr( (string) Einstieg_Logo::BREITE_MAX ); ?>" step="10" value="<?php echo esc_attr( (string) $hgt_gruppe[3] ); ?>"> px
								</p>
							</fieldset>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Die Höhe ergibt sich aus dem Bild, es wird nicht verzerrt. Die Position bezieht sich auf den Inhaltsbereich des Einstiegs; auf anderen Bildschirmbreiten rückt das Logo deshalb etwas mit.', 'hundegesundheit' ); ?></p>
						<div class="hgt-vorschau" data-hgt-vorschau>
							<p class="hgt-vorschau__kopf">
								<strong id="hgt-vorschau-titel"><?php esc_html_e( 'Vorschau', 'hundegesundheit' ); ?></strong>
								<span role="group" aria-labelledby="hgt-vorschau-titel">
									<button type="button" class="button button-small" data-hgt-ansicht="bildschirm" aria-pressed="true"><?php esc_html_e( 'Ihr Bildschirm', 'hundegesundheit' ); ?> <span data-hgt-bildschirm-breite></span></button>
									<button type="button" class="button button-small" data-hgt-ansicht="laptop" aria-pressed="false"><?php esc_html_e( 'Laptop (1280 px)', 'hundegesundheit' ); ?></button>
									<button type="button" class="button button-small" data-hgt-ansicht="mobil" aria-pressed="false"><?php esc_html_e( 'Handy (390 px)', 'hundegesundheit' ); ?></button>
								</span>
							</p>
							<div class="hgt-vorschau__rahmen" data-hgt-ansicht-aktiv="bildschirm">
								<iframe src="<?php echo esc_url( add_query_arg( 'hgt_vorschau', '1', home_url( '/' ) ) ); ?>" title="<?php esc_attr_e( 'Vorschau: Einstieg der Startseite mit Logo', 'hundegesundheit' ); ?>" tabindex="-1" loading="lazy" scrolling="no"></iframe>
							</div>
							<p class="description"><?php esc_html_e( 'Zeigt den Einstieg der Startseite mit Ihren Logo-Einstellungen sofort – gespeichert wird erst mit „Änderungen speichern“. Die übrigen Einstellungen (Design, Textkarte, Hintergrund) erscheinen in der Vorschau nach dem Speichern.', 'hundegesundheit' ); ?></p>
						</div>
						<style>
							.hgt-vorschau { margin-top: 1rem; max-width: 720px; }
							.hgt-vorschau__kopf { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
							.hgt-vorschau__kopf [aria-pressed="true"] { font-weight: 600; box-shadow: inset 0 0 0 1px currentColor; }
							.hgt-vorschau__rahmen { position: relative; overflow: hidden; border: 1px solid currentColor; border-radius: 4px; }
							.hgt-vorschau__rahmen iframe { position: absolute; top: 0; left: 0; border: 0; pointer-events: none; transform-origin: 0 0; }
							/* Größen setzt das Skript passend zur gewählten Ansicht; ohne Skript: Laptop-Breite. */
							.hgt-vorschau__rahmen { width: 704px; max-width: 100%; height: 440px; }
							.hgt-vorschau__rahmen iframe { width: 1280px; height: 800px; transform: scale(0.55); }
							.hgt-logo-gruppe { margin: 0.75rem 0; padding: 0.25rem 0.75rem; border: 1px solid currentColor; border-radius: 4px; max-width: 34rem; }
						</style>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Textkarte', 'hundegesundheit' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Textkarte', 'hundegesundheit' ); ?></legend>
							<?php foreach ( $varianten as $schluessel => $variante ) : ?>
								<p>
									<label>
										<input type="radio" name="variante" value="<?php echo esc_attr( $schluessel ); ?>" <?php checked( $auswahl, $schluessel ); ?> aria-describedby="hgt-variante-<?php echo esc_attr( $schluessel ); ?>">
										<strong><?php echo esc_html( $variante['titel'] ); ?></strong>
									</label>
									<br><span class="description" id="hgt-variante-<?php echo esc_attr( $schluessel ); ?>"><?php echo esc_html( $variante['beschreibung'] ); ?></span>
								</p>
							<?php endforeach; ?>
						</fieldset>
						<p class="description"><?php esc_html_e( 'Jedes Design bringt eine eigene Voreinstellung mit (Klar, Klar Panorama und Klar Schlicht: Weiß, Hell und Warm: Transparent).', 'hundegesundheit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hgt-textkarte-farbe"><?php esc_html_e( 'Farbe der Karte', 'hundegesundheit' ); ?></label></th>
					<td>
						<input type="color" id="hgt-textkarte-farbe" name="farbe" value="<?php echo esc_attr( $farbe_karte ); ?>" aria-describedby="hgt-textkarte-farbe-hinweis">
						<p class="description" id="hgt-textkarte-farbe-hinweis"><?php esc_html_e( 'Hintergrundfarbe bei der Variante „Eigene Farben“. Sie finden diese Farbe auch im Website-Editor unter Stile → Farben → Palette („Textkarte im Einstieg“).', 'hundegesundheit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hgt-textkarte-schrift"><?php esc_html_e( 'Schriftfarbe der Karte', 'hundegesundheit' ); ?></label></th>
					<td>
						<input type="color" id="hgt-textkarte-schrift" name="schrift" value="<?php echo esc_attr( strtolower( $schrift ) ); ?>" aria-describedby="hgt-textkarte-schrift-hinweis">
						<p class="description" id="hgt-textkarte-schrift-hinweis"><?php esc_html_e( 'Überschrift, Text und Dachzeile der Karte bei der Variante „Eigene Farben“.', 'hundegesundheit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hgt-textkarte-deckkraft"><?php esc_html_e( 'Deckkraft der Karte', 'hundegesundheit' ); ?></label></th>
					<td>
						<input type="number" id="hgt-textkarte-deckkraft" name="deckkraft" min="0" max="100" step="5" value="<?php echo esc_attr( (string) $deckkraft ); ?>" class="small-text" aria-describedby="hgt-textkarte-deckkraft-hinweis"> %
						<p class="description" id="hgt-textkarte-deckkraft-hinweis"><?php esc_html_e( '100 % = volle Kartenfarbe, 0 % = durchsichtig (nur Text). Bei der Variante „Eigene Farben“. Liegt die Karte auf einem Foto, warnt die Lesbarkeitsprüfung, sobald der Text nicht auf jedem Foto lesbar wäre.', 'hundegesundheit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Lesbarkeit', 'hundegesundheit' ); ?></th>
					<td>
						<div id="hgt-kontraste" aria-live="polite">
							<?php hgt_design_kontraste_ausgeben( $auswahl, $farbe_karte, $schrift, $deckkraft ); ?>
						</div>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Änderungen speichern', 'hundegesundheit' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Kontrastübersicht ausgeben.
 *
 * @param string $variante  Variante.
 * @param string $farbe     Kartenfarbe („Eigene Farben“).
 * @param string $schrift   Schriftfarbe („Eigene Farben“).
 * @param int    $deckkraft Deckkraft in Prozent („Eigene Farben“).
 */
function hgt_design_kontraste_ausgeben( string $variante, string $farbe, string $schrift = '', int $deckkraft = 100 ): void {
	if ( Textkarte::liegt_auf_foto( $variante ) && in_array( $variante, array( Textkarte::TRANSPARENT, Textkarte::FARBIG ), true ) ) {
		echo '<p class="description">' . esc_html__( 'Die Karte liegt ganz oder teilweise auf dem Foto. Geprüft wird deshalb der ungünstigste Fall: ein sehr heller und ein sehr dunkler Bildbereich.', 'hundegesundheit' ) . '</p>';
	}
	echo '<ul style="margin:0">';
	foreach ( Textkarte::kontraste( $variante, $farbe, $schrift, $deckkraft ) as $bezeichnung => $wert ) {
		$ok = $wert >= Textkarte::MINDESTKONTRAST;
		printf(
			'<li>%1$s: <strong>%2$s : 1</strong> – %3$s</li>',
			esc_html( $bezeichnung ),
			esc_html( number_format_i18n( $wert, 2 ) ),
			$ok ? esc_html__( 'gut lesbar', 'hundegesundheit' ) : '<span class="dashicons dashicons-warning" aria-hidden="true"></span> <strong>' . esc_html__( 'zu wenig Kontrast (mindestens 4,5 : 1)', 'hundegesundheit' ) . '</strong>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Teile sind maskiert.
		);
	}
	echo '</ul>';
	echo '<p class="description">' . esc_html__( 'Die Werte beziehen sich auf die angezeigte Auswahl und werden nach dem Speichern aktualisiert.', 'hundegesundheit' ) . '</p>';
}

/**
 * Formular verarbeiten.
 */
function hgt_design_speichern(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sie dürfen die Gestaltung nicht ändern.', 'hundegesundheit' ), 403 );
	}
	check_admin_referer( 'hgt_design_speichern' );

	$aktion   = isset( $_POST['aktion'] ) ? sanitize_key( wp_unslash( $_POST['aktion'] ) ) : 'speichern';
	$kennung  = isset( $_POST['kennung'] ) ? sanitize_text_field( wp_unslash( $_POST['kennung'] ) ) : '';
	$aktiv    = Farbgedaechtnis::design_von( Globale_Stile::daten() );
	$design   = isset( $_POST['design'] ) ? sanitize_key( wp_unslash( $_POST['design'] ) ) : $aktiv;
	$variante = isset( $_POST['variante'] ) ? sanitize_key( wp_unslash( $_POST['variante'] ) ) : '';
	if ( ! array_key_exists( $variante, Textkarte::varianten() ) ) {
		$variante = Textkarte::WEISS;
	}
	$farbe       = isset( $_POST['farbe'] ) ? (string) sanitize_hex_color( wp_unslash( $_POST['farbe'] ) ) : '';
	$schrift     = isset( $_POST['schrift'] ) ? (string) sanitize_hex_color( wp_unslash( $_POST['schrift'] ) ) : '';
	$deckkraft   = isset( $_POST['deckkraft'] ) ? max( 0, min( 100, absint( $_POST['deckkraft'] ) ) ) : 100;
	$hintergrund = isset( $_POST['hintergrund'] ) ? sanitize_key( wp_unslash( $_POST['hintergrund'] ) ) : Einstieg_Hintergrund::aktuell();
	if ( ! array_key_exists( $hintergrund, Einstieg_Hintergrund::wahlen() ) ) {
		$hintergrund = Einstieg_Hintergrund::DESIGN;
	}
	$logo = Einstieg_Logo::aktuell();
	if ( isset( $_POST['logo_an_gesendet'] ) ) {
		$logo = array(
			'an'           => ! empty( $_POST['logo_an'] ),
			'id'           => absint( $_POST['logo_id'] ?? 0 ),
			'x'            => absint( $_POST['logo_x'] ?? 100 ),
			'y'            => absint( $_POST['logo_y'] ?? 0 ),
			'breite'       => absint( $_POST['logo_breite'] ?? 220 ),
			'breite_mobil' => absint( $_POST['logo_breite_mobil'] ?? 120 ),
			'x_mobil'      => absint( $_POST['logo_x_mobil'] ?? ( $_POST['logo_x'] ?? 100 ) ),
			'y_mobil'      => absint( $_POST['logo_y_mobil'] ?? ( $_POST['logo_y'] ?? 0 ) ),
			'modus'        => isset( $_POST['logo_modus'] ) && Einstieg_Logo::KREIS === sanitize_key( wp_unslash( $_POST['logo_modus'] ) ) ? Einstieg_Logo::KREIS : Einstieg_Logo::FREI,
			'kreis_anteil' => absint( $_POST['logo_kreis_anteil'] ?? 70 ),
		);
	}
	$farben = array();
	if ( isset( $_POST['farben'] ) && is_array( $_POST['farben'] ) ) {
		foreach ( wp_unslash( $_POST['farben'] ) as $slug => $wert ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- einzeln bereinigt.
			$slug = sanitize_key( (string) $slug );
			$wert = sanitize_hex_color( (string) $wert );
			if ( $wert && array_key_exists( $slug, hgt_einfache_farben() ) ) {
				$farben[ $slug ] = $wert;
			}
		}
	}

	$neue_meldung = 'gespeichert';
	if ( 'vorlage' === $aktion ) {
		$ergebnis = hgt_farben_zuruecksetzen( null, $kennung );
	} elseif ( 'gedaechtnis' === $aktion ) {
		$ergebnis = hgt_gespeicherte_farben_wiederherstellen( null, $kennung );
	} elseif ( $design !== $aktiv ) {
		$ergebnis     = hgt_design_anwenden( null, $design, $kennung, ! empty( $_POST['gespeicherte_farben'] ) );
		$neue_meldung = 'design';
	} else {
		$daten = Globale_Stile::daten();
		Textkarte::eintragen( $daten, $variante, $deckkraft );
		Einstieg_Hintergrund::eintragen( $daten, $hintergrund );
		$logo_gesetzt = Einstieg_Logo::eintragen( $daten, (bool) $logo['an'], (int) $logo['id'], (int) $logo['x'], (int) $logo['y'], (int) $logo['breite'], (int) $logo['breite_mobil'], (int) ( $logo['x_mobil'] ?? $logo['x'] ), (int) ( $logo['y_mobil'] ?? $logo['y'] ), (string) ( $logo['modus'] ?? Einstieg_Logo::FREI ), (int) ( $logo['kreis_anteil'] ?? 70 ) );
		if ( $logo['an'] && ! $logo_gesetzt ) {
			$neue_meldung = 'logo_fehlt';
		}
		foreach ( $farben as $slug => $wert ) {
			if ( strtolower( $wert ) !== strtolower( Globale_Stile::farbe( $slug ) ) ) {
				Globale_Stile::palette_setzen( $daten, $slug, $wert );
			}
		}
		if ( '' !== $farbe && strtolower( $farbe ) !== strtolower( Globale_Stile::farbe( 'textkarte' ) ) ) {
			Globale_Stile::palette_setzen( $daten, 'textkarte', $farbe );
		}
		if ( '' !== $schrift && strtolower( $schrift ) !== strtolower( Textkarte::schriftfarbe() ) ) {
			Globale_Stile::palette_setzen( $daten, 'textkarte-text', $schrift );
		}
		$ergebnis = Globale_Stile::speichern( $daten, $kennung );
	}

	if ( is_wp_error( $ergebnis ) ) {
		if ( 'hgt_konflikt' === $ergebnis->get_error_code() ) {
			set_transient(
				hgt_design_eingabe_schluessel(),
				array(
					'design'      => $design,
					'variante'    => $variante,
					'farbe'       => '' !== $farbe ? $farbe : Globale_Stile::farbe( 'textkarte' ),
					'schrift'     => '' !== $schrift ? $schrift : Textkarte::schriftfarbe(),
					'deckkraft'   => $deckkraft,
					'hintergrund' => $hintergrund,
					'logo'        => $logo,
					'farben'      => $farben,
				),
				HOUR_IN_SECONDS
			);
			$meldung = 'konflikt';
		} else {
			$meldung = 'fehler';
		}
	} else {
		delete_transient( hgt_design_eingabe_schluessel() );
		$meldung = $neue_meldung;
	}
	wp_safe_redirect( add_query_arg( 'hgt_meldung', $meldung, admin_url( 'themes.php?page=hgt-design' ) ) );
	exit;
}
add_action( 'admin_post_hgt_design_speichern', 'hgt_design_speichern' );
