<?php
/**
 * Logo im Einstieg: ein Bild aus der Mediathek (Voreinstellung: Website-Logo) frei positioniert und skaliert
 * auf dem Hintergrund des Einstiegs – auf der Fläche des Designs ebenso wie auf einem Foto.
 *
 * Gespeichert als Tokens unter settings.custom.layout.hero (logo-*). Das CSS zeigt das Bild als Hintergrund
 * einer eigenen Ebene (::after) über Fläche und Foto, aber unter der Textkarte; die Karte bleibt immer lesbar.
 * Das Logo ist Schmuck (der Name der Website steht im Kopfbereich) und wird nicht vorgelesen.
 * Beim Designwechsel bleibt es erhalten.
 *
 * @package Hundegesundheit\Theme
 */

namespace Hundegesundheit\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Logo im Einstieg.
 */
final class Einstieg_Logo {

	public const SCHLUESSEL = array( 'logo-id', 'logo-bild', 'logo-x', 'logo-y', 'logo-breite', 'logo-x-mobil', 'logo-y-mobil', 'logo-breite-mobil', 'logo-modus', 'logo-kreis-anteil', 'logo-oben', 'logo-unten', 'logo-links', 'logo-rechts', 'logo-box-breite', 'logo-box-hoehe', 'logo-lage', 'logo-groesse' );

	/** Tokens, die nur „Mittig im Kreis“ setzt. */
	private const KREIS_SCHLUESSEL = array( 'logo-oben', 'logo-unten', 'logo-links', 'logo-rechts', 'logo-box-breite', 'logo-box-hoehe', 'logo-lage', 'logo-groesse' );

	public const FREI  = 'frei';
	public const KREIS = 'kreis';

	public const BREITE_MIN = 40;
	public const BREITE_MAX = 800;

	/**
	 * Aktuelle Einstellungen.
	 *
	 * @return array{an: bool, id: int, x: int, y: int, breite: int, x_mobil: int, y_mobil: int, breite_mobil: int, modus: string, kreis_anteil: int}
	 */
	public static function aktuell(): array {
		$hero = (array) wp_get_global_settings( array( 'custom', 'layout', 'hero' ) );
		$zahl = static fn( string $schluessel, int $standard ): int => isset( $hero[ $schluessel ] ) && is_numeric( preg_replace( '/(px|%)$/', '', (string) $hero[ $schluessel ] ) )
			? (int) preg_replace( '/(px|%)$/', '', (string) $hero[ $schluessel ] )
			: $standard;
		$id   = $zahl( 'logo-id', 0 );
		$x    = $zahl( 'logo-x', 100 );
		$y    = $zahl( 'logo-y', 0 );
		return array(
			'an'           => $id > 0 && 'none' !== ( $hero['logo-bild'] ?? 'none' ),
			'id'           => $id,
			'x'            => $x,
			'y'            => $y,
			'breite'       => $zahl( 'logo-breite', 220 ),
			// Ohne eigene Handy-Position gilt die Desktop-Position.
			'x_mobil'      => $zahl( 'logo-x-mobil', $x ),
			'y_mobil'      => $zahl( 'logo-y-mobil', $y ),
			'breite_mobil' => $zahl( 'logo-breite-mobil', 120 ),
			'modus'        => self::KREIS === ( $hero['logo-modus'] ?? '' ) && self::kreis_verfuegbar() ? self::KREIS : self::FREI,
			'kreis_anteil' => $zahl( 'logo-kreis-anteil', 70 ),
		);
	}

	/**
	 * Hat das aktive Design einen Kreis im Einstieg (Tokens kreis-x, kreis-y, kreis-radius)?
	 *
	 * @param array<string, mixed>|null $hero Einstieg-Tokens; Standard: die wirksamen Werte.
	 */
	public static function kreis_verfuegbar( ?array $hero = null ): bool {
		$hero = $hero ?? (array) wp_get_global_settings( array( 'custom', 'layout', 'hero' ) );
		return ! empty( $hero['kreis-radius'] ) && ! empty( $hero['kreis-x'] ) && ! empty( $hero['kreis-y'] );
	}

	/**
	 * Tokens für „Mittig im Kreis“: eine quadratische Box um den Kreismittelpunkt, das Bild darin eingepasst.
	 * Kreis und Logo nutzen dieselben Werte und wachsen gemeinsam mit der Fensterbreite.
	 *
	 * @param int $anteil Größe des Logos in Prozent des Kreisdurchmessers.
	 * @return array<string, string>
	 */
	public static function kreis_tokens( int $anteil ): array {
		$k      = static fn( string $n ): string => 'var(--wp--custom--layout--hero--kreis-' . $n . ')';
		$faktor = number_format( max( 20, min( 100, $anteil ) ) / 100, 2, '.', '' );
		return array(
			'logo-oben'       => 'calc(' . $k( 'y' ) . ' - ' . $k( 'radius' ) . ' * ' . $faktor . ')',
			'logo-links'      => 'calc(' . $k( 'x' ) . ' - ' . $k( 'radius' ) . ' * ' . $faktor . ')',
			'logo-unten'      => 'auto',
			'logo-rechts'     => 'auto',
			'logo-box-breite' => 'calc(' . $k( 'radius' ) . ' * 2 * ' . $faktor . ')',
			'logo-box-hoehe'  => 'calc(' . $k( 'radius' ) . ' * 2 * ' . $faktor . ')',
			'logo-lage'       => 'center',
			'logo-groesse'    => 'contain',
		);
	}

	/**
	 * Logo-Tokens für ein anderes Design anpassen: ohne Kreis im Ziel wird „Mittig im Kreis“ zu „Frei“.
	 *
	 * @param array<string, string> $logo Logo-Tokens.
	 * @param array<string, mixed>  $hero Einstieg-Tokens des Zieldesigns.
	 * @return array<string, string>
	 */
	public static function fuer_design( array $logo, array $hero ): array {
		if ( self::KREIS === ( $logo['logo-modus'] ?? '' ) && ! self::kreis_verfuegbar( $hero ) ) {
			$logo               = array_diff_key( $logo, array_flip( self::KREIS_SCHLUESSEL ) );
			$logo['logo-modus'] = self::FREI;
		}
		return $logo;
	}

	/**
	 * Voreingestelltes Bild: das Website-Logo (falls vorhanden).
	 */
	public static function website_logo(): int {
		$id = (int) get_option( 'site_logo' );
		if ( ! $id ) {
			$id = (int) get_theme_mod( 'custom_logo' );
		}
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/**
	 * CSS-Wert für das Bild; leer, wenn die ID kein Bild ist.
	 *
	 * @param int $id Anhang.
	 */
	public static function bild_wert( int $id ): string {
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			return '';
		}
		$url = esc_url_raw( (string) wp_get_attachment_image_url( $id, 'full' ) );
		if ( '' === $url ) {
			return '';
		}
		// Zeichen, die einen CSS-Wert beenden könnten, kodieren.
		$url = str_replace( array( '"', "'", '(', ')', '\\', ' ' ), array( '%22', '%27', '%28', '%29', '%5C', '%20' ), $url );
		return 'url("' . $url . '")';
	}

	/**
	 * Einstellungen in Global-Styles-Daten eintragen.
	 *
	 * @param array<string, mixed> $daten        Daten (wird verändert).
	 * @param bool                 $an           Logo anzeigen.
	 * @param int                  $id           Bild (0 = Website-Logo).
	 * @param int                  $x            Waagerechte Position in Prozent (0 = links, 100 = rechts).
	 * @param int                  $y            Senkrechte Position in Prozent (0 = oben, 100 = unten).
	 * @param int                  $breite       Breite in Pixeln (ab Tablet quer).
	 * @param int                  $breite_mobil Breite in Pixeln auf schmalen Bildschirmen (unter 900 px).
	 * @param int|null             $x_mobil      Waagerechte Position auf schmalen Bildschirmen (Standard: wie Desktop).
	 * @param int|null             $y_mobil      Senkrechte Position auf schmalen Bildschirmen (Standard: wie Desktop).
	 * @param string               $modus        Desktop: „frei“ oder „kreis“ (mittig im Kreis des Designs).
	 * @param int                  $kreis_anteil Größe im Kreis in Prozent des Durchmessers.
	 * @return bool Ob ein Logo eingetragen wurde (false: aus oder kein gültiges Bild).
	 */
	public static function eintragen( array &$daten, bool $an, int $id, int $x, int $y, int $breite, int $breite_mobil, ?int $x_mobil = null, ?int $y_mobil = null, string $modus = self::FREI, int $kreis_anteil = 70 ): bool {
		foreach ( self::SCHLUESSEL as $schluessel ) {
			unset( $daten['settings']['custom']['layout']['hero'][ $schluessel ] );
		}
		$id   = $id ? $id : self::website_logo();
		$bild = self::bild_wert( $id );
		if ( ! $an || '' === $bild ) {
			return false;
		}
		$begrenzt   = static fn( int $wert, int $min, int $max ): int => max( $min, min( $max, $wert ) );
		$werte      = array(
			'logo-id'           => (string) $id,
			'logo-bild'         => $bild,
			'logo-x'            => $begrenzt( $x, 0, 100 ) . '%',
			'logo-y'            => $begrenzt( $y, 0, 100 ) . '%',
			'logo-breite'       => $begrenzt( $breite, self::BREITE_MIN, self::BREITE_MAX ) . 'px',
			'logo-x-mobil'      => $begrenzt( $x_mobil ?? $x, 0, 100 ) . '%',
			'logo-y-mobil'      => $begrenzt( $y_mobil ?? $y, 0, 100 ) . '%',
			'logo-breite-mobil' => $begrenzt( $breite_mobil, self::BREITE_MIN, self::BREITE_MAX ) . 'px',
		);
		$kreis_hero = array_merge(
			Textkarte::design_werte( Farbgedaechtnis::design_von( $daten ) ),
			(array) ( $daten['settings']['custom']['layout']['hero'] ?? array() )
		);
		if ( self::KREIS === $modus && self::kreis_verfuegbar( $kreis_hero ) ) {
			$werte['logo-modus']        = self::KREIS;
			$werte['logo-kreis-anteil'] = (string) max( 20, min( 100, $kreis_anteil ) );
			$werte                      = array_merge( $werte, self::kreis_tokens( $kreis_anteil ) );
		} else {
			$werte['logo-modus'] = self::FREI;
		}
		foreach ( $werte as $schluessel => $wert ) {
			$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $wert;
		}
		return true;
	}

	/**
	 * Logo-Tokens aus Daten lesen (zum Übernehmen beim Designwechsel).
	 *
	 * @param array<string, mixed> $daten Daten.
	 * @return array<string, string>
	 */
	public static function aus_daten( array $daten ): array {
		$hero = (array) ( $daten['settings']['custom']['layout']['hero'] ?? array() );
		return array_intersect_key( $hero, array_flip( self::SCHLUESSEL ) );
	}
}
