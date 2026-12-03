<?php
/**
 * Farbgedächtnis je Design.
 *
 * Wer ein Design verlässt, verliert seine angepassten Farben nicht: Beim Wechsel wird ein
 * Schnappschuss der Abweichungen von den Vorlagenfarben des verlassenen Designs gespeichert
 * (Option hgt_farbgedaechtnis). Das gilt für jeden Wechsel, auch im Website-Editor, weil der
 * Schnappschuss beim Speichern des Global-Styles-Eintrags entsteht.
 *
 * Der Schnappschuss ist nie eine aktive Einstellung: Aktiv ist ausschließlich der
 * Global-Styles-Eintrag. Gespeicherte Farben werden nur auf ausdrücklichen Wunsch übernommen
 * (Checkbox beim Wechsel oder „Gespeicherte Farben wiederherstellen“).
 *
 * @package Hundegesundheit\Theme
 */

namespace Hundegesundheit\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Schnappschüsse angepasster Farben je Design.
 */
final class Farbgedaechtnis {

	public const OPTION   = 'hgt_farbgedaechtnis';
	public const STANDARD = 'klar';

	/**
	 * Hooks.
	 */
	public static function registrieren(): void {
		add_action( 'post_updated', array( self::class, 'beim_speichern' ), 10, 3 );
	}

	/**
	 * Design, das in Global-Styles-Daten eingetragen ist (ohne Eintrag: Grunddesign des Themes).
	 *
	 * @param array<string, mixed> $daten Daten.
	 */
	public static function design_von( array $daten ): string {
		$design = $daten['settings']['custom']['design'] ?? '';
		return is_string( $design ) && '' !== $design ? sanitize_key( $design ) : self::STANDARD;
	}

	/**
	 * Vorlagenfarben eines Designs (Slug => Farbe).
	 *
	 * @param string $design Design.
	 * @return array<string, string>
	 */
	public static function vorlage( string $design ): array {
		$liste = null;
		foreach ( \WP_Theme_JSON_Resolver::get_style_variations() as $variation ) {
			if ( ( $variation['settings']['custom']['design'] ?? '' ) === $design ) {
				$palette = $variation['settings']['color']['palette'] ?? null;
				if ( is_array( $palette ) ) {
					$liste = $palette['theme'] ?? ( array_is_list( $palette ) ? $palette : null );
				}
				break;
			}
		}
		if ( ! is_array( $liste ) ) {
			$liste = (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ), array( 'origin' => 'base' ) );
		}
		$farben = array();
		foreach ( $liste as $eintrag ) {
			if ( isset( $eintrag['slug'], $eintrag['color'] ) ) {
				$farben[ (string) $eintrag['slug'] ] = (string) $eintrag['color'];
			}
		}
		return $farben;
	}

	/**
	 * Abweichungen der Benutzerpalette von den Vorlagenfarben eines Designs.
	 *
	 * @param array<string, mixed> $daten  Global-Styles-Daten.
	 * @param string               $design Design.
	 * @return array<string, string>
	 */
	public static function abweichungen( array $daten, string $design ): array {
		$palette = $daten['settings']['color']['palette']['theme'] ?? array();
		if ( ! is_array( $palette ) || ! $palette ) {
			return array();
		}
		$vorlage  = self::vorlage( $design );
		$ergebnis = array();
		foreach ( $palette as $eintrag ) {
			$slug  = (string) ( $eintrag['slug'] ?? '' );
			$farbe = (string) ( $eintrag['color'] ?? '' );
			if ( isset( $vorlage[ $slug ] ) && '' !== $farbe && strtolower( $farbe ) !== strtolower( $vorlage[ $slug ] ) ) {
				$ergebnis[ $slug ] = $farbe;
			}
		}
		return $ergebnis;
	}

	/**
	 * Gespeicherte Farben eines Designs.
	 *
	 * @param string $design Design.
	 * @return array<string, string>
	 */
	public static function gespeichert( string $design ): array {
		$alle = get_option( self::OPTION, array() );
		return is_array( $alle ) && isset( $alle[ $design ] ) && is_array( $alle[ $design ] ) ? $alle[ $design ] : array();
	}

	/**
	 * Schnappschuss ablegen (leer: Eintrag entfernen).
	 *
	 * @param string                $design Design.
	 * @param array<string, string> $farben Slug => Farbe.
	 */
	public static function merken( string $design, array $farben ): void {
		$alle = get_option( self::OPTION, array() );
		$alle = is_array( $alle ) ? $alle : array();
		if ( $farben ) {
			$alle[ $design ] = $farben;
		} else {
			unset( $alle[ $design ] );
		}
		update_option( self::OPTION, $alle, false );
	}

	/**
	 * Gespeicherte Farben in Daten eintragen, die bereits auf das Design gesetzt sind.
	 *
	 * @param array<string, mixed>       $daten  Daten (wird verändert).
	 * @param string                     $design Design.
	 * @param array<string, string>|null $farben Statt des Schnappschusses diese Farben eintragen.
	 * @return bool Ob etwas eingetragen wurde.
	 */
	public static function eintragen( array &$daten, string $design, ?array $farben = null ): bool {
		$gespeichert = null === $farben ? self::gespeichert( $design ) : $farben;
		if ( ! $gespeichert ) {
			return false;
		}
		$palette = $daten['settings']['color']['palette']['theme'] ?? null;
		if ( ! is_array( $palette ) || ! $palette ) {
			// Design ohne eigene Palette (Grunddesign): vollständige Vorlage übernehmen.
			$palette = array();
			foreach ( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ), array( 'origin' => 'base' ) ) as $eintrag ) {
				$palette[] = $eintrag;
			}
		}
		foreach ( $palette as &$eintrag ) {
			$slug = (string) ( $eintrag['slug'] ?? '' );
			if ( isset( $gespeichert[ $slug ] ) ) {
				$eintrag['color'] = $gespeichert[ $slug ];
			}
		}
		unset( $eintrag );
		$daten['settings']['color']['palette']['theme'] = array_values( $palette );
		return true;
	}

	/**
	 * Bietet die Seite „Design & Farben“ das Wiederherstellen an? (Gespeicherte Farben vorhanden
	 * und nicht bereits aktiv.)
	 */
	public static function wiederherstellen_moeglich(): bool {
		$daten       = Globale_Stile::daten();
		$design      = self::design_von( $daten );
		$gespeichert = self::gespeichert( $design );
		return $gespeichert && self::abweichungen( $daten, $design ) !== $gespeichert;
	}

	/**
	 * Beim Speichern des Global-Styles-Eintrags (Farbdienst, Assistent oder Website-Editor):
	 * Wechselt das Design, werden die Farbanpassungen des verlassenen Designs gesichert.
	 *
	 * @param int      $post_id Beitrag.
	 * @param \WP_Post $nachher Neuer Stand.
	 * @param \WP_Post $vorher  Alter Stand.
	 */
	public static function beim_speichern( $post_id, $nachher, $vorher ): void {
		if ( ! $nachher instanceof \WP_Post || 'wp_global_styles' !== $nachher->post_type || ! $vorher instanceof \WP_Post ) {
			return;
		}
		$alt = json_decode( $vorher->post_content, true );
		$neu = json_decode( $nachher->post_content, true );
		$alt = is_array( $alt ) ? $alt : array();
		$neu = is_array( $neu ) ? $neu : array();

		$altes_design = self::design_von( $alt );
		if ( self::design_von( $neu ) === $altes_design ) {
			return;
		}
		// Ohne Anpassungen bleibt ein früherer Schnappschuss erhalten (er ist nur ein Angebot).
		$abweichungen = self::abweichungen( $alt, $altes_design );
		if ( $abweichungen ) {
			self::merken( $altes_design, $abweichungen );
		}
	}
}
