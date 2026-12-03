<?php
/**
 * Inhaltstyp „Kurs“ mit Terminen.
 *
 * Termine werden als lokale Zeit („Y-m-d\TH:i“) in der Zeitzone der Website gespeichert.
 * Vergangene Termine werden nicht angezeigt. Verfügbarkeiten sind Angaben „laut Stand vom …“ –
 * es gibt keine Reservierung.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Registrierung, Termine und Hilfsfunktionen für Kurse.
 */
final class Kurs_Typ {

	public const TYP              = 'hgp_kurs';
	public const KURSART          = 'hgp_kursart';
	public const VERFUEGBARKEITEN = array( 'offen', 'wenige', 'ausgebucht', 'abgesagt' );

	/**
	 * Registrierung.
	 */
	public static function registrieren(): void {
		register_post_type(
			self::TYP,
			array(
				'labels'          => array(
					'name'                  => __( 'Kurse', 'hundegesundheit-praxis' ),
					'singular_name'         => __( 'Kurs', 'hundegesundheit-praxis' ),
					'menu_name'             => __( 'Kurse', 'hundegesundheit-praxis' ),
					'add_new'               => __( 'Neuer Kurs', 'hundegesundheit-praxis' ),
					'add_new_item'          => __( 'Neuen Kurs anlegen', 'hundegesundheit-praxis' ),
					'edit_item'             => __( 'Kurs bearbeiten', 'hundegesundheit-praxis' ),
					'new_item'              => __( 'Neuer Kurs', 'hundegesundheit-praxis' ),
					'view_item'             => __( 'Kurs ansehen', 'hundegesundheit-praxis' ),
					'view_items'            => __( 'Kurse ansehen', 'hundegesundheit-praxis' ),
					'search_items'          => __( 'Kurse durchsuchen', 'hundegesundheit-praxis' ),
					'not_found'             => __( 'Keine Kurse gefunden.', 'hundegesundheit-praxis' ),
					'not_found_in_trash'    => __( 'Keine Kurse im Papierkorb.', 'hundegesundheit-praxis' ),
					'all_items'             => __( 'Alle Kurse', 'hundegesundheit-praxis' ),
					'archives'              => __( 'Kursübersicht', 'hundegesundheit-praxis' ),
					'featured_image'        => __( 'Kursbild', 'hundegesundheit-praxis' ),
					'set_featured_image'    => __( 'Kursbild festlegen', 'hundegesundheit-praxis' ),
					'remove_featured_image' => __( 'Kursbild entfernen', 'hundegesundheit-praxis' ),
				),
				'description'     => __( 'Kurse und Workshops mit festen Terminen.', 'hundegesundheit-praxis' ),
				'public'          => true,
				'show_in_rest'    => true,
				'has_archive'     => _x( 'kurse', 'URL-Teil der Kursübersicht', 'hundegesundheit-praxis' ),
				'rewrite'         => array(
					'slug'       => _x( 'kurse', 'URL-Teil der Kursübersicht', 'hundegesundheit-praxis' ),
					'with_front' => false,
				),
				'menu_icon'       => 'dashicons-calendar-alt',
				'menu_position'   => 21,
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
		register_taxonomy(
			self::KURSART,
			self::TYP,
			array(
				'labels'            => array(
					'name'          => __( 'Kursarten', 'hundegesundheit-praxis' ),
					'singular_name' => __( 'Kursart', 'hundegesundheit-praxis' ),
					'add_new_item'  => __( 'Neue Kursart anlegen', 'hundegesundheit-praxis' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
			)
		);

		$recht = array( Angebot_Typ::class, 'darf_bearbeiten' );
		$text  = array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => $recht,
		);
		$lang  = array_merge( $text, array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
		foreach ( array( 'hgp_dauer', 'hgp_preis_einheit', 'hgp_kursort', 'hgp_anfrage_text' ) as $feld ) {
			register_post_meta( self::TYP, $feld, $text );
		}
		foreach ( array( 'hgp_zielgruppe', 'hgp_voraussetzungen', 'hgp_ablauf', 'hgp_leistungsumfang' ) as $feld ) {
			register_post_meta( self::TYP, $feld, $lang );
		}
		register_post_meta(
			self::TYP,
			'hgp_preisart',
			array_merge(
				$text,
				array(
					'default'           => 'keine',
					'sanitize_callback' => static fn( $wert ) => in_array( $wert, Angebot_Typ::PREISARTEN, true ) ? $wert : 'keine',
					'show_in_rest'      => array( 'schema' => array( 'enum' => Angebot_Typ::PREISARTEN ) ),
				)
			)
		);
		register_post_meta(
			self::TYP,
			'hgp_preis_cent',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $recht,
			)
		);
		register_post_meta(
			self::TYP,
			'hgp_anfrage_anzeigen',
			array(
				'type'          => 'boolean',
				'single'        => true,
				'default'       => true,
				'show_in_rest'  => true,
				'auth_callback' => $recht,
			)
		);
		register_post_meta(
			self::TYP,
			'hgp_termine',
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'sanitize_callback' => array( self::class, 'termine_bereinigen' ),
				'auth_callback'     => $recht,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'properties'           => array(
								'schluessel'     => array( 'type' => 'string' ),
								'beginn'         => array( 'type' => 'string' ),
								'ende'           => array( 'type' => 'string' ),
								'ort'            => array( 'type' => 'string' ),
								'verfuegbarkeit' => array(
									'type' => 'string',
									'enum' => self::VERFUEGBARKEITEN,
								),
								'plaetze'        => array( 'type' => array( 'integer', 'null' ) ),
								'stand'          => array( 'type' => 'string' ),
								'hinweis'        => array( 'type' => 'string' ),
								'extern_id'      => array( 'type' => 'string' ),
							),
						),
					),
				),
			)
		);

		add_action( 'updated_post_meta', array( self::class, 'termine_geaendert' ), 10, 3 );
		add_action( 'added_post_meta', array( self::class, 'termine_geaendert' ), 10, 3 );
	}

	/**
	 * Kurs-Panels im Editor.
	 */
	public static function editor_skript(): void {
		$bildschirm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $bildschirm || self::TYP !== $bildschirm->post_type ) {
			return;
		}
		$asset = include HGP_PFAD . 'assets/js/kurs-panel.asset.php';
		wp_enqueue_script( 'hgp-kurs-panel', HGP_URL . 'assets/js/kurs-panel.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'hgp-kurs-panel', 'hundegesundheit-praxis' );
	}

	/**
	 * Termine bereinigen: gültiges Datum, bekannte Verfügbarkeit, eindeutiger Schlüssel.
	 *
	 * @param mixed $wert Rohwert.
	 * @return array<int, array<string, mixed>>
	 */
	public static function termine_bereinigen( $wert ): array {
		$ergebnis   = array();
		$schluessel = array();
		foreach ( is_array( $wert ) ? $wert : array() as $termin ) {
			if ( ! is_array( $termin ) ) {
				continue;
			}
			$beginn = self::zeit_bereinigen( (string) ( $termin['beginn'] ?? '' ) );
			if ( '' === $beginn ) {
				continue;
			}
			$ende = self::zeit_bereinigen( (string) ( $termin['ende'] ?? '' ) );
			if ( '' !== $ende && $ende < $beginn ) {
				$ende = '';
			}
			$id = sanitize_key( (string) ( $termin['schluessel'] ?? '' ) );
			if ( '' === $id || isset( $schluessel[ $id ] ) ) {
				$id = substr( md5( $beginn . wp_rand() ), 0, 8 );
			}
			$schluessel[ $id ] = true;
			$plaetze           = $termin['plaetze'] ?? null;
			$stand             = (string) ( $termin['stand'] ?? '' );
			$ergebnis[]        = array(
				'schluessel'     => $id,
				'beginn'         => $beginn,
				'ende'           => $ende,
				'ort'            => sanitize_text_field( (string) ( $termin['ort'] ?? '' ) ),
				'verfuegbarkeit' => in_array( $termin['verfuegbarkeit'] ?? '', self::VERFUEGBARKEITEN, true ) ? $termin['verfuegbarkeit'] : 'offen',
				'plaetze'        => ( null === $plaetze || '' === $plaetze ) ? null : max( 0, min( 999, (int) $plaetze ) ),
				'stand'          => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $stand ) ? $stand : '',
				'hinweis'        => sanitize_text_field( (string) ( $termin['hinweis'] ?? '' ) ),
				'extern_id'      => sanitize_text_field( (string) ( $termin['extern_id'] ?? '' ) ),
			);
		}
		usort( $ergebnis, static fn( $a, $b ) => strcmp( $a['beginn'], $b['beginn'] ) );
		return $ergebnis;
	}

	/**
	 * Lokale Zeit auf „Y-m-d\TH:i“ prüfen.
	 *
	 * @param string $zeit Eingabe.
	 */
	private static function zeit_bereinigen( string $zeit ): string {
		$zeit = substr( str_replace( ' ', 'T', trim( $zeit ) ), 0, 16 );
		$obj  = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $zeit, wp_timezone() );
		return ( $obj && $obj->format( 'Y-m-d\TH:i' ) === $zeit ) ? $zeit : '';
	}

	/**
	 * Zeitstempel einer lokalen Terminzeit.
	 *
	 * @param string $zeit „Y-m-d\TH:i“.
	 */
	public static function zeitstempel( string $zeit ): int {
		$obj = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $zeit, wp_timezone() );
		return $obj ? $obj->getTimestamp() : 0;
	}

	/**
	 * Aktive Terminquelle (austauschbar über den Filter „hgp_termin_quelle“).
	 */
	public static function quelle(): Termin_Quelle {
		/**
		 * Terminquelle austauschen, z. B. für eine Praxisplaner-Anbindung.
		 *
		 * @param Termin_Quelle $quelle Standardquelle.
		 */
		$quelle = apply_filters( 'hgp_termin_quelle', new Termin_Quelle_Meta() );
		return $quelle instanceof Termin_Quelle ? $quelle : new Termin_Quelle_Meta();
	}

	/**
	 * Termine eines Kurses, nach Beginn sortiert.
	 *
	 * @param int      $kurs_id     Kurs.
	 * @param bool     $nur_kuenftige Nur Termine, die noch nicht vorbei sind.
	 * @param int|null $jetzt       Zeitpunkt (für Tests).
	 * @return array<int, array<string, mixed>>
	 */
	public static function termine( int $kurs_id, bool $nur_kuenftige = true, ?int $jetzt = null ): array {
		$jetzt   = $jetzt ?? time();
		$termine = self::termine_bereinigen( self::quelle()->termine( $kurs_id ) );
		if ( $nur_kuenftige ) {
			$termine = array_values(
				array_filter(
					$termine,
					static fn( $t ) => self::zeitstempel( '' !== $t['ende'] ? $t['ende'] : $t['beginn'] ) >= $jetzt
				)
			);
		}
		return $termine;
	}

	/**
	 * Einen Termin anhand seines Schlüssels finden (nur künftige).
	 *
	 * @param int    $kurs_id    Kurs.
	 * @param string $schluessel Schlüssel.
	 * @return array<string, mixed>|null
	 */
	public static function termin( int $kurs_id, string $schluessel ): ?array {
		foreach ( self::termine( $kurs_id ) as $termin ) {
			if ( $termin['schluessel'] === $schluessel ) {
				return $termin;
			}
		}
		return null;
	}

	/**
	 * Veröffentlichte Kurse mit künftigen Terminen, nach dem nächsten Termin sortiert.
	 *
	 * @param int $anzahl Höchstzahl (0 = alle).
	 * @return \WP_Post[]
	 */
	public static function kommende_kurse( int $anzahl = 0 ): array {
		$kurse      = get_posts(
			array(
				'post_type'      => self::TYP,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'no_found_rows'  => true,
			)
		);
		$mit_termin = array();
		foreach ( $kurse as $kurs ) {
			$termine = self::termine( $kurs->ID );
			if ( $termine ) {
				$mit_termin[] = array( self::zeitstempel( $termine[0]['beginn'] ), $kurs );
			}
		}
		usort( $mit_termin, static fn( $a, $b ) => $a[0] <=> $b[0] );
		$liste = array_column( $mit_termin, 1 );
		return $anzahl > 0 ? array_slice( $liste, 0, $anzahl ) : $liste;
	}

	/**
	 * Datum und Uhrzeit eines Termins, z. B. „Di., 12. Januar 2027, 18:00–19:30 Uhr“ (Kurzform des Wochentags aus der Sprachdatei).
	 *
	 * @param array<string, mixed> $termin Termin.
	 */
	public static function termin_text( array $termin ): string {
		$beginn = self::zeitstempel( $termin['beginn'] );
		$datum  = wp_date( 'D, j. F Y', $beginn );
		$zeit   = wp_date( 'H:i', $beginn );
		if ( '' !== $termin['ende'] ) {
			$ende = self::zeitstempel( $termin['ende'] );
			if ( wp_date( 'Y-m-d', $ende ) === wp_date( 'Y-m-d', $beginn ) ) {
				/* translators: 1: Datum, 2: Beginn, 3: Ende */
				return sprintf( __( '%1$s, %2$s–%3$s Uhr', 'hundegesundheit-praxis' ), $datum, $zeit, wp_date( 'H:i', $ende ) );
			}
			/* translators: 1: Beginn (Datum, Uhrzeit), 2: Ende (Datum, Uhrzeit) */
			return sprintf( __( '%1$s bis %2$s', 'hundegesundheit-praxis' ), $datum . ', ' . $zeit . ' Uhr', wp_date( 'D, j. F Y, H:i', $ende ) . ' Uhr' );
		}
		/* translators: 1: Datum, 2: Uhrzeit */
		return sprintf( __( '%1$s, %2$s Uhr', 'hundegesundheit-praxis' ), $datum, $zeit );
	}

	/**
	 * Kurzform für Auswahllisten, z. B. „12.01.2027, 18:00 Uhr“.
	 *
	 * @param array<string, mixed> $termin Termin.
	 */
	public static function termin_kurz( array $termin ): string {
		/* translators: %s: Datum und Uhrzeit */
		return sprintf( __( '%s Uhr', 'hundegesundheit-praxis' ), wp_date( 'd.m.Y, H:i', self::zeitstempel( $termin['beginn'] ) ) );
	}

	/**
	 * Verfügbarkeit als Text, z. B. „Noch Plätze frei (4) – laut Stand vom 03.12.2026“.
	 *
	 * @param array<string, mixed> $termin Termin.
	 */
	public static function verfuegbarkeit_text( array $termin ): string {
		$texte = array(
			'offen'      => __( 'Noch Plätze frei', 'hundegesundheit-praxis' ),
			'wenige'     => __( 'Nur noch wenige Plätze', 'hundegesundheit-praxis' ),
			'ausgebucht' => __( 'Ausgebucht', 'hundegesundheit-praxis' ),
			'abgesagt'   => __( 'Fällt aus', 'hundegesundheit-praxis' ),
		);
		$text  = $texte[ $termin['verfuegbarkeit'] ] ?? '';
		if ( null !== $termin['plaetze'] && in_array( $termin['verfuegbarkeit'], array( 'offen', 'wenige' ), true ) ) {
			/* translators: %d: freie Plätze */
			$text .= ' ' . sprintf( _n( '(%d freier Platz)', '(%d freie Plätze)', (int) $termin['plaetze'], 'hundegesundheit-praxis' ), (int) $termin['plaetze'] );
		}
		if ( '' !== $termin['stand'] && in_array( $termin['verfuegbarkeit'], array( 'offen', 'wenige' ), true ) ) {
			$stand = \DateTimeImmutable::createFromFormat( 'Y-m-d', $termin['stand'], wp_timezone() );
			if ( $stand ) {
				/* translators: %s: Datum */
				$text .= ' – ' . sprintf( __( 'laut Stand vom %s', 'hundegesundheit-praxis' ), wp_date( 'd.m.Y', $stand->getTimestamp() ) );
			}
		}
		return $text;
	}

	/**
	 * Kann zu diesem Termin angefragt werden?
	 *
	 * @param array<string, mixed> $termin Termin.
	 */
	public static function anfragbar( array $termin ): bool {
		return in_array( $termin['verfuegbarkeit'], array( 'offen', 'wenige' ), true );
	}

	/**
	 * Link zur Anfrage für einen Kurs oder Termin (leer ohne veröffentlichte Kontaktseite).
	 *
	 * @param int    $kurs_id    Kurs.
	 * @param string $schluessel Termin (optional).
	 */
	public static function anfrage_url( int $kurs_id, string $schluessel = '' ): string {
		$seite = (int) Einstellungen::wert( 'kontaktseite' );
		if ( ! $seite || 'publish' !== get_post_status( $seite ) ) {
			return '';
		}
		$argumente = array( 'kurs' => $kurs_id );
		if ( '' !== $schluessel ) {
			$argumente['termin'] = $schluessel;
		}
		return (string) add_query_arg( $argumente, get_permalink( $seite ) ) . '#anfrage';
	}

	/**
	 * Zuletzt endender Termin als Metawert (für Abfragen „hat künftige Termine“).
	 *
	 * @param int    $meta_id    Meta-ID.
	 * @param int    $post_id    Beitrag.
	 * @param string $schluessel Metaschlüssel.
	 */
	public static function termine_geaendert( $meta_id, $post_id, $schluessel ): void {
		if ( 'hgp_termine' !== $schluessel || self::TYP !== get_post_type( $post_id ) ) {
			return;
		}
		$termine = self::termine( (int) $post_id, false );
		$letzter = 0;
		foreach ( $termine as $t ) {
			$letzter = max( $letzter, self::zeitstempel( '' !== $t['ende'] ? $t['ende'] : $t['beginn'] ) );
		}
		update_post_meta( (int) $post_id, '_hgp_letzter_termin', $letzter );
	}

	/**
	 * Auswahlmöglichkeiten für das Anfrageformular (Filter „hgp_anfrage_bezuege“).
	 *
	 * @param array<string, string> $liste Bisherige Auswahl.
	 * @return array<string, string>
	 */
	public static function bezuege( array $liste ): array {
		foreach ( self::kommende_kurse() as $kurs ) {
			$titel = get_the_title( $kurs );
			foreach ( self::termine( $kurs->ID ) as $termin ) {
				if ( self::anfragbar( $termin ) ) {
					/* translators: 1: Kurs, 2: Termin */
					$liste[ 'kurs:' . $kurs->ID . ':' . $termin['schluessel'] ] = sprintf( __( 'Kurs: %1$s – %2$s', 'hundegesundheit-praxis' ), $titel, self::termin_kurz( $termin ) );
				}
			}
		}
		return $liste;
	}
}
