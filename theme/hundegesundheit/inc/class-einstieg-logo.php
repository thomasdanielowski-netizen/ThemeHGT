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

	public const SCHLUESSEL = array( 'logo-id', 'logo-bild', 'logo-x', 'logo-y', 'logo-breite', 'logo-x-mobil', 'logo-y-mobil', 'logo-breite-mobil' );

	public const BREITE_MIN = 40;
	public const BREITE_MAX = 800;

	/**
	 * Aktuelle Einstellungen.
	 *
	 * @return array{an: bool, id: int, x: int, y: int, breite: int, x_mobil: int, y_mobil: int, breite_mobil: int}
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
		);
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
	 * @return bool Ob ein Logo eingetragen wurde (false: aus oder kein gültiges Bild).
	 */
	public static function eintragen( array &$daten, bool $an, int $id, int $x, int $y, int $breite, int $breite_mobil, ?int $x_mobil = null, ?int $y_mobil = null ): bool {
		foreach ( self::SCHLUESSEL as $schluessel ) {
			unset( $daten['settings']['custom']['layout']['hero'][ $schluessel ] );
		}
		$id   = $id ? $id : self::website_logo();
		$bild = self::bild_wert( $id );
		if ( ! $an || '' === $bild ) {
			return false;
		}
		$begrenzt = static fn( int $wert, int $min, int $max ): int => max( $min, min( $max, $wert ) );
		$werte    = array(
			'logo-id'           => (string) $id,
			'logo-bild'         => $bild,
			'logo-x'            => $begrenzt( $x, 0, 100 ) . '%',
			'logo-y'            => $begrenzt( $y, 0, 100 ) . '%',
			'logo-breite'       => $begrenzt( $breite, self::BREITE_MIN, self::BREITE_MAX ) . 'px',
			'logo-x-mobil'      => $begrenzt( $x_mobil ?? $x, 0, 100 ) . '%',
			'logo-y-mobil'      => $begrenzt( $y_mobil ?? $y, 0, 100 ) . '%',
			'logo-breite-mobil' => $begrenzt( $breite_mobil, self::BREITE_MIN, self::BREITE_MAX ) . 'px',
		);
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
