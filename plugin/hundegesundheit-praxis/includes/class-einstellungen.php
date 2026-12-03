<?php
/**
 * Zentrale Einstellungen (Kontakt, Arbeitsweise, Seitenzuordnung).
 *
 * Verwaltungsoberfläche: Praxis → Einstellungen (Admin_Einstellungen).
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Liest und speichert die Plugin-Einstellungen in einer einzigen Option.
 */
final class Einstellungen {

	public const OPTION = 'hgp_einstellungen';

	/** Arbeitsweise noch nicht festgelegt: es werden keine Orte behauptet. */
	public const ARBEITSWEISE_OFFEN = 'noch_offen';

	public const ARBEITSWEISEN = array( 'noch_offen', 'praxis', 'hausbesuche', 'praxis_und_hausbesuche' );

	/**
	 * Standardwerte. Leer bedeutet: wird nicht angezeigt.
	 *
	 * @return array<string, mixed>
	 */
	public static function standardwerte(): array {
		return array(
			'telefon'             => '',
			'email'               => '',
			'arbeitsweise'        => self::ARBEITSWEISE_OFFEN,
			'praxis_adresse'      => '',
			'einsatzgebiet'       => '',
			'fahrtkosten'         => '',
			'kontaktseite'        => 0,
			'empfaenger'          => '',
			'testmodus'           => false,
			'loeschfrist_tage'    => 180,
			'loeschfrist_umfang'  => 'erledigt',
			'wissen_seite'        => 0,
			'datenschutz_text'    => '',
			'datenschutz_pflicht' => false,
			'daten_loeschen'      => false,
		);
	}

	/**
	 * Registriert die Option, damit sie bereinigt gespeichert wird.
	 */
	public static function registrieren(): void {
		register_setting(
			'hgp_einstellungen',
			self::OPTION,
			array(
				'type'              => 'object',
				'default'           => self::standardwerte(),
				'sanitize_callback' => array( self::class, 'bereinigen' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Alle Einstellungen, mit Standardwerten ergänzt.
	 *
	 * @return array<string, mixed>
	 */
	public static function alle(): array {
		$gespeichert = get_option( self::OPTION, array() );
		return array_merge( self::standardwerte(), is_array( $gespeichert ) ? $gespeichert : array() );
	}

	/**
	 * Einzelner Wert.
	 *
	 * @param string $schluessel Name der Einstellung.
	 * @return mixed
	 */
	public static function wert( string $schluessel ) {
		$alle = self::alle();
		return $alle[ $schluessel ] ?? null;
	}

	/**
	 * Werden Praxisräume angeboten (und darf eine Adresse genannt werden)?
	 */
	public static function hat_praxis(): bool {
		return in_array( self::wert( 'arbeitsweise' ), array( 'praxis', 'praxis_und_hausbesuche' ), true );
	}

	/**
	 * Werden Hausbesuche angeboten (und dürfen Einsatzgebiet und Fahrtkosten genannt werden)?
	 */
	public static function hat_hausbesuche(): bool {
		return in_array( self::wert( 'arbeitsweise' ), array( 'hausbesuche', 'praxis_und_hausbesuche' ), true );
	}

	/**
	 * Bereinigt eingehende Werte.
	 *
	 * @param mixed $eingabe Rohwerte.
	 * @return array<string, mixed>
	 */
	public static function bereinigen( $eingabe ): array {
		$eingabe = is_array( $eingabe ) ? $eingabe : array();
		$werte   = self::alle();

		foreach ( array( 'telefon', 'einsatzgebiet', 'fahrtkosten' ) as $feld ) {
			if ( isset( $eingabe[ $feld ] ) ) {
				$werte[ $feld ] = sanitize_text_field( (string) $eingabe[ $feld ] );
			}
		}
		if ( isset( $eingabe['praxis_adresse'] ) ) {
			$werte['praxis_adresse'] = sanitize_textarea_field( (string) $eingabe['praxis_adresse'] );
		}
		foreach ( array( 'email', 'empfaenger' ) as $feld ) {
			if ( isset( $eingabe[ $feld ] ) ) {
				$werte[ $feld ] = sanitize_email( (string) $eingabe[ $feld ] );
			}
		}
		if ( isset( $eingabe['arbeitsweise'] ) && in_array( $eingabe['arbeitsweise'], self::ARBEITSWEISEN, true ) ) {
			$werte['arbeitsweise'] = $eingabe['arbeitsweise'];
		}
		foreach ( array( 'kontaktseite', 'wissen_seite' ) as $feld ) {
			if ( isset( $eingabe[ $feld ] ) ) {
				$werte[ $feld ] = absint( $eingabe[ $feld ] );
			}
		}
		// Kontrollkästchen: Formulare senden ein verstecktes Feld „…_gesendet“ mit.
		foreach ( array( 'testmodus', 'datenschutz_pflicht', 'daten_loeschen' ) as $feld ) {
			if ( isset( $eingabe[ $feld ] ) ) {
				$werte[ $feld ] = rest_sanitize_boolean( $eingabe[ $feld ] );
			} elseif ( isset( $eingabe[ $feld . '_gesendet' ] ) ) {
				$werte[ $feld ] = false;
			}
		}
		if ( isset( $eingabe['datenschutz_text'] ) ) {
			$werte['datenschutz_text'] = sanitize_textarea_field( (string) $eingabe['datenschutz_text'] );
		}
		if ( isset( $eingabe['loeschfrist_tage'] ) ) {
			$werte['loeschfrist_tage'] = min( 3650, absint( $eingabe['loeschfrist_tage'] ) );
		}
		if ( isset( $eingabe['loeschfrist_umfang'] ) && in_array( $eingabe['loeschfrist_umfang'], array( 'erledigt', 'alle' ), true ) ) {
			$werte['loeschfrist_umfang'] = $eingabe['loeschfrist_umfang'];
		}
		return $werte;
	}

	/**
	 * Telefonnummer als tel:-Link (nur Ziffern und führendes Plus).
	 *
	 * @param string $nummer Anzeigeform.
	 */
	public static function telefon_link( string $nummer ): string {
		$ziffern = preg_replace( '/[^0-9+]/', '', $nummer );
		$ziffern = preg_replace( '/(?!^)\+/', '', (string) $ziffern );
		return '' === $ziffern ? '' : 'tel:' . $ziffern;
	}
}
