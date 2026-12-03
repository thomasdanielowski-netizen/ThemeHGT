<?php
/**
 * Import und Entfernen von Beispielinhalten.
 *
 * Grundsätze:
 * - Jedes importierte Element trägt einen stabilen Schlüssel (_hgp_demo_id) und einen Inhalts-Hash
 *   (_hgp_demo_hash). Existiert der Schlüssel bereits, wird das Element übersprungen – nie überschrieben.
 * - Eine vorhandene Seite mit gleicher Kurzadresse, die nicht aus dem Import stammt, bleibt unberührt.
 * - Startseite, Menüs und Kontaktseite werden nur gesetzt, wenn noch nichts eingerichtet ist.
 * - Der Testmodus für Anfragen wird hier nie verändert.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Importiert Seiten, Angebote, Bilder und Menüs aus demo/.
 */
final class Demo_Import {

	public const SCHLUESSEL = '_hgp_demo_id';
	public const HASH       = '_hgp_demo_hash';
	public const META_HASH  = '_hgp_demo_meta_hash';

	/**
	 * Bericht des letzten Laufs.
	 *
	 * @var array{erstellt: string[], uebersprungen: string[], fehler: string[]}
	 */
	private array $bericht = array(
		'erstellt'      => array(),
		'uebersprungen' => array(),
		'fehler'        => array(),
	);

	/**
	 * Zuordnung Demo-Schlüssel => Beitrags-ID (vorhanden oder neu).
	 *
	 * @var array<string, int>
	 */
	private array $ids = array();

	/**
	 * Führt den Import aus.
	 *
	 * @param array{startseite_setzen?: bool} $optionen Optionen.
	 * @return array{erstellt: string[], uebersprungen: string[], fehler: string[]}
	 */
	public function importieren( array $optionen = array() ): array {
		$daten = self::daten();
		if ( ! $daten ) {
			$this->bericht['fehler'][] = __( 'Die Beispieldaten konnten nicht gelesen werden.', 'hundegesundheit-praxis' );
			return $this->bericht;
		}

		$this->bilder_importieren();
		foreach ( $daten['angebote'] as $angebot ) {
			$this->angebot_importieren( $angebot );
		}
		foreach ( (array) ( $daten['kurse'] ?? array() ) as $kurs ) {
			$this->angebot_importieren( $kurs, Kurs_Typ::TYP, 'Kurs' );
		}
		// Beispielartikel bleiben Entwürfe und zählen nie als „echte“ Artikel (Demo-Kennung).
		foreach ( (array) ( $daten['artikel'] ?? array() ) as $artikel ) {
			$this->angebot_importieren( $artikel, 'post', 'Artikel' );
		}
		foreach ( (array) ( $daten['galerien'] ?? array() ) as $galerie ) {
			$this->galerie_importieren( $galerie );
		}
		// Seiten zweimal durchlaufen: zuerst anlegen (IDs/URLs), dann Verweise zwischen Seiten auflösen.
		foreach ( $daten['seiten'] as $seite ) {
			$this->seite_anlegen( $seite );
		}
		foreach ( $daten['seiten'] as $seite ) {
			$this->seite_inhalt_setzen( $seite );
		}
		foreach ( $daten['menues'] as $menue ) {
			$this->menue_importieren( $menue );
		}
		$this->einstellungen_ergaenzen( $daten );

		if ( ! empty( $optionen['startseite_setzen'] ) ) {
			$this->startseite_setzen( (string) $daten['startseite'] );
		}

		flush_rewrite_rules( false );
		return $this->bericht;
	}

	/**
	 * Bringt unveränderte Beispielinhalte (Seiten, Angebote, Kurse, Artikel) auf den Stand dieser
	 * Plugin-Version. Nach dem Import bearbeitete Elemente bleiben unangetastet; fehlende werden nicht
	 * angelegt (dafür erneut importieren – vorhandene Elemente werden dabei übersprungen).
	 *
	 * @return array{erstellt: string[], uebersprungen: string[], fehler: string[]}
	 */
	public function aktualisieren(): array {
		$daten = self::daten();
		if ( ! $daten ) {
			$this->bericht['fehler'][] = __( 'Die Beispieldaten konnten nicht gelesen werden.', 'hundegesundheit-praxis' );
			return $this->bericht;
		}
		// Zuordnungen für Platzhalter (Bilder, Seiten, Angebote) aus dem Bestand.
		$nachweise = json_decode( (string) file_get_contents( HGP_PFAD . 'demo/bilder/nachweis.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
		foreach ( is_array( $nachweise ) ? $nachweise : array() as $bild ) {
			$id = self::finden( 'bild-' . $bild['datei'] );
			if ( $id ) {
				$this->ids[ 'bild-' . $bild['datei'] ] = $id;
			}
		}
		foreach ( array_merge( $daten['seiten'], $daten['angebote'], (array) ( $daten['galerien'] ?? array() ) ) as $eintrag ) {
			$id = self::finden( $eintrag['id'] );
			if ( $id ) {
				$this->ids[ $eintrag['id'] ] = $id;
			}
		}

		foreach ( $daten['seiten'] as $seite ) {
			$id   = $this->ids[ $seite['id'] ] ?? 0;
			$post = $id ? get_post( $id ) : null;
			if ( ! $post ) {
				continue;
			}
			if ( self::wurde_bearbeitet( $post ) ) {
				$this->bericht['uebersprungen'][] = sprintf( 'Seite „%s“ (nach dem Import bearbeitet)', $post->post_title );
				continue;
			}
			$roh    = (string) file_get_contents( HGP_PFAD . 'demo/seiten/' . basename( $seite['datei'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
			$inhalt = $this->platzhalter_ersetzen( $roh );
			if ( $inhalt === $post->post_content && ( $seite['vorlage'] ?? '' ) === get_post_meta( $id, '_wp_page_template', true ) ) {
				continue;
			}
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_content' => $inhalt,
					)
				)
			);
			if ( ! empty( $seite['vorlage'] ) ) {
				update_post_meta( $id, '_wp_page_template', sanitize_key( $seite['vorlage'] ) );
			}
			$post = get_post( $id );
			update_post_meta( $id, self::HASH, self::inhalts_hash( $post->post_title, $post->post_content ) );
			$this->bericht['erstellt'][] = sprintf( 'Seite „%s“ aktualisiert', $post->post_title );
		}

		$gruppen = array(
			'Angebot' => $daten['angebote'],
			'Kurs'    => (array) ( $daten['kurse'] ?? array() ),
			'Artikel' => (array) ( $daten['artikel'] ?? array() ),
		);
		foreach ( $gruppen as $art => $eintraege ) {
			foreach ( $eintraege as $eintrag ) {
				$id   = self::finden( $eintrag['id'] );
				$post = $id ? get_post( $id ) : null;
				if ( ! $post ) {
					continue;
				}
				if ( self::wurde_bearbeitet( $post ) ) {
					$this->bericht['uebersprungen'][] = sprintf( '%s „%s“ (nach dem Import bearbeitet)', $art, $post->post_title );
					continue;
				}
				$inhalt = self::beitrag_inhalt( $eintrag );
				if ( $inhalt !== $post->post_content || $eintrag['auszug'] !== $post->post_excerpt ) {
					wp_update_post(
						wp_slash(
							array(
								'ID'           => $id,
								'post_content' => $inhalt,
								'post_excerpt' => $eintrag['auszug'],
							)
						)
					);
					$post = get_post( $id );
					update_post_meta( $id, self::HASH, self::inhalts_hash( $post->post_title, $post->post_content ) );
					$this->bericht['erstellt'][] = sprintf( '%s „%s“ aktualisiert', $art, $post->post_title );
				}
				// Felder nur ergänzen, nie überschreiben: Änderungen an Preis, Dauer usw. bleiben erhalten.
				foreach ( (array) ( $eintrag['meta'] ?? array() ) as $schluessel => $wert ) {
					if ( ! metadata_exists( 'post', $id, $schluessel ) || '' === (string) get_post_meta( $id, $schluessel, true ) ) {
						update_post_meta( $id, $schluessel, $wert );
					}
				}
				update_post_meta( $id, self::META_HASH, self::meta_hash( $id ) );
			}
		}
		return $this->bericht;
	}

	/**
	 * Entfernt importierte Beispielinhalte (in den Papierkorb; Menüs und unbenutzte Bilder endgültig).
	 *
	 * @param bool $auch_bearbeitete Auch Elemente entfernen, die nach dem Import bearbeitet wurden.
	 * @return array{entfernt: string[], behalten: string[]}
	 */
	public static function entfernen( bool $auch_bearbeitete = false ): array {
		$bericht    = array(
			'entfernt' => array(),
			'behalten' => array(),
		);
		$posten     = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => self::SCHLUESSEL, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- einmalige Verwaltungsaktion.
			)
		);
		$navigation = get_posts(
			array(
				'post_type'      => array( 'wp_navigation', 'attachment', 'hgp_galerie' ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => self::SCHLUESSEL, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- einmalige Verwaltungsaktion.
			)
		);
		$bilder     = array();
		foreach ( array_merge( $posten, $navigation ) as $post ) {
			if ( 'attachment' === $post->post_type ) {
				$bilder[ $post->ID ] = $post;
				continue;
			}
			$titel = sprintf( '%s „%s“', $post->post_type, $post->post_title );
			if ( ! $auch_bearbeitete && self::wurde_bearbeitet( $post ) ) {
				$bericht['behalten'][] = $titel . ' (' . __( 'nach dem Import bearbeitet', 'hundegesundheit-praxis' ) . ')';
				continue;
			}
			if ( 'wp_navigation' === $post->post_type ) {
				wp_delete_post( $post->ID, true );
			} else {
				wp_trash_post( $post->ID );
			}
			$bericht['entfernt'][] = $titel;
		}
		foreach ( $bilder as $id => $bild ) {
			if ( self::bild_wird_verwendet( (int) $id ) ) {
				$bericht['behalten'][] = sprintf( 'Bild „%s“ (%s)', $bild->post_title, __( 'wird noch verwendet', 'hundegesundheit-praxis' ) );
				continue;
			}
			wp_delete_attachment( (int) $id, true );
			$bericht['entfernt'][] = sprintf( 'Bild „%s“', $bild->post_title );
		}
		return $bericht;
	}

	/**
	 * Wurde ein importiertes Element nachträglich verändert?
	 *
	 * @param \WP_Post $post Beitrag.
	 */
	public static function wurde_bearbeitet( \WP_Post $post ): bool {
		$hash = (string) get_post_meta( $post->ID, self::HASH, true );
		if ( '' !== $hash && ! hash_equals( $hash, self::inhalts_hash( $post->post_title, $post->post_content ) ) ) {
			return true;
		}
		// Felder in der Seitenleiste (Preis, Termine, Galeriebilder, Beitragsbild …) zählen ebenfalls als Bearbeitung.
		$meta = (string) get_post_meta( $post->ID, self::META_HASH, true );
		if ( '' === $meta ) {
			// Ältere Importe ohne Feld-Hash: Bei Typen mit Seitenleisten-Feldern lässt sich eine Bearbeitung
			// nicht ausschließen – vorsichtshalber als bearbeitet behandeln (Entfernen nur mit Bestätigung).
			return in_array( $post->post_type, array( Angebot_Typ::TYP, Kurs_Typ::TYP, Galerie_Typ::TYP ), true );
		}
		return ! hash_equals( $meta, self::meta_hash( $post->ID ) );
	}

	/**
	 * Hash über die sichtbaren Felder eines Elements (eigene Metafelder ohne Unterstrich und Beitragsbild).
	 *
	 * @param int $id Beitrag.
	 */
	public static function meta_hash( int $id ): string {
		$felder = array();
		foreach ( (array) get_post_meta( $id ) as $schluessel => $werte ) {
			if ( '_thumbnail_id' === $schluessel || ! str_starts_with( (string) $schluessel, '_' ) ) {
				$felder[ $schluessel ] = array_map( 'maybe_unserialize', (array) $werte );
			}
		}
		ksort( $felder );
		return md5( (string) wp_json_encode( $felder ) );
	}

	/**
	 * Hash über Titel und Inhalt.
	 *
	 * @param string $titel  Titel.
	 * @param string $inhalt Inhalt.
	 */
	public static function inhalts_hash( string $titel, string $inhalt ): string {
		return md5( $titel . "\n" . $inhalt );
	}

	/**
	 * Liest demo/inhalte.json.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function daten(): ?array {
		$json  = file_get_contents( HGP_PFAD . 'demo/inhalte.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
		$daten = json_decode( (string) $json, true );
		return is_array( $daten ) ? $daten : null;
	}

	/**
	 * Vorhandenes Element mit Demo-Schlüssel finden.
	 *
	 * @param string $schluessel Demo-Schlüssel.
	 */
	public static function finden( string $schluessel ): int {
		// Ausdrücklich alle Typen der Beispielinhalte: „any“ schließt nicht durchsuchbare Typen
		// (Galerien, Navigationsmenüs) aus.
		$typen   = array_values( array_unique( array_merge( array_values( get_post_types( array( 'public' => true ) ) ), array( 'wp_navigation', 'hgp_galerie' ) ) ) );
		$treffer = get_posts(
			array(
				'post_type'      => $typen,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'inherit' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::SCHLUESSEL, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- einmalige Verwaltungsaktion.
				'meta_value'     => $schluessel, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- einmalige Verwaltungsaktion.
			)
		);
		return $treffer ? (int) $treffer[0] : 0;
	}


	/**
	 * Bilder aus demo/bilder/ in die Mediathek übernehmen.
	 */
	private function bilder_importieren(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$json      = file_get_contents( HGP_PFAD . 'demo/bilder/nachweis.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
		$nachweise = json_decode( (string) $json, true );
		foreach ( is_array( $nachweise ) ? $nachweise : array() as $bild ) {
			$schluessel = 'bild-' . $bild['datei'];
			$vorhanden  = self::finden( $schluessel );
			if ( $vorhanden ) {
				$this->ids[ $schluessel ]         = $vorhanden;
				$this->bericht['uebersprungen'][] = sprintf( 'Bild %s (bereits vorhanden)', $bild['datei'] );
				continue;
			}
			$quelle = HGP_PFAD . 'demo/bilder/' . $bild['datei'];
			$temp   = wp_tempnam( $bild['datei'] );
			if ( ! $temp || ! copy( $quelle, $temp ) ) {
				$this->bericht['fehler'][] = sprintf( 'Bild %s konnte nicht kopiert werden.', $bild['datei'] );
				continue;
			}
			$beschreibung = sprintf(
				/* translators: 1: Urheber, 2: Lizenz, 3: Quelle */
				__( 'Beispielbild. Foto: %1$s, Lizenz: %2$s, Quelle: %3$s', 'hundegesundheit-praxis' ),
				$bild['urheber'],
				$bild['lizenz'],
				$bild['quelle']
			);
			$id = media_handle_sideload(
				array(
					'name'     => $bild['datei'],
					'tmp_name' => $temp,
				),
				0,
				null,
				array(
					'post_title'   => $bild['alt'],
					'post_content' => $beschreibung,
				)
			);
			if ( is_wp_error( $id ) ) {
				wp_delete_file( $temp );
				$this->bericht['fehler'][] = sprintf( 'Bild %s: %s', $bild['datei'], $id->get_error_message() );
				continue;
			}
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $bild['alt'] ) );
			update_post_meta( $id, self::SCHLUESSEL, $schluessel );
			$this->ids[ $schluessel ]    = (int) $id;
			$this->bericht['erstellt'][] = sprintf( 'Bild %s', $bild['datei'] );
		}
	}

	/**
	 * Ein Angebot, einen Kurs oder einen Beispielartikel anlegen.
	 *
	 * @param array<string, mixed> $angebot Daten.
	 * @param string               $typ     Beitragstyp.
	 * @param string               $art     Bezeichnung für den Bericht.
	 */
	private function angebot_importieren( array $angebot, string $typ = Angebot_Typ::TYP, string $art = 'Angebot' ): void {
		$vorhanden = self::finden( $angebot['id'] );
		if ( $vorhanden ) {
			$this->ids[ $angebot['id'] ]      = $vorhanden;
			$this->bericht['uebersprungen'][] = sprintf( '%s „%s“ (bereits vorhanden)', $art, $angebot['titel'] );
			return;
		}
		$inhalt = self::beitrag_inhalt( $angebot );
		$id     = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $typ,
					'post_status'  => $angebot['status'],
					'post_title'   => $angebot['titel'],
					'post_excerpt' => $angebot['auszug'],
					'post_content' => $inhalt,
					'menu_order'   => (int) ( $angebot['reihenfolge'] ?? 0 ),
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$this->bericht['fehler'][] = sprintf( '%s „%s“: %s', $art, $angebot['titel'], $id->get_error_message() );
			return;
		}
		foreach ( (array) ( $angebot['meta'] ?? array() ) as $schluessel => $wert ) {
			update_post_meta( $id, $schluessel, $wert );
		}
		if ( ! empty( $angebot['termine'] ) ) {
			update_post_meta( $id, 'hgp_termine', self::termine_aus_vorlage( (array) $angebot['termine'] ) );
		}
		if ( ! empty( $angebot['kategorie'] ) ) {
			$term = term_exists( $angebot['kategorie'], 'category' );
			if ( ! $term ) {
				$term = wp_insert_term( $angebot['kategorie'], 'category' );
			}
			if ( ! is_wp_error( $term ) ) {
				wp_set_post_categories( (int) $id, array( (int) $term['term_id'] ) );
			}
		}
		foreach ( (array) ( $angebot['passende_angebote'] ?? array() ) as $verweis ) {
			$ziel = $this->ids[ $verweis ] ?? 0;
			if ( $ziel ) {
				add_post_meta( (int) $id, Wissen::VERWEIS, $ziel );
			}
		}
		$bild = $this->ids[ 'bild-' . ( $angebot['bild'] ?? '' ) ] ?? 0;
		if ( $bild ) {
			set_post_thumbnail( $id, $bild );
		}
		$this->markieren( (int) $id, $angebot['id'] );
		$this->ids[ $angebot['id'] ] = (int) $id;
		$this->bericht['erstellt'][] = sprintf( '%s „%s“ (%s)', $art, $angebot['titel'], 'publish' === $angebot['status'] ? 'veröffentlicht' : 'Entwurf' );
	}

	/**
	 * Blockinhalt eines Angebots, Kurses oder Artikels aus den Demodaten.
	 * Absätze, die mit „## “ beginnen, werden Zwischenüberschriften.
	 *
	 * @param array<string, mixed> $eintrag Daten.
	 */
	public static function beitrag_inhalt( array $eintrag ): string {
		$inhalt = '';
		if ( ! empty( $eintrag['hinweis'] ) ) {
			$inhalt .= '<!-- wp:hgp/demo-hinweis ' . wp_json_encode( array( 'text' => $eintrag['hinweis'] ), JSON_UNESCAPED_UNICODE ) . " /-->\n\n";
		}
		foreach ( (array) $eintrag['inhalt'] as $absatz ) {
			$inhalt .= str_starts_with( $absatz, '## ' )
				? "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( substr( $absatz, 3 ) ) . "</h2>\n<!-- /wp:heading -->\n\n"
				: "<!-- wp:paragraph -->\n<p>" . esc_html( $absatz ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		return trim( $inhalt );
	}

	/**
	 * Relative Termine („in 21 Tagen um 18:00“) in absolute Termine umrechnen.
	 *
	 * @param array<int, array<string, mixed>> $vorlagen Vorlagen.
	 * @return array<int, array<string, mixed>>
	 */
	public static function termine_aus_vorlage( array $vorlagen ): array {
		$heute   = new \DateTimeImmutable( 'today', wp_timezone() );
		$termine = array();
		foreach ( $vorlagen as $nr => $v ) {
			[ $stunde, $minute ] = array_map( 'intval', explode( ':', (string) ( $v['uhrzeit'] ?? '18:00' ) ) );
			$tag                 = $heute->modify( '+' . (int) $v['in_tagen'] . ' days' );
			// Optional auf einen festen Wochentag legen (z. B. Kursabende immer dienstags).
			if ( ! empty( $v['wochentag'] ) && strtolower( $tag->format( 'l' ) ) !== $v['wochentag'] ) {
				$tag = $tag->modify( 'next ' . $v['wochentag'] );
			}
			$beginn    = $tag->setTime( $stunde, $minute );
			$termine[] = array(
				'schluessel'     => 't' . ( $nr + 1 ),
				'beginn'         => $beginn->format( 'Y-m-d\TH:i' ),
				'ende'           => $beginn->modify( '+' . (int) ( $v['dauer_min'] ?? 60 ) . ' minutes' )->format( 'Y-m-d\TH:i' ),
				'ort'            => '',
				'verfuegbarkeit' => (string) ( $v['verfuegbarkeit'] ?? 'offen' ),
				'plaetze'        => $v['plaetze'] ?? null,
				'stand'          => $heute->format( 'Y-m-d' ),
				'hinweis'        => '',
				'extern_id'      => '',
			);
		}
		return $termine;
	}

	/**
	 * Galerie mit Bildern, Unterschriften, Bildkategorien und Fokuspunkten anlegen.
	 *
	 * @param array<string, mixed> $galerie Daten.
	 */
	private function galerie_importieren( array $galerie ): void {
		$vorhanden = self::finden( $galerie['id'] );
		if ( $vorhanden ) {
			$this->ids[ $galerie['id'] ]      = $vorhanden;
			$this->bericht['uebersprungen'][] = sprintf( 'Galerie „%s“ (bereits vorhanden)', $galerie['titel'] );
			return;
		}
		$bilder = array();
		foreach ( $galerie['bilder'] as $eintrag ) {
			$bild = $this->ids[ 'bild-' . $eintrag['bild'] ] ?? 0;
			if ( ! $bild ) {
				continue;
			}
			$bilder[] = array(
				'id'           => $bild,
				'unterschrift' => (string) ( $eintrag['unterschrift'] ?? '' ),
			);
			if ( ! empty( $eintrag['kategorien'] ) ) {
				wp_set_object_terms( $bild, (array) $eintrag['kategorien'], Galerie_Typ::KATEGORIE, true );
			}
			if ( ! empty( $eintrag['fokus'] ) && ! metadata_exists( 'post', $bild, 'hgp_fokus' ) ) {
				update_post_meta( $bild, 'hgp_fokus', Angebot_Typ::fokus_bereinigen( $eintrag['fokus'] ) );
			}
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => Galerie_Typ::TYP,
					'post_status'  => 'publish',
					'post_title'   => $galerie['titel'],
					'post_content' => Galerie_Typ::VORSCHAU,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$this->bericht['fehler'][] = sprintf( 'Galerie „%s“: %s', $galerie['titel'], $id->get_error_message() );
			return;
		}
		update_post_meta( $id, 'hgp_bilder', $bilder );
		update_post_meta( $id, 'hgp_layout', (string) ( $galerie['layout'] ?? 'natuerlich' ) );
		$this->markieren( (int) $id, $galerie['id'] );
		$this->ids[ $galerie['id'] ] = (int) $id;
		$this->bericht['erstellt'][] = sprintf( 'Galerie „%s“ (%d Bilder)', $galerie['titel'], count( $bilder ) );
	}

	/**
	 * Seite (zunächst ohne Inhalt) anlegen, damit Verweise aufgelöst werden können.
	 *
	 * @param array<string, mixed> $seite Daten.
	 */
	private function seite_anlegen( array $seite ): void {
		$vorhanden = self::finden( $seite['id'] );
		if ( $vorhanden ) {
			$this->ids[ $seite['id'] ]        = $vorhanden;
			$this->bericht['uebersprungen'][] = sprintf( 'Seite „%s“ (bereits importiert)', $seite['titel'] );
			return;
		}
		$fremde = get_page_by_path( $seite['slug'], OBJECT, 'page' );
		if ( $fremde ) {
			$this->bericht['uebersprungen'][] = sprintf( 'Seite „%s“ (eine eigene Seite mit der Adresse „%s“ existiert bereits und bleibt unverändert)', $seite['titel'], $seite['slug'] );
			return;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => 'page',
					// Sofort veröffentlicht, damit Verweise zwischen Seiten saubere Adressen erhalten.
					'post_status' => 'publish',
					'post_title'  => $seite['titel'],
					'post_name'   => $seite['slug'],
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$this->bericht['fehler'][] = sprintf( 'Seite „%s“: %s', $seite['titel'], $id->get_error_message() );
			return;
		}
		update_post_meta( $id, self::SCHLUESSEL, $seite['id'] );
		update_post_meta( $id, '_hgp_demo_neu', 1 );
		if ( ! empty( $seite['vorlage'] ) ) {
			update_post_meta( $id, '_wp_page_template', sanitize_key( $seite['vorlage'] ) );
		}
		$this->ids[ $seite['id'] ] = (int) $id;
	}

	/**
	 * Inhalt einer neu angelegten Seite setzen und veröffentlichen.
	 *
	 * @param array<string, mixed> $seite Daten.
	 */
	private function seite_inhalt_setzen( array $seite ): void {
		$id = $this->ids[ $seite['id'] ] ?? 0;
		if ( ! $id || ! get_post_meta( $id, '_hgp_demo_neu', true ) ) {
			return;
		}
		$roh    = (string) file_get_contents( HGP_PFAD . 'demo/seiten/' . basename( $seite['datei'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
		$inhalt = $this->platzhalter_ersetzen( $roh );
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_content' => $inhalt,
					'post_status'  => 'publish',
				)
			)
		);
		delete_post_meta( $id, '_hgp_demo_neu' );
		$post = get_post( $id );
		update_post_meta( $id, self::HASH, self::inhalts_hash( $post->post_title, $post->post_content ) );
		$this->bericht['erstellt'][] = sprintf( 'Seite „%s“', $seite['titel'] );
	}

	/**
	 * Platzhalter in Seiteninhalten ersetzen.
	 *
	 * %%bild-id:name%%, %%bild-url:name%%, %%bild-url-large:name%%, %%bild-alt:name%%, %%seite-url:id%%
	 *
	 * @param string $inhalt Rohinhalt.
	 */
	private function platzhalter_ersetzen( string $inhalt ): string {
		return (string) preg_replace_callback(
			'/%%(bild-id|bild-url|bild-url-large|bild-alt|seite-url|id):([a-z0-9\-]+)%%/',
			function ( array $t ): string {
				[ , $art, $name ] = $t;
				if ( 'id' === $art ) {
					return (string) ( $this->ids[ $name ] ?? 0 );
				}
				if ( 'seite-url' === $art ) {
					$id = $this->ids[ $name ] ?? 0;
					return $id ? (string) get_permalink( $id ) : '';
				}
				$bild = $this->ids[ 'bild-' . $name . '.jpg' ] ?? 0;
				switch ( $art ) {
					case 'bild-id':
						return (string) $bild;
					case 'bild-url':
						return $bild ? (string) wp_get_attachment_image_url( $bild, 'full' ) : '';
					case 'bild-url-large':
						return $bild ? (string) wp_get_attachment_image_url( $bild, 'large' ) : '';
					case 'bild-alt':
						return $bild ? esc_attr( (string) get_post_meta( $bild, '_wp_attachment_image_alt', true ) ) : '';
				}
				return '';
			},
			$inhalt
		);
	}

	/**
	 * Navigationsmenü anlegen, wenn noch keines mit dieser Kurzbezeichnung existiert.
	 *
	 * @param array<string, mixed> $menue Daten.
	 */
	private function menue_importieren( array $menue ): void {
		$fremd = get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'name'           => $menue['slug'],
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $fremd || self::finden( $menue['id'] ) ) {
			$this->bericht['uebersprungen'][] = sprintf( 'Menü „%s“ (existiert bereits)', $menue['titel'] );
			return;
		}
		$bloecke = array();
		foreach ( $menue['eintraege'] as $eintrag ) {
			if ( ! empty( $eintrag['archiv'] ) ) {
				$url = get_post_type_archive_link( $eintrag['archiv'] );
				if ( $url ) {
					$bloecke[] = '<!-- wp:navigation-link ' . wp_json_encode(
						array(
							'label'     => $eintrag['label'],
							'url'       => $url,
							'kind'      => 'custom',
							// Das Theme blendet den Link aus, solange es keine passenden Inhalte gibt.
							'className' => (string) ( $eintrag['klasse'] ?? 'hgt-braucht-angebote' ),
						),
						JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
					) . ' /-->';
				}
				continue;
			}
			$id = $this->ids[ $eintrag['seite'] ] ?? 0;
			if ( ! $id ) {
				continue;
			}
			$bloecke[] = '<!-- wp:navigation-link ' . wp_json_encode(
				array(
					'label' => $eintrag['label'],
					'type'  => 'page',
					'id'    => $id,
					'url'   => get_permalink( $id ),
					'kind'  => 'post-type',
				),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			) . ' /-->';
		}
		$inhalt = implode( "\n", $bloecke );
		$id     = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_navigation',
					'post_status'  => 'publish',
					'post_title'   => $menue['titel'],
					'post_name'    => $menue['slug'],
					'post_content' => $inhalt,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$this->bericht['fehler'][] = sprintf( 'Menü „%s“: %s', $menue['titel'], $id->get_error_message() );
			return;
		}
		$this->markieren( (int) $id, $menue['id'] );
		$this->bericht['erstellt'][] = sprintf( 'Menü „%s“', $menue['titel'] );
	}

	/**
	 * Fehlende Einstellungen (z. B. Kontaktseite) ergänzen – vorhandene bleiben.
	 *
	 * @param array<string, mixed> $daten Demodaten.
	 */
	private function einstellungen_ergaenzen( array $daten ): void {
		$werte = Einstellungen::alle();
		if ( empty( $werte['kontaktseite'] ) && ! empty( $this->ids[ $daten['einstellungen']['kontaktseite'] ] ) ) {
			$werte['kontaktseite'] = $this->ids[ $daten['einstellungen']['kontaktseite'] ];
			update_option( Einstellungen::OPTION, $werte );
			$this->bericht['erstellt'][] = 'Einstellung „Kontaktseite“';
		}
	}

	/**
	 * Startseite nur setzen, wenn noch keine statische Startseite eingerichtet ist.
	 *
	 * @param string $schluessel Demo-Schlüssel der Startseite.
	 */
	private function startseite_setzen( string $schluessel ): void {
		$id = $this->ids[ $schluessel ] ?? 0;
		if ( ! $id ) {
			return;
		}
		if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
			$this->bericht['uebersprungen'][] = 'Startseite (es ist bereits eine Startseite festgelegt)';
			return;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $id );
		$this->bericht['erstellt'][] = 'Einstellung „Startseite“';
	}

	/**
	 * Demo-Schlüssel und Hash setzen.
	 *
	 * @param int    $id         Beitrag.
	 * @param string $schluessel Demo-Schlüssel.
	 */
	private function markieren( int $id, string $schluessel ): void {
		$post = get_post( $id );
		update_post_meta( $id, self::SCHLUESSEL, $schluessel );
		update_post_meta( $id, self::HASH, self::inhalts_hash( $post->post_title, $post->post_content ) );
		update_post_meta( $id, self::META_HASH, self::meta_hash( $id ) );
	}

	/**
	 * Wird ein Bild noch verwendet (Beitragsbild, im Inhalt, in einer Galerie, als Logo oder Website-Icon)?
	 *
	 * @param int $id Anhang.
	 */
	private static function bild_wird_verwendet( int $id ): bool {
		global $wpdb;
		if ( in_array( $id, array( (int) get_option( 'site_logo' ), (int) get_option( 'site_icon' ) ), true ) ) {
			return true;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- einmalige Verwaltungsaktion.
		$als_beitragsbild = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_thumbnail_id' AND pm.meta_value = %d AND p.post_status <> 'trash'", $id ) );
		// „wp-image-12“ darf nicht auf „wp-image-123“ passen.
		$im_inhalt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status NOT IN ('trash','inherit','auto-draft') AND post_content REGEXP %s", 'wp-image-' . $id . '([^0-9]|$)' ) );
		// In Galerien (auch eigenen): Bildliste hgp_bilder als serialisiertes Array mit „id“.
		$in_galerie = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'hgp_bilder' AND p.post_status <> 'trash' AND pm.meta_value LIKE %s", '%' . $wpdb->esc_like( 's:2:"id";i:' . $id . ';' ) . '%' ) );
		// phpcs:enable
		return $als_beitragsbild + $im_inhalt + $in_galerie > 0;
	}
}
