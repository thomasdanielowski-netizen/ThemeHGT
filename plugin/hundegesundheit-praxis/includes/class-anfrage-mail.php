<?php
/**
 * E-Mail-Benachrichtigung zu Anfragen.
 *
 * Die Anfrage ist vor dem Versand bereits gespeichert. Scheitert wp_mail(), bleibt sie mit Status
 * „fehlgeschlagen“ und Fehlertext erhalten und kann erneut gesendet werden. „Gesendet“ bedeutet:
 * vom Mailsystem angenommen – nicht zwingend zugestellt.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Versand und erneuter Versand.
 */
final class Anfrage_Mail {

	/**
	 * Letzter Fehler aus wp_mail_failed.
	 *
	 * @var string
	 */
	private static string $letzter_fehler = '';

	/**
	 * Empfängeradresse (Einstellung, sonst Verwaltungs-E-Mail der Website).
	 */
	public static function empfaenger(): string {
		$adresse = (string) Einstellungen::wert( 'empfaenger' );
		return is_email( $adresse ) ? $adresse : (string) get_option( 'admin_email' );
	}

	/**
	 * Anfrage per E-Mail senden und das Ergebnis an der Anfrage speichern.
	 *
	 * @param int $id Anfrage.
	 */
	public static function senden( int $id ): bool {
		$daten = Anfrage_Typ::daten( $id );
		if ( ! $daten ) {
			return false;
		}
		$betreff = sprintf(
			/* translators: 1: Website-Name, 2: Bezug, 3: Name */
			__( '[%1$s] Neue Anfrage: %2$s – %3$s', 'hundegesundheit-praxis' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			$daten['bezug'],
			$daten['name']
		);
		$zeilen = array(
			__( 'Über das Formular auf Ihrer Website ist eine neue Anfrage eingegangen.', 'hundegesundheit-praxis' ),
			'',
			__( 'Name:', 'hundegesundheit-praxis' ) . ' ' . $daten['name'],
			__( 'E-Mail:', 'hundegesundheit-praxis' ) . ' ' . $daten['email'],
		);
		if ( '' !== $daten['telefon'] ) {
			$zeilen[] = __( 'Telefon:', 'hundegesundheit-praxis' ) . ' ' . $daten['telefon'];
		}
		$zeilen[] = __( 'Worum geht es:', 'hundegesundheit-praxis' ) . ' ' . $daten['bezug'];
		$zeilen[] = '';
		$zeilen[] = __( 'Nachricht:', 'hundegesundheit-praxis' );
		$zeilen[] = $daten['nachricht'];
		$zeilen[] = '';
		$zeilen[] = __( 'Sie können direkt auf diese E-Mail antworten. Alle Anfragen finden Sie auch in der Verwaltung:', 'hundegesundheit-praxis' );
		$zeilen[] = admin_url( 'admin.php?page=' . Anfrage_Verwaltung::SEITE . '&anfrage=' . $id );

		$kopf = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( is_email( $daten['email'] ) ) {
			$name   = trim( str_replace( array( "\r", "\n", '"', '<', '>' ), '', $daten['name'] ) );
			$kopf[] = 'Reply-To: ' . ( '' === $name ? '' : '"' . $name . '" ' ) . '<' . $daten['email'] . '>';
		}

		self::$letzter_fehler = '';
		add_action( 'wp_mail_failed', array( self::class, 'fehler_merken' ) );
		$ok = wp_mail( self::empfaenger(), $betreff, implode( "\n", $zeilen ), $kopf );
		remove_action( 'wp_mail_failed', array( self::class, 'fehler_merken' ) );

		update_post_meta( $id, '_hgp_versuche', (int) get_post_meta( $id, '_hgp_versuche', true ) + 1 );
		if ( $ok ) {
			update_post_meta( $id, '_hgp_versand', 'gesendet' );
			delete_post_meta( $id, '_hgp_fehler' );
		} else {
			update_post_meta( $id, '_hgp_versand', 'fehlgeschlagen' );
			update_post_meta( $id, '_hgp_fehler', '' !== self::$letzter_fehler ? self::$letzter_fehler : __( 'Das Mailsystem hat die Nachricht nicht angenommen.', 'hundegesundheit-praxis' ) );
		}
		return $ok;
	}

	/**
	 * Fehlermeldung von wp_mail() festhalten.
	 *
	 * @param \WP_Error $fehler Fehler.
	 */
	public static function fehler_merken( $fehler ): void {
		if ( is_wp_error( $fehler ) ) {
			self::$letzter_fehler = sanitize_text_field( $fehler->get_error_message() );
		}
	}

	/**
	 * Beschriftung des Versandstatus.
	 *
	 * @param string $versand Interner Wert.
	 */
	public static function versand_text( string $versand ): string {
		$texte = array(
			'gesendet'        => __( 'Gesendet', 'hundegesundheit-praxis' ),
			'fehlgeschlagen'  => __( 'Fehlgeschlagen', 'hundegesundheit-praxis' ),
			'zurueckgehalten' => __( 'Nicht gesendet', 'hundegesundheit-praxis' ),
		);
		return $texte[ $versand ] ?? '–';
	}
}
