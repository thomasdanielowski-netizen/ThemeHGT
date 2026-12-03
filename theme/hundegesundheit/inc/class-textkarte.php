<?php
/**
 * Varianten der Textkarte im Einstieg (Weiß, Farbig, Transparent).
 *
 * Eine Variante ist ein Satz von Layout-Tokens unter settings.custom.layout.hero. Gespeichert wird
 * sie im Global-Styles-Eintrag; Inhalte von Seiten werden nicht verändert.
 *
 * @package Hundegesundheit\Theme
 */

namespace Hundegesundheit\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Textkarten-Varianten.
 */
final class Textkarte {

	public const WEISS       = 'weiss';
	public const FARBIG      = 'farbig';
	public const TRANSPARENT = 'transparent';

	/** Mindestkontrast für Text (WCAG 2.2 AA, normale Schriftgröße). */
	public const MINDESTKONTRAST = 4.5;

	/**
	 * Beschriftungen.
	 *
	 * @return array<string, array{titel: string, beschreibung: string}>
	 */
	public static function varianten(): array {
		return array(
			self::WEISS       => array(
				'titel'        => __( 'Weiß', 'hundegesundheit' ),
				'beschreibung' => __( 'Helle Karte mit Schatten, die das Foto leicht überlappt.', 'hundegesundheit' ),
			),
			self::FARBIG      => array(
				'titel'        => __( 'Farbig', 'hundegesundheit' ),
				'beschreibung' => __( 'Wie „Weiß“, aber in der Farbe „Textkarte im Einstieg“.', 'hundegesundheit' ),
			),
			self::TRANSPARENT => array(
				'titel'        => __( 'Transparent', 'hundegesundheit' ),
				'beschreibung' => __( 'Ohne Kartenfläche. Text und Foto stehen nebeneinander, damit der Text nie auf dem Foto liegt. Die Schriftfarben werden für ausreichenden Kontrast dunkler.', 'hundegesundheit' ),
			),
		);
	}

	/**
	 * Token-Werte je Variante.
	 *
	 * @param string $variante Variante.
	 * @return array<string, string>
	 */
	public static function tokens( string $variante ): array {
		$farbe = static fn( string $slug ): string => 'var(--wp--preset--color--' . $slug . ')';
		$basis = array(
			'textkarte'         => $variante,
			'textkarte-deckend' => '1',
			'text-hintergrund'  => $farbe( 'hintergrund' ),
			'text-ueberschrift' => $farbe( 'ueberschrift' ),
			'text-fliesstext'   => $farbe( 'text' ),
			'text-akzent'       => $farbe( 'primaer' ),
		);
		if ( self::FARBIG === $variante ) {
			$basis['text-hintergrund'] = $farbe( 'textkarte' );
			// Etwas dunkleres Petrol: genügend Kontrast auch auf kräftigeren Kartenfarben.
			$basis['text-akzent'] = $farbe( 'primaer-hover' );
		}
		if ( self::TRANSPARENT === $variante ) {
			$basis['textkarte-deckend'] = '0';
			$basis['text-fliesstext']   = $farbe( 'ueberschrift' );
			$basis['text-akzent']       = $farbe( 'flaeche-kontrast' );
		}
		return $basis;
	}

	/**
	 * Aktuell wirksame Variante.
	 */
	public static function aktuell(): string {
		$wert = (string) wp_get_global_settings( array( 'custom', 'layout', 'hero', 'textkarte' ) );
		return array_key_exists( $wert, self::varianten() ) ? $wert : self::WEISS;
	}

	/**
	 * Variante in Global-Styles-Daten eintragen.
	 *
	 * @param array<string, mixed> $daten    Daten (wird verändert).
	 * @param string               $variante Variante.
	 */
	public static function eintragen( array &$daten, string $variante ): void {
		foreach ( self::tokens( $variante ) as $schluessel => $wert ) {
			$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $wert;
		}
	}

	/**
	 * Kontraste der Variante: Untergrund gegen Überschrift, Fließtext und Akzent.
	 *
	 * @param string $variante       Variante.
	 * @param string $karten_farbe   Optional abweichende Farbe der Karte (Variante „Farbig“).
	 * @return array<string, float>  Bezeichnung => Kontrastverhältnis.
	 */
	public static function kontraste( string $variante, string $karten_farbe = '' ): array {
		$tokens = self::tokens( $variante );
		if ( self::TRANSPARENT === $variante ) {
			$untergrund = Globale_Stile::farbe_aus_token( (string) wp_get_global_settings( array( 'custom', 'layout', 'hero', 'flaeche' ) ) );
		} elseif ( self::FARBIG === $variante && '' !== $karten_farbe ) {
			$untergrund = $karten_farbe;
		} else {
			$untergrund = Globale_Stile::farbe_aus_token( $tokens['text-hintergrund'] );
		}
		return array(
			__( 'Überschrift', 'hundegesundheit' ) => Globale_Stile::kontrast( $untergrund, Globale_Stile::farbe_aus_token( $tokens['text-ueberschrift'] ) ),
			__( 'Fließtext', 'hundegesundheit' )   => Globale_Stile::kontrast( $untergrund, Globale_Stile::farbe_aus_token( $tokens['text-fliesstext'] ) ),
			__( 'Dachzeile und Umriss-Schaltfläche', 'hundegesundheit' ) => Globale_Stile::kontrast( $untergrund, Globale_Stile::farbe_aus_token( $tokens['text-akzent'] ) ),
		);
	}
}
