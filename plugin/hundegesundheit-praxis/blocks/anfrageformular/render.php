<?php
/**
 * Ausgabe „Anfrageformular“.
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 */

use Hundegesundheit\Praxis\Anfrage_Formular;
use Hundegesundheit\Praxis\Bindings;
use Hundegesundheit\Praxis\Einstellungen;

defined( 'ABSPATH' ) || exit;

$hgp_seite = get_queried_object();
$hgp_ziel  = $hgp_seite instanceof WP_Post ? get_permalink( $hgp_seite ) : get_permalink();
if ( ! $hgp_ziel ) {
	$hgp_ziel = home_url( '/' );
}
$hgp_test    = (bool) Einstellungen::wert( 'testmodus' );
$hgp_kontakt = Bindings::kontakt_werte();

// „Telefon“ und „E-Mail“ im Testhinweis verlinken, wenn hinterlegt.
$hgp_telefon_text = '' !== $hgp_kontakt['telefon_link'] ? '<a href="' . esc_url( $hgp_kontakt['telefon_link'], array( 'tel' ) ) . '">' . esc_html__( 'Telefon', 'hundegesundheit-praxis' ) . '</a>' : esc_html__( 'Telefon', 'hundegesundheit-praxis' );
$hgp_email_text   = '' !== $hgp_kontakt['email_link'] ? '<a href="' . esc_url( $hgp_kontakt['email_link'], array( 'mailto' ) ) . '">' . esc_html__( 'E-Mail', 'hundegesundheit-praxis' ) . '</a>' : esc_html__( 'E-Mail', 'hundegesundheit-praxis' );

// Sprungziel „#anfrage“: Bestätigung bzw. Fehlerliste selbst (fokussierbar), sonst der Formularbereich.
$hgp_zustand_vorab = Anfrage_Formular::zustand();
$hgp_hat_meldung   = ( isset( $_GET['anfrage'] ) && 'danke' === $_GET['anfrage'] && null === $hgp_zustand_vorab ) || ( null !== $hgp_zustand_vorab ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
$hgp_wrapper       = get_block_wrapper_attributes(
	$hgp_hat_meldung
		? array( 'class' => 'hgp-anfrage hgp-ausgabe' )
		: array(
			'class' => 'hgp-anfrage hgp-ausgabe',
			'id'    => 'anfrage',
		)
);

// Bestätigung nach erfolgreicher Übermittlung (statisch, ohne personenbezogene Daten).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
if ( isset( $_GET['anfrage'] ) && 'danke' === $_GET['anfrage'] && null === Anfrage_Formular::zustand() ) {
	$hgp_bestaetigung = trim( (string) ( $attributes['bestaetigung'] ?? '' ) );
	if ( '' === $hgp_bestaetigung ) {
		$hgp_bestaetigung = __( 'Vielen Dank! Ihre Anfrage ist angekommen. Sie erhalten so bald wie möglich eine Antwort.', 'hundegesundheit-praxis' );
	}
	?>
	<div <?php echo $hgp_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?>>
		<div class="hgp-formular-bestaetigung<?php echo $hgp_test ? ' ist-test' : ''; ?>" id="anfrage" role="status" tabindex="-1">
			<?php if ( $hgp_test ) : ?>
				<p>
					<?php
					printf(
						/* translators: 1: „Telefon“ (ggf. verlinkt), 2: „E-Mail“ (ggf. verlinkt) */
						esc_html__( 'Testbetrieb: Ihre Eingaben wurden zu Testzwecken gespeichert, aber nicht per E-Mail versendet. Für eine echte Anfrage nutzen Sie bitte %1$s oder %2$s.', 'hundegesundheit-praxis' ),
						$hgp_telefon_text, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
						$hgp_email_text // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
					);
					?>
				</p>
			<?php else : ?>
				<p><?php echo esc_html( $hgp_bestaetigung ); ?></p>
			<?php endif; ?>
			<?php if ( isset( $_GET['art'] ) && 'kurs' === $_GET['art'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige. ?>
				<p><?php esc_html_e( 'Ihre Anfrage ist noch keine verbindliche Anmeldung. Sie erhalten eine Rückmeldung, ob ein Platz für Sie frei ist.', 'hundegesundheit-praxis' ); ?></p>
			<?php endif; ?>
			<p><a href="<?php echo esc_url( $hgp_ziel ); ?>"><?php esc_html_e( 'Weitere Anfrage stellen', 'hundegesundheit-praxis' ); ?></a></p>
		</div>
	</div>
	<?php
	return;
}

$hgp_zustand = Anfrage_Formular::zustand();
$hgp_werte   = $hgp_zustand['werte'] ?? array();
$hgp_fehler  = $hgp_zustand['fehler'] ?? array();
$hgp_bezuege = Anfrage_Formular::bezuege();

// Vorauswahl aus einem Link „Anfrage stellen“ eines Angebots oder Kurstermins.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nur Vorauswahl.
if ( ! isset( $hgp_werte['bezug'] ) && isset( $_GET['angebot'] ) ) {
	$hgp_werte['bezug'] = 'angebot:' . absint( $_GET['angebot'] );
} elseif ( ! isset( $hgp_werte['bezug'] ) && isset( $_GET['kurs'] ) ) {
	$hgp_kurs_id        = absint( $_GET['kurs'] );
	$hgp_termin         = isset( $_GET['termin'] ) ? sanitize_key( wp_unslash( $_GET['termin'] ) ) : '';
	$hgp_werte['bezug'] = 'kurs:' . $hgp_kurs_id . ':' . $hgp_termin;
	// Ohne gültigen Termin: ersten anfragbaren Termin dieses Kurses vorauswählen.
	if ( ! isset( $hgp_bezuege[ $hgp_werte['bezug'] ] ) ) {
		foreach ( array_keys( $hgp_bezuege ) as $hgp_schluessel ) {
			if ( str_starts_with( $hgp_schluessel, 'kurs:' . $hgp_kurs_id . ':' ) ) {
				$hgp_werte['bezug'] = $hgp_schluessel;
				break;
			}
		}
	}
}
// phpcs:enable
$hgp_bezug = isset( $hgp_bezuege[ $hgp_werte['bezug'] ?? '' ] ) ? $hgp_werte['bezug'] : 'allgemein';

$hgp_felder = array(
	'name'        => __( 'Name', 'hundegesundheit-praxis' ),
	'email'       => __( 'E-Mail-Adresse', 'hundegesundheit-praxis' ),
	'telefon'     => __( 'Telefon', 'hundegesundheit-praxis' ),
	'bezug'       => __( 'Worum geht es?', 'hundegesundheit-praxis' ),
	'nachricht'   => __( 'Ihre Nachricht', 'hundegesundheit-praxis' ),
	'datenschutz' => __( 'Datenschutzhinweis', 'hundegesundheit-praxis' ),
);

$hgp_beschreibt = static function ( string $feld, string $hinweis = '' ) use ( $hgp_fehler ): string {
	$ids = array();
	if ( '' !== $hinweis ) {
		$ids[] = 'hgp-hinweis-' . $feld;
	}
	if ( isset( $hgp_fehler[ $feld ] ) ) {
		$ids[] = 'hgp-fehler-' . $feld;
	}
	$attr = $ids ? ' aria-describedby="' . esc_attr( implode( ' ', $ids ) ) . '"' : '';
	return $attr . ( isset( $hgp_fehler[ $feld ] ) ? ' aria-invalid="true"' : '' );
};
$hgp_fehlertext = static function ( string $feld ) use ( $hgp_fehler ): void {
	if ( isset( $hgp_fehler[ $feld ] ) ) {
		printf( '<p class="hgp-feld__fehler" id="hgp-fehler-%1$s"><span class="hgp-unsichtbar">%2$s </span>%3$s</p>', esc_attr( $feld ), esc_html__( 'Fehler:', 'hundegesundheit-praxis' ), esc_html( $hgp_fehler[ $feld ] ) );
	}
};
$hgp_pflicht    = '<span class="hgp-feld__pflicht">' . esc_html__( '(Pflichtfeld)', 'hundegesundheit-praxis' ) . '</span>';

$hgp_datenschutz = trim( (string) Einstellungen::wert( 'datenschutz_text' ) );
if ( '' === $hgp_datenschutz ) {
	$hgp_datenschutz = __( 'Ihre Angaben werden nur verwendet, um Ihre Anfrage zu beantworten.', 'hundegesundheit-praxis' );
}
$hgp_datenschutz_url = get_privacy_policy_url();
$hgp_schaltflaeche   = trim( (string) ( $attributes['schaltflaeche'] ?? '' ) );
if ( '' === $hgp_schaltflaeche ) {
	$hgp_schaltflaeche = __( 'Anfrage senden', 'hundegesundheit-praxis' );
}
?>
<div <?php echo $hgp_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?>>
	<?php if ( $hgp_test ) : ?>
		<p class="hgp-testhinweis" role="note">
			<?php
			printf(
				/* translators: 1: „Telefon“ (ggf. verlinkt), 2: „E-Mail“ (ggf. verlinkt) */
				esc_html__( 'Testbetrieb: Ihre Eingaben werden zu Testzwecken gespeichert, aber nicht per E-Mail versendet. Für eine echte Anfrage nutzen Sie bitte %1$s oder %2$s.', 'hundegesundheit-praxis' ),
				$hgp_telefon_text, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
				$hgp_email_text // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
			);
			?>
		</p>
	<?php endif; ?>

	<?php if ( $hgp_fehler || ! empty( $hgp_zustand['allgemein'] ) ) : ?>
		<div class="hgp-fehlerliste" id="anfrage" role="alert" tabindex="-1">
			<p class="hgp-fehlerliste__titel"><strong><?php esc_html_e( 'Die Anfrage wurde noch nicht gesendet.', 'hundegesundheit-praxis' ); ?></strong></p>
			<?php if ( ! empty( $hgp_zustand['allgemein'] ) ) : ?>
				<p><?php echo esc_html( $hgp_zustand['allgemein'] ); ?></p>
			<?php endif; ?>
			<?php if ( $hgp_fehler ) : ?>
				<p><?php esc_html_e( 'Bitte prüfen Sie folgende Angaben:', 'hundegesundheit-praxis' ); ?></p>
				<ul>
					<?php foreach ( $hgp_fehler as $hgp_feld => $hgp_text ) : ?>
						<li><a href="#hgp-feld-<?php echo esc_attr( $hgp_feld ); ?>"><?php echo esc_html( $hgp_felder[ $hgp_feld ] . ': ' . $hgp_text ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form class="hgp-formular" method="post" action="<?php echo esc_url( $hgp_ziel . '#anfrage' ); ?>" data-hgp-formular>
		<input type="hidden" name="hgp_anfrage" value="1">

		<div class="hgp-feld">
			<label for="hgp-feld-name"><?php echo esc_html( $hgp_felder['name'] ); ?> <?php echo $hgp_pflicht; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert. ?></label>
			<input type="text" id="hgp-feld-name" name="hgp_name" autocomplete="name" required maxlength="<?php echo (int) Anfrage_Formular::MAX_NAME; ?>" value="<?php echo esc_attr( $hgp_werte['name'] ?? '' ); ?>"<?php echo $hgp_beschreibt( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?>>
			<?php $hgp_fehlertext( 'name' ); ?>
		</div>

		<div class="hgp-feld">
			<label for="hgp-feld-email"><?php echo esc_html( $hgp_felder['email'] ); ?> <?php echo $hgp_pflicht; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert. ?></label>
			<input type="email" id="hgp-feld-email" name="hgp_email" autocomplete="email" required maxlength="<?php echo (int) Anfrage_Formular::MAX_EMAIL; ?>" value="<?php echo esc_attr( $hgp_werte['email'] ?? '' ); ?>"<?php echo $hgp_beschreibt( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?>>
			<?php $hgp_fehlertext( 'email' ); ?>
		</div>

		<div class="hgp-feld">
			<label for="hgp-feld-telefon"><?php echo esc_html( $hgp_felder['telefon'] ); ?> <span class="hgp-feld__optional"><?php esc_html_e( '(optional)', 'hundegesundheit-praxis' ); ?></span></label>
			<input type="tel" id="hgp-feld-telefon" name="hgp_telefon" autocomplete="tel" maxlength="<?php echo (int) Anfrage_Formular::MAX_TELEFON; ?>" value="<?php echo esc_attr( $hgp_werte['telefon'] ?? '' ); ?>"<?php echo $hgp_beschreibt( 'telefon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?>>
			<?php $hgp_fehlertext( 'telefon' ); ?>
		</div>

		<div class="hgp-feld">
			<label for="hgp-feld-bezug"><?php echo esc_html( $hgp_felder['bezug'] ); ?></label>
			<?php $hgp_mit_kursen = (bool) array_filter( array_keys( $hgp_bezuege ), static fn( $k ) => str_starts_with( (string) $k, 'kurs:' ) ); ?>
			<select id="hgp-feld-bezug" name="hgp_bezug"<?php echo $hgp_mit_kursen ? ' aria-describedby="hgp-hinweis-bezug"' : ''; ?>>
				<?php foreach ( $hgp_bezuege as $hgp_wert => $hgp_text ) : ?>
					<option value="<?php echo esc_attr( $hgp_wert ); ?>" <?php selected( $hgp_bezug, $hgp_wert ); ?>><?php echo esc_html( $hgp_text ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( $hgp_mit_kursen ) : ?>
				<p class="hgp-feld__hinweis" id="hgp-hinweis-bezug"><?php esc_html_e( 'Eine Anfrage zu einem Kurstermin ist noch keine verbindliche Anmeldung.', 'hundegesundheit-praxis' ); ?></p>
			<?php endif; ?>
		</div>

		<div class="hgp-feld hgp-feld--breit">
			<label for="hgp-feld-nachricht"><?php echo esc_html( $hgp_felder['nachricht'] ); ?> <?php echo $hgp_pflicht; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert. ?></label>
			<textarea id="hgp-feld-nachricht" name="hgp_nachricht" rows="6" required maxlength="<?php echo (int) Anfrage_Formular::MAX_NACHRICHT; ?>"<?php echo $hgp_beschreibt( 'nachricht', 'ja' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?>><?php echo esc_textarea( $hgp_werte['nachricht'] ?? '' ); ?></textarea>
			<p class="hgp-feld__hinweis" id="hgp-hinweis-nachricht">
				<?php
				/* translators: %d: Höchstzahl Zeichen */
				printf( esc_html__( 'Erzählen Sie kurz von Ihrem Hund und Ihrem Anliegen. Höchstens %d Zeichen.', 'hundegesundheit-praxis' ), (int) Anfrage_Formular::MAX_NACHRICHT );
				?>
			</p>
			<?php $hgp_fehlertext( 'nachricht' ); ?>
		</div>

		<div class="hgp-feld hgp-feld--breit hgp-feld--datenschutz">
			<?php if ( Einstellungen::wert( 'datenschutz_pflicht' ) ) : ?>
				<input type="checkbox" id="hgp-feld-datenschutz" name="hgp_datenschutz" value="1" required <?php checked( '1', $hgp_werte['datenschutz'] ?? '' ); ?><?php echo $hgp_beschreibt( 'datenschutz' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?>>
				<label for="hgp-feld-datenschutz"><?php echo esc_html( $hgp_datenschutz ); ?>
				<?php if ( $hgp_datenschutz_url ) : ?>
					<a href="<?php echo esc_url( $hgp_datenschutz_url ); ?>"><?php esc_html_e( 'Zur Datenschutzerklärung', 'hundegesundheit-praxis' ); ?></a>
				<?php endif; ?>
				<?php echo $hgp_pflicht; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert. ?></label>
				<?php $hgp_fehlertext( 'datenschutz' ); ?>
			<?php else : ?>
				<p class="hgp-feld__hinweis"><?php echo esc_html( $hgp_datenschutz ); ?>
				<?php if ( $hgp_datenschutz_url ) : ?>
					<a href="<?php echo esc_url( $hgp_datenschutz_url ); ?>"><?php esc_html_e( 'Zur Datenschutzerklärung', 'hundegesundheit-praxis' ); ?></a>
				<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>

		<div class="hgp-kontrollfeld" aria-hidden="true">
			<label for="hgp-kontrollfeld"><?php esc_html_e( 'Dieses Feld bitte leer lassen', 'hundegesundheit-praxis' ); ?></label>
			<input type="text" id="hgp-kontrollfeld" name="<?php echo esc_attr( Anfrage_Formular::HONIGTOPF ); ?>" value="" tabindex="-1" autocomplete="off">
		</div>

		<div class="wp-block-buttons hgp-formular__absenden">
			<div class="wp-block-button">
				<button type="submit" class="wp-block-button__link wp-element-button" data-hgp-sendend="<?php esc_attr_e( 'Wird gesendet …', 'hundegesundheit-praxis' ); ?>"><?php echo esc_html( $hgp_schaltflaeche ); ?></button>
			</div>
		</div>
	</form>
</div>
