<?php
/**
 * Wissensbereich: gezielte Sichtbarkeit und Verweise zwischen Artikeln und Angeboten.
 *
 * Solange es keine echten veröffentlichten Artikel gibt (Beiträge ohne Demo-Kennung), gilt für
 * Besucher – und nur für die festgelegte Wissensbereich-Seite:
 * - die Seite liefert 404 und „noindex“ und fehlt in der Sitemap,
 * - Navigationslinks auf diese Seite und Abschnitte mit der Klasse „hgt-wissen-abschnitt“ entfallen.
 * Kategoriearchive, einzelne Beiträge, Feeds und andere Beitragslisten bleiben unberührt.
 * Redakteure sehen die Seite mit einem Hinweis.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Wissensbereich.
 */
final class Wissen {

	public const ABSCHNITT_KLASSE = 'hgt-wissen-abschnitt';
	public const VERWEIS          = 'hgp_passendes_angebot';

	/**
	 * Zwischenspeicher je Anfrage.
	 *
	 * @var array<string, mixed>
	 */
	private static array $merker = array();

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'init', array( self::class, 'felder' ) );
		add_action( 'template_redirect', array( self::class, 'seite_pruefen' ), 5 );
		add_filter( 'wp_robots', array( self::class, 'robots' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( self::class, 'sitemap' ), 10, 2 );
		add_filter( 'render_block', array( self::class, 'bloecke_filtern' ), 10, 2 );
		add_filter( 'get_pages', array( self::class, 'seitenliste' ) );
		add_filter( 'hgt_menue_eintrag_hinweis', array( self::class, 'menue_hinweis' ), 10, 2 );
		add_action( 'wp_body_open', array( self::class, 'redaktionshinweis' ) );
		foreach ( array( 'save_post', 'deleted_post', 'transition_post_status' ) as $hook ) {
			add_action( $hook, array( self::class, 'zuruecksetzen' ) );
		}
	}

	/**
	 * Metafeld: passende Angebote eines Artikels (mehrere Einträge).
	 */
	public static function felder(): void {
		register_post_meta(
			'post',
			self::VERWEIS,
			array(
				'type'              => 'integer',
				'single'            => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => array( Angebot_Typ::class, 'darf_bearbeiten' ),
			)
		);
	}

	/**
	 * Zwischenspeicher leeren.
	 */
	public static function zuruecksetzen(): void {
		self::$merker = array();
	}

	/**
	 * ID der Wissensbereich-Seite: Einstellung, sonst Beitragsseite, sonst die Beispielseite „Wissen“.
	 */
	public static function seite_id(): int {
		if ( ! array_key_exists( 'seite', self::$merker ) ) {
			$id = (int) Einstellungen::wert( 'wissen_seite' );
			if ( ! $id ) {
				$id = (int) get_option( 'page_for_posts' );
			}
			if ( ! $id ) {
				$id = Demo_Import::finden( 'seite-wissen' );
			}
			self::$merker['seite'] = ( $id && 'page' === get_post_type( $id ) ) ? $id : 0;
		}
		return self::$merker['seite'];
	}

	/**
	 * Standardbeitrag einer frischen WordPress-Installation („Hallo Welt!“), falls noch vorhanden.
	 *
	 * @return int[]
	 */
	public static function standardbeitraege(): array {
		$post = get_post( 1 );
		return ( $post && 'post' === $post->post_type && in_array( $post->post_name, Anfrage_Typ::standard_slugs( 'hello-world' ), true ) ) ? array( 1 ) : array();
	}

	/**
	 * Gibt es mindestens einen echten veröffentlichten Artikel?
	 * Nicht mitgezählt: Beispielartikel (Demo-Kennung) und der WordPress-Standardbeitrag „Hallo Welt!“.
	 */
	public static function hat_echte_artikel(): bool {
		if ( ! array_key_exists( 'echt', self::$merker ) ) {
			self::$merker['echt'] = (bool) get_posts(
				array(
					'post__not_in'   => self::standardbeitraege(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- höchstens ein Eintrag.
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- eine kleine Abfrage je Seitenaufruf.
						array(
							'key'     => Demo_Import::SCHLUESSEL,
							'compare' => 'NOT EXISTS',
						),
					),
				)
			);
		}
		return self::$merker['echt'];
	}

	/**
	 * Ist der Wissensbereich derzeit verborgen?
	 */
	public static function verborgen(): bool {
		return self::seite_id() > 0 && ! self::hat_echte_artikel();
	}

	/**
	 * Wird gerade die Wissensbereich-Seite aufgerufen?
	 */
	private static function ist_wissensseite(): bool {
		$id = self::seite_id();
		if ( ! $id ) {
			return false;
		}
		return is_page( $id ) || ( is_home() && (int) get_option( 'page_for_posts' ) === $id );
	}

	/**
	 * Für Besucher: 404 statt einer leeren Wissensseite.
	 */
	public static function seite_pruefen(): void {
		if ( ! self::verborgen() || ! self::ist_wissensseite() || current_user_can( 'edit_pages' ) ) {
			return;
		}
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * „noindex“ für die verborgene Wissensseite (auch in der Vorschau für Redakteure).
	 *
	 * @param array<string, bool|string> $robots Direktiven.
	 * @return array<string, bool|string>
	 */
	public static function robots( array $robots ): array {
		if ( self::verborgen() && ( self::ist_wissensseite() || is_404() ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/**
	 * Verborgene Wissensseite nicht in die Sitemap aufnehmen.
	 *
	 * @param array<string, mixed> $argumente Abfrage.
	 * @param string               $typ       Beitragstyp.
	 * @return array<string, mixed>
	 */
	public static function sitemap( array $argumente, string $typ ): array {
		if ( 'page' === $typ && self::verborgen() ) {
			$argumente['post__not_in'] = array_merge( (array) ( $argumente['post__not_in'] ?? array() ), array( self::seite_id() ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- ein einzelner Eintrag.
		}
		return $argumente;
	}

	/**
	 * Navigationslinks zur Wissensseite und Wissens-Abschnitte entfernen, solange verborgen.
	 *
	 * @param string               $inhalt Ausgabe.
	 * @param array<string, mixed> $block  Geparster Block.
	 */
	public static function bloecke_filtern( $inhalt, $block ) {
		if ( is_admin() || ! self::verborgen() ) {
			return $inhalt;
		}
		$name = (string) ( $block['blockName'] ?? '' );
		$attr = (array) ( $block['attrs'] ?? array() );
		if ( in_array( $name, array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
			$id  = self::seite_id();
			$url = untrailingslashit( (string) ( $attr['url'] ?? '' ) );
			if ( (int) ( $attr['id'] ?? 0 ) === $id || ( '' !== $url && untrailingslashit( (string) get_permalink( $id ) ) === $url ) ) {
				return '';
			}
		}
		if ( str_contains( (string) ( $attr['className'] ?? '' ), self::ABSCHNITT_KLASSE ) ) {
			return '';
		}
		return $inhalt;
	}

	/**
	 * Hinweis auf der Menüseite des Themes: die Wissensseite erscheint erst mit einem echten Artikel.
	 *
	 * @param string $hinweis Hinweis.
	 * @param int    $seite   Seite.
	 */
	public static function menue_hinweis( $hinweis, $seite ) {
		if ( self::seite_id() === (int) $seite && self::verborgen() ) {
			return __( 'Erscheint erst, wenn ein eigener Artikel veröffentlicht ist.', 'hundegesundheit-praxis' );
		}
		return $hinweis;
	}

	/**
	 * Seitenlisten (Block „Seitenliste“) ohne die verborgene Wissensseite.
	 *
	 * @param \WP_Post[] $seiten Seiten.
	 * @return \WP_Post[]
	 */
	public static function seitenliste( $seiten ) {
		if ( is_admin() || ! self::verborgen() || ! is_array( $seiten ) ) {
			return $seiten;
		}
		$id = self::seite_id();
		return array_values( array_filter( $seiten, static fn( $s ) => (int) $s->ID !== $id ) );
	}

	/**
	 * Hinweis für Redakteure auf der verborgenen Wissensseite.
	 */
	public static function redaktionshinweis(): void {
		if ( ! self::verborgen() || ! self::ist_wissensseite() || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		printf(
			'<div class="hgp-wissen-hinweis" role="note"><p><strong>%1$s</strong> %2$s</p></div>',
			esc_html__( 'Noch nicht öffentlich:', 'hundegesundheit-praxis' ),
			esc_html__( 'Diese Seite erscheint für Besucher erst, sobald ein echter Artikel veröffentlicht ist. Beispielartikel zählen nicht.', 'hundegesundheit-praxis' )
		);
	}

	/**
	 * Passende Angebote eines Artikels (nur veröffentlichte).
	 *
	 * @param int $artikel_id Artikel.
	 * @return int[]
	 */
	public static function passende_angebote( int $artikel_id ): array {
		$ids = array_map( 'intval', (array) get_post_meta( $artikel_id, self::VERWEIS, false ) );
		return array_values( array_filter( $ids, static fn( $id ) => Angebot_Typ::TYP === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) );
	}

	/**
	 * Veröffentlichte Artikel, die auf ein Angebot verweisen (Beispielartikel nur, wenn veröffentlicht).
	 *
	 * @param int $angebot_id Angebot.
	 * @param int $anzahl     Höchstzahl.
	 * @return \WP_Post[]
	 */
	public static function passende_artikel( int $angebot_id, int $anzahl = 3 ): array {
		return get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => $anzahl,
				'no_found_rows'  => true,
				'meta_key'       => self::VERWEIS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- kleine Datenmenge.
				'meta_value'     => $angebot_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- kleine Datenmenge.
			)
		);
	}
}
