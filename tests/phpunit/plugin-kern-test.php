<?php
/**
 * Tests Phase 2: Orte, Preise, Blöcke, Reihenfolge, Vorlagen.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Angebot_Liste;
use Hundegesundheit\Praxis\Angebot_Typ;
use Hundegesundheit\Praxis\Einstellungen;

/**
 * Plugin-Kern.
 */
class Plugin_Kern_Test extends WP_UnitTestCase {

	private function arbeitsweise( string $wert, array $weitere = array() ): void {
		update_option( Einstellungen::OPTION, array_merge( array( 'arbeitsweise' => $wert ), $weitere ) );
	}

	private function angebot( array $meta = array(), string $status = 'publish' ): int {
		$id = self::factory()->post->create(
			array(
				'post_type'   => Angebot_Typ::TYP,
				'post_status' => $status,
				'post_title'  => 'Testangebot ' . wp_generate_password( 4, false ),
			)
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		return $id;
	}

	public function test_ort_folgt_der_arbeitsweise() {
		$id = $this->angebot( array( 'hgp_ort' => 'hausbesuch' ) );

		$this->arbeitsweise( 'noch_offen' );
		$this->assertSame( '', Angebot_Typ::ort_text( $id ) );

		$this->arbeitsweise( 'praxis' );
		$this->assertSame( 'In der Praxis', Angebot_Typ::ort_text( $id ), 'Widerspruch: globaler Wert gilt.' );
		$this->assertTrue( Angebot_Typ::ort_widerspruch( $id ) );

		$this->arbeitsweise( 'praxis_und_hausbesuche' );
		$this->assertSame( 'Als Hausbesuch', Angebot_Typ::ort_text( $id ) );
		$this->assertFalse( Angebot_Typ::ort_widerspruch( $id ) );

		update_post_meta( $id, 'hgp_ort', 'global' );
		update_post_meta( $id, 'hgp_ortshinweis', 'auch draußen möglich' );
		$this->assertSame( 'In der Praxis oder als Hausbesuch – auch draußen möglich', Angebot_Typ::ort_text( $id ) );
	}

	public function test_preisformate() {
		$fest = $this->angebot(
			array(
				'hgp_preisart'      => 'fest',
				'hgp_preis_cent'    => 8900,
				'hgp_preis_einheit' => 'je Termin',
			)
		);
		$this->assertSame( "89,00\u{00A0}€ je Termin", Angebot_Typ::preis_text( $fest ) );

		$ab = $this->angebot(
			array(
				'hgp_preisart'   => 'ab',
				'hgp_preis_cent' => 4550,
			)
		);
		$this->assertSame( "ab 45,50\u{00A0}€", Angebot_Typ::preis_text( $ab ) );

		$ohne_betrag = $this->angebot( array( 'hgp_preisart' => 'fest' ) );
		$this->assertSame( '', Angebot_Typ::preis_text( $ohne_betrag ) );
	}

	public function test_details_block_nennt_bei_offener_arbeitsweise_keinen_ort() {
		$this->arbeitsweise( 'noch_offen', array( 'praxis_adresse' => 'Musterweg 1' ) );
		$id = $this->angebot(
			array(
				'hgp_dauer'  => '60 Minuten',
				'hgp_ablauf' => "Schritt eins\n\nSchritt zwei",
				'hgp_ort'    => 'praxis',
			)
		);
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $id );
		$html = do_blocks( '<!-- wp:hgp/angebot-details /-->' );
		wp_reset_postdata();

		$this->assertStringContainsString( '60 Minuten', $html );
		$this->assertSame( 2, substr_count( $html, '<li>' ), 'Leere Zeilen entfallen.' );
		$this->assertStringNotContainsString( '<dt>Ort</dt>', $html );
		$this->assertStringNotContainsString( 'Praxis', $html );
		$this->assertStringNotContainsString( 'Anfrage stellen', $html, 'Ohne Kontaktseite keine Anfrage-Schaltfläche.' );
	}

	public function test_details_block_mit_anfrage_schaltflaeche() {
		$kontakt = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->arbeitsweise( 'praxis', array( 'kontaktseite' => $kontakt ) );
		$id = $this->angebot( array( 'hgp_dauer' => '45 Minuten' ) );

		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $id );
		$html = do_blocks( '<!-- wp:hgp/angebot-details /-->' );
		$this->assertStringContainsString( 'angebot=' . $id, $html );
		$this->assertStringContainsString( '<dt>Ort</dt>', $html );

		update_post_meta( $id, 'hgp_anfrage_anzeigen', false );
		$html = do_blocks( '<!-- wp:hgp/angebot-details /-->' );
		wp_reset_postdata();
		$this->assertStringNotContainsString( 'angebot=' . $id, $html );
	}

	public function test_preisuebersicht_ohne_entwuerfe() {
		$this->angebot(
			array(
				'hgp_preisart' => 'anfrage',
			)
		);
		$entwurf = $this->angebot( array( 'hgp_preisart' => 'anfrage' ), 'draft' );
		$html    = do_blocks( '<!-- wp:hgp/preisuebersicht /-->' );
		$this->assertStringContainsString( 'Preis auf Anfrage', $html );
		$this->assertStringNotContainsString( get_the_title( $entwurf ), $html );
	}

	public function test_kontaktdaten_und_einsatzgebiet() {
		$this->arbeitsweise(
			'noch_offen',
			array(
				'telefon'        => '',
				'email'          => '',
				'praxis_adresse' => 'Musterweg 1',
				'einsatzgebiet'  => 'Musterstadt',
			)
		);
		$this->assertSame( '', trim( do_blocks( '<!-- wp:hgp/kontaktdaten /-->' ) ) );
		$this->assertSame( '', trim( do_blocks( '<!-- wp:hgp/einsatzgebiet /-->' ) ) );

		$this->arbeitsweise(
			'hausbesuche',
			array(
				'telefon'       => '0123 456789',
				'einsatzgebiet' => 'Musterstadt',
			)
		);
		$this->assertStringContainsString( 'href="tel:0123456789"', do_blocks( '<!-- wp:hgp/kontaktdaten /-->' ) );
		$this->assertStringContainsString( 'Musterstadt', do_blocks( '<!-- wp:hgp/einsatzgebiet /-->' ) );
	}

	public function test_reihenfolge_verschieben() {
		$a = $this->angebot();
		$b = $this->angebot();
		$c = $this->angebot();
		wp_update_post( array( 'ID' => $a, 'menu_order' => 1 ) );
		wp_update_post( array( 'ID' => $b, 'menu_order' => 2 ) );
		wp_update_post( array( 'ID' => $c, 'menu_order' => 3 ) );

		Angebot_Liste::reihenfolge_verschieben( $c, 'hoch' );
		$this->assertSame( 2, (int) get_post_field( 'menu_order', $c ) );
		$this->assertSame( 3, (int) get_post_field( 'menu_order', $b ) );

		Angebot_Liste::reihenfolge_verschieben( $a, 'hoch' );
		$this->assertSame( 1, (int) get_post_field( 'menu_order', $a ), 'Am Anfang bleibt es am Anfang.' );
	}

	public function test_einstellungen_werden_bereinigt() {
		update_option(
			Einstellungen::OPTION,
			array(
				'arbeitsweise' => 'erfunden',
				'email'        => 'keine-adresse',
				'telefon'      => '<b>0123</b>',
			)
		);
		$this->assertSame( 'noch_offen', Einstellungen::wert( 'arbeitsweise' ) );
		$this->assertSame( '', Einstellungen::wert( 'email' ) );
		$this->assertSame( '0123', Einstellungen::wert( 'telefon' ) );
	}

	public function test_standardvorlagen_sind_registriert() {
		$vorlage = get_block_template( 'hundegesundheit-praxis//single-hgp_angebot' );
		$this->assertNotNull( $vorlage );
		$this->assertStringContainsString( 'wp:hgp/angebot-details', $vorlage->content );
	}
}
