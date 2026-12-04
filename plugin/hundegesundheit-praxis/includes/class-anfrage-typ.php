<?php
/**
 * Inhaltstyp „Anfrage“: nicht öffentlich, eigene Status und Berechtigungen.
 *
 * Es gibt keine öffentliche URL, keine REST-Route, keinen Export und keine Suche für Anfragen.
 * Gespeichert wird keine IP-Adresse.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Registrierung, Status, Rollen und Zugriff auf Anfragedaten.
 */
final class Anfrage_Typ {

	public const TYP        = 'hgp_anfrage';
	public const RECHT      = 'hgp_anfragen_verwalten';
	public const ROLLE      = 'hgp_praxisteam';
	public const OFFEN      = 'hgp_offen';
	public const ERLEDIGT   = 'hgp_erledigt';
	public const SPAM       = 'hgp_spamverdacht';
	public const TEST       = 'hgp_test';
	public const DB_VERSION = 2;

	/**
	 * Registrierung.
	 */
	public static function registrieren(): void {
		register_post_type(
			self::TYP,
			array(
				'labels'              => array(
					'name'          => __( 'Anfragen', 'hundegesundheit-praxis' ),
					'singular_name' => __( 'Anfrage', 'hundegesundheit-praxis' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => false,
				'supports'            => array( 'title' ),
				'capabilities'        => array(
					'edit_post'          => self::RECHT,
					'read_post'          => self::RECHT,
					'delete_post'        => self::RECHT,
					'edit_posts'         => self::RECHT,
					'edit_others_posts'  => self::RECHT,
					'delete_posts'       => self::RECHT,
					'publish_posts'      => self::RECHT,
					'read_private_posts' => self::RECHT,
					'create_posts'       => 'do_not_allow',
				),
				'map_meta_cap'        => false,
			)
		);
		foreach ( self::status_namen() as $status => $name ) {
			register_post_status(
				$status,
				array(
					'label'                     => $name,
					'public'                    => false,
					'internal'                  => true,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => false,
					'show_in_admin_status_list' => false,
				)
			);
		}
	}

	/**
	 * Beschriftungen der Status.
	 *
	 * @return array<string, string>
	 */
	public static function status_namen(): array {
		return array(
			self::OFFEN    => __( 'Offen', 'hundegesundheit-praxis' ),
			self::ERLEDIGT => __( 'Erledigt', 'hundegesundheit-praxis' ),
			self::SPAM     => __( 'Spamverdacht', 'hundegesundheit-praxis' ),
			self::TEST     => __( 'Test', 'hundegesundheit-praxis' ),
		);
	}

	/**
	 * Rolle „Praxisteam“ und Berechtigung für Administratoren anlegen (idempotent).
	 */
	public static function rollen_einrichten(): void {
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( self::RECHT ) ) {
			$admin->add_cap( self::RECHT );
		}
		remove_role( self::ROLLE );
		add_role(
			self::ROLLE,
			__( 'Praxisteam', 'hundegesundheit-praxis' ),
			array(
				'read'                   => true,
				'upload_files'           => true,
				'edit_posts'             => true,
				'edit_others_posts'      => true,
				'edit_published_posts'   => true,
				'publish_posts'          => true,
				'delete_posts'           => true,
				'delete_published_posts' => true,
				self::RECHT              => true,
			)
		);
		update_option( 'hgp_db_version', self::DB_VERSION, false );
	}

	/**
	 * Nach Updates fehlende Einrichtung nachholen.
	 */
	public static function aktualisieren(): void {
		if ( (int) get_option( 'hgp_db_version', 0 ) < self::DB_VERSION ) {
			self::rollen_einrichten();
		}
	}

	/**
	 * Alle Daten einer Anfrage.
	 *
	 * @param int $id Anfrage.
	 * @return array<string, mixed>|null
	 */
	public static function daten( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post || self::TYP !== $post->post_type ) {
			return null;
		}
		return array(
			'id'          => $post->ID,
			'datum'       => $post->post_date,
			'status'      => $post->post_status,
			'name'        => (string) get_post_meta( $id, '_hgp_name', true ),
			'email'       => (string) get_post_meta( $id, '_hgp_email', true ),
			'telefon'     => (string) get_post_meta( $id, '_hgp_telefon', true ),
			'bezug'       => (string) get_post_meta( $id, '_hgp_bezug_titel', true ),
			'nachricht'   => $post->post_content,
			'versand'     => (string) get_post_meta( $id, '_hgp_versand', true ),
			'fehler'      => (string) get_post_meta( $id, '_hgp_fehler', true ),
			'versuche'    => (int) get_post_meta( $id, '_hgp_versuche', true ),
			'spamgruende' => (array) get_post_meta( $id, '_hgp_spamgruende', true ),
		);
	}

	/**
	 * Status setzen (merkt sich bei „erledigt“ den Zeitpunkt für die Löschfrist).
	 *
	 * @param int    $id     Anfrage.
	 * @param string $status Neuer Status.
	 */
	public static function status_setzen( int $id, string $status ): void {
		if ( ! array_key_exists( $status, self::status_namen() ) ) {
			return;
		}
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $status,
			)
		);
		if ( self::ERLEDIGT === $status ) {
			update_post_meta( $id, '_hgp_erledigt_am', time() );
		} else {
			delete_post_meta( $id, '_hgp_erledigt_am' );
		}
	}

	/**
	 * Anzahl Anfragen je Status.
	 *
	 * @param string $status Status.
	 */
	public static function anzahl( string $status ): int {
		$zahlen = wp_count_posts( self::TYP );
		return (int) ( $zahlen->$status ?? 0 );
	}

	/**
	 * Anzahl Anfragen, deren E-Mail nicht zugestellt werden konnte.
	 */
	public static function anzahl_fehlgeschlagen(): int {
		$ids = get_posts(
			array(
				'post_type'      => self::TYP,
				'post_status'    => array( self::OFFEN, self::ERLEDIGT ),
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => '_hgp_versand', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- kleine Datenmenge.
				'meta_value'     => 'fehlgeschlagen', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- kleine Datenmenge.
			)
		);
		return count( $ids );
	}

	/**
	 * Gilt die Installation als frisch? (Grundlage für die Vorauswahl des Testmodus im Assistenten.)
	 *
	 * Frisch: noch nie eine Anfrage, keine Empfängeradresse gespeichert, keine eigenen veröffentlichten
	 * Seiten außer den Standardinhalten von WordPress und den Beispielinhalten.
	 */
	public static function ist_frische_installation(): bool {
		if ( get_posts(
			array(
				'post_type'      => self::TYP,
				// Ausdrücklich alle eigenen Status: „any“ schließt interne Status aus.
				'post_status'    => array_merge( array_keys( self::status_namen() ), array( 'trash' ) ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		) ) {
			return false;
		}
		if ( '' !== (string) Einstellungen::wert( 'empfaenger' ) ) {
			return false;
		}
		$eigene   = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- einmalige Prüfung.
					array(
						'key'     => Demo_Import::SCHLUESSEL,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		$standard = array( (int) get_option( 'wp_page_for_privacy_policy' ) );
		foreach ( $eigene as $id ) {
			if ( ! in_array( (int) $id, $standard, true ) && ! in_array( get_post_field( 'post_name', $id ), self::standard_slugs( 'sample-page' ), true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Mögliche Titelformen eines WordPress-Standardinhalts („sample-page“, „hello-world“): englisch,
	 * in der Sprache der Website (wie bei der Installation übersetzt) und bekannte deutsche Formen.
	 *
	 * @param string $slug Englische Titelform.
	 * @return string[]
	 */
	public static function standard_slugs( string $slug ): array {
		$bekannt = array(
			'sample-page' => array( 'beispielseite', 'beispiel-seite' ),
			'hello-world' => array( 'hallo-welt' ),
		);
		// phpcs:ignore WordPress.WP.I18n -- bewusst die Übersetzung von WordPress selbst, wie bei der Installation.
		$uebersetzt = translate( $slug, 'default' );
		return array_values( array_unique( array_merge( array( $slug, sanitize_title( $uebersetzt ) ), $bekannt[ $slug ] ?? array() ) ) );
	}
}
