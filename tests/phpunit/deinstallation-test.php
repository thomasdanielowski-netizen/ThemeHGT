<?php
/**
 * Tests: Deinstallation löscht Daten nur auf ausdrücklichen Wunsch.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Einstellungen;

/**
 * Deinstallation.
 */
class Deinstallation_Test extends WP_UnitTestCase {

	/**
	 * Deinstallationsskript ausführen.
	 */
	private function deinstallieren(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'hundegesundheit-praxis/hundegesundheit-praxis.php' );
		}
		include HGP_PFAD . 'uninstall.php';
	}

	/**
	 * Steht die Option in der Datenbank?
	 *
	 * @param string $name Option.
	 */
	private function option_vorhanden( string $name ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s", $name ) );
	}

	public function test_ohne_zustimmung_bleiben_daten_erhalten() {
		update_option( Einstellungen::OPTION, array( 'telefon' => '0123' ) );
		$angebot = self::factory()->post->create( array( 'post_type' => 'hgp_angebot' ) );
		update_option( 'hgp_sperre_test', time() );
		$this->deinstallieren();

		$this->assertNotNull( get_post( $angebot ) );
		$this->assertTrue( $this->option_vorhanden( Einstellungen::OPTION ) );
		$this->assertNotNull( get_role( 'hgp_praxisteam' ) );
		$this->assertFalse( get_option( 'hgp_sperre_test' ), 'Technische Reste werden immer entfernt.' );
	}

	public function test_mit_zustimmung_werden_plugindaten_entfernt() {
		update_option( Einstellungen::OPTION, array( 'daten_loeschen' => true ) );
		$angebot = self::factory()->post->create( array( 'post_type' => 'hgp_angebot' ) );
		$kurs    = self::factory()->post->create( array( 'post_type' => 'hgp_kurs' ) );
		$anfrage = self::factory()->post->create(
			array(
				'post_type'   => 'hgp_anfrage',
				'post_status' => 'hgp_offen',
			)
		);
		$seite   = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$person  = self::factory()->user->create( array( 'role' => 'hgp_praxisteam' ) );
		$begriff = self::factory()->term->create( array( 'taxonomy' => 'hgp_bereich' ) );

		$this->deinstallieren();

		$this->assertNull( get_post( $angebot ) );
		$this->assertNull( get_post( $kurs ) );
		$this->assertNull( get_post( $anfrage ) );
		$this->assertNotNull( get_post( $seite ), 'Seiten bleiben erhalten.' );
		$this->assertNull( get_term( $begriff ) );
		$this->assertNull( get_role( 'hgp_praxisteam' ) );
		$this->assertSame( array( 'subscriber' ), get_userdata( $person )->roles );
		$this->assertFalse( $this->option_vorhanden( Einstellungen::OPTION ) );

		// Für folgende Tests wiederherstellen.
		Hundegesundheit\Praxis\Anfrage_Typ::rollen_einrichten();
	}
}
