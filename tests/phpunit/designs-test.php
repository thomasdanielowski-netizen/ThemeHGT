<?php
/**
 * Tests: Designs (Stilvariationen), Farbgedächtnis und unveränderte Inhalte beim Designwechsel.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Theme\Farbgedaechtnis;
use Hundegesundheit\Theme\Globale_Stile;

/**
 * Designwechsel.
 */
class Designs_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
		delete_option( Farbgedaechtnis::OPTION );
	}

	/**
	 * Design über die Theme-Schnittstelle wechseln.
	 *
	 * @param string $slug        Design.
	 * @param bool   $gespeichert Farbgedächtnis verwenden.
	 */
	private function wechseln( string $slug, bool $gespeichert = false ): void {
		$ergebnis = apply_filters( 'hgt_design_anwenden', null, $slug, Globale_Stile::kennung(), $gespeichert );
		$this->assertTrue( $ergebnis, is_wp_error( $ergebnis ) ? $ergebnis->get_error_message() : '' );
	}

	/**
	 * Fingerabdruck aller Inhalte (Beiträge aller Typen außer Global Styles und Revisionen, samt Meta).
	 */
	private function inhalts_hash(): string {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$beitraege = $wpdb->get_results( "SELECT ID, post_type, post_status, post_title, post_content, post_excerpt, post_name, post_modified_gmt FROM {$wpdb->posts} WHERE post_type NOT IN ('wp_global_styles','revision') ORDER BY ID", ARRAY_A );
		$meta      = $wpdb->get_results( "SELECT m.post_id, m.meta_key, m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type NOT IN ('wp_global_styles','revision') ORDER BY m.meta_id", ARRAY_A );
		// phpcs:enable
		return md5( wp_json_encode( array( $beitraege, $meta ) ) );
	}

	public function test_drei_designs_vorhanden() {
		$designs = array_column( apply_filters( 'hgt_designs', array() ), 'titel', 'slug' );
		$slugs   = array_keys( $designs );
		sort( $slugs );
		$this->assertSame( array( 'hell', 'klar', 'klar-panorama', 'klar-schlicht', 'warm' ), $slugs );
	}

	public function test_wechsel_aendert_keine_inhalte() {
		$seite = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '<!-- wp:paragraph --><p>Inhalt</p><!-- /wp:paragraph -->',
			)
		);
		add_post_meta( $seite, 'testwert', 'bleibt' );
		self::factory()->post->create( array( 'post_title' => 'Artikel' ) );
		$vorher = $this->inhalts_hash();

		foreach ( array( 'hell', 'warm', 'klar' ) as $design ) {
			$this->wechseln( $design );
			$this->assertSame( $design, wp_get_global_settings( array( 'custom', 'design' ) ) );
		}
		$this->assertSame( $vorher, $this->inhalts_hash() );
	}

	public function test_design_setzt_palette_schriften_und_layout() {
		$this->wechseln( 'hell' );
		$this->assertSame( '#2F5E8C', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
		$css = wp_get_global_stylesheet( array( 'variables' ) );
		$this->assertStringContainsString( '--wp--custom--layout--hero--text-zeile: 2', $css );
		$this->assertStringContainsString( 'Fraunces', $css );

		$this->wechseln( 'warm' );
		$this->assertSame( '#5B6E4F', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
		$this->assertStringContainsString( 'Nunito', wp_get_global_stylesheet( array( 'variables' ) ) );

		$this->wechseln( 'klar' );
		$this->assertSame( '#1D6A72', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
	}

	public function test_vorlagenfarben_gehoeren_zum_aktiven_design() {
		$this->wechseln( 'warm' );
		$this->assertTrue( apply_filters( 'hgt_farben_speichern', null, array( 'primaer' => '#224400' ), Globale_Stile::kennung() ) );
		$farben = apply_filters( 'hgt_farben', array() );
		$this->assertSame( '#5B6E4F', strtoupper( $farben['farben']['primaer']['vorlage'] ) );
		$this->assertSame( '#224400', strtolower( $farben['farben']['primaer']['farbe'] ) );

		// Zurücksetzen führt zu den Warm-Farben, nicht zum Grunddesign.
		$this->assertTrue( apply_filters( 'hgt_farben_zuruecksetzen', null, Globale_Stile::kennung() ) );
		$this->assertSame( '#5B6E4F', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
		$this->assertSame( '#FBF8F3', strtoupper( Globale_Stile::farbe( 'hintergrund' ) ) );
	}

	public function test_farbgedaechtnis_ueber_die_schnittstelle() {
		$this->wechseln( 'hell' );
		$this->assertTrue( apply_filters( 'hgt_farben_speichern', null, array( 'primaer' => '#123456' ), Globale_Stile::kennung() ) );

		$this->wechseln( 'warm' );
		$this->assertSame( array( 'primaer' => '#123456' ), Farbgedaechtnis::gespeichert( 'hell' ) );
		$this->assertSame( '#5B6E4F', strtoupper( Globale_Stile::farbe( 'primaer' ) ), 'Neues Design startet mit Vorlagenfarben.' );

		// Zurück ohne Haken: Vorlagenfarben; Schnappschuss bleibt erhalten.
		$this->wechseln( 'hell' );
		$this->assertSame( '#2F5E8C', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
		$this->assertTrue( Farbgedaechtnis::wiederherstellen_moeglich() );

		// Wiederherstellen übernimmt die gespeicherten Farben.
		$this->assertTrue( apply_filters( 'hgt_gespeicherte_farben_wiederherstellen', null, Globale_Stile::kennung() ) );
		$this->assertSame( '#123456', Globale_Stile::farbe( 'primaer' ) );
		$this->assertFalse( Farbgedaechtnis::wiederherstellen_moeglich() );

		// Wechsel mit Haken übernimmt direkt.
		$this->wechseln( 'klar' );
		$this->wechseln( 'hell', true );
		$this->assertSame( '#123456', Globale_Stile::farbe( 'primaer' ) );
		$this->assertSame( '#FFFFFF', strtoupper( Globale_Stile::farbe( 'hintergrund' ) ) );
	}

	public function test_farbgedaechtnis_fuer_grunddesign() {
		$this->assertTrue( apply_filters( 'hgt_farben_speichern', null, array( 'akzent' => '#445566' ), Globale_Stile::kennung() ) );
		$this->wechseln( 'warm' );
		$this->assertSame( array( 'akzent' => '#445566' ), Farbgedaechtnis::gespeichert( 'klar' ) );

		$this->wechseln( 'klar', true );
		$this->assertSame( '#445566', Globale_Stile::farbe( 'akzent' ) );
		$this->assertSame( '#1D6A72', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
	}

	public function test_farbgedaechtnis_bei_wechsel_im_website_editor() {
		$this->wechseln( 'warm' );
		$daten = Globale_Stile::daten();
		Globale_Stile::palette_setzen( $daten, 'flaeche', '#eeddcc' );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );

		// So speichert der Website-Editor eine gewählte Stilvariation (REST wp/v2/global-styles).
		$variation = null;
		foreach ( WP_Theme_JSON_Resolver::get_style_variations() as $v ) {
			if ( 'hell' === ( $v['settings']['custom']['design'] ?? '' ) ) {
				$variation = $v;
			}
		}
		$id      = Globale_Stile::eintrag()->ID;
		$anfrage = new WP_REST_Request( 'POST', '/wp/v2/global-styles/' . $id );
		$anfrage->set_body_params(
			array(
				'settings' => $variation['settings'],
				'styles'   => $variation['styles'] ?? array(),
			)
		);
		$antwort = rest_get_server()->dispatch( $anfrage );
		$this->assertSame( 200, $antwort->get_status() );
		wp_clean_theme_json_cache();

		$this->assertSame( 'hell', Farbgedaechtnis::design_von( Globale_Stile::daten() ) );
		$this->assertSame( array( 'flaeche' => '#eeddcc' ), Farbgedaechtnis::gespeichert( 'warm' ) );
	}

	public function test_klar_panorama_hat_farben_und_schriften_von_klar() {
		$this->wechseln( 'klar-panorama' );
		$this->assertSame( '#1D6A72', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
		$css = wp_get_global_stylesheet( array( 'variables' ) );
		$this->assertStringContainsString( '--wp--custom--layout--hero--bild-bis-rand-links: 1', $css );
		$this->assertStringContainsString( 'Inter', $css );
		$this->assertSame( Farbgedaechtnis::vorlage( 'klar' ), Farbgedaechtnis::vorlage( 'klar-panorama' ) );
	}

	public function test_farben_wandern_zwischen_designs_mit_gleicher_vorlage() {
		$this->assertTrue( apply_filters( 'hgt_farben_speichern', null, array( 'primaer' => '#0f5560' ), Globale_Stile::kennung() ) );

		// Mit Haken: eigene Klar-Farben auch in Klar Panorama.
		$this->wechseln( 'klar-panorama', true );
		$this->assertSame( '#0f5560', Globale_Stile::farbe( 'primaer' ) );

		// Ohne Haken: Vorlagenfarben.
		$this->wechseln( 'klar' );
		$this->wechseln( 'klar-panorama' );
		$this->assertSame( '#1D6A72', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );

		// Andere Vorlage (Warm): Klar-Farben werden nicht übertragen.
		$this->wechseln( 'klar' );
		delete_option( Farbgedaechtnis::OPTION );
		$this->assertTrue( apply_filters( 'hgt_farben_speichern', null, array( 'primaer' => '#0f5560' ), Globale_Stile::kennung() ) );
		$this->wechseln( 'warm', true );
		$this->assertSame( '#5B6E4F', strtoupper( Globale_Stile::farbe( 'primaer' ) ) );
	}

	public function test_alle_paletten_vollstaendig() {
		$slugs = array_keys( Farbgedaechtnis::vorlage( 'klar' ) );
		sort( $slugs );
		foreach ( array( 'hell', 'warm', 'klar-panorama', 'klar-schlicht' ) as $design ) {
			$andere = array_keys( Farbgedaechtnis::vorlage( $design ) );
			sort( $andere );
			$this->assertSame( $slugs, $andere, $design );
		}
	}
}
