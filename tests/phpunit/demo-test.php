<?php
/**
 * Tests: Beispielinhalte importieren, aktualisieren, entfernen.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Demo_Import;
use Hundegesundheit\Praxis\Einstellungen;

/**
 * Demoimport.
 *
 * @group demo
 */
class Demo_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' ); // Schneller: keine Zwischengrößen.
	}

	public function test_import_ist_idempotent_und_verweise_sind_sauber() {
		$this->set_permalink_structure( '/%postname%/' );
		$erster = ( new Demo_Import() )->importieren( array( 'startseite_setzen' => true ) );
		$this->assertSame( array(), $erster['fehler'] );
		$zweiter = ( new Demo_Import() )->importieren();
		$this->assertSame( array(), $zweiter['erstellt'], 'Zweiter Import erstellt nichts.' );

		$start = get_post( Demo_Import::finden( 'seite-startseite' ) );
		$this->assertSame( 'publish', $start->post_status );
		$this->assertStringNotContainsString( '%%', $start->post_content );
		$this->assertStringNotContainsString( 'page_id=', $start->post_content, 'Verweise zeigen auf saubere Adressen.' );
		$this->assertSame( (int) $start->ID, (int) get_option( 'page_on_front' ) );

		$this->assertSame( 'draft', get_post_status( Demo_Import::finden( 'angebot-physiotherapie' ) ), 'Vorbereitete Angebote bleiben Entwurf.' );
		$this->assertFalse( (bool) Einstellungen::wert( 'testmodus' ), 'Der Import ändert den Testmodus nie.' );
	}

	public function test_fremde_seite_mit_gleicher_adresse_bleibt_unveraendert() {
		$eigene = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'kontakt',
				'post_title'   => 'Meine Kontaktseite',
				'post_content' => 'Eigener Inhalt',
			)
		);
		$bericht = ( new Demo_Import() )->importieren();
		$this->assertSame( 'Eigener Inhalt', get_post_field( 'post_content', $eigene ) );
		$this->assertSame( 0, Demo_Import::finden( 'seite-kontakt' ) );
		$this->assertNotEmpty( array_filter( $bericht['uebersprungen'], fn( $z ) => str_contains( $z, 'kontakt' ) ) );
	}

	public function test_bestehende_startseite_wird_nicht_ersetzt() {
		$eigene = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $eigene );
		( new Demo_Import() )->importieren( array( 'startseite_setzen' => true ) );
		$this->assertSame( $eigene, (int) get_option( 'page_on_front' ) );
	}

	public function test_aktualisieren_laesst_bearbeitete_seiten_unveraendert() {
		( new Demo_Import() )->importieren();
		$ueber = Demo_Import::finden( 'seite-ueber-mich' );
		$galerie = Demo_Import::finden( 'seite-galerie' );
		wp_update_post(
			array(
				'ID'           => $ueber,
				'post_content' => 'Selbst geschrieben',
			)
		);
		wp_update_post(
			array(
				'ID'           => $galerie,
				'post_content' => 'veraltet',
			)
		);
		update_post_meta( $galerie, Demo_Import::HASH, Demo_Import::inhalts_hash( get_the_title( $galerie ), 'veraltet' ) );

		$angebot = Demo_Import::finden( 'angebot-gesundheitstraining' );
		update_post_meta( $angebot, 'hgp_dauer', '90 Minuten' );

		( new Demo_Import() )->aktualisieren();
		$this->assertSame( 'Selbst geschrieben', get_post_field( 'post_content', $ueber ) );
		$this->assertSame( '90 Minuten', get_post_meta( $angebot, 'hgp_dauer', true ), 'Geänderte Felder bleiben erhalten.' );
		$this->assertStringContainsString( 'wp:hgp/galerie', get_post_field( 'post_content', $galerie ) );
	}

	public function test_entfernen_behaelt_bearbeitete() {
		( new Demo_Import() )->importieren();
		$ueber   = Demo_Import::finden( 'seite-ueber-mich' );
		$galerie = Demo_Import::finden( 'seite-galerie' );
		wp_update_post(
			array(
				'ID'           => $ueber,
				'post_content' => 'Selbst geschrieben',
			)
		);
		$bericht = Demo_Import::entfernen();
		$this->assertSame( 'publish', get_post_status( $ueber ) );
		$this->assertSame( 'trash', get_post_status( $galerie ) );
		$this->assertNotEmpty( $bericht['behalten'] );
	}
}
