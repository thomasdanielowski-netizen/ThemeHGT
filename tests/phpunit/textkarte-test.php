<?php
/**
 * Tests: Farbdienst (Konfliktschutz, Palette) und Textkarten-Varianten.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Theme\Globale_Stile;
use Hundegesundheit\Theme\Textkarte;

/**
 * Farbdienst und Textkarte.
 */
class Textkarte_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
	}

	public function test_variante_wird_gespeichert_und_wirkt() {
		$daten = Globale_Stile::daten();
		Textkarte::eintragen( $daten, Textkarte::TRANSPARENT );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
		$this->assertSame( Textkarte::TRANSPARENT, Textkarte::aktuell() );
		$this->assertStringContainsString( '--wp--custom--layout--hero--textkarte-deckend: 0', wp_get_global_stylesheet( array( 'variables' ) ) );
	}

	public function test_konflikt_verhindert_ueberschreiben() {
		$kennung = Globale_Stile::kennung();

		// Zwischenzeitliche Änderung, wie sie der Website-Editor speichert.
		$fremd                                     = Globale_Stile::daten();
		$fremd['settings']['custom']['testmarke'] = 'editor';
		$this->assertTrue( Globale_Stile::speichern( $fremd, $kennung ) );

		$eigen = Globale_Stile::daten();
		Textkarte::eintragen( $eigen, Textkarte::FARBIG );
		$ergebnis = Globale_Stile::speichern( $eigen, $kennung );
		$this->assertWPError( $ergebnis );
		$this->assertSame( 'hgt_konflikt', $ergebnis->get_error_code() );
		$this->assertSame( 'editor', Globale_Stile::daten()['settings']['custom']['testmarke'] );
	}

	public function test_palette_setzen_behaelt_alle_farben() {
		$anzahl = count( Globale_Stile::palette() );
		$daten  = Globale_Stile::daten();
		Globale_Stile::palette_setzen( $daten, 'textkarte', '#123456' );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
		$this->assertSame( '#123456', Globale_Stile::farbe( 'textkarte' ) );
		$this->assertSame( $anzahl, count( Globale_Stile::palette() ) );
		$this->assertSame( '#FFFFFF', strtoupper( Globale_Stile::farbe( 'hintergrund' ) ) );
	}

	public function test_alle_varianten_erreichen_mindestkontrast() {
		foreach ( array_keys( Textkarte::varianten() ) as $variante ) {
			foreach ( Textkarte::kontraste( $variante ) as $bezeichnung => $wert ) {
				$this->assertGreaterThanOrEqual( Textkarte::MINDESTKONTRAST, $wert, "$variante: $bezeichnung" );
			}
		}
	}

	public function test_im_bild_in_allen_designs_lesbar() {
		foreach ( array( 'klar', 'klar-panorama', 'klar-schlicht', 'hell', 'warm' ) as $design ) {
			$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, $design, Globale_Stile::kennung() ) );
			$this->assertNotSame( '', Textkarte::feld_untergrund(), $design );
			foreach ( Textkarte::kontraste( Textkarte::IM_BILD ) as $bezeichnung => $wert ) {
				$this->assertGreaterThanOrEqual( Textkarte::MINDESTKONTRAST, $wert, "$design: $bezeichnung" );
			}
		}
		$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, 'klar', Globale_Stile::kennung() ) );
	}

	public function test_rueckkehr_von_im_bild_stellt_layout_des_designs_wieder_her() {
		$hero = static fn(): array => (array) wp_get_global_settings( array( 'custom', 'layout', 'hero' ) );
		foreach ( array( 'hell', 'klar' ) as $design ) {
			$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, $design, Globale_Stile::kennung() ) );
			$vorher = $hero();

			$daten = Globale_Stile::daten();
			Textkarte::eintragen( $daten, Textkarte::IM_BILD );
			$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
			$this->assertSame( 'var(--wp--custom--layout--hero--bild-zeile)', $hero()['text-zeile'], $design );
			$this->assertSame( 'stretch', $hero()['bild-lage'], $design );

			$daten = Globale_Stile::daten();
			Textkarte::eintragen( $daten, Textkarte::WEISS );
			$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
			$nachher = $hero();
			foreach ( array( 'text-zeile', 'text-spalte', 'ueberlappung', 'mobil-ueberlappung', 'text-abstand-oben', 'text-max-breite' ) as $schluessel ) {
				$this->assertSame( $vorher[ $schluessel ] ?? null, $nachher[ $schluessel ] ?? null, "$design: $schluessel" );
			}
			$this->assertArrayNotHasKey( 'bild-lage', $nachher, $design );
		}
	}

	public function test_kontrast_berechnung() {
		$this->assertEqualsWithDelta( 21.0, Globale_Stile::kontrast( '#000000', '#FFFFFF' ), 0.01 );
		$this->assertEqualsWithDelta( 1.0, Globale_Stile::kontrast( '#abc', '#AABBCC' ), 0.01 );
	}
}
