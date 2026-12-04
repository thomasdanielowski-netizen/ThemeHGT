<?php
/**
 * Angebotsliste in der Verwaltung: Aktiv-Schalter, Preis, Reihenfolge (Auf/Ab).
 *
 * Alle Aktionen sind Links mit Nonce und funktionieren ohne JavaScript und mit Tastatur.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Spalten und Aktionen der Angebotsliste.
 */
final class Angebot_Liste {

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_filter( 'manage_' . Angebot_Typ::TYP . '_posts_columns', array( self::class, 'spalten' ) );
		add_action( 'manage_' . Angebot_Typ::TYP . '_posts_custom_column', array( self::class, 'spalte_ausgeben' ), 10, 2 );
		add_action( 'pre_get_posts', array( self::class, 'sortierung' ) );
		add_action( 'admin_post_hgp_angebot_aktiv', array( self::class, 'aktiv_umschalten' ) );
		add_action( 'admin_post_hgp_angebot_verschieben', array( self::class, 'verschieben' ) );
		add_action( 'admin_notices', array( self::class, 'hinweis' ) );
	}

	/**
	 * Spalten festlegen.
	 *
	 * @param array<string, string> $spalten Spalten.
	 * @return array<string, string>
	 */
	public static function spalten( array $spalten ): array {
		$neu = array();
		foreach ( $spalten as $schluessel => $titel ) {
			if ( 'date' === $schluessel ) {
				continue;
			}
			$neu[ $schluessel ] = $titel;
			if ( 'title' === $schluessel ) {
				$neu['hgp_aktiv']       = __( 'Aktiv', 'hundegesundheit-praxis' );
				$neu['hgp_preis']       = __( 'Preis', 'hundegesundheit-praxis' );
				$neu['hgp_reihenfolge'] = __( 'Reihenfolge', 'hundegesundheit-praxis' );
			}
		}
		return $neu;
	}

	/**
	 * Spalteninhalt.
	 *
	 * @param string $spalte  Spalte.
	 * @param int    $post_id Angebot.
	 */
	public static function spalte_ausgeben( string $spalte, int $post_id ): void {
		$titel = get_the_title( $post_id );
		switch ( $spalte ) {
			case 'hgp_aktiv':
				$aktiv = 'publish' === get_post_status( $post_id );
				echo $aktiv
					? '<strong>' . esc_html__( 'Aktiv', 'hundegesundheit-praxis' ) . '</strong>'
					: esc_html__( 'Inaktiv', 'hundegesundheit-praxis' );
				if ( ! self::umschaltbar( $post_id ) ) {
					// Privat, zur Prüfung oder geplant: nicht per Schalter veröffentlichen.
					$objekt = get_post_status_object( (string) get_post_status( $post_id ) );
					echo '<br><span class="description">' . esc_html( $objekt ? $objekt->label : '' ) . '</span>';
				} elseif ( current_user_can( 'edit_post', $post_id ) && current_user_can( get_post_type_object( Angebot_Typ::TYP )->cap->publish_posts ) ) {
					/* translators: %s: Titel des Angebots */
					$aus = __( '„%s“ deaktivieren', 'hundegesundheit-praxis' );
					/* translators: %s: Titel des Angebots */
					$ein = __( '„%s“ aktivieren', 'hundegesundheit-praxis' );
					printf(
						'<br><a href="%1$s" aria-label="%2$s">%3$s</a>',
						esc_url( self::aktion_url( 'hgp_angebot_aktiv', $post_id ) ),
						esc_attr( sprintf( $aktiv ? $aus : $ein, $titel ) ),
						$aktiv ? esc_html__( 'Deaktivieren', 'hundegesundheit-praxis' ) : esc_html__( 'Aktivieren', 'hundegesundheit-praxis' )
					);
				}
				break;
			case 'hgp_preis':
				$preis = Angebot_Typ::preis_text( $post_id );
				echo '' === $preis ? '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'keine Angabe', 'hundegesundheit-praxis' ) . '</span>' : esc_html( $preis );
				break;
			case 'hgp_reihenfolge':
				if ( ! current_user_can( 'edit_post', $post_id ) ) {
					break;
				}
				$knoepfe = array(
					/* translators: %s: Titel des Angebots */
					'hoch'   => array( '↑', __( '„%s“ nach oben verschieben', 'hundegesundheit-praxis' ) ),
					/* translators: %s: Titel des Angebots */
					'runter' => array( '↓', __( '„%s“ nach unten verschieben', 'hundegesundheit-praxis' ) ),
				);
				foreach ( $knoepfe as $richtung => $angaben ) {
					printf(
						'<a class="button button-small" href="%1$s" aria-label="%2$s">%3$s</a> ',
						esc_url( self::aktion_url( 'hgp_angebot_verschieben', $post_id, array( 'richtung' => $richtung ) ) ),
						esc_attr( sprintf( $angaben[1], $titel ) ),
						esc_html( $angaben[0] )
					);
				}
				break;
		}
	}

	/**
	 * URL einer Listenaktion mit Nonce.
	 *
	 * @param string                $aktion  Aktion.
	 * @param int                   $post_id Angebot.
	 * @param array<string, string> $extra   Weitere Parameter.
	 */
	private static function aktion_url( string $aktion, int $post_id, array $extra = array() ): string {
		return wp_nonce_url(
			add_query_arg(
				array_merge(
					array(
						'action' => $aktion,
						'post'   => $post_id,
					),
					$extra
				),
				admin_url( 'admin-post.php' )
			),
			$aktion . '_' . $post_id
		);
	}

	/**
	 * Liste standardmäßig nach Reihenfolge sortieren.
	 *
	 * @param \WP_Query $abfrage Abfrage.
	 */
	public static function sortierung( \WP_Query $abfrage ): void {
		if ( ! is_admin() || ! $abfrage->is_main_query() || Angebot_Typ::TYP !== $abfrage->get( 'post_type' ) ) {
			return;
		}
		if ( ! $abfrage->get( 'orderby' ) ) {
			$abfrage->set(
				'orderby',
				array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				)
			);
		}
	}

	/**
	 * Angebot aktivieren (veröffentlichen) oder deaktivieren (Entwurf).
	 */
	public static function aktiv_umschalten(): void {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'hgp_angebot_aktiv_' . $post_id );
		if ( Angebot_Typ::TYP !== get_post_type( $post_id ) || ! self::umschaltbar( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( get_post_type_object( Angebot_Typ::TYP )->cap->publish_posts ) ) {
			wp_die( esc_html__( 'Sie dürfen dieses Angebot nicht ändern.', 'hundegesundheit-praxis' ), 403 );
		}
		$neu = 'publish' === get_post_status( $post_id ) ? 'draft' : 'publish';
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => $neu,
			)
		);
		self::zurueck( 'publish' === $neu ? 'aktiviert' : 'deaktiviert', $post_id );
	}

	/**
	 * Lässt sich das Angebot per Schalter umschalten? Nur zwischen „veröffentlicht“ und „Entwurf“;
	 * private, zur Prüfung eingereichte oder geplante Angebote bleiben unberührt.
	 *
	 * @param int $post_id Angebot.
	 */
	public static function umschaltbar( int $post_id ): bool {
		return in_array( get_post_status( $post_id ), array( 'publish', 'draft' ), true );
	}

	/**
	 * Angebot in der Reihenfolge verschieben.
	 */
	public static function verschieben(): void {
		$post_id  = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$richtung = isset( $_GET['richtung'] ) && 'hoch' === $_GET['richtung'] ? 'hoch' : 'runter';
		check_admin_referer( 'hgp_angebot_verschieben_' . $post_id );
		if ( Angebot_Typ::TYP !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'Sie dürfen dieses Angebot nicht ändern.', 'hundegesundheit-praxis' ), 403 );
		}
		self::reihenfolge_verschieben( $post_id, $richtung );
		self::zurueck( 'verschoben', $post_id );
	}

	/**
	 * Reihenfolge neu durchnummerieren und das Angebot um eine Stelle verschieben.
	 *
	 * @param int    $post_id  Angebot.
	 * @param string $richtung „hoch“ oder „runter“.
	 */
	public static function reihenfolge_verschieben( int $post_id, string $richtung ): void {
		$ids    = get_posts(
			array(
				'post_type'      => Angebot_Typ::TYP,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
			)
		);
		$stelle = array_search( $post_id, array_map( 'intval', $ids ), true );
		if ( false === $stelle ) {
			return;
		}
		$ziel = 'hoch' === $richtung ? $stelle - 1 : $stelle + 1;
		if ( $ziel >= 0 && $ziel < count( $ids ) ) {
			[ $ids[ $stelle ], $ids[ $ziel ] ] = array( $ids[ $ziel ], $ids[ $stelle ] );
		}
		foreach ( array_values( $ids ) as $index => $id ) {
			if ( (int) get_post_field( 'menu_order', $id ) !== $index + 1 ) {
				wp_update_post(
					array(
						'ID'         => (int) $id,
						'menu_order' => $index + 1,
					)
				);
			}
		}
	}

	/**
	 * Zurück zur Liste mit Meldung.
	 *
	 * @param string $meldung Meldung.
	 * @param int    $post_id Angebot.
	 */
	private static function zurueck( string $meldung, int $post_id ): void {
		$ziel = wp_get_referer();
		if ( ! $ziel ) {
			$ziel = admin_url( 'edit.php?post_type=' . Angebot_Typ::TYP );
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'hgp_meldung' => $meldung,
					'hgp_post'    => $post_id,
				),
				remove_query_arg( array( 'hgp_meldung', 'hgp_post' ), $ziel )
			) . '#post-' . $post_id
		);
		exit;
	}

	/**
	 * Meldung nach einer Aktion.
	 */
	public static function hinweis(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
		if ( empty( $_GET['hgp_meldung'] ) || empty( $_GET['hgp_post'] ) ) {
			return;
		}
		$titel   = get_the_title( absint( $_GET['hgp_post'] ) );
		$meldung = sanitize_key( wp_unslash( $_GET['hgp_meldung'] ) );
		// phpcs:enable
		$texte = array(
			/* translators: %s: Titel */
			'aktiviert'   => __( '„%s“ ist jetzt aktiv und öffentlich sichtbar.', 'hundegesundheit-praxis' ),
			/* translators: %s: Titel */
			'deaktiviert' => __( '„%s“ ist jetzt inaktiv und nicht mehr öffentlich sichtbar.', 'hundegesundheit-praxis' ),
			/* translators: %s: Titel */
			'verschoben'  => __( 'Die Reihenfolge von „%s“ wurde geändert.', 'hundegesundheit-praxis' ),
		);
		if ( isset( $texte[ $meldung ] ) ) {
			printf( '<div class="notice notice-success is-dismissible" role="status"><p>%s</p></div>', esc_html( sprintf( $texte[ $meldung ], $titel ) ) );
		}
	}
}
