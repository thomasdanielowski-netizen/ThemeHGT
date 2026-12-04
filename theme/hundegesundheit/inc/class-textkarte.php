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
		'textkarte-deckkraft',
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
				'titel'        => __( 'Eigene Farben', 'hundegesundheit' ),
				'beschreibung' => __( 'Hintergrundfarbe, Schriftfarbe und Deckkraft der Karte frei wählbar – bis ganz durchsichtig. Die Lesbarkeit wird unten geprüft.', 'hundegesundheit' ),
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
	 * @param string $variante  Variante.
	 * @param int    $deckkraft Deckkraft der Karte in Prozent (nur „Eigene Farben“).
	 * @return array<string, string>
	 */
	public static function tokens( string $variante, int $deckkraft = 100 ): array {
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
			$deckkraft = max( 0, min( 100, $deckkraft ) );
			// Schriftfarbe der Karte; ältere gespeicherte Paletten ohne diesen Eintrag nutzen die Überschriftfarbe.
			$schrift                      = 'var(--wp--preset--color--textkarte-text, ' . $farbe( 'ueberschrift' ) . ')';
			$basis['text-hintergrund']    = $deckkraft >= 100 ? $farbe( 'textkarte' ) : 'color-mix(in srgb, ' . $farbe( 'textkarte' ) . ' ' . $deckkraft . '%, transparent)';
			$basis['text-ueberschrift']   = $schrift;
			$basis['text-fliesstext']     = $schrift;
			$basis['text-akzent']         = $schrift;
			$basis['textkarte-deckkraft'] = (string) $deckkraft;
			if ( $deckkraft < 100 ) {
				$basis['text-schatten'] = 'none';
			}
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
	 * Deckkraft der Karte („Eigene Farben“) in Prozent.
	 */
	public static function deckkraft(): int {
		$wert = wp_get_global_settings( array( 'custom', 'layout', 'hero', 'textkarte-deckkraft' ) );
		return is_numeric( $wert ) ? max( 0, min( 100, (int) $wert ) ) : 100;
	}

	/**
	 * Schriftfarbe der Karte („Eigene Farben“).
	 */
	public static function schriftfarbe(): string {
		$farbe = Globale_Stile::farbe( 'textkarte-text' );
		return '' !== $farbe ? $farbe : Globale_Stile::farbe( 'ueberschrift' );
	}

	/**
	 * Aktuell wirksame Variante.
	 */
	public static function aktuell(): string {
		$wert = wp_get_global_settings( array( 'custom', 'layout', 'hero', 'textkarte' ) );
		return is_string( $wert ) && array_key_exists( $wert, self::varianten() ) ? $wert : self::WEISS;
	}

	/**
	 * Variante in Global-Styles-Daten eintragen.
	 *
	 * @param array<string, mixed> $daten     Daten (wird verändert).
	 * @param string               $variante  Variante.
	 * @param int                  $deckkraft Deckkraft der Karte in Prozent (nur „Eigene Farben“).
	 */
	public static function eintragen( array &$daten, string $variante, int $deckkraft = 100 ): void {
		// Layoutwerte, die „Im Bild“ überschreibt, zuerst auf die Werte des aktiven Designs zurücksetzen.
		$design = self::design_werte( Farbgedaechtnis::design_von( $daten ) );
		foreach ( self::LAYOUT_SCHLUESSEL as $schluessel ) {
			if ( isset( $design[ $schluessel ] ) ) {
				$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $design[ $schluessel ];
			} else {
				unset( $daten['settings']['custom']['layout']['hero'][ $schluessel ] );
			}
		}
		foreach ( self::tokens( $variante, $deckkraft ) as $schluessel => $wert ) {
			$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $wert;
		}
	}

	/**
	 * Einstieg-Tokens einer Stilvariation (leer für das Grunddesign aus theme.json).
	 *
	 * @param string $design Design.
	 * @return array<string, string>
	 */
	public static function design_werte( string $design ): array {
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
	 * Zwei Hex-Farben mischen.
	 *
	 * @param string $oben   Farbe oben (#rrggbb).
	 * @param string $unten  Farbe darunter (#rrggbb).
	 * @param int    $anteil Deckkraft der oberen Farbe in Prozent.
	 */
	public static function mischen( string $oben, string $unten, int $anteil ): string {
		$a = ltrim( $oben, '#' );
		$b = ltrim( $unten, '#' );
		// Ergebnis immer mit #, auch wenn eine Eingabe ohne # kam.
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $a ) || ! preg_match( '/^[0-9a-f]{6}$/i', $b ) ) {
			return $oben;
		}
		$f     = max( 0, min( 100, $anteil ) ) / 100;
		$kanal = static fn( int $i ): string => sprintf( '%02x', (int) round( $f * hexdec( substr( $a, $i, 2 ) ) + ( 1 - $f ) * hexdec( substr( $b, $i, 2 ) ) ) );
		return '#' . $kanal( 0 ) . $kanal( 2 ) . $kanal( 4 );
	}

	/**
	 * Liegt die Karte (ganz oder teilweise) auf einem Foto? Dann ist der Untergrund unbekannt.
	 *
	 * @param string $variante Variante.
	 */
	public static function liegt_auf_foto( string $variante ): bool {
		if ( Einstieg_Hintergrund::FOTO === Einstieg_Hintergrund::aktuell() ) {
			return true;
		}
		if ( self::TRANSPARENT === $variante ) {
			return false;
		}
		$hero = (array) wp_get_global_settings( array( 'custom', 'layout', 'hero' ) );
		if ( 'none' === ( $hero['bild-anzeige'] ?? 'flex' ) ) {
			return false;
		}
		$null = static fn( $wert ): bool => in_array( trim( (string) $wert ), array( '', '0', '0px', '0rem' ), true );
		return ! $null( $hero['ueberlappung'] ?? '0' ) || ! $null( $hero['mobil-ueberlappung'] ?? '0' ) || ! $null( $hero['text-ueberlappung-oben'] ?? '0' );
	}

	/**
	 * Mögliche Untergründe unter der Karte: bei einem Foto die Extreme Weiß und Schwarz,
	 * sonst die Farben der Einstiegsfläche des Designs (bei Verläufen alle beteiligten Farben).
	 *
	 * @param string $variante Variante.
	 * @return string[]
	 */
	public static function untergruende( string $variante ): array {
		if ( self::liegt_auf_foto( $variante ) ) {
			// Hellster und dunkelster möglicher Bildbereich (Rechenwerte, keine Gestaltungsfarben).
			return array( 'ffffff', '000000' );
		}
		$flaeche = wp_get_global_settings( array( 'custom', 'layout', 'hero', 'flaeche' ) );
		$flaeche = is_string( $flaeche ) ? $flaeche : '';
		preg_match_all( '/--wp--preset--color--([a-z0-9-]+)/', $flaeche, $treffer );
		$farben = array_filter( array_map( array( Globale_Stile::class, 'farbe' ), array_unique( $treffer[1] ) ) );
		return $farben ? array_values( $farben ) : array( Globale_Stile::farbe( 'hintergrund' ) );
	}

	/**
	 * Kontraste der Variante: Untergrund gegen Überschrift, Fließtext und Akzent (jeweils der ungünstigste Fall).
	 *
	 * @param string $variante     Variante.
	 * @param string $karten_farbe Optional abweichende Farbe der Karte („Eigene Farben“).
	 * @param string $text_farbe   Optional abweichende Schriftfarbe („Eigene Farben“).
	 * @param int    $deckkraft    Deckkraft der Karte in Prozent („Eigene Farben“).
	 * @return array<string, float>  Bezeichnung => Kontrastverhältnis.
	 */
	public static function kontraste( string $variante, string $karten_farbe = '', string $text_farbe = '', int $deckkraft = 100 ): array {
		$tokens = self::tokens( $variante, $deckkraft );
		$texte  = array(
			__( 'Überschrift', 'hundegesundheit' ) => Globale_Stile::farbe_aus_token( $tokens['text-ueberschrift'] ),
			__( 'Fließtext', 'hundegesundheit' )   => Globale_Stile::farbe_aus_token( $tokens['text-fliesstext'] ),
			__( 'Dachzeile und Umriss-Schaltfläche', 'hundegesundheit' ) => Globale_Stile::farbe_aus_token( $tokens['text-akzent'] ),
		);
		if ( self::IM_BILD === $variante ) {
			$untergruende = array( self::feld_untergrund() );
		} elseif ( self::TRANSPARENT === $variante ) {
			$untergruende = self::untergruende( $variante );
		} elseif ( self::FARBIG === $variante ) {
			$karte        = '' !== $karten_farbe ? $karten_farbe : Globale_Stile::farbe( 'textkarte' );
			$text         = '' !== $text_farbe ? $text_farbe : self::schriftfarbe();
			$texte        = array_fill_keys( array_keys( $texte ), $text );
			$untergruende = $deckkraft >= 100
				? array( $karte )
				: array_map( static fn( string $darunter ): string => self::mischen( $karte, $darunter, $deckkraft ), self::untergruende( $variante ) );
		} else {
			$untergruende = array( Globale_Stile::farbe_aus_token( $tokens['text-hintergrund'] ) );
		}
		$ergebnis = array();
		foreach ( $texte as $bezeichnung => $farbe ) {
			$werte                    = array_map( static fn( string $u ): float => Globale_Stile::kontrast( $u, $farbe ), $untergruende );
			$ergebnis[ $bezeichnung ] = $werte ? min( $werte ) : 0.0;
		}
		return $ergebnis;
	}
}
