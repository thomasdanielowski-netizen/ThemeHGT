<?php
/**
 * Farbdienst: einzige Schreibstelle für Gestaltungsdaten außerhalb des Website-Editors.
 *
 * Datenbasis ist ausschließlich der Global-Styles-Eintrag (wp_global_styles) – derselbe, den der
 * Website-Editor bearbeitet. Es gibt keine zweite Kopie aktiver Farben oder Einstellungen.
 *
 * Konfliktschutz: Formulare übergeben die Kennung des Eintrags beim Laden. Hat sich der Eintrag
 * inzwischen geändert (z. B. im Website-Editor), wird nicht gespeichert.
 *
 * Grenze: Speichert eine Person ohne die Berechtigung „unfiltered_html“ (z. B. Website-Admins in
 * einer Multisite), entfernt WordPress alle Werte unter settings.custom. Paletten bleiben erhalten.
 *
 * @package Hundegesundheit\Theme
 */

namespace Hundegesundheit\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Lesen und Schreiben des Global-Styles-Benutzereintrags.
 */
final class Globale_Stile {

	/**
	 * Benutzereintrag laden (wird bei Bedarf angelegt).
	 *
	 * @return \WP_Post|null
	 */
	public static function eintrag(): ?\WP_Post {
		$daten = \WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), true );
		$id    = isset( $daten['ID'] ) ? (int) $daten['ID'] : 0;
		$post  = $id ? get_post( $id ) : null;
		return $post instanceof \WP_Post ? $post : null;
	}

	/**
	 * Inhalt des Benutzereintrags als Array.
	 *
	 * @return array<string, mixed>
	 */
	public static function daten(): array {
		$post  = self::eintrag();
		$daten = $post ? json_decode( $post->post_content, true ) : null;
		if ( ! is_array( $daten ) ) {
			$daten = array();
		}
		$daten['version']                     = $daten['version'] ?? \WP_Theme_JSON::LATEST_SCHEMA;
		$daten['isGlobalStylesUserThemeJSON'] = true;
		return $daten;
	}

	/**
	 * Kennung des aktuellen Stands (für den Konfliktschutz).
	 */
	public static function kennung(): string {
		$post = self::eintrag();
		return $post ? md5( $post->post_modified_gmt . '|' . $post->post_content ) : '';
	}

	/**
	 * Wann und von wem zuletzt geändert.
	 *
	 * @return array{datum: string, person: string}|null
	 */
	public static function letzte_aenderung(): ?array {
		$post = self::eintrag();
		if ( ! $post ) {
			return null;
		}
		$revisionen = wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 1 ) );
		$autor      = $revisionen ? (int) reset( $revisionen )->post_author : (int) $post->post_author;
		$person     = $autor ? get_the_author_meta( 'display_name', $autor ) : '';
		return array(
			'datum'  => get_post_modified_time( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), false, $post, true ),
			'person' => (string) $person,
		);
	}

	/**
	 * Speichert geänderte Daten, wenn sich der Eintrag seit dem Laden nicht verändert hat.
	 *
	 * @param array<string, mixed> $daten            Vollständige neue Daten.
	 * @param string               $erwartete_kennung Kennung beim Laden des Formulars.
	 * @return true|\WP_Error
	 */
	public static function speichern( array $daten, string $erwartete_kennung ) {
		$post = self::eintrag();
		if ( ! $post ) {
			return new \WP_Error( 'hgt_kein_eintrag', __( 'Die Gestaltungsdaten konnten nicht geladen werden.', 'hundegesundheit' ) );
		}
		if ( ! hash_equals( self::kennung(), $erwartete_kennung ) ) {
			return new \WP_Error( 'hgt_konflikt', __( 'Die Gestaltung wurde inzwischen an anderer Stelle geändert, zum Beispiel im Website-Editor.', 'hundegesundheit' ) );
		}
		$ergebnis = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => wp_json_encode( $daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
				)
			),
			true
		);
		if ( is_wp_error( $ergebnis ) ) {
			return $ergebnis;
		}
		wp_clean_theme_json_cache();
		return true;
	}

	/**
	 * Aktuell wirksame Theme-Palette (Benutzeranpassungen haben Vorrang).
	 *
	 * @return array<int, array{slug: string, name: string, color: string}>
	 */
	public static function palette(): array {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		return is_array( $palette ) ? $palette : array();
	}

	/**
	 * Farbwert eines Palettenslugs.
	 *
	 * @param string $slug Slug.
	 */
	public static function farbe( string $slug ): string {
		foreach ( self::palette() as $eintrag ) {
			if ( ( $eintrag['slug'] ?? '' ) === $slug ) {
				return (string) $eintrag['color'];
			}
		}
		return '';
	}

	/**
	 * Farbwert hinter einem Token wie „var(--wp--preset--color--slug)“.
	 *
	 * @param string $token Token.
	 */
	public static function farbe_aus_token( string $token ): string {
		return preg_match( '/--wp--preset--color--([a-z0-9-]+)/', $token, $t ) ? self::farbe( $t[1] ) : '';
	}

	/**
	 * Setzt einen Palettenwert in den Daten. Die Theme-Palette wird dabei vollständig übernommen,
	 * weil eine Benutzerpalette die Theme-Palette ersetzt.
	 *
	 * @param array<string, mixed> $daten Daten (wird verändert).
	 * @param string               $slug  Slug.
	 * @param string               $farbe Farbwert (#rrggbb).
	 */
	public static function palette_setzen( array &$daten, string $slug, string $farbe ): void {
		$palette  = $daten['settings']['color']['palette']['theme'] ?? self::palette();
		$gefunden = false;
		foreach ( $palette as &$eintrag ) {
			if ( ( $eintrag['slug'] ?? '' ) === $slug ) {
				$eintrag['color'] = $farbe;
				$gefunden         = true;
			}
		}
		unset( $eintrag );
		if ( ! $gefunden ) {
			// Fehlt der Eintrag (z. B. neue Farbe in einer älteren gespeicherten Palette), Name aus der Vorlage.
			$vorlagen = array_merge( self::palette(), (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ), array( 'origin' => 'base' ) ) );
			$name     = $slug;
			foreach ( $vorlagen as $eintrag ) {
				if ( ( $eintrag['slug'] ?? '' ) === $slug ) {
					$name = (string) ( $eintrag['name'] ?? $slug );
					break;
				}
			}
			$palette[] = array(
				'slug'  => $slug,
				'name'  => $name,
				'color' => $farbe,
			);
		}
		$daten['settings']['color']['palette']['theme'] = array_values( $palette );
	}

	/**
	 * Kontrastverhältnis zweier Hex-Farben nach WCAG.
	 *
	 * @param string $a Farbe 1.
	 * @param string $b Farbe 2.
	 */
	public static function kontrast( string $a, string $b ): float {
		$la = self::leuchtdichte( $a );
		$lb = self::leuchtdichte( $b );
		if ( null === $la || null === $lb ) {
			return 0.0;
		}
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Relative Leuchtdichte einer Hex-Farbe.
	 *
	 * @param string $hex Farbe.
	 */
	private static function leuchtdichte( string $hex ): ?float {
		$hex = ltrim( trim( $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return null;
		}
		$kanal = static function ( string $teil ): float {
			$wert = hexdec( $teil ) / 255;
			return $wert <= 0.04045 ? $wert / 12.92 : ( ( $wert + 0.055 ) / 1.055 ) ** 2.4;
		};
		return 0.2126 * $kanal( substr( $hex, 0, 2 ) ) + 0.7152 * $kanal( substr( $hex, 2, 2 ) ) + 0.0722 * $kanal( substr( $hex, 4, 2 ) );
	}
}
