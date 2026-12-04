<?php
/**
 * Galerien: wiederverwendbare Bildsammlungen mit Bildunterschriften, Kategorien und Fokuspunkten.
 *
 * Eine Galerie ist nicht öffentlich abrufbar; sie erscheint über den Block „Galerie“ auf beliebigen
 * Seiten (z. B. vollständig auf der Galerieseite und als Ausschnitt auf der Startseite).
 * Bildkategorien und Fokuspunkte gehören zum Bild selbst und gelten überall, wo es verwendet wird.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Registrierung und Zugriff auf Galerien.
 */
final class Galerie_Typ {

	public const TYP       = 'hgp_galerie';
	public const KATEGORIE = 'hgp_bildkategorie';
	public const LAYOUTS   = array( 'natuerlich', 'raster', 'reihe', 'haupt', 'mosaik' );
	public const VORSCHAU  = '<!-- wp:hgp/galerie {"filter":false} /-->';

	/**
	 * Registrierung.
	 */
	public static function registrieren(): void {
		register_post_type(
			self::TYP,
			array(
				'labels'              => array(
					'name'               => __( 'Galerien', 'hundegesundheit-praxis' ),
					'singular_name'      => __( 'Galerie', 'hundegesundheit-praxis' ),
					'menu_name'          => __( 'Galerien', 'hundegesundheit-praxis' ),
					'add_new'            => __( 'Neue Galerie', 'hundegesundheit-praxis' ),
					'add_new_item'       => __( 'Neue Galerie anlegen', 'hundegesundheit-praxis' ),
					'edit_item'          => __( 'Galerie bearbeiten', 'hundegesundheit-praxis' ),
					'all_items'          => __( 'Alle Galerien', 'hundegesundheit-praxis' ),
					'not_found'          => __( 'Keine Galerien gefunden.', 'hundegesundheit-praxis' ),
					'not_found_in_trash' => __( 'Keine Galerien im Papierkorb.', 'hundegesundheit-praxis' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => true,
				'menu_icon'           => 'dashicons-format-gallery',
				'menu_position'       => 23,
				'supports'            => array( 'title', 'editor', 'custom-fields', 'revisions' ),
				// Die Arbeitsfläche zeigt nur eine gesperrte Vorschau; gepflegt wird in der Seitenleiste.
				'template'            => array( array( 'hgp/galerie', array( 'filter' => false ) ) ),
				'template_lock'       => 'all',
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);

		register_taxonomy(
			self::KATEGORIE,
			'attachment',
			array(
				'labels'                => array(
					'name'          => __( 'Bildkategorien', 'hundegesundheit-praxis' ),
					'singular_name' => __( 'Bildkategorie', 'hundegesundheit-praxis' ),
					'add_new_item'  => __( 'Neue Bildkategorie anlegen', 'hundegesundheit-praxis' ),
					'all_items'     => __( 'Alle Bildkategorien', 'hundegesundheit-praxis' ),
				),
				'public'                => false,
				'show_ui'               => true,
				'show_in_menu'          => true,
				'show_in_rest'          => true,
				'show_admin_column'     => true,
				'hierarchical'          => false,
				'rewrite'               => false,
				'update_count_callback' => '_update_generic_term_count',
			)
		);

		// Ältere oder importierte Galerien ohne Inhalt: Vorschau im Editor ergänzen.
		add_filter(
			'rest_prepare_' . self::TYP,
			static function ( $antwort ) {
				$daten = $antwort->get_data();
				if ( isset( $daten['content']['raw'] ) && '' === trim( (string) $daten['content']['raw'] ) ) {
					$daten['content']['raw'] = self::VORSCHAU;
					$antwort->set_data( $daten );
				}
				return $antwort;
			}
		);

		$recht = array( Angebot_Typ::class, 'darf_bearbeiten' );
		register_post_meta(
			self::TYP,
			'hgp_bilder',
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'auth_callback'     => $recht,
				'sanitize_callback' => array( self::class, 'bilder_bereinigen' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'properties'           => array(
								'id'           => array( 'type' => 'integer' ),
								'unterschrift' => array( 'type' => 'string' ),
							),
						),
					),
				),
			)
		);
		register_post_meta(
			self::TYP,
			'hgp_layout',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => 'natuerlich',
				'auth_callback'     => $recht,
				'sanitize_callback' => static fn( $wert ) => in_array( $wert, self::LAYOUTS, true ) ? $wert : 'natuerlich',
				'show_in_rest'      => array( 'schema' => array( 'enum' => self::LAYOUTS ) ),
			)
		);
	}

	/**
	 * Bildliste bereinigen: nur vorhandene Bilder, jedes höchstens einmal.
	 *
	 * @param mixed $wert Rohwert.
	 * @return array<int, array{id: int, unterschrift: string}>
	 */
	public static function bilder_bereinigen( $wert ): array {
		$ergebnis = array();
		$gesehen  = array();
		foreach ( is_array( $wert ) ? $wert : array() as $eintrag ) {
			$id = absint( is_array( $eintrag ) ? ( $eintrag['id'] ?? 0 ) : $eintrag );
			if ( ! $id || isset( $gesehen[ $id ] ) || ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			$gesehen[ $id ] = true;
			$ergebnis[]     = array(
				'id'           => $id,
				'unterschrift' => is_array( $eintrag ) ? sanitize_text_field( (string) ( $eintrag['unterschrift'] ?? '' ) ) : '',
			);
		}
		return $ergebnis;
	}

	/**
	 * Galerie für den Block: angegebene oder (bei 0) die erste veröffentlichte.
	 *
	 * @param int $id Galerie-ID oder 0.
	 */
	public static function galerie( int $id ): int {
		if ( $id && self::TYP === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			return $id;
		}
		if ( $id ) {
			return 0;
		}
		$erste = get_posts(
			array(
				'post_type'      => self::TYP,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'ASC',
				),
				'fields'         => 'ids',
			)
		);
		return $erste ? (int) $erste[0] : 0;
	}

	/**
	 * Galerie, die gerade bearbeitet wird (Vorschau im Editor, auch als Entwurf).
	 *
	 * @param int $kontext_id Beitrag aus dem Blockkontext.
	 */
	public static function aktuelle_im_editor( int $kontext_id ): int {
		return ( $kontext_id && self::TYP === get_post_type( $kontext_id ) && current_user_can( 'edit_post', $kontext_id ) ) ? $kontext_id : 0;
	}

	/**
	 * Bilder einer Galerie mit allen Angaben für die Ausgabe.
	 *
	 * @param int $galerie_id Galerie.
	 * @return array<int, array<string, mixed>>
	 */
	public static function bilder( int $galerie_id ): array {
		$bilder = array();
		foreach ( self::bilder_bereinigen( get_post_meta( $galerie_id, 'hgp_bilder', true ) ) as $eintrag ) {
			$id           = $eintrag['id'];
			$unterschrift = '' !== $eintrag['unterschrift'] ? $eintrag['unterschrift'] : trim( (string) wp_get_attachment_caption( $id ) );
			$kategorien   = wp_get_object_terms( $id, self::KATEGORIE );
			$bilder[]     = array(
				'id'           => $id,
				'alt'          => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
				'unterschrift' => $unterschrift,
				'kategorien'   => is_wp_error( $kategorien ) ? array() : $kategorien,
			);
		}
		return $bilder;
	}

	/**
	 * Galerie-Panel im Editor.
	 */
	public static function editor_skript(): void {
		$bildschirm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $bildschirm || self::TYP !== $bildschirm->post_type ) {
			return;
		}
		wp_enqueue_media();
		$asset = include HGP_PFAD . 'assets/js/galerie-panel.asset.php';
		wp_enqueue_script( 'hgp-galerie-panel', HGP_URL . 'assets/js/galerie-panel.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'hgp-galerie-panel', 'hundegesundheit-praxis' );
	}
}
