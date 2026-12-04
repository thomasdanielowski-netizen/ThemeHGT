<?php
/**
 * Tests: Startseite zusammenstellen (Design → Startseite).
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Theme\Startseite;

/**
 * Startseiten-Dienst.
 */
class Startseite_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
	}

	/**
	 * Namen der Abschnitte mit Sichtbarkeit.
	 *
	 * @return array<int, string>
	 */
	private function stand(): array {
		return array_map( static fn( $a ) => $a['name'] . ( $a['sichtbar'] ? '' : ' (aus)' ), Startseite::abschnitte() );
	}

	public function test_anlegen_aus_vorlage_und_als_startseite_festlegen() {
		$this->assertNull( Startseite::seite() );
		$this->assertSame( array(), Startseite::abschnitte() );
		$id = Startseite::anlegen();
		$this->assertIsInt( $id );
		$this->assertSame( 'page', get_option( 'show_on_front' ) );
		$this->assertSame( $id, (int) get_option( 'page_on_front' ) );
		$this->assertSame( 'page-ohne-titel', get_page_template_slug( $id ) );
		$this->assertSame( array( 'Einstieg', 'Merkmale', 'Angebote', 'Über mich', 'Ablauf', 'Galerieausschnitt', 'Kontakt-Aufruf' ), $this->stand() );
		$this->assertTrue( Startseite::abschnitte()[0]['hauptueberschrift'] );
		$this->assertWPError( Startseite::anlegen() );
	}

	public function test_ausblenden_ordnen_entfernen_hinzufuegen() {
		$id       = Startseite::anlegen();
		$kennung  = Startseite::kennung();
		$ergebnis = Startseite::speichern(
			array(
				array(
					'schluessel' => 'block-0',
					'zustand'    => Startseite::SICHTBAR,
				),
				array(
					'schluessel' => 'block-4',
					'zustand'    => Startseite::SICHTBAR,
				),
				array(
					'schluessel' => 'block-1',
					'zustand'    => Startseite::AUSGEBLENDET,
				),
				array(
					'schluessel' => 'block-2',
					'zustand'    => Startseite::SICHTBAR,
				),
				array(
					'schluessel' => 'block-3',
					'zustand'    => Startseite::ENTFERNEN,
				),
				array(
					'schluessel' => 'block-5',
					'zustand'    => Startseite::SICHTBAR,
				),
				// block-6 fehlt in der Übermittlung: bleibt am Ende erhalten.
			),
			array( 'hundegesundheit/faq', 'gibt-es-nicht/muster' ),
			$kennung
		);
		$this->assertSame( $id, $ergebnis );
		$this->assertSame( array( 'Einstieg', 'Ablauf', 'Merkmale (aus)', 'Angebote', 'Galerieausschnitt', 'Kontakt-Aufruf', 'Häufige Fragen' ), $this->stand() );
		$inhalt = get_post_field( 'post_content', $id );
		$this->assertStringContainsString( '"blockVisibility":false', $inhalt );
		$this->assertStringNotContainsString( '"name":"Über mich"', $inhalt );
		$this->assertNotEmpty( wp_get_post_revisions( $id ) );

		// Ausgeblendeter Abschnitt erscheint nicht auf der Website, Inhalte bleiben gespeichert.
		$html = apply_filters( 'the_content', $inhalt );
		$this->assertStringNotContainsString( 'hgt-merkmale-abschnitt', $html );
		$this->assertStringContainsString( 'hgt-merkmale-abschnitt', $inhalt );

		// Wieder einblenden entfernt die Angabe vollständig.
		Startseite::speichern(
			array(
				array(
					'schluessel' => 'block-2',
					'zustand'    => Startseite::SICHTBAR,
				),
			),
			array(),
			Startseite::kennung()
		);
		$this->assertStringNotContainsString( 'blockVisibility', get_post_field( 'post_content', $id ) );
		$this->assertSame( 'Merkmale', Startseite::abschnitte()[0]['name'] );
	}

	public function test_konflikt_und_hauptueberschrift() {
		$id      = Startseite::anlegen();
		$kennung = Startseite::kennung();
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => get_post_field( 'post_content', $id ) . "\n<!-- wp:paragraph -->\n<p>Neu im Editor</p>\n<!-- /wp:paragraph -->",
			)
		);
		$ergebnis = Startseite::speichern( array(), array(), $kennung );
		$this->assertWPError( $ergebnis );
		$this->assertSame( 'hgt_konflikt', $ergebnis->get_error_code() );
		$this->assertSame( 'Paragraph: Neu im Editor', Startseite::abschnitte()[7]['name'] );

		$this->assertTrue( Startseite::hauptueberschrift_sichtbar() );
		Startseite::speichern(
			array(
				array(
					'schluessel' => 'block-0',
					'zustand'    => Startseite::AUSGEBLENDET,
				),
			),
			array(),
			Startseite::kennung()
		);
		$this->assertFalse( Startseite::hauptueberschrift_sichtbar() );
	}
}
