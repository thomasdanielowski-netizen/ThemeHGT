<?php
/**
 * Tests: Angebote, Preise, Arbeitsweise und Render-Schutz.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Angebot_Typ;
use Hundegesundheit\Praxis\Einstellungen;

/**
 * Grundlegende Plugin- und Theme-Funktionen.
 */
class Angebote_Test extends WP_UnitTestCase {

	public function test_beitragstyp_und_blockname_sind_registriert() {
		$this->assertTrue( post_type_exists( 'hgp_angebot' ) );
		$this->assertTrue( WP_Block_Type_Registry::get_instance()->is_registered( 'hgp/angebote' ) );
		$this->assertSame( 'hundegesundheit', get_stylesheet() );
	}

	public function test_preistexte() {
		$id = self::factory()->post->create( array( 'post_type' => 'hgp_angebot' ) );
		update_post_meta( $id, 'hgp_preisart', 'anfrage' );
		$this->assertSame( 'Preis auf Anfrage', Angebot_Typ::preis_text( $id ) );

		update_post_meta( $id, 'hgp_preisart', 'keine' );
		$this->assertSame( '', Angebot_Typ::preis_text( $id ) );
	}

	public function test_arbeitsweise_noch_offen_behauptet_keinen_ort() {
		update_option(
			Einstellungen::OPTION,
			array(
				'arbeitsweise'   => 'noch_offen',
				'praxis_adresse' => 'Musterstraße 1',
				'einsatzgebiet'  => 'Musterstadt',
			)
		);
		$this->assertSame( 'noch_offen', Einstellungen::wert( 'arbeitsweise' ) );
		$this->assertFalse( Einstellungen::hat_praxis() );
		$this->assertFalse( Einstellungen::hat_hausbesuche() );

		$quelle = get_block_bindings_source( 'hgp/kontakt' );
		$this->assertNotNull( $quelle );
		$block = new WP_Block( array( 'blockName' => 'core/paragraph', 'attrs' => array(), 'innerHTML' => '<p></p>', 'innerContent' => array( '<p></p>' ), 'innerBlocks' => array() ) );
		$this->assertSame( '', (string) $quelle->get_value( array( 'key' => 'adresse' ), $block, 'content' ) );
		$this->assertSame( '', (string) $quelle->get_value( array( 'key' => 'einsatzgebiet' ), $block, 'content' ) );
	}

	public function test_entwuerfe_erscheinen_nicht_im_block() {
		self::factory()->post->create(
			array(
				'post_type'   => 'hgp_angebot',
				'post_status' => 'draft',
				'post_title'  => 'Geheimer Entwurf',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => 'hgp_angebot',
				'post_status' => 'publish',
				'post_title'  => 'Öffentliches Angebot',
			)
		);
		$html = do_blocks( '<!-- wp:hgp/angebote /-->' );
		$this->assertStringContainsString( 'Öffentliches Angebot', $html );
		$this->assertStringNotContainsString( 'Geheimer Entwurf', $html );
	}

	public function test_bildwahl_je_block() {
		$angebot = self::factory()->post->create(
			array(
				'post_type'   => 'hgp_angebot',
				'post_status' => 'publish',
				'post_title'  => 'Mit Bild',
			)
		);
		$bild    = self::factory()->attachment->create_object( 'karte.jpg', $angebot, array( 'post_mime_type' => 'image/jpeg' ) );
		set_post_thumbnail( $angebot, $bild );

		// Wie im Design: Bild wird ausgegeben, das Design entscheidet per CSS-Token.
		$html = do_blocks( '<!-- wp:hgp/angebote /-->' );
		$this->assertStringContainsString( 'hgp-angebot-karte__bild', $html );
		$this->assertStringNotContainsString( 'hgp-angebote--mit-bildern', $html );

		// Anzeigen: Kennklasse setzt sich über das Design hinweg.
		$html = do_blocks( '<!-- wp:hgp/angebote {"bilder":"anzeigen"} /-->' );
		$this->assertStringContainsString( 'hgp-angebot-karte__bild', $html );
		$this->assertStringContainsString( 'hgp-angebote--mit-bildern', $html );

		// Ausblenden: kein Bild im HTML.
		$html = do_blocks( '<!-- wp:hgp/angebote {"bilder":"ausblenden"} /-->' );
		$this->assertStringNotContainsString( 'hgp-angebot-karte__bild', $html );
		$this->assertStringContainsString( 'Mit Bild', $html );

		// Ältere Blöcke mit „Bilder anzeigen: aus“ bleiben ohne Bild.
		$html = do_blocks( '<!-- wp:hgp/angebote {"bilderZeigen":false} /-->' );
		$this->assertStringNotContainsString( 'hgp-angebot-karte__bild', $html );
	}

	public function test_render_schutz_entfernt_abschnitt_ohne_angebote_und_leere_schaltflaeche() {
		$abschnitt = '<!-- wp:group {"className":"hgt-braucht-praxis"} --><div class="wp-block-group hgt-braucht-praxis"><!-- wp:heading --><h2 class="wp-block-heading">Angebote</h2><!-- /wp:heading --><!-- wp:hgp/angebote /--></div><!-- /wp:group -->';
		$this->assertSame( '', trim( do_blocks( $abschnitt ) ) );

		$schaltflaeche = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Leer</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
		$this->assertSame( '', trim( do_blocks( $schaltflaeche ) ) );
	}

	public function test_gebundene_schaltflaeche_ohne_wert_entfaellt() {
		update_option( Einstellungen::OPTION, array( 'telefon' => '' ) );
		$markup = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"hgp/kontakt","args":{"key":"telefon_link"}},"text":{"source":"hgp/kontakt","args":{"key":"telefon"}}}}} --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button"></a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
		$this->assertSame( '', trim( do_blocks( $markup ) ) );

		update_option( Einstellungen::OPTION, array( 'telefon' => '0123 456789' ) );
		$html = do_blocks( $markup );
		$this->assertStringContainsString( 'href="tel:0123456789"', $html );
		$this->assertStringContainsString( '0123 456789', $html );
	}
}
