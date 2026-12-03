<?php
/**
 * Varianten der Textkarte im Einstieg (Weiß, Farbig, Transparent, Im Bild).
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
	public const IM_BILD     = 'im-bild';

	/** Deckkraft des dunklen Feldes hinter dem Text der Variante „Im Bild“ (Prozent). */
	public const FELD_DECKKRAFT = 85;

	/**
	 * Layout-Tokens, die nur „Im Bild“ verändert. Bei jeder anderen Variante gelten wieder die Werte des Designs.
	 */
	private const LAYOUT_SCHLUESSEL = array(
		'text-spalte',
		'text-zeile',
		'mobil-text-zeile',
		'text-lage',
		'bild-lage',
		'ueberlappung',
		'mobil-ueberlappung',
		'text-abstand-oben',
		'text-ueberlappung-oben',
		'text-aussenabstand',
		'text-max-breite',
		'text-schatten',
		'text-fokus',
		'text-akzent-hover',
	);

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
			self::IM_BILD     => array(
				'titel'        => __( 'Im Bild', 'hundegesundheit' ),
				'beschreibung' => __( 'Der Text liegt unten im Foto auf einem dunklen, halbtransparenten Feld in weißer Schrift – auf jedem Foto gut lesbar. Am besten mit einem Foto über die volle Breite (Klar Panorama, Hell).', 'hundegesundheit' ),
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
		if ( self::IM_BILD === $variante ) {
			$feld  = 'color-mix(in srgb, ' . $farbe( 'flaeche-kontrast' ) . ' ' . self::FELD_DECKKRAFT . '%, transparent)';
			$basis = array_merge(
				$basis,
				array(
					'text-hintergrund'       => $feld,
					'text-ueberschrift'      => $farbe( 'text-kontrast' ),
					'text-fliesstext'        => $farbe( 'text-kontrast' ),
					'text-akzent'            => $farbe( 'text-kontrast' ),
					'text-akzent-hover'      => $farbe( 'flaeche-kontrast' ),
					'text-fokus'             => $farbe( 'text-kontrast' ),
					'text-schatten'          => 'none',
					// Text in dieselbe Rasterzelle wie das Foto, unten ausgerichtet; das Foto wächst bei Bedarf mit.
					'text-spalte'            => 'var(--wp--custom--layout--hero--bild-spalte)',
					'text-zeile'             => 'var(--wp--custom--layout--hero--bild-zeile)',
					'mobil-text-zeile'       => '1',
					'text-lage'              => 'end',
					'bild-lage'              => 'stretch',
					'ueberlappung'           => '0px',
					'mobil-ueberlappung'     => '0px',
					'text-abstand-oben'      => 'var(--wp--preset--spacing--70)',
					'text-ueberlappung-oben' => '0px',
					'text-aussenabstand'     => 'var(--wp--preset--spacing--40)',
					'text-max-breite'        => '44rem',
				)
			);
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
		// Layoutwerte, die „Im Bild“ überschreibt, zuerst auf die Werte des aktiven Designs zurücksetzen.
		$design = self::design_werte( Farbgedaechtnis::design_von( $daten ) );
		foreach ( self::LAYOUT_SCHLUESSEL as $schluessel ) {
			if ( isset( $design[ $schluessel ] ) ) {
				$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $design[ $schluessel ];
			} else {
				unset( $daten['settings']['custom']['layout']['hero'][ $schluessel ] );
			}
		}
		foreach ( self::tokens( $variante ) as $schluessel => $wert ) {
			$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $wert;
		}
	}

	/**
	 * Einstieg-Tokens einer Stilvariation (leer für das Grunddesign aus theme.json).
	 *
	 * @param string $design Design.
	 * @return array<string, string>
	 */
	private static function design_werte( string $design ): array {
		foreach ( \WP_Theme_JSON_Resolver::get_style_variations() as $variation ) {
			if ( ( $variation['settings']['custom']['design'] ?? '' ) === $design ) {
				return (array) ( $variation['settings']['custom']['layout']['hero'] ?? array() );
			}
		}
		return array();
	}

	/**
	 * Ungünstigster Untergrund des Feldes „Im Bild“: das dunkle Feld über einem weißen Fotobereich.
	 */
	public static function feld_untergrund(): string {
		$dunkel = ltrim( Globale_Stile::farbe( 'flaeche-kontrast' ), '#' );
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $dunkel ) ) {
			return '';
		}
		$anteil = self::FELD_DECKKRAFT / 100;
		$kanal  = static fn( int $stelle ): string => sprintf( '%02x', (int) round( $anteil * hexdec( substr( $dunkel, $stelle, 2 ) ) + ( 1 - $anteil ) * 255 ) );
		return '#' . $kanal( 0 ) . $kanal( 2 ) . $kanal( 4 );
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
		if ( self::IM_BILD === $variante ) {
			$untergrund = self::feld_untergrund();
		} elseif ( self::TRANSPARENT === $variante ) {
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
