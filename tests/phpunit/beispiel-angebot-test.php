<?php
/**
 * Tests: Beispielinhalte werden beim ersten Aktivieren nur auf frischen Installationen angeboten.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Beispiel_Angebot;
use Hundegesundheit\Praxis\Einstellungen;

/**
 * Angebot der Beispielinhalte.
 */
class Beispiel_Angebot_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Beispiel_Angebot::OPTION );
		delete_option( Einstellungen::OPTION );
	}

	public function test_frische_installation_erhaelt_angebot() {
		Beispiel_Angebot::bei_aktivierung();
		$this->assertTrue( Beispiel_Angebot::offen() );
	}

	public function test_bestehende_website_erhaelt_kein_angebot() {
		self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => 'meine-praxis',
			)
		);
		Beispiel_Angebot::bei_aktivierung();
		$this->assertFalse( Beispiel_Angebot::offen() );
		$this->assertSame( 'nein', get_option( Beispiel_Angebot::OPTION ) );
	}

	public function test_nur_beim_ersten_aktivieren() {
		Beispiel_Angebot::bei_aktivierung();
		Beispiel_Angebot::ablehnen();
		Beispiel_Angebot::bei_aktivierung();
		$this->assertSame( 'abgelehnt', get_option( Beispiel_Angebot::OPTION ), 'Erneutes Aktivieren bietet nicht noch einmal an.' );
	}

	public function test_annehmen_legt_beispielinhalte_an_und_aendert_testmodus_nicht() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' );
		update_option( Einstellungen::OPTION, array( 'testmodus' => false ) );
		Beispiel_Angebot::bei_aktivierung();

		$bericht = Beispiel_Angebot::annehmen( true );

		$this->assertNotEmpty( $bericht['erstellt'] );
		$this->assertSame( array(), $bericht['fehler'] );
		$this->assertTrue( Beispiel_Angebot::beispiele_vorhanden() );
		$this->assertFalse( Beispiel_Angebot::offen() );
		$this->assertSame( 'page', get_option( 'show_on_front' ) );
		$this->assertFalse( (bool) Einstellungen::wert( 'testmodus' ) );
	}

	public function test_kein_angebot_wenn_beispiele_schon_vorhanden() {
		$id = self::factory()->post->create( array( 'post_type' => 'page' ) );
		add_post_meta( $id, '_hgp_demo_id', 'seite-test' );
		Beispiel_Angebot::bei_aktivierung();
		$this->assertFalse( Beispiel_Angebot::offen() );
	}
}
