<?php
/**
 * Tests Phase 7: Einrichtungsassistent.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Assistent;
use Hundegesundheit\Praxis\Demo_Import;
use Hundegesundheit\Praxis\Einstellungen;

/**
 * Assistent.
 */
class Assistent_Test extends WP_UnitTestCase {

	public function test_testmodus_bei_frischer_installation_vorausgewaehlt() {
		delete_option( Einstellungen::OPTION );
		delete_option( 'hgp_testmodus_entschieden' );
		$this->assertTrue( Assistent::testmodus_vorschlag() );

		update_option( 'hgp_testmodus_entschieden', 1 );
		$this->assertFalse( Assistent::testmodus_vorschlag(), 'Einmal entschieden, wird nicht erneut vorgeschlagen.' );
	}

	public function test_testmodus_auf_bestehender_website_nicht_vorausgewaehlt() {
		delete_option( 'hgp_testmodus_entschieden' );
		update_option( Einstellungen::OPTION, array( 'empfaenger' => 'praxis@example.org' ) );
		$this->assertFalse( Assistent::testmodus_vorschlag() );

		update_option( Einstellungen::OPTION, array( 'testmodus' => true ) );
		$this->assertTrue( Assistent::testmodus_vorschlag(), 'Ein aktiver Testmodus bleibt sichtbar ausgewählt.' );
	}

	public function test_demoimport_aendert_testmodus_nie() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' );
		update_option( Einstellungen::OPTION, array( 'testmodus' => false ) );
		( new Demo_Import() )->importieren();
		$this->assertFalse( (bool) Einstellungen::wert( 'testmodus' ) );
		update_option( Einstellungen::OPTION, array( 'testmodus' => true ) );
		( new Demo_Import() )->importieren();
		$this->assertTrue( (bool) Einstellungen::wert( 'testmodus' ) );
	}

	public function test_schritte_mit_theme_schnittstelle() {
		$schritte = array_keys( Assistent::schritte() );
		$this->assertSame( array( 'design', 'marke', 'kontakt', 'anfragen', 'inhalte', 'fertig' ), $schritte );
	}
}
