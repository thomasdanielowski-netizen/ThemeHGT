<?php
/**
 * Menüs bearbeiten ohne Website-Editor: welche Seiten erscheinen, in welcher Reihenfolge, mit welcher Bezeichnung.
 *
 * Gespeichert wird in dasselbe Navigationsmenü (Beitragstyp wp_navigation), das der Website-Editor bearbeitet
 * und das der Kopf- bzw. Fußbereich über die Kurzbezeichnung findet (siehe navigation.php). Einträge, die diese
 * Seite nicht kennt (eigene Links, Untermenüs, Seitenlisten), bleiben unverändert erhalten und lassen sich
 * verschieben oder ausblenden. Jede Änderung legt eine Revision an.
 *
 * @package Hundegesundheit\Theme
 */

namespace Hundegesundheit\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Menüdienst.
 */
final class Menue {

	/** Übersichtsseiten mit Render-Schutz-Klasse (ausgeblendet, solange es nichts zu zeigen gibt). */
	private const ARCHIV_KLASSEN = array(
		'hgp_angebot' => 'hgt-braucht-angebote',
		'hgp_kurs'    => 'hgt-braucht-kurse',
	);

	/**
	 * Bearbeitbare Menüs: Kurzbezeichnung => Titel.
	 *
	 * @return array<string, string>
	 */
	public static function menues(): array {
		return array(
			'hauptmenue'  => __( 'Hauptmenü', 'hundegesundheit' ),
			'rechtliches' => __( 'Rechtliches', 'hundegesundheit' ),
		);
	}

	/**
	 * Navigationsmenü (auch Entwurf) zu einer Kurzbezeichnung.
	 *
	 * @param string $kurzname Kurzbezeichnung.
	 */
	public static function beitrag( string $kurzname ): ?\WP_Post {
		$treffer = get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'name'           => $kurzname,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		return $treffer ? $treffer[0] : null;
	}

	/**
	 * Kennung des gespeicherten Stands (Konfliktschutz). Leer, solange es das Menü nicht gibt.
	 *
	 * @param string $kurzname Kurzbezeichnung.
	 */
	public static function kennung( string $kurzname ): string {
		$beitrag = self::beitrag( $kurzname );
		return $beitrag ? $beitrag->ID . ':' . md5( $beitrag->post_content . '|' . $beitrag->post_modified_gmt ) : '';
	}

	/**
	 * Oberste Blöcke des Menüs (ohne Leerraum zwischen den Blöcken).
	 *
	 * @param string $kurzname Kurzbezeichnung.
	 * @return array<int, array<string, mixed>>
	 */
	private static function bloecke( string $kurzname ): array {
		$beitrag = self::beitrag( $kurzname );
		if ( ! $beitrag ) {
			return array();
		}
		return array_values( array_filter( parse_blocks( $beitrag->post_content ), static fn( $b ) => ! empty( $b['blockName'] ) ) );
	}

	/**
	 * Übersichtsseiten, die ins Menü können: öffentliche Beitragstypen mit Archiv.
	 *
	 * @return array<string, array{titel: string, url: string}>
	 */
	public static function archive(): array {
		$liste = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $typ ) {
			if ( ! $typ->has_archive ) {
				continue;
			}
			$url = get_post_type_archive_link( $typ->name );
			if ( $url ) {
				$liste[ $typ->name ] = array(
					'titel' => (string) $typ->labels->name,
					'url'   => $url,
				);
			}
		}
		return $liste;
	}

	/**
	 * Adresse ohne abschließenden Schrägstrich, zum Vergleichen.
	 *
	 * @param string $url Adresse.
	 */
	private static function normal( string $url ): string {
		return untrailingslashit( strtolower( $url ) );
	}

	/**
	 * Alle Einträge für die Verwaltung: zuerst die Einträge des Menüs in ihrer Reihenfolge (Unterpunkte direkt
	 * nach ihrem Hauptpunkt, Ebene 1), dann veröffentlichte Seiten und Übersichten, die noch nicht im Menü stehen,
	 * und zuletzt eine leere Zeile für eine neue Überschrift ohne eigene Seite.
	 *
	 * Schlüssel: „block-<n>“ bzw. „block-<n>-<m>“ (vorhandener Eintrag bzw. Unterpunkt), „seite-<ID>“,
	 * „archiv-<Beitragstyp>“, „neu-ueberschrift“.
	 *
	 * @param string $kurzname Kurzbezeichnung.
	 * @return array<int, array{schluessel: string, bezeichnung: string, ziel: string, art: string, anzeigen: bool, bearbeitbar: bool, hinweis: string, ebene: int, ohne_ziel: bool}>
	 */
	public static function eintraege( string $kurzname ): array {
		$archive   = self::archive();
		$eintraege = array();
		$seiten_im = array();
		$archiv_im = array();

		foreach ( self::bloecke( $kurzname ) as $nummer => $block ) {
			$eintraege[] = self::eintrag_aus_block( $block, 'block-' . $nummer, 0, $seiten_im, $archiv_im );
			if ( 'core/navigation-submenu' !== $block['blockName'] ) {
				continue;
			}
			$kinder = array_values( array_filter( (array) $block['innerBlocks'], static fn( $b ) => ! empty( $b['blockName'] ) ) );
			foreach ( $kinder as $unter => $kind ) {
				$eintraege[] = self::eintrag_aus_block( $kind, 'block-' . $nummer . '-' . $unter, 1, $seiten_im, $archiv_im );
			}
		}

		$seiten = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'menu_order,post_title',
			)
		);
		foreach ( (array) $seiten as $seite ) {
			if ( isset( $seiten_im[ $seite->ID ] ) ) {
				continue;
			}
			$eintraege[] = array(
				'schluessel'  => 'seite-' . $seite->ID,
				'bezeichnung' => self::seitentitel( (int) $seite->ID ),
				'ziel'        => (string) get_permalink( $seite ),
				'art'         => __( 'Seite', 'hundegesundheit' ),
				'anzeigen'    => false,
				'bearbeitbar' => true,
				'hinweis'     => self::hinweis( (int) $seite->ID, '' ),
				'ebene'       => 0,
				'ohne_ziel'   => false,
			);
		}
		foreach ( $archive as $typ => $daten ) {
			if ( isset( $archiv_im[ $typ ] ) ) {
				continue;
			}
			$eintraege[] = array(
				'schluessel'  => 'archiv-' . $typ,
				'bezeichnung' => $daten['titel'],
				'ziel'        => $daten['url'],
				'art'         => __( 'Übersicht', 'hundegesundheit' ),
				'anzeigen'    => false,
				'bearbeitbar' => true,
				'hinweis'     => self::hinweis( 0, $typ ),
				'ebene'       => 0,
				'ohne_ziel'   => false,
			);
		}
		$eintraege[] = array(
			'schluessel'  => 'neu-ueberschrift',
			'bezeichnung' => '',
			'ziel'        => '',
			'art'         => __( 'Neue Überschrift ohne eigene Seite: öffnet nur ihr Untermenü. Bezeichnung eintragen, einblenden und Seiten darunter einrücken.', 'hundegesundheit' ),
			'anzeigen'    => false,
			'bearbeitbar' => true,
			'hinweis'     => '',
			'ebene'       => 0,
			'ohne_ziel'   => true,
		);
		return $eintraege;
	}

	/**
	 * Eintrag zu einem vorhandenen Block.
	 *
	 * @param array<string, mixed> $block      Block.
	 * @param string               $schluessel Schlüssel.
	 * @param int                  $ebene      0 = Hauptpunkt, 1 = Unterpunkt.
	 * @param array<int, bool>     $seiten_im  Seiten im Menü (wird ergänzt).
	 * @param array<string, bool>  $archiv_im  Übersichten im Menü (wird ergänzt).
	 * @return array{schluessel: string, bezeichnung: string, ziel: string, art: string, anzeigen: bool, bearbeitbar: bool, hinweis: string, ebene: int, ohne_ziel: bool}
	 */
	private static function eintrag_aus_block( array $block, string $schluessel, int $ebene, array &$seiten_im, array &$archiv_im ): array {
		$attr   = (array) ( $block['attrs'] ?? array() );
		$link   = self::ist_link( $block );
		$seite  = 0;
		$archiv = '';
		if ( $link ) {
			if ( 'page' === ( $attr['type'] ?? '' ) && ! empty( $attr['id'] ) ) {
				$seite = (int) $attr['id'];
			}
			$url = self::normal( (string) ( $attr['url'] ?? '' ) );
			foreach ( self::archive() as $typ => $daten ) {
				if ( '' !== $url && self::normal( $daten['url'] ) === $url ) {
					$archiv = $typ;
				}
			}
			if ( ! $seite && '' !== $url && ! $archiv ) {
				$seite = (int) url_to_postid( (string) $attr['url'] );
				$seite = $seite && 'page' === get_post_type( $seite ) ? $seite : 0;
			}
		}
		if ( $seite ) {
			$seiten_im[ $seite ] = true;
		}
		if ( $archiv ) {
			$archiv_im[ $archiv ] = true;
		}
		return array(
			'schluessel'  => $schluessel,
			'bezeichnung' => self::bezeichnung( $block, $seite, $archiv ),
			'ziel'        => self::ziel( $block, $seite, $archiv ),
			'art'         => self::art( $block, $seite, $archiv ),
			'anzeigen'    => true,
			'bearbeitbar' => $link,
			'hinweis'     => self::hinweis( $seite, $archiv ),
			'ebene'       => $ebene,
			'ohne_ziel'   => $link && '' === trim( (string) ( $attr['url'] ?? '' ) ),
		);
	}

	/**
	 * Link oder Untermenü (bearbeitbar, kann Haupt- oder Unterpunkt sein)?
	 *
	 * @param array<string, mixed> $block Block.
	 */
	private static function ist_link( array $block ): bool {
		return in_array( $block['blockName'] ?? '', array( 'core/navigation-link', 'core/navigation-submenu' ), true );
	}

	/**
	 * Seitentitel (Startseite mit Kennzeichnung, wenn ohne Titel).
	 *
	 * @param int $id Seite.
	 */
	private static function seitentitel( int $id ): string {
		$titel = trim( wp_strip_all_tags( get_the_title( $id ) ) );
		if ( '' === $titel ) {
			$titel = (int) get_option( 'page_on_front' ) === $id ? __( 'Startseite', 'hundegesundheit' ) : __( '(ohne Titel)', 'hundegesundheit' );
		}
		return $titel;
	}

	/**
	 * Angezeigte Bezeichnung eines vorhandenen Eintrags.
	 *
	 * @param array<string, mixed> $block  Block.
	 * @param int                  $seite  Verlinkte Seite.
	 * @param string               $archiv Verlinkte Übersicht.
	 */
	private static function bezeichnung( array $block, int $seite, string $archiv ): string {
		$label = trim( wp_strip_all_tags( (string) ( $block['attrs']['label'] ?? '' ) ) );
		if ( '' !== $label ) {
			return $label;
		}
		if ( $seite ) {
			return self::seitentitel( $seite );
		}
		if ( $archiv ) {
			return self::archive()[ $archiv ]['titel'];
		}
		if ( 'core/page-list' === $block['blockName'] ) {
			return __( 'Alle Seiten (automatische Liste)', 'hundegesundheit' );
		}
		return (string) $block['blockName'];
	}

	/**
	 * Ziel eines vorhandenen Eintrags.
	 *
	 * @param array<string, mixed> $block  Block.
	 * @param int                  $seite  Verlinkte Seite.
	 * @param string               $archiv Verlinkte Übersicht.
	 */
	private static function ziel( array $block, int $seite, string $archiv ): string {
		if ( $seite ) {
			return (string) get_permalink( $seite );
		}
		if ( $archiv ) {
			return self::archive()[ $archiv ]['url'];
		}
		return (string) ( $block['attrs']['url'] ?? '' );
	}

	/**
	 * Art eines vorhandenen Eintrags.
	 *
	 * @param array<string, mixed> $block  Block.
	 * @param int                  $seite  Verlinkte Seite.
	 * @param string               $archiv Verlinkte Übersicht.
	 */
	private static function art( array $block, int $seite, string $archiv ): string {
		if ( 'core/navigation-submenu' === $block['blockName'] && '' === trim( (string) ( $block['attrs']['url'] ?? '' ) ) ) {
			return __( 'Überschrift ohne eigene Seite', 'hundegesundheit' );
		}
		if ( $seite ) {
			return __( 'Seite', 'hundegesundheit' );
		}
		if ( $archiv ) {
			return __( 'Übersicht', 'hundegesundheit' );
		}
		if ( 'core/navigation-link' === $block['blockName'] ) {
			return __( 'Eigener Link', 'hundegesundheit' );
		}
		return __( 'Sonstiger Eintrag', 'hundegesundheit' );
	}

	/**
	 * Hinweis, wann ein Eintrag auf der Website nicht erscheint.
	 *
	 * @param int    $seite  Seite.
	 * @param string $archiv Übersicht.
	 */
	private static function hinweis( int $seite, string $archiv ): string {
		$hinweis = '';
		if ( 'hgp_angebot' === $archiv ) {
			$hinweis = __( 'Erscheint nur, solange es veröffentlichte Angebote gibt.', 'hundegesundheit' );
		} elseif ( 'hgp_kurs' === $archiv ) {
			$hinweis = __( 'Erscheint nur, solange es Kurse mit kommenden Terminen gibt.', 'hundegesundheit' );
		} elseif ( $seite && 'publish' !== get_post_status( $seite ) ) {
			$hinweis = __( 'Die Seite ist nicht veröffentlicht.', 'hundegesundheit' );
		}
		/**
		 * Hinweis zu einem Menüeintrag (z. B. vom Plugin für die Wissensseite).
		 *
		 * @param string $hinweis Hinweis.
		 * @param int    $seite   Seiten-ID (0, wenn keine Seite).
		 * @param string $archiv  Beitragstyp der Übersicht (leer, wenn keine).
		 */
		return (string) apply_filters( 'hgt_menue_eintrag_hinweis', $hinweis, $seite, $archiv );
	}

	/**
	 * Bezeichnungen von Überschriften, die beim letzten Speichern ohne Unterpunkt blieben und daher entfielen.
	 *
	 * @var string[]
	 */
	public static array $verworfen = array();

	/**
	 * Menü speichern.
	 *
	 * Unterpunkte (Ebene 1) gehören zum vorhergehenden Hauptpunkt; ein Hauptpunkt mit Unterpunkten wird zum
	 * Untermenü. Es gibt nur eine Ebene. Eine Überschrift ohne eigene Seite entfällt, wenn sie keinen Unterpunkt hat.
	 *
	 * @param string                                                                   $kurzname Kurzbezeichnung.
	 * @param array<int, array{schluessel: string, bezeichnung?: string, ebene?: int}> $auswahl  Angezeigte Einträge in Reihenfolge.
	 * @param string                                                                   $kennung  Kennung beim Laden.
	 * @return int|\WP_Error ID des Menüs.
	 */
	public static function speichern( string $kurzname, array $auswahl, string $kennung ) {
		self::$verworfen = array();
		$menues          = self::menues();
		if ( ! isset( $menues[ $kurzname ] ) ) {
			return new \WP_Error( 'hgt_menue_unbekannt', __( 'Unbekanntes Menü.', 'hundegesundheit' ) );
		}
		if ( self::kennung( $kurzname ) !== $kennung ) {
			return new \WP_Error( 'hgt_konflikt', __( 'Das Menü wurde inzwischen an anderer Stelle geändert.', 'hundegesundheit' ) );
		}

		$vorhanden = self::bloecke( $kurzname );
		$benutzt   = array();
		$baum      = array();
		foreach ( $auswahl as $eintrag ) {
			$schluessel = (string) ( $eintrag['schluessel'] ?? '' );
			if ( isset( $benutzt[ $schluessel ] ) ) {
				continue;
			}
			$benutzt[ $schluessel ] = true;
			$block                  = self::block_zu( $schluessel, trim( sanitize_text_field( (string) ( $eintrag['bezeichnung'] ?? '' ) ) ), $vorhanden );
			if ( ! $block ) {
				continue;
			}
			$letzter = $baum ? $baum[ count( $baum ) - 1 ] : null;
			if ( 1 === (int) ( $eintrag['ebene'] ?? 0 ) && $letzter && self::ist_link( $letzter['block'] ) && self::ist_link( $block ) ) {
				// Unterpunkte brauchen ein Ziel; eine Überschrift ohne Seite kann kein Unterpunkt sein.
				if ( '' !== trim( (string) ( $block['attrs']['url'] ?? '' ) ) ) {
					$baum[ count( $baum ) - 1 ]['kinder'][] = self::als( 'core/navigation-link', $block['attrs'] );
				}
				continue;
			}
			$baum[] = array(
				'block'  => $block,
				'kinder' => array(),
			);
		}

		$bloecke = array();
		foreach ( $baum as $knoten ) {
			$block = $knoten['block'];
			if ( ! self::ist_link( $block ) ) {
				$bloecke[] = $block;
			} elseif ( $knoten['kinder'] ) {
				$bloecke[] = self::als( 'core/navigation-submenu', $block['attrs'], $knoten['kinder'] );
			} elseif ( '' !== trim( (string) ( $block['attrs']['url'] ?? '' ) ) ) {
				$bloecke[] = self::als( 'core/navigation-link', $block['attrs'] );
			} else {
				self::$verworfen[] = (string) ( $block['attrs']['label'] ?? '' );
			}
		}

		$inhalt  = implode( "\n", array_map( 'serialize_block', $bloecke ) );
		$beitrag = self::beitrag( $kurzname );
		$daten   = array(
			'post_content' => $inhalt,
			'post_status'  => 'publish',
		);
		if ( $beitrag ) {
			$daten['ID'] = $beitrag->ID;
			$ergebnis    = wp_update_post( wp_slash( $daten ), true );
		} else {
			$daten['post_type']  = 'wp_navigation';
			$daten['post_title'] = $menues[ $kurzname ];
			$daten['post_name']  = $kurzname;
			$ergebnis            = wp_insert_post( wp_slash( $daten ), true );
		}
		return is_wp_error( $ergebnis ) ? $ergebnis : (int) $ergebnis;
	}

	/**
	 * Block zu einem Schlüssel aus dem Formular (ohne Unterpunkte); null, wenn ungültig.
	 *
	 * @param string                           $schluessel Schlüssel.
	 * @param string                           $label      Neue Bezeichnung (leer = unverändert).
	 * @param array<int, array<string, mixed>> $vorhanden  Oberste Blöcke des Menüs.
	 * @return array<string, mixed>|null
	 */
	private static function block_zu( string $schluessel, string $label, array $vorhanden ): ?array {
		if ( preg_match( '/^block-(\d+)(?:-(\d+))?$/', $schluessel, $treffer ) ) {
			$block = $vorhanden[ (int) $treffer[1] ] ?? null;
			if ( $block && isset( $treffer[2] ) ) {
				$kinder = array_values( array_filter( (array) $block['innerBlocks'], static fn( $b ) => ! empty( $b['blockName'] ) ) );
				$block  = $kinder[ (int) $treffer[2] ] ?? null;
			}
			if ( ! $block ) {
				return null;
			}
			if ( self::ist_link( $block ) ) {
				if ( '' !== $label ) {
					$block['attrs']['label'] = $label;
				}
				return self::als( (string) $block['blockName'], (array) $block['attrs'] );
			}
			return $block;
		}
		if ( preg_match( '/^seite-(\d+)$/', $schluessel, $treffer ) ) {
			$id = (int) $treffer[1];
			if ( 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return null;
			}
			return self::als(
				'core/navigation-link',
				array(
					'label' => '' !== $label ? $label : self::seitentitel( $id ),
					'type'  => 'page',
					'id'    => $id,
					'url'   => (string) get_permalink( $id ),
					'kind'  => 'post-type',
				)
			);
		}
		$archive = self::archive();
		if ( preg_match( '/^archiv-([a-z0-9_-]+)$/', $schluessel, $treffer ) && isset( $archive[ $treffer[1] ] ) ) {
			$typ   = $treffer[1];
			$attrs = array(
				'label' => '' !== $label ? $label : $archive[ $typ ]['titel'],
				'url'   => $archive[ $typ ]['url'],
				'kind'  => 'custom',
			);
			if ( isset( self::ARCHIV_KLASSEN[ $typ ] ) ) {
				$attrs['className'] = self::ARCHIV_KLASSEN[ $typ ];
			}
			return self::als( 'core/navigation-link', $attrs );
		}
		if ( 'neu-ueberschrift' === $schluessel && '' !== $label ) {
			return self::als( 'core/navigation-submenu', array( 'label' => $label ) );
		}
		return null;
	}

	/**
	 * Link oder Untermenü als Block.
	 *
	 * @param string                           $name   Blockname.
	 * @param array<string, mixed>             $attrs  Attribute.
	 * @param array<int, array<string, mixed>> $kinder Unterpunkte.
	 * @return array<string, mixed>
	 */
	private static function als( string $name, array $attrs, array $kinder = array() ): array {
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => $kinder,
			'innerHTML'    => '',
			'innerContent' => array_fill( 0, count( $kinder ), null ),
		);
	}
}
