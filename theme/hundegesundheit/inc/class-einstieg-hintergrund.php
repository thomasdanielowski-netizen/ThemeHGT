<?php
/**
 * Hintergrund des Einstiegs: Fläche des Designs oder das Einstiegsfoto über den ganzen Bereich.
 *
 * Wie die Textkarte ein Satz von Layout-Tokens unter settings.custom.layout.hero. Bei „Foto“ wird das
 * Foto des Einstiegs (Cover-Block der Seite) absolut über den ganzen Einstieg gelegt; die Karte liegt darauf.
 * „Wie im Design“ stellt die Werte des aktiven Designs wieder her. Inhalte werden nicht verändert.
 *
 * @package Hundegesundheit\Theme
 */

namespace Hundegesundheit\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Einstieg mit Fläche oder Foto als Hintergrund.
 */
final class Einstieg_Hintergrund {

	public const DESIGN = 'design';
	public const FOTO   = 'foto';

	/**
	 * Tokens, die diese Einstellung setzt; bei „Wie im Design“ gelten wieder die Werte des Designs.
	 */
	private const SCHLUESSEL = array(
		'einstieg-hintergrund',
		'bild-hintergrund',
		'bild-anzeige',
		'bild-position',
		'bild-inset',
		'bild-radius',
		'mobil-bild-radius',
		'bild-bis-rand',
		'bild-bis-rand-links',
		'mobil-bild-bis-rand',
		'abstand-oben',
		'abstand-unten',
		'mobil-abstand-oben',
		'bild-verhaeltnis',
		'mobil-bild-verhaeltnis',
	);

	/**
	 * Beschriftungen.
	 *
	 * @return array<string, array{titel: string, beschreibung: string}>
	 */
	public static function wahlen(): array {
		return array(
			self::DESIGN => array(
				'titel'        => __( 'Wie im Design', 'hundegesundheit' ),
				'beschreibung' => __( 'Fläche und Foto so angeordnet, wie das gewählte Design es vorsieht.', 'hundegesundheit' ),
			),
			self::FOTO   => array(
				'titel'        => __( 'Foto als Hintergrund', 'hundegesundheit' ),
				'beschreibung' => __( 'Das Foto des Einstiegs füllt den ganzen Bereich, die Karte liegt darauf. Das Foto wählen Sie auf der Startseite im Abschnitt „Einstieg“.', 'hundegesundheit' ),
			),
		);
	}

	/**
	 * Aktuelle Wahl.
	 */
	public static function aktuell(): string {
		$wert = wp_get_global_settings( array( 'custom', 'layout', 'hero', 'einstieg-hintergrund' ) );
		return self::FOTO === $wert ? self::FOTO : self::DESIGN;
	}

	/**
	 * Tokens der Wahl „Foto“.
	 *
	 * @param array<string, string> $design Einstieg-Tokens des aktiven Designs.
	 * @return array<string, string>
	 */
	public static function foto_tokens( array $design ): array {
		$null   = static fn( $wert ): bool => in_array( trim( (string) $wert ), array( '', '0', '0px', '0rem' ), true );
		$tokens = array(
			'einstieg-hintergrund'   => self::FOTO,
			'bild-hintergrund'       => '1',
			'bild-anzeige'           => 'flex',
			'bild-position'          => 'absolute',
			'bild-inset'             => '0',
			'bild-radius'            => '0',
			'mobil-bild-radius'      => '0',
			'bild-bis-rand'          => '0',
			'bild-bis-rand-links'    => '0',
			'mobil-bild-bis-rand'    => '0',
			// Ohne Seitenverhältnis füllt das Foto den Einstieg in voller Höhe (inset: 0).
			'bild-verhaeltnis'       => 'auto',
			'mobil-bild-verhaeltnis' => 'auto',
		);
		// Designs, deren Foto direkt unter dem Kopf beginnt, brauchen Luft über und unter der Karte.
		if ( $null( $design['abstand-oben'] ?? 'x' ) ) {
			$tokens['abstand-oben']  = 'clamp(4rem, 10vw, 9rem)';
			$tokens['abstand-unten'] = 'clamp(2rem, 4vw, 4rem)';
		}
		if ( $null( $design['mobil-abstand-oben'] ?? '0' ) ) {
			$tokens['mobil-abstand-oben'] = 'var(--wp--preset--spacing--60)';
		}
		return $tokens;
	}

	/**
	 * Wahl in Global-Styles-Daten eintragen.
	 *
	 * @param array<string, mixed> $daten Daten (wird verändert).
	 * @param string               $wahl  design|foto.
	 */
	public static function eintragen( array &$daten, string $wahl ): void {
		$design = Textkarte::design_werte( Farbgedaechtnis::design_von( $daten ) );
		foreach ( self::SCHLUESSEL as $schluessel ) {
			if ( isset( $design[ $schluessel ] ) ) {
				$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $design[ $schluessel ];
			} else {
				unset( $daten['settings']['custom']['layout']['hero'][ $schluessel ] );
			}
		}
		if ( self::FOTO === $wahl ) {
			foreach ( self::foto_tokens( $design ) as $schluessel => $wert ) {
				$daten['settings']['custom']['layout']['hero'][ $schluessel ] = $wert;
			}
		}
	}
}
