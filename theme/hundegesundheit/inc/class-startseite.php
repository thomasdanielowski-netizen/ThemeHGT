<?php
/**
 * Startseite zusammenstellen: welche Abschnitte erscheinen und in welcher Reihenfolge.
 *
 * Arbeitet auf der Seite, die unter Einstellungen → Lesen als Startseite gewählt ist. Abschnitte sind die obersten
 * Blöcke dieser Seite. Ausgeblendet wird mit der Blocksichtbarkeit von WordPress (metadata.blockVisibility = false):
 * Inhalte bleiben erhalten, der Editor zeigt den Abschnitt als ausgeblendet. Neue Abschnitte kommen aus den
 * Mustern des Themes. Jede Änderung legt eine Revision der Seite an.
 *
 * @package Hundegesundheit\Theme
 */

namespace Hundegesundheit\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Startseiten-Dienst.
 */
final class Startseite {

	public const SICHTBAR     = 'sichtbar';
	public const AUSGEBLENDET = 'ausgeblendet';
	public const ENTFERNEN    = 'entfernen';

	/** Muster für eine neue Startseite. */
	public const MUSTER_STARTSEITE = 'hundegesundheit/seite-startseite';

	/**
	 * Die Startseite (Seite), falls eine eingerichtet ist.
	 */
	public static function seite(): ?\WP_Post {
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			return null;
		}
		$seite = get_post( (int) get_option( 'page_on_front' ) );
		return $seite && 'page' === $seite->post_type && 'trash' !== $seite->post_status ? $seite : null;
	}

	/**
	 * Kennung des gespeicherten Stands (Konfliktschutz).
	 */
	public static function kennung(): string {
		$seite = self::seite();
		return $seite ? $seite->ID . ':' . md5( $seite->post_content . '|' . $seite->post_modified_gmt ) : '';
	}

	/**
	 * Oberste Blöcke der Startseite (ohne Leerraum).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function bloecke(): array {
		$seite = self::seite();
		if ( ! $seite ) {
			return array();
		}
		return array_values( array_filter( parse_blocks( $seite->post_content ), static fn( $b ) => ! empty( $b['blockName'] ) ) );
	}

	/**
	 * Abschnitte der Startseite in ihrer Reihenfolge.
	 *
	 * @return array<int, array{schluessel: string, name: string, art: string, sichtbar: bool, hinweis: string, hauptueberschrift: bool}>
	 */
	public static function abschnitte(): array {
		$liste = array();
		foreach ( self::bloecke() as $nummer => $block ) {
			$sichtbarkeit = $block['attrs']['metadata']['blockVisibility'] ?? null;
			$hinweis      = self::hinweis( $block );
			if ( is_array( $sichtbarkeit ) && ! empty( $sichtbarkeit ) ) {
				$hinweis = trim( $hinweis . ' ' . __( 'Im Editor ist eingestellt, dass er nur auf bestimmten Bildschirmgrößen erscheint.', 'hundegesundheit' ) );
			}
			$liste[] = array(
				'schluessel'        => 'block-' . $nummer,
				'name'              => self::name( $block ),
				'art'               => self::art( $block ),
				'sichtbar'          => false !== $sichtbarkeit,
				'hinweis'           => $hinweis,
				'hauptueberschrift' => self::hat_hauptueberschrift( $block ),
			);
		}
		return $liste;
	}

	/**
	 * Abschnitte, die hinzugefügt werden können (Muster des Themes in „Hundegesundheit – Abschnitte“).
	 *
	 * @return array<string, array{titel: string, beschreibung: string}>
	 */
	public static function vorlagen(): array {
		$liste = array();
		foreach ( \WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $muster ) {
			if ( ! str_starts_with( (string) $muster['name'], 'hundegesundheit/' )
				|| ! in_array( 'hundegesundheit', (array) ( $muster['categories'] ?? array() ), true )
				|| ( isset( $muster['inserter'] ) && false === $muster['inserter'] ) ) {
				continue;
			}
			$liste[ (string) $muster['name'] ] = array(
				'titel'        => (string) $muster['title'],
				'beschreibung' => (string) ( $muster['description'] ?? '' ),
			);
		}
		uasort( $liste, static fn( $a, $b ) => strcoll( $a['titel'], $b['titel'] ) );
		return $liste;
	}

	/**
	 * Name eines Abschnitts: der im Editor vergebene Name, sonst Blocktyp und Textanfang.
	 *
	 * @param array<string, mixed> $block Block.
	 */
	private static function name( array $block ): string {
		$name = trim( wp_strip_all_tags( (string) ( $block['attrs']['metadata']['name'] ?? '' ) ) );
		if ( '' !== $name ) {
			return $name;
		}
		$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( serialize_block( $block ) ) ) );
		$typ  = \WP_Block_Type_Registry::get_instance()->get_registered( (string) $block['blockName'] );
		$art  = $typ && $typ->title ? $typ->title : (string) $block['blockName'];
		return '' !== $text ? $art . ': ' . wp_trim_words( $text, 6, ' …' ) : $art;
	}

	/**
	 * Art eines Abschnitts.
	 *
	 * @param array<string, mixed> $block Block.
	 */
	private static function art( array $block ): string {
		return 'core/group' === $block['blockName'] && 'section' === ( $block['attrs']['tagName'] ?? '' )
			? __( 'Abschnitt', 'hundegesundheit' )
			: __( 'Einzelner Block', 'hundegesundheit' );
	}

	/**
	 * Enthält der Block die Hauptüberschrift (H1)?
	 *
	 * @param array<string, mixed> $block Block.
	 */
	private static function hat_hauptueberschrift( array $block ): bool {
		return (bool) preg_match( '/<h1[\s>]/i', serialize_block( $block ) );
	}

	/**
	 * Hinweis, wann ein Abschnitt auf der Website nicht erscheint.
	 *
	 * @param array<string, mixed> $block Block.
	 */
	private static function hinweis( array $block ): string {
		$klasse  = (string) ( $block['attrs']['className'] ?? '' );
		$hinweis = array();
		if ( self::hat_hauptueberschrift( $block ) ) {
			$hinweis[] = __( 'Enthält die Hauptüberschrift der Seite und sollte sichtbar bleiben.', 'hundegesundheit' );
		}
		if ( str_contains( $klasse, 'hgt-braucht-praxis' ) ) {
			$hinweis[] = __( 'Erscheint nur, wenn das Plugin „Hundegesundheit Praxis“ passende Inhalte liefert (z. B. veröffentlichte Angebote).', 'hundegesundheit' );
		}
		if ( str_contains( $klasse, 'hgt-braucht-bild' ) ) {
			$hinweis[] = __( 'Erscheint nur mit Bildern.', 'hundegesundheit' );
		}
		if ( str_contains( $klasse, 'hgt-braucht-link' ) ) {
			$hinweis[] = __( 'Erscheint nur, wenn eine Kontaktseite oder Kontaktdaten hinterlegt sind.', 'hundegesundheit' );
		}
		if ( str_contains( $klasse, 'hgt-wissen-abschnitt' ) ) {
			$hinweis[] = __( 'Erscheint erst, wenn ein eigener Artikel veröffentlicht ist.', 'hundegesundheit' );
		}
		return implode( ' ', $hinweis );
	}

	/**
	 * Blöcke eines Musters (verschachtelte Muster aufgelöst).
	 *
	 * @param string $name Muster.
	 * @return array<int, array<string, mixed>>
	 */
	private static function muster_bloecke( string $name ): array {
		$muster = \WP_Block_Patterns_Registry::get_instance()->get_registered( $name );
		if ( ! $muster || empty( $muster['content'] ) ) {
			return array();
		}
		// Verschachtelte Muster selbst auflösen: resolve_pattern_blocks() ersetzt die Abschnittsnamen durch die
		// (längeren) Mustertitel.
		$bloecke = array();
		foreach ( parse_blocks( (string) $muster['content'] ) as $block ) {
			if ( 'core/pattern' === $block['blockName'] && ! empty( $block['attrs']['slug'] ) && $block['attrs']['slug'] !== $name ) {
				array_push( $bloecke, ...self::muster_bloecke( (string) $block['attrs']['slug'] ) );
			} elseif ( ! empty( $block['blockName'] ) ) {
				$bloecke[] = $block;
			}
		}
		return $bloecke;
	}

	/**
	 * Hat die Startseite (nach dem Speichern) eine sichtbare Hauptüberschrift?
	 */
	public static function hauptueberschrift_sichtbar(): bool {
		foreach ( self::abschnitte() as $abschnitt ) {
			if ( $abschnitt['sichtbar'] && $abschnitt['hauptueberschrift'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Startseite speichern.
	 *
	 * @param array<int, array{schluessel: string, zustand: string}> $auswahl Abschnitte in neuer Reihenfolge.
	 * @param string[]                                               $neu     Muster, die am Ende angefügt werden.
	 * @param string                                                 $kennung Kennung beim Laden.
	 * @return int|\WP_Error ID der Seite.
	 */
	public static function speichern( array $auswahl, array $neu, string $kennung ) {
		$seite = self::seite();
		if ( ! $seite ) {
			return new \WP_Error( 'hgt_keine_startseite', __( 'Es ist keine Startseite eingerichtet.', 'hundegesundheit' ) );
		}
		if ( self::kennung() !== $kennung ) {
			return new \WP_Error( 'hgt_konflikt', __( 'Die Startseite wurde inzwischen an anderer Stelle geändert.', 'hundegesundheit' ) );
		}
		$vorhanden = self::bloecke();
		$bloecke   = array();
		$benutzt   = array();
		foreach ( $auswahl as $eintrag ) {
			$schluessel = (string) ( $eintrag['schluessel'] ?? '' );
			if ( isset( $benutzt[ $schluessel ] ) || ! preg_match( '/^block-(\d+)$/', $schluessel, $treffer ) || ! isset( $vorhanden[ (int) $treffer[1] ] ) ) {
				continue;
			}
			$benutzt[ $schluessel ] = true;
			$zustand                = (string) ( $eintrag['zustand'] ?? self::SICHTBAR );
			if ( self::ENTFERNEN === $zustand ) {
				continue;
			}
			$bloecke[] = self::sichtbarkeit( $vorhanden[ (int) $treffer[1] ], self::AUSGEBLENDET !== $zustand );
		}
		// Nicht übermittelte Abschnitte gehen nicht verloren: sie bleiben in ihrer Reihenfolge am Ende.
		foreach ( $vorhanden as $nummer => $block ) {
			if ( ! isset( $benutzt[ 'block-' . $nummer ] ) ) {
				$bloecke[] = $block;
			}
		}
		$vorlagen = self::vorlagen();
		foreach ( $neu as $name ) {
			if ( isset( $vorlagen[ $name ] ) ) {
				array_push( $bloecke, ...self::muster_bloecke( $name ) );
			}
		}
		$ergebnis = wp_update_post(
			wp_slash(
				array(
					'ID'           => $seite->ID,
					'post_content' => serialize_blocks( $bloecke ),
				)
			),
			true
		);
		return is_wp_error( $ergebnis ) ? $ergebnis : (int) $ergebnis;
	}

	/**
	 * Sichtbarkeit eines Blocks setzen; andere Sichtbarkeitsangaben (z. B. je Bildschirmgröße) bleiben.
	 *
	 * @param array<string, mixed> $block    Block.
	 * @param bool                 $sichtbar Sichtbar oder nicht.
	 * @return array<string, mixed>
	 */
	private static function sichtbarkeit( array $block, bool $sichtbar ): array {
		$aktuell = $block['attrs']['metadata']['blockVisibility'] ?? null;
		if ( ! $sichtbar ) {
			$block['attrs']['metadata']['blockVisibility'] = false;
		} elseif ( false === $aktuell ) {
			unset( $block['attrs']['metadata']['blockVisibility'] );
			if ( empty( $block['attrs']['metadata'] ) ) {
				unset( $block['attrs']['metadata'] );
			}
		}
		return $block;
	}

	/**
	 * Neue Startseite aus dem Muster anlegen und unter Einstellungen → Lesen als Startseite festlegen.
	 *
	 * @return int|\WP_Error ID der Seite.
	 */
	public static function anlegen() {
		if ( self::seite() ) {
			return new \WP_Error( 'hgt_startseite_vorhanden', __( 'Es ist bereits eine Startseite eingerichtet.', 'hundegesundheit' ) );
		}
		$bloecke = self::muster_bloecke( self::MUSTER_STARTSEITE );
		if ( ! $bloecke ) {
			return new \WP_Error( 'hgt_muster_fehlt', __( 'Die Vorlage für die Startseite fehlt.', 'hundegesundheit' ) );
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'     => 'page',
					'post_status'   => 'publish',
					'post_title'    => __( 'Startseite', 'hundegesundheit' ),
					'post_content'  => serialize_blocks( $bloecke ),
					'page_template' => 'page-ohne-titel',
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $id );
		return (int) $id;
	}
}
