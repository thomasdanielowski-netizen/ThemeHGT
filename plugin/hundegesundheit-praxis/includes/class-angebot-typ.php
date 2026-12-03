<?php
/**
 * Inhaltstyp „Angebot“ mit strukturierten Feldern.
 *
 * Aktiv = veröffentlicht. Entwürfe (z. B. vorbereitete Physiotherapie) sind öffentlich nicht erreichbar.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Registriert Inhaltstyp, Taxonomie und Felder für Angebote.
 */
final class Angebot_Typ {

	public const TYP        = 'hgp_angebot';
	public const BEREICH    = 'hgp_bereich';
	public const PREISARTEN = array( 'keine', 'fest', 'ab', 'anfrage' );
	public const ORTE       = array( 'global', 'praxis', 'hausbesuch', 'beides' );

	/**
	 * Registriert Inhaltstyp, Taxonomie und Metafelder.
	 */
	public static function registrieren(): void {
		register_post_type(
			self::TYP,
			array(
				'labels'          => array(
					'name'                   => __( 'Angebote', 'hundegesundheit-praxis' ),
					'singular_name'          => __( 'Angebot', 'hundegesundheit-praxis' ),
					'menu_name'              => __( 'Angebote', 'hundegesundheit-praxis' ),
					'add_new'                => __( 'Neues Angebot', 'hundegesundheit-praxis' ),
					'add_new_item'           => __( 'Neues Angebot anlegen', 'hundegesundheit-praxis' ),
					'edit_item'              => __( 'Angebot bearbeiten', 'hundegesundheit-praxis' ),
					'new_item'               => __( 'Neues Angebot', 'hundegesundheit-praxis' ),
					'view_item'              => __( 'Angebot ansehen', 'hundegesundheit-praxis' ),
					'view_items'             => __( 'Angebote ansehen', 'hundegesundheit-praxis' ),
					'search_items'           => __( 'Angebote durchsuchen', 'hundegesundheit-praxis' ),
					'not_found'              => __( 'Keine Angebote gefunden.', 'hundegesundheit-praxis' ),
					'not_found_in_trash'     => __( 'Keine Angebote im Papierkorb.', 'hundegesundheit-praxis' ),
					'all_items'              => __( 'Alle Angebote', 'hundegesundheit-praxis' ),
					'archives'               => __( 'Angebotsübersicht', 'hundegesundheit-praxis' ),
					'featured_image'         => __( 'Angebotsbild', 'hundegesundheit-praxis' ),
					'set_featured_image'     => __( 'Angebotsbild festlegen', 'hundegesundheit-praxis' ),
					'remove_featured_image'  => __( 'Angebotsbild entfernen', 'hundegesundheit-praxis' ),
					'item_published'         => __( 'Angebot veröffentlicht und aktiv.', 'hundegesundheit-praxis' ),
					'item_reverted_to_draft' => __( 'Angebot ist jetzt inaktiv (Entwurf).', 'hundegesundheit-praxis' ),
					'item_updated'           => __( 'Angebot aktualisiert.', 'hundegesundheit-praxis' ),
				),
				'description'     => __( 'Leistungen wie Gesundheitstraining, Ernährungsberatung oder Seniorenfitness.', 'hundegesundheit-praxis' ),
				'public'          => true,
				'show_in_rest'    => true,
				'has_archive'     => _x( 'angebote', 'URL-Teil der Angebotsübersicht', 'hundegesundheit-praxis' ),
				'rewrite'         => array(
					'slug'       => _x( 'angebote', 'URL-Teil der Angebotsübersicht', 'hundegesundheit-praxis' ),
					'with_front' => false,
				),
				'menu_icon'       => 'dashicons-heart',
				'menu_position'   => 21,
				'hierarchical'    => false,
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);

		register_taxonomy(
			self::BEREICH,
			self::TYP,
			array(
				'labels'            => array(
					'name'          => __( 'Bereiche', 'hundegesundheit-praxis' ),
					'singular_name' => __( 'Bereich', 'hundegesundheit-praxis' ),
					'add_new_item'  => __( 'Neuen Bereich anlegen', 'hundegesundheit-praxis' ),
					'edit_item'     => __( 'Bereich bearbeiten', 'hundegesundheit-praxis' ),
					'all_items'     => __( 'Alle Bereiche', 'hundegesundheit-praxis' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
			)
		);

		$text = array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => array( self::class, 'darf_bearbeiten' ),
		);
		$lang = array_merge( $text, array( 'sanitize_callback' => 'sanitize_textarea_field' ) );

		register_post_meta( self::TYP, 'hgp_dauer', $text );
		register_post_meta( self::TYP, 'hgp_zielgruppe', $lang );
		register_post_meta( self::TYP, 'hgp_ablauf', $lang );
		register_post_meta( self::TYP, 'hgp_leistungsumfang', $lang );
		register_post_meta( self::TYP, 'hgp_preis_einheit', $text );
		register_post_meta( self::TYP, 'hgp_ortshinweis', $text );
		register_post_meta( self::TYP, 'hgp_anfrage_text', $text );
		register_post_meta(
			self::TYP,
			'hgp_preisart',
			array_merge(
				$text,
				array(
					'default'           => 'keine',
					'sanitize_callback' => static fn( $wert ) => in_array( $wert, self::PREISARTEN, true ) ? $wert : 'keine',
					'show_in_rest'      => array( 'schema' => array( 'enum' => self::PREISARTEN ) ),
				)
			)
		);
		register_post_meta(
			self::TYP,
			'hgp_ort',
			array_merge(
				$text,
				array(
					'default'           => 'global',
					'sanitize_callback' => static fn( $wert ) => in_array( $wert, self::ORTE, true ) ? $wert : 'global',
					'show_in_rest'      => array( 'schema' => array( 'enum' => self::ORTE ) ),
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
				'auth_callback'     => array( self::class, 'darf_bearbeiten' ),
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
				'auth_callback' => array( self::class, 'darf_bearbeiten' ),
			)
		);

		// Fokuspunkt eines Bildes gilt überall, wo das Bild beschnitten wird.
		register_post_meta(
			'attachment',
			'hgp_fokus',
			array(
				'type'              => 'object',
				'single'            => true,
				'default'           => array(
					'x' => 0.5,
					'y' => 0.5,
				),
				'show_in_rest'      => array(
					'schema' => array(
						'type'       => 'object',
						'properties' => array(
							'x' => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 1,
							),
							'y' => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 1,
							),
						),
					),
				),
				'auth_callback'     => static fn( $erlaubt, $schluessel, $id ) => current_user_can( 'edit_post', $id ),
				'sanitize_callback' => array( self::class, 'fokus_bereinigen' ),
			)
		);
	}

	/**
	 * Feld-Panel im Editor eines Angebots.
	 */
	public static function editor_skript(): void {
		$bildschirm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $bildschirm || self::TYP !== $bildschirm->post_type ) {
			return;
		}
		$asset = include HGP_PFAD . 'assets/js/angebot-panel.asset.php';
		wp_enqueue_script( 'hgp-angebot-panel', HGP_URL . 'assets/js/angebot-panel.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'hgp-angebot-panel', 'hundegesundheit-praxis' );

		$orte = array();
		if ( Einstellungen::hat_praxis() ) {
			$orte[] = array(
				'value' => 'praxis',
				'label' => __( 'In der Praxis', 'hundegesundheit-praxis' ),
			);
		}
		if ( Einstellungen::hat_hausbesuche() ) {
			$orte[] = array(
				'value' => 'hausbesuch',
				'label' => __( 'Als Hausbesuch', 'hundegesundheit-praxis' ),
			);
		}
		if ( Einstellungen::hat_praxis() && Einstellungen::hat_hausbesuche() ) {
			$orte[] = array(
				'value' => 'beides',
				'label' => __( 'Praxis oder Hausbesuch', 'hundegesundheit-praxis' ),
			);
		}
		$kontakt = (int) Einstellungen::wert( 'kontaktseite' );
		wp_add_inline_script(
			'hgp-angebot-panel',
			'window.hgpAngebot = ' . wp_json_encode(
				array(
					'ortOffen'         => ! $orte,
					'orte'             => $orte,
					'kontaktseite'     => $kontakt && 'publish' === get_post_status( $kontakt ),
					'einstellungenUrl' => admin_url( 'admin.php?page=hgp-praxis' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Berechtigung für Metafelder.
	 *
	 * @param bool   $erlaubt    Vorgabe.
	 * @param string $schluessel Feldname.
	 * @param int    $id         Beitrags-ID.
	 */
	public static function darf_bearbeiten( $erlaubt, $schluessel, $id ): bool {
		return current_user_can( 'edit_post', (int) $id );
	}

	/**
	 * Fokuspunkt auf Werte zwischen 0 und 1 begrenzen.
	 *
	 * @param mixed $wert Rohwert.
	 * @return array{x: float, y: float}
	 */
	public static function fokus_bereinigen( $wert ): array {
		$wert = is_array( $wert ) ? $wert : array();
		return array(
			'x' => max( 0.0, min( 1.0, (float) ( $wert['x'] ?? 0.5 ) ) ),
			'y' => max( 0.0, min( 1.0, (float) ( $wert['y'] ?? 0.5 ) ) ),
		);
	}

	/**
	 * Fokuspunkt eines Anhangs als CSS-Wert für object-position.
	 *
	 * @param int $anhang_id Anhang.
	 */
	public static function fokus_css( int $anhang_id ): string {
		$fokus = self::fokus_bereinigen( get_post_meta( $anhang_id, 'hgp_fokus', true ) );
		return sprintf( '%s%% %s%%', round( $fokus['x'] * 100, 1 ), round( $fokus['y'] * 100, 1 ) );
	}

	/**
	 * Preis als lesbarer Text, z. B. „89,00 € je Termin“, „ab 45,00 €“, „Preis auf Anfrage“.
	 * Leerer Text bedeutet: keine Preisangabe anzeigen.
	 *
	 * @param int $post_id Angebot.
	 */
	public static function preis_text( int $post_id ): string {
		$art = (string) get_post_meta( $post_id, 'hgp_preisart', true );
		if ( 'anfrage' === $art ) {
			return __( 'Preis auf Anfrage', 'hundegesundheit-praxis' );
		}
		if ( ! in_array( $art, array( 'fest', 'ab' ), true ) ) {
			return '';
		}
		$cent = (int) get_post_meta( $post_id, 'hgp_preis_cent', true );
		if ( $cent <= 0 ) {
			return '';
		}
		$betrag = self::betrag_formatieren( $cent );
		$text   = 'ab' === $art
			? sprintf(
				/* translators: %s: Betrag mit Währung */
				__( 'ab %s', 'hundegesundheit-praxis' ),
				$betrag
			)
			: $betrag;
		$einheit = trim( (string) get_post_meta( $post_id, 'hgp_preis_einheit', true ) );
		return '' === $einheit ? $text : $text . ' ' . $einheit;
	}

	/**
	 * Wirksamer Ort eines Angebots: der Angebotswert, aber nur innerhalb der global erlaubten Orte.
	 * Leer bedeutet: kein Ort wird genannt (z. B. Arbeitsweise „noch offen“).
	 *
	 * @param int $post_id Angebot.
	 * @return string '' | 'praxis' | 'hausbesuch' | 'beides'
	 */
	public static function ort_wert( int $post_id ): string {
		$praxis = Einstellungen::hat_praxis();
		$haus   = Einstellungen::hat_hausbesuche();
		if ( ! $praxis && ! $haus ) {
			return '';
		}
		$global = $praxis && $haus ? 'beides' : ( $praxis ? 'praxis' : 'hausbesuch' );
		$eigen  = (string) get_post_meta( $post_id, 'hgp_ort', true );
		switch ( $eigen ) {
			case 'praxis':
				return $praxis ? 'praxis' : $global;
			case 'hausbesuch':
				return $haus ? 'hausbesuch' : $global;
			default:
				return $global;
		}
	}

	/**
	 * Widerspricht der Ort des Angebots der globalen Arbeitsweise? (Hinweis im Editor.)
	 *
	 * @param int $post_id Angebot.
	 */
	public static function ort_widerspruch( int $post_id ): bool {
		$eigen = (string) get_post_meta( $post_id, 'hgp_ort', true );
		if ( in_array( $eigen, array( '', 'global' ), true ) ) {
			return false;
		}
		$wirksam = self::ort_wert( $post_id );
		return '' === $wirksam || ( 'beides' === $eigen ? 'beides' !== $wirksam : $eigen !== $wirksam );
	}

	/**
	 * Ort als Text, z. B. „In der Praxis“. Leer bei Arbeitsweise „noch offen“.
	 *
	 * @param int $post_id Angebot.
	 */
	public static function ort_text( int $post_id ): string {
		$texte   = array(
			'praxis'     => __( 'In der Praxis', 'hundegesundheit-praxis' ),
			'hausbesuch' => __( 'Als Hausbesuch', 'hundegesundheit-praxis' ),
			'beides'     => __( 'In der Praxis oder als Hausbesuch', 'hundegesundheit-praxis' ),
		);
		$text    = $texte[ self::ort_wert( $post_id ) ] ?? '';
		$hinweis = trim( (string) get_post_meta( $post_id, 'hgp_ortshinweis', true ) );
		if ( '' === $text ) {
			return '';
		}
		return '' === $hinweis ? $text : $text . ' – ' . $hinweis;
	}

	/**
	 * Mehrzeiliges Feld als Liste (leere Zeilen entfallen).
	 *
	 * @param int    $post_id Angebot.
	 * @param string $feld    Metafeld.
	 * @return string[]
	 */
	public static function zeilen( int $post_id, string $feld ): array {
		$teile = preg_split( '/\R/', (string) get_post_meta( $post_id, $feld, true ) );
		return array_values( array_filter( array_map( 'trim', is_array( $teile ) ? $teile : array() ), 'strlen' ) );
	}

	/**
	 * Soll die Schaltfläche „Anfrage stellen“ erscheinen? (Gespeichertes false steht als leerer Wert.)
	 *
	 * @param int $post_id Angebot.
	 */
	public static function anfrage_anzeigen( int $post_id ): bool {
		if ( ! metadata_exists( 'post', $post_id, 'hgp_anfrage_anzeigen' ) ) {
			return true;
		}
		return rest_sanitize_boolean( get_post_meta( $post_id, 'hgp_anfrage_anzeigen', true ) );
	}

	/**
	 * Link zur Anfrage für dieses Angebot (leer, wenn keine Kontaktseite veröffentlicht ist).
	 *
	 * @param int $post_id Angebot.
	 */
	public static function anfrage_url( int $post_id ): string {
		$seite = (int) Einstellungen::wert( 'kontaktseite' );
		if ( ! $seite || 'publish' !== get_post_status( $seite ) ) {
			return '';
		}
		return (string) add_query_arg( 'angebot', $post_id, get_permalink( $seite ) ) . '#anfrage';
	}

	/**
	 * Betrag in Cent als Euro-Text mit geschütztem Leerzeichen, z. B. „1.250,00 €“.
	 *
	 * @param int $cent Betrag in Cent.
	 */
	public static function betrag_formatieren( int $cent ): string {
		// Euro-Beträge immer in deutscher Schreibweise, unabhängig von der Sprache der Website.
		return number_format( $cent / 100, 2, ',', '.' ) . "\u{00A0}€";
	}
}
