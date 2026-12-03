<?php
/**
 * Angebot der Beispielinhalte beim ersten Aktivieren.
 *
 * Wird das Plugin zum ersten Mal auf einer frischen Installation aktiviert, erscheint ein Hinweis mit der
 * Schaltfläche „Beispielinhalte anlegen“. Angelegt wird erst nach diesem Klick, nie ungefragt.
 * Auf bestehenden Websites und bei jeder späteren Aktivierung erscheint das Angebot nicht.
 *
 * Zustand (Option hgp_beispiele_angebot): offen | angenommen | abgelehnt | nein.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Beispielinhalte nach der ersten Aktivierung anbieten.
 */
final class Beispiel_Angebot {

	public const OPTION = 'hgp_beispiele_angebot';
	public const AKTION = 'hgp_beispiele_angebot';

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'admin_notices', array( self::class, 'hinweis' ) );
		add_action( 'admin_post_' . self::AKTION, array( self::class, 'aktion' ) );
	}

	/**
	 * Bei der Aktivierung: nur beim allerersten Mal entscheiden, ob das Angebot erscheint.
	 */
	public static function bei_aktivierung(): void {
		if ( false !== get_option( self::OPTION, false ) ) {
			return;
		}
		$anbieten = Anfrage_Typ::ist_frische_installation() && ! self::beispiele_vorhanden();
		add_option( self::OPTION, $anbieten ? 'offen' : 'nein', '', false );
	}

	/**
	 * Steht das Angebot noch aus?
	 */
	public static function offen(): bool {
		return 'offen' === get_option( self::OPTION );
	}

	/**
	 * Gibt es bereits importierte Beispielinhalte?
	 */
	public static function beispiele_vorhanden(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- einmalige, kleine Prüfung.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT 1", Demo_Import::SCHLUESSEL ) );
	}

	/**
	 * Ist die Startseite noch frei (keine statische Startseite festgelegt)?
	 */
	private static function startseite_frei(): bool {
		return ! ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) );
	}

	/**
	 * Hinweis auf Dashboard und Plugin-Seite.
	 */
	public static function hinweis(): void {
		$bildschirm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! self::offen() || ! current_user_can( 'manage_options' ) || ! $bildschirm || ! in_array( $bildschirm->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		// Inzwischen anderswo importiert (Assistent, „Beispielinhalte“, WP-CLI): Angebot erledigt.
		if ( self::beispiele_vorhanden() ) {
			update_option( self::OPTION, 'angenommen', false );
			return;
		}
		$frei = self::startseite_frei();
		?>
		<div class="notice notice-info hgp-beispiel-angebot">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::AKTION ); ?>">
				<?php wp_nonce_field( self::AKTION ); ?>
				<h2><?php esc_html_e( 'Willkommen bei Hundegesundheit Praxis', 'hundegesundheit-praxis' ); ?></h2>
				<p><?php esc_html_e( 'Möchten Sie die Website gleich mit Beispielinhalten füllen? Angelegt werden Seiten (Startseite, Über mich, Galerie, Kontakt, Wissen, Impressum, Datenschutz), Angebote, Kurse mit Terminen, eine Galerie, Beispielartikel und das Hauptmenü – mit gemeinfreien Fotos. Alles lässt sich bearbeiten oder später unter „Praxis → Beispielinhalte“ wieder entfernen. Der Testmodus des Formulars wird dabei nicht verändert.', 'hundegesundheit-praxis' ); ?></p>
				<p>
					<label><input type="checkbox" name="startseite" value="1" <?php checked( $frei ); ?> <?php disabled( ! $frei ); ?>> <?php esc_html_e( 'Beispiel-Startseite als Startseite festlegen', 'hundegesundheit-praxis' ); ?></label>
				</p>
				<p>
					<button type="submit" name="aufgabe" value="anlegen" class="button button-primary"><?php esc_html_e( 'Beispielinhalte anlegen', 'hundegesundheit-praxis' ); ?></button>
					<button type="submit" name="aufgabe" value="ablehnen" class="button"><?php esc_html_e( 'Nein, danke', 'hundegesundheit-praxis' ); ?></button>
					<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Assistent::SEITE ) ); ?>"><?php esc_html_e( 'Erst die Einrichtung starten', 'hundegesundheit-praxis' ); ?></a>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Angebot annehmen: Beispielinhalte anlegen.
	 *
	 * @param bool $startseite Beispiel-Startseite als Startseite festlegen (nur wenn noch frei).
	 * @return array<string, string[]> Bericht des Imports.
	 */
	public static function annehmen( bool $startseite ): array {
		$bericht = ( new Demo_Import() )->importieren( array( 'startseite_setzen' => $startseite && self::startseite_frei() ) );
		update_option( self::OPTION, 'angenommen', false );
		return $bericht;
	}

	/**
	 * Angebot ablehnen (der Import bleibt unter „Praxis → Beispielinhalte“ möglich).
	 */
	public static function ablehnen(): void {
		update_option( self::OPTION, 'abgelehnt', false );
	}

	/**
	 * Formular verarbeiten.
	 */
	public static function aktion(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'hundegesundheit-praxis' ), 403 );
		}
		check_admin_referer( self::AKTION );
		$aufgabe = isset( $_POST['aufgabe'] ) ? sanitize_key( wp_unslash( $_POST['aufgabe'] ) ) : '';

		if ( 'anlegen' !== $aufgabe ) {
			self::ablehnen();
			wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
			exit;
		}

		$bericht = self::annehmen( ! empty( $_POST['startseite'] ) );
		$texte   = array(
			/* translators: %d: Anzahl */
			sprintf( __( 'Beispielinhalte: %d Elemente angelegt. Jetzt können Sie Design, Name und Kontaktdaten einrichten.', 'hundegesundheit-praxis' ), count( $bericht['erstellt'] ) ),
		);
		set_transient(
			'hgp_einrichtung_meldung_' . get_current_user_id(),
			array(
				'art'   => $bericht['fehler'] ? 'warning' : 'success',
				'texte' => array_merge( $texte, $bericht['fehler'] ),
			),
			MINUTE_IN_SECONDS * 10
		);
		wp_safe_redirect( admin_url( 'admin.php?page=' . Assistent::SEITE ) );
		exit;
	}
}
