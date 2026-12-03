<?php
/**
 * Verwaltungsseite „Design → Design & Farben“ (erste Ausbaustufe: Textkarte im Einstieg).
 *
 * Schreibt ausschließlich über den Farbdienst in die globalen Stile. Hat sich der Eintrag seit dem
 * Laden der Seite geändert, wird nicht gespeichert; Ihre Eingabe und der aktuelle Stand werden
 * gegenübergestellt.
 *
 * @package Hundegesundheit\Theme
 */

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
 * Schlüssel für eine zurückgehaltene Eingabe nach einem Konflikt.
 */
function hgt_design_eingabe_schluessel(): string {
	return 'hgt_design_eingabe_' . get_current_user_id();
}

/**
 * Seite ausgeben.
 */
function hgt_design_seite(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$aktuell    = Textkarte::aktuell();
	$farbe      = Globale_Stile::farbe( 'textkarte' );
	$aenderung  = Globale_Stile::letzte_aenderung();
	$meldung    = isset( $_GET['hgt_meldung'] ) ? sanitize_key( wp_unslash( $_GET['hgt_meldung'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
	$eingabe    = 'konflikt' === $meldung ? get_transient( hgt_design_eingabe_schluessel() ) : false;
	$varianten  = Textkarte::varianten();
	$auswahl    = is_array( $eingabe ) ? $eingabe['variante'] : $aktuell;
	$farbe_feld = is_array( $eingabe ) ? $eingabe['farbe'] : $farbe;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Design & Farben', 'hundegesundheit' ); ?></h1>

		<?php if ( 'gespeichert' === $meldung ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Die Gestaltung wurde gespeichert.', 'hundegesundheit' ); ?></p></div>
		<?php elseif ( 'konflikt' === $meldung ) : ?>
			<div class="notice notice-warning">
				<p><strong><?php esc_html_e( 'Nicht gespeichert:', 'hundegesundheit' ); ?></strong>
				<?php esc_html_e( 'Die Gestaltung wurde inzwischen an anderer Stelle geändert, zum Beispiel im Website-Editor. Damit nichts unbemerkt überschrieben wird, prüfen Sie bitte den aktuellen Stand und speichern Sie erneut.', 'hundegesundheit' ); ?></p>
				<?php if ( is_array( $eingabe ) ) : ?>
					<table class="widefat striped" style="max-width:40rem">
						<thead><tr><th></th><th><?php esc_html_e( 'Ihre Eingabe', 'hundegesundheit' ); ?></th><th><?php esc_html_e( 'Aktueller Stand', 'hundegesundheit' ); ?></th></tr></thead>
						<tbody>
							<tr><th scope="row"><?php esc_html_e( 'Textkarte', 'hundegesundheit' ); ?></th><td><?php echo esc_html( $varianten[ $eingabe['variante'] ]['titel'] ?? '' ); ?></td><td><?php echo esc_html( $varianten[ $aktuell ]['titel'] ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Farbe der Karte', 'hundegesundheit' ); ?></th><td><code><?php echo esc_html( $eingabe['farbe'] ); ?></code></td><td><code><?php echo esc_html( $farbe ); ?></code></td></tr>
						</tbody>
					</table>
					<p><?php esc_html_e( 'Das Formular zeigt unten Ihre Eingabe. Speichern übernimmt sie; Neu laden verwirft sie.', 'hundegesundheit' ); ?>
						<a href="<?php echo esc_url( admin_url( 'themes.php?page=hgt-design' ) ); ?>"><?php esc_html_e( 'Aktuellen Stand neu laden', 'hundegesundheit' ); ?></a></p>
				<?php endif; ?>
			</div>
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

			<h2><?php esc_html_e( 'Einstieg auf der Startseite', 'hundegesundheit' ); ?></h2>
			<table class="form-table" role="presentation">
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
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hgt-textkarte-farbe"><?php esc_html_e( 'Farbe der Karte', 'hundegesundheit' ); ?></label></th>
					<td>
						<input type="color" id="hgt-textkarte-farbe" name="farbe" value="<?php echo esc_attr( $farbe_feld ); ?>" aria-describedby="hgt-textkarte-farbe-hinweis">
						<p class="description" id="hgt-textkarte-farbe-hinweis"><?php esc_html_e( 'Wird bei der Variante „Farbig“ verwendet. Sie finden diese Farbe auch im Website-Editor unter Stile → Farben → Palette („Textkarte im Einstieg“).', 'hundegesundheit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Lesbarkeit', 'hundegesundheit' ); ?></th>
					<td>
						<div id="hgt-kontraste" aria-live="polite">
							<?php hgt_design_kontraste_ausgeben( $auswahl, $farbe_feld ); ?>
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
 * @param string $variante Variante.
 * @param string $farbe    Kartenfarbe (Variante „Farbig“).
 */
function hgt_design_kontraste_ausgeben( string $variante, string $farbe ): void {
	echo '<ul style="margin:0">';
	foreach ( Textkarte::kontraste( $variante, $farbe ) as $bezeichnung => $wert ) {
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

	$variante = isset( $_POST['variante'] ) ? sanitize_key( wp_unslash( $_POST['variante'] ) ) : '';
	if ( ! array_key_exists( $variante, Textkarte::varianten() ) ) {
		$variante = Textkarte::WEISS;
	}
	$farbe   = isset( $_POST['farbe'] ) ? (string) sanitize_hex_color( wp_unslash( $_POST['farbe'] ) ) : '';
	$kennung = isset( $_POST['kennung'] ) ? sanitize_text_field( wp_unslash( $_POST['kennung'] ) ) : '';

	$daten = Globale_Stile::daten();
	Textkarte::eintragen( $daten, $variante );
	if ( '' !== $farbe && strtolower( $farbe ) !== strtolower( Globale_Stile::farbe( 'textkarte' ) ) ) {
		Globale_Stile::palette_setzen( $daten, 'textkarte', $farbe );
	}

	$ergebnis = Globale_Stile::speichern( $daten, $kennung );
	if ( is_wp_error( $ergebnis ) ) {
		if ( 'hgt_konflikt' === $ergebnis->get_error_code() ) {
			set_transient(
				hgt_design_eingabe_schluessel(),
				array(
					'variante' => $variante,
					'farbe'    => '' !== $farbe ? $farbe : Globale_Stile::farbe( 'textkarte' ),
				),
				HOUR_IN_SECONDS
			);
			$meldung = 'konflikt';
		} else {
			$meldung = 'fehler';
		}
	} else {
		delete_transient( hgt_design_eingabe_schluessel() );
		$meldung = 'gespeichert';
	}
	wp_safe_redirect( add_query_arg( 'hgt_meldung', $meldung, admin_url( 'themes.php?page=hgt-design' ) ) );
	exit;
}
add_action( 'admin_post_hgt_design_speichern', 'hgt_design_speichern' );
