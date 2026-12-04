<?php
/**
 * Tests: Versionsangaben von Theme und Plugin stimmen überall überein.
 *
 * @package Hundegesundheit
 */

/**
 * Kopfzeilen, Konstanten und readme.txt tragen dieselbe Version.
 */
class Version_Test extends WP_UnitTestCase {

	public function test_theme_version_ist_ueberall_gleich() {
		$version = wp_get_theme( 'hundegesundheit' )->get( 'Version' );
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', $version );
		$this->assertSame( $version, HGT_VERSION );
		$readme = (string) file_get_contents( get_theme_root( 'hundegesundheit' ) . '/hundegesundheit/readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
		$this->assertStringContainsString( 'Stable tag: ' . $version, $readme );
		$this->assertStringContainsString( '= ' . $version . ' =', $readme, 'Changelog-Eintrag fehlt.' );
	}

	public function test_plugin_version_ist_ueberall_gleich() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$datei   = HGP_PFAD . 'hundegesundheit-praxis.php';
		$version = get_plugin_data( $datei, false, false )['Version'];
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', $version );
		$this->assertSame( $version, HGP_VERSION );
		$readme = (string) file_get_contents( HGP_PFAD . 'readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Datei.
		$this->assertStringContainsString( 'Stable tag: ' . $version, $readme );
		$this->assertStringContainsString( '= ' . $version . ' =', $readme, 'Changelog-Eintrag fehlt.' );
	}
}
