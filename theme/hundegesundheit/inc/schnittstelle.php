<?php
/**
 * Schnittstelle für den Einrichtungsassistenten des Plugins (oder anderer Erweiterungen).
 *
 * Alle Änderungen laufen über den Farbdienst (globale Stile, Konfliktschutz). Ist ein anderes Theme
 * aktiv, gibt es diese Filter nicht und der Assistent blendet die Gestaltungsschritte aus.
 *
 * Filter:
 * - hgt_designs: Liste der Designs (Stilvariationen) mit aktivem Design.
 * - hgt_design_anwenden: Design wählen ( $ergebnis, $slug, $kennung, $gespeicherte_farben = false ) → true|WP_Error.
 *   Mit $gespeicherte_farben werden die zuletzt für dieses Design angepassten Farben übernommen; gibt es keine
 *   und hat das neue Design dieselbe Farbvorlage wie das bisherige, die aktuell angepassten Farben.
 * - hgt_gespeicherte_farben_wiederherstellen: Farbgedächtnis des aktiven Designs übernehmen ( $ergebnis, $kennung ).
 * - hgt_farben: wichtigste Farben mit aktuellem Wert, Vorlagenwert und Kennung.
 * - hgt_farben_speichern: Farben speichern ( $ergebnis, $farben, $kennung ) → true|WP_Error.
 * - hgt_farben_zuruecksetzen: Vorlagenfarben wiederherstellen ( $ergebnis, $kennung ) → true|WP_Error.
 * - hgt_farb_hinweise: Kontrastwarnungen für eine Farbauswahl ( $hinweise, $farben ) → string[].
 *
 * @package Hundegesundheit\Theme
 */

use Hundegesundheit\Theme\Farbgedaechtnis;
use Hundegesundheit\Theme\Globale_Stile;

defined( 'ABSPATH' ) || exit;

/**
 * Farben, die im Assistenten und unter „Design & Farben“ einfach änderbar sind.
 *
 * @return array<string, string> Slug => Beschriftung.
 */
function hgt_einfache_farben(): array {
	return array(
		'primaer'        => __( 'Hauptfarbe (Schaltflächen, Links)', 'hundegesundheit' ),
		'primaer-hover'  => __( 'Hauptfarbe bei Berührung', 'hundegesundheit' ),
		'akzent'         => __( 'Akzentfarbe (Linien, Haken)', 'hundegesundheit' ),
		'flaeche-akzent' => __( 'Akzentfläche (z. B. hinter dem Einstieg)', 'hundegesundheit' ),
		'flaeche'        => __( 'Helle Abschnittsfläche', 'hundegesundheit' ),
	);
}

/**
 * Designs = Stilvariationen des Themes.
 *
 * @param array<int, array<string, mixed>> $liste Bisherige Liste.
 * @return array<int, array<string, mixed>>
 */
function hgt_designs( $liste ) {
	$aktiv = Farbgedaechtnis::design_von( Globale_Stile::daten() );
	foreach ( WP_Theme_JSON_Resolver::get_style_variations() as $variation ) {
		$slug = (string) ( $variation['settings']['custom']['design'] ?? sanitize_title( $variation['title'] ?? '' ) );
		if ( '' === $slug ) {
			continue;
		}
		$liste[] = array(
			'slug'                => $slug,
			'titel'               => (string) ( $variation['title'] ?? $slug ),
			'beschreibung'        => (string) ( $variation['description'] ?? '' ),
			'aktiv'               => $slug === $aktiv,
			// Zuletzt angepasste Farben dieses Designs (Farbgedächtnis), Slug => Farbe.
			'gespeicherte_farben' => Farbgedaechtnis::gespeichert( $slug ),
		);
	}
	return $liste;
}
add_filter( 'hgt_designs', 'hgt_designs' );

/**
 * Design anwenden: Einstellungen und Stile der Variation übernehmen (wie im Website-Editor).
 *
 * @param mixed  $ergebnis           Vorheriges Ergebnis.
 * @param string $slug               Design.
 * @param string $kennung            Kennung beim Laden des Formulars.
 * @param bool   $gespeicherte_farben Farbgedächtnis des Designs übernehmen.
 * @return true|WP_Error
 */
function hgt_design_anwenden( $ergebnis, $slug, $kennung, $gespeicherte_farben = false ) {
	foreach ( WP_Theme_JSON_Resolver::get_style_variations() as $variation ) {
		if ( ( $variation['settings']['custom']['design'] ?? '' ) !== $slug ) {
			continue;
		}
		$daten       = Globale_Stile::daten();
		$eigenes_css = hgt_eigenes_css( (array) ( $daten['styles'] ?? array() ) );
		$logo        = \Hundegesundheit\Theme\Einstieg_Logo::aus_daten( $daten );
		// Designs mit derselben Farbvorlage (z. B. Klar und Klar Panorama): angepasste Farben mitnehmen.
		$bisher            = Farbgedaechtnis::design_von( $daten );
		$gleiche_vorlage   = Farbgedaechtnis::vorlage( $bisher ) === Farbgedaechtnis::vorlage( (string) $slug );
		$aktuelle_farben   = $gleiche_vorlage ? Farbgedaechtnis::abweichungen( $daten, $bisher ) : array();
		$daten['title']    = (string) ( $variation['title'] ?? '' );
		$daten['settings'] = (array) ( $variation['settings'] ?? array() );
		$daten['styles']   = array_replace_recursive( (array) ( $variation['styles'] ?? array() ), $eigenes_css );
		// Das Logo im Einstieg gehört zur Website, nicht zum Design: beim Wechsel übernehmen.
		$logo = \Hundegesundheit\Theme\Einstieg_Logo::fuer_design( $logo, (array) ( $daten['settings']['custom']['layout']['hero'] ?? array() ) );
		foreach ( $logo as $schluessel => $wert ) {
			$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $wert;
		}
		if ( $gespeicherte_farben && ! Farbgedaechtnis::eintragen( $daten, (string) $slug ) && $aktuelle_farben ) {
			Farbgedaechtnis::eintragen( $daten, (string) $slug, $aktuelle_farben );
		}
		return Globale_Stile::speichern( $daten, (string) $kennung );
	}
	return new WP_Error( 'hgt_unbekanntes_design', __( 'Dieses Design gibt es nicht.', 'hundegesundheit' ) );
}
add_filter( 'hgt_design_anwenden', 'hgt_design_anwenden', 10, 4 );

/**
 * Eigenes CSS aus dem Website-Editor („Zusätzliches CSS“ global und je Blocktyp). Es gehört zur Website,
 * nicht zum Design, und bleibt beim Designwechsel erhalten.
 *
 * @param array<string, mixed> $stile styles-Teil der globalen Stile.
 * @return array<string, mixed> Nur die CSS-Angaben, in derselben Struktur.
 */
function hgt_eigenes_css( array $stile ): array {
	$css = array();
	if ( isset( $stile['css'] ) && '' !== trim( (string) $stile['css'] ) ) {
		$css['css'] = (string) $stile['css'];
	}
	foreach ( (array) ( $stile['blocks'] ?? array() ) as $block => $angaben ) {
		if ( is_array( $angaben ) && isset( $angaben['css'] ) && '' !== trim( (string) $angaben['css'] ) ) {
			$css['blocks'][ $block ]['css'] = (string) $angaben['css'];
		}
	}
	return $css;
}

/**
 * Gespeicherte Farben des aktiven Designs wiederherstellen.
 *
 * @param mixed  $ergebnis Vorheriges Ergebnis.
 * @param string $kennung  Kennung beim Laden.
 * @return true|WP_Error
 */
function hgt_gespeicherte_farben_wiederherstellen( $ergebnis, $kennung ) {
	$daten = Globale_Stile::daten();
	if ( ! Farbgedaechtnis::eintragen( $daten, Farbgedaechtnis::design_von( $daten ) ) ) {
		return new WP_Error( 'hgt_keine_gespeicherten_farben', __( 'Für dieses Design sind keine Farben gespeichert.', 'hundegesundheit' ) );
	}
	return Globale_Stile::speichern( $daten, (string) $kennung );
}
add_filter( 'hgt_gespeicherte_farben_wiederherstellen', 'hgt_gespeicherte_farben_wiederherstellen', 10, 2 );

/**
 * Aktuelle und Vorlagenwerte der einfachen Farben.
 *
 * @return array{kennung: string, farben: array<string, array{name: string, farbe: string, vorlage: string}>}
 */
function hgt_farben(): array {
	$vorlage = Farbgedaechtnis::vorlage( Farbgedaechtnis::design_von( Globale_Stile::daten() ) );
	$farben  = array();
	foreach ( hgt_einfache_farben() as $slug => $name ) {
		$farben[ $slug ] = array(
			'name'    => $name,
			'farbe'   => Globale_Stile::farbe( $slug ),
			'vorlage' => (string) ( $vorlage[ $slug ] ?? '' ),
		);
	}
	return array(
		'kennung' => Globale_Stile::kennung(),
		'farben'  => $farben,
	);
}
add_filter( 'hgt_farben', 'hgt_farben' );

/**
 * Farben speichern (nur bekannte Slugs, nur gültige Hex-Werte).
 *
 * @param mixed                 $ergebnis Vorheriges Ergebnis.
 * @param array<string, string> $farben   Slug => Farbe.
 * @param string                $kennung  Kennung beim Laden.
 * @return true|WP_Error
 */
function hgt_farben_speichern( $ergebnis, $farben, $kennung ) {
	$daten     = Globale_Stile::daten();
	$geaendert = false;
	foreach ( (array) $farben as $slug => $farbe ) {
		$farbe = sanitize_hex_color( (string) $farbe );
		if ( ! $farbe || ! array_key_exists( $slug, hgt_einfache_farben() ) || strtolower( $farbe ) === strtolower( Globale_Stile::farbe( $slug ) ) ) {
			continue;
		}
		Globale_Stile::palette_setzen( $daten, (string) $slug, $farbe );
		$geaendert = true;
	}
	return $geaendert ? Globale_Stile::speichern( $daten, (string) $kennung ) : true;
}
add_filter( 'hgt_farben_speichern', 'hgt_farben_speichern', 10, 3 );

/**
 * Vorlagenfarben des aktiven Designs wiederherstellen (andere Anpassungen bleiben).
 *
 * @param mixed  $ergebnis Vorheriges Ergebnis.
 * @param string $kennung  Kennung beim Laden.
 * @return true|WP_Error
 */
function hgt_farben_zuruecksetzen( $ergebnis, $kennung ) {
	$daten   = Globale_Stile::daten();
	$vorlage = Farbgedaechtnis::vorlage( Farbgedaechtnis::design_von( $daten ) );
	$palette = $daten['settings']['color']['palette']['theme'] ?? null;
	if ( is_array( $palette ) && $palette ) {
		// Palette des Designs (Variation) bleibt bestehen, nur die Werte gehen auf die Vorlage zurück.
		foreach ( $palette as &$eintrag ) {
			$slug = (string) ( $eintrag['slug'] ?? '' );
			if ( isset( $vorlage[ $slug ] ) ) {
				$eintrag['color'] = $vorlage[ $slug ];
			}
		}
		unset( $eintrag );
		$daten['settings']['color']['palette']['theme'] = $palette;
	}
	return Globale_Stile::speichern( $daten, (string) $kennung );
}
add_filter( 'hgt_farben_zuruecksetzen', 'hgt_farben_zuruecksetzen', 10, 2 );

/**
 * Kontrastwarnungen für eine Farbauswahl (fehlende Werte: aktuelle Palette).
 *
 * @param string[]              $hinweise Bisherige Hinweise.
 * @param array<string, string> $farben   Slug => Farbe.
 * @return string[]
 */
function hgt_farb_hinweise( $hinweise, $farben ) {
	$wert   = static function ( string $slug ) use ( $farben ): string {
		$farbe = (string) ( $farben[ $slug ] ?? '' );
		return '' !== $farbe ? $farbe : Globale_Stile::farbe( $slug );
	};
	$pruefe = array(
		array( 'primaer', 'schaltflaeche-text', 4.5, __( 'Schrift auf Schaltflächen', 'hundegesundheit' ) ),
		array( 'primaer', 'hintergrund', 4.5, __( 'Links auf hellem Hintergrund', 'hundegesundheit' ) ),
		array( 'primaer-hover', 'schaltflaeche-text', 4.5, __( 'Schaltflächen bei Berührung', 'hundegesundheit' ) ),
		array( 'flaeche-akzent', 'ueberschrift', 4.5, __( 'Überschriften auf der Akzentfläche', 'hundegesundheit' ) ),
		array( 'flaeche', 'text', 4.5, __( 'Text auf der Abschnittsfläche', 'hundegesundheit' ) ),
		array( 'akzent', 'hintergrund', 3.0, __( 'Akzentlinien und Haken', 'hundegesundheit' ) ),
	);
	foreach ( $pruefe as [ $a, $b, $mindestens, $text ] ) {
		$verhaeltnis = Globale_Stile::kontrast( $wert( $a ), $wert( $b ) );
		if ( $verhaeltnis > 0 && $verhaeltnis < $mindestens ) {
			$hinweise[] = sprintf(
				/* translators: 1: Bereich, 2: Kontrast, 3: Mindestwert */
				__( '%1$s: Kontrast %2$s : 1 (mindestens %3$s : 1 empfohlen).', 'hundegesundheit' ),
				$text,
				number_format_i18n( $verhaeltnis, 2 ),
				number_format_i18n( $mindestens, 1 )
			);
		}
	}
	return $hinweise;
}
add_filter( 'hgt_farb_hinweise', 'hgt_farb_hinweise', 10, 2 );
