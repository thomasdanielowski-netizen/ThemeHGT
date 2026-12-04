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
	 * Alle Einträge für die Verwaltung: zuerst die Einträge des Menüs in ihrer Reihenfolge, dann veröffentlichte
	 * Seiten und Übersichten, die noch nicht im Menü stehen.
	 *
	 * Schlüssel: „block-<n>“ (vorhandener Eintrag), „seite-<ID>“, „archiv-<Beitragstyp>“.
	 *
	 * @param string $kurzname Kurzbezeichnung.
	 * @return array<int, array{schluessel: string, bezeichnung: string, ziel: string, art: string, anzeigen: bool, bearbeitbar: bool, hinweis: string}>
	 */
	public static function eintraege( string $kurzname ): array {
		$archive   = self::archive();
		$eintraege = array();
		$seiten_im = array();
		$archiv_im = array();

		foreach ( self::bloecke( $kurzname ) as $nummer => $block ) {
			$attr   = (array) ( $block['attrs'] ?? array() );
			$name   = (string) $block['blockName'];
			$seite  = 0;
			$archiv = '';
			if ( 'core/navigation-link' === $name || 'core/navigation-submenu' === $name ) {
				if ( 'page' === ( $attr['type'] ?? '' ) && ! empty( $attr['id'] ) ) {
					$seite = (int) $attr['id'];
				}
				$url = self::normal( (string) ( $attr['url'] ?? '' ) );
				foreach ( $archive as $typ => $daten ) {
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
			$eintraege[] = array(
				'schluessel'  => 'block-' . $nummer,
				'bezeichnung' => self::bezeichnung( $block, $seite, $archiv ),
				'ziel'        => self::ziel( $block, $seite, $archiv ),
				'art'         => self::art( $block, $seite, $archiv ),
				'anzeigen'    => true,
				'bearbeitbar' => 'core/navigation-link' === $name || 'core/navigation-submenu' === $name,
				'hinweis'     => self::hinweis( $seite, $archiv ),
			);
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
			);
		}
		return $eintraege;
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
		if ( 'core/navigation-submenu' === $block['blockName'] ) {
			return __( 'Untermenü', 'hundegesundheit' );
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
	 * Menü speichern.
	 *
	 * @param string                                                      $kurzname  Kurzbezeichnung.
	 * @param array<int, array{schluessel: string, bezeichnung?: string}> $auswahl Angezeigte Einträge in Reihenfolge.
	 * @param string                                                      $kennung   Kennung beim Laden.
	 * @return int|\WP_Error ID des Menüs.
	 */
	public static function speichern( string $kurzname, array $auswahl, string $kennung ) {
		$menues = self::menues();
		if ( ! isset( $menues[ $kurzname ] ) ) {
			return new \WP_Error( 'hgt_menue_unbekannt', __( 'Unbekanntes Menü.', 'hundegesundheit' ) );
		}
		if ( self::kennung( $kurzname ) !== $kennung ) {
			return new \WP_Error( 'hgt_konflikt', __( 'Das Menü wurde inzwischen an anderer Stelle geändert.', 'hundegesundheit' ) );
		}

		$vorhanden = self::bloecke( $kurzname );
		$archive   = self::archive();
		$bloecke   = array();
		$benutzt   = array();
		foreach ( $auswahl as $eintrag ) {
			$schluessel = (string) ( $eintrag['schluessel'] ?? '' );
			if ( isset( $benutzt[ $schluessel ] ) ) {
				continue;
			}
			$benutzt[ $schluessel ] = true;
			$label                  = trim( sanitize_text_field( (string) ( $eintrag['bezeichnung'] ?? '' ) ) );

			if ( preg_match( '/^block-(\d+)$/', $schluessel, $treffer ) && isset( $vorhanden[ (int) $treffer[1] ] ) ) {
				$block = $vorhanden[ (int) $treffer[1] ];
				if ( '' !== $label && in_array( $block['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
					$block['attrs']['label'] = $label;
				}
				$bloecke[] = $block;
			} elseif ( preg_match( '/^seite-(\d+)$/', $schluessel, $treffer ) ) {
				$id = (int) $treffer[1];
				if ( 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
					continue;
				}
				$bloecke[] = self::link(
					array(
						'label' => '' !== $label ? $label : self::seitentitel( $id ),
						'type'  => 'page',
						'id'    => $id,
						'url'   => (string) get_permalink( $id ),
						'kind'  => 'post-type',
					)
				);
			} elseif ( preg_match( '/^archiv-([a-z0-9_-]+)$/', $schluessel, $treffer ) && isset( $archive[ $treffer[1] ] ) ) {
				$typ   = $treffer[1];
				$attrs = array(
					'label' => '' !== $label ? $label : $archive[ $typ ]['titel'],
					'url'   => $archive[ $typ ]['url'],
					'kind'  => 'custom',
				);
				if ( isset( self::ARCHIV_KLASSEN[ $typ ] ) ) {
					$attrs['className'] = self::ARCHIV_KLASSEN[ $typ ];
				}
				$bloecke[] = self::link( $attrs );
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
	 * Navigationslink als Block.
	 *
	 * @param array<string, mixed> $attrs Attribute.
	 * @return array<string, mixed>
	 */
	private static function link( array $attrs ): array {
		return array(
			'blockName'    => 'core/navigation-link',
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
	}
}
