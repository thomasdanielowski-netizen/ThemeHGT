<?php
/**
 * Tests Phase 6: Galerie.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Galerie_Typ;

/**
 * Galerie.
 */
class Galerie_Test extends WP_UnitTestCase {

	private function bild(): int {
		return self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
	}

	public function test_bilderliste_wird_bereinigt() {
		$a = $this->bild();
		$b = $this->bild();
		$liste = Galerie_Typ::bilder_bereinigen(
			array(
				array( 'id' => $a, 'unterschrift' => '<b>Hallo</b>' ),
				array( 'id' => $a ),
				array( 'id' => 999999 ),
				$b,
			)
		);
		$this->assertSame( array( $a, $b ), array_column( $liste, 'id' ), 'Doppelte und fehlende Bilder entfallen.' );
		$this->assertSame( 'Hallo', $liste[0]['unterschrift'] );
	}

	public function test_ausgabe_ohne_javascript_und_layout() {
		$a = $this->bild();
		$b = $this->bild();
		update_post_meta( $a, '_wp_attachment_image_alt', 'Raps' );
		wp_set_object_terms( $a, array( 'Draußen' ), Galerie_Typ::KATEGORIE );
		wp_set_object_terms( $b, array( 'Porträts' ), Galerie_Typ::KATEGORIE );
		$galerie = self::factory()->post->create(
			array(
				'post_type'   => Galerie_Typ::TYP,
				'post_status' => 'publish',
			)
		);
		update_post_meta( $galerie, 'hgp_bilder', array( array( 'id' => $a, 'unterschrift' => 'Erstes Bild' ), array( 'id' => $b ) ) );
		update_post_meta( $galerie, 'hgp_layout', 'raster' );

		$html = do_blocks( '<!-- wp:hgp/galerie {"galerie":' . $galerie . '} /-->' );
		$this->assertStringContainsString( 'hgp-galerie--raster', $html );
		$this->assertSame( 2, substr_count( $html, 'class="hgp-galerie__link" href="' ) );
		$this->assertStringContainsString( 'alt="Raps"', $html );
		$this->assertStringContainsString( '<figcaption class="hgp-galerie__unterschrift">Erstes Bild</figcaption>', $html );
		$this->assertMatchesRegularExpression( '/class="hgp-galerie__filter"[^>]*hidden/', $html, 'Filter erst mit JavaScript sichtbar.' );
		$this->assertStringContainsString( '<dialog class="hgp-lightbox"', $html );

		$html = do_blocks( '<!-- wp:hgp/galerie {"galerie":' . $galerie . ',"layout":"reihe","anzahl":1,"filter":false} /-->' );
		$this->assertStringContainsString( 'hgp-galerie--reihe', $html );
		$this->assertSame( 1, substr_count( $html, 'hgp-galerie__link' ) );
		$this->assertStringNotContainsString( 'hgp-galerie__filter', $html );
	}

	public function test_entwurf_oder_leere_galerie_wird_nicht_ausgegeben() {
		$entwurf = self::factory()->post->create(
			array(
				'post_type'   => Galerie_Typ::TYP,
				'post_status' => 'draft',
			)
		);
		update_post_meta( $entwurf, 'hgp_bilder', array( array( 'id' => $this->bild() ) ) );
		$this->assertSame( '', trim( do_blocks( '<!-- wp:hgp/galerie {"galerie":' . $entwurf . '} /-->' ) ) );
	}

	public function test_galerien_sind_nicht_oeffentlich() {
		$typ = get_post_type_object( Galerie_Typ::TYP );
		$this->assertFalse( $typ->public );
		$this->assertFalse( $typ->publicly_queryable );
	}
}
