<?php
/**
 * Tests Phase 5: Kurse, Termine, Wissensbereich.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Anfrage_Formular;
use Hundegesundheit\Praxis\Demo_Import;
use Hundegesundheit\Praxis\Kurs_Typ;
use Hundegesundheit\Praxis\Termin_Quelle;
use Hundegesundheit\Praxis\Wissen;

/**
 * Kurse und Wissen.
 */
class Kurse_Wissen_Test extends WP_UnitTestCase {

	private function kurs( array $termine, string $status = 'publish' ): int {
		$id = self::factory()->post->create(
			array(
				'post_type'   => Kurs_Typ::TYP,
				'post_status' => $status,
				'post_title'  => 'Testkurs',
			)
		);
		update_post_meta( $id, 'hgp_termine', $termine );
		return $id;
	}

	private function zukunft( int $tage, string $uhrzeit = '18:00' ): string {
		return wp_date( 'Y-m-d', time() + $tage * DAY_IN_SECONDS ) . 'T' . $uhrzeit;
	}

	public function test_termine_werden_bereinigt_und_sortiert() {
		$termine = Kurs_Typ::termine_bereinigen(
			array(
				array( 'beginn' => '2030-05-02T10:00', 'verfuegbarkeit' => 'erfunden', 'plaetze' => '-3' ),
				array( 'beginn' => 'kein Datum' ),
				array( 'beginn' => '2030-05-01T09:00', 'ende' => '2030-05-01T08:00', 'schluessel' => 'a' ),
				array( 'beginn' => '2030-05-03T09:00', 'schluessel' => 'a' ),
			)
		);
		$this->assertCount( 3, $termine );
		$this->assertSame( '2030-05-01T09:00', $termine[0]['beginn'] );
		$this->assertSame( '', $termine[0]['ende'], 'Ende vor Beginn wird verworfen.' );
		$this->assertSame( 'offen', $termine[1]['verfuegbarkeit'] );
		$this->assertSame( 0, $termine[1]['plaetze'] );
		$this->assertNotSame( $termine[0]['schluessel'], $termine[2]['schluessel'], 'Schlüssel sind eindeutig.' );
	}

	public function test_vergangene_termine_und_kurse_ohne_termine_entfallen() {
		$alt  = $this->kurs( array( array( 'beginn' => '2020-01-01T10:00', 'schluessel' => 'x' ) ) );
		$neu  = $this->kurs(
			array(
				array( 'beginn' => '2020-01-01T10:00', 'schluessel' => 'x' ),
				array( 'beginn' => $this->zukunft( 5 ), 'schluessel' => 'y' ),
			)
		);
		$entwurf = $this->kurs( array( array( 'beginn' => $this->zukunft( 3 ), 'schluessel' => 'z' ) ), 'draft' );

		$this->assertSame( array( 'y' ), array_column( Kurs_Typ::termine( $neu ), 'schluessel' ) );
		$ids = wp_list_pluck( Kurs_Typ::kommende_kurse(), 'ID' );
		$this->assertContains( $neu, $ids );
		$this->assertNotContains( $alt, $ids );
		$this->assertNotContains( $entwurf, $ids );
	}

	public function test_verfuegbarkeit_mit_stand() {
		$text = Kurs_Typ::verfuegbarkeit_text(
			array(
				'verfuegbarkeit' => 'wenige',
				'plaetze'        => 2,
				'stand'          => '2026-12-03',
			)
		);
		$this->assertStringContainsString( '(2', $text );
		$this->assertStringContainsString( '03.12.2026', $text );
		$this->assertFalse( Kurs_Typ::anfragbar( array( 'verfuegbarkeit' => 'ausgebucht' ) ) );
	}

	public function test_formular_bietet_nur_anfragbare_kuenftige_termine() {
		$id     = $this->kurs(
			array(
				array( 'beginn' => $this->zukunft( 5 ), 'schluessel' => 'frei' ),
				array( 'beginn' => $this->zukunft( 6 ), 'schluessel' => 'voll', 'verfuegbarkeit' => 'ausgebucht' ),
				array( 'beginn' => '2020-01-01T10:00', 'schluessel' => 'alt' ),
			)
		);
		$liste  = Anfrage_Formular::bezuege();
		$this->assertArrayHasKey( "kurs:$id:frei", $liste );
		$this->assertArrayNotHasKey( "kurs:$id:voll", $liste );
		$this->assertArrayNotHasKey( "kurs:$id:alt", $liste );
		$this->assertNull( Anfrage_Formular::bezug_aufloesen( "kurs:$id:alt" ) );
	}

	public function test_terminquelle_ist_austauschbar() {
		$id = $this->kurs( array() );
		add_filter(
			'hgp_termin_quelle',
			static fn() => new class() implements Termin_Quelle {
				public function termine( int $kurs_id ): array {
					return array(
						array(
							'schluessel' => 'extern1',
							'beginn'     => wp_date( 'Y-m-d', time() + 9 * DAY_IN_SECONDS ) . 'T09:30',
							'extern_id'  => 'PP-42',
						),
					);
				}
			}
		);
		$this->assertSame( 'extern1', Kurs_Typ::termine( $id )[0]['schluessel'] );
		remove_all_filters( 'hgp_termin_quelle' );
	}

	public function test_wissen_verborgen_bis_echter_artikel() {
		$seite = self::factory()->post->create(
			array(
				'post_type' => 'page',
				'post_name' => 'wissen',
			)
		);
		update_option( 'hgp_einstellungen', array( 'wissen_seite' => $seite ) );
		// Standardinhalt „Hallo Welt!“ der Testumgebung entfernen.
		foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1 ) ) as $id ) {
			wp_delete_post( $id, true );
		}
		Wissen::zuruecksetzen();
		$this->assertTrue( Wissen::verborgen() );

		$demo = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		update_post_meta( $demo, Demo_Import::SCHLUESSEL, 'artikel-test' );
		Wissen::zuruecksetzen();
		$this->assertTrue( Wissen::verborgen(), 'Beispielartikel zählen nicht.' );

		$link = '<!-- wp:navigation-link {"label":"Wissen","type":"page","id":' . $seite . ',"kind":"post-type"} /-->';
		$this->assertSame( '', trim( do_blocks( $link ) ) );
		$abschnitt = '<!-- wp:group {"className":"hgt-wissen-abschnitt"} --><div class="wp-block-group hgt-wissen-abschnitt"><p>x</p></div><!-- /wp:group -->';
		$this->assertSame( '', trim( do_blocks( $abschnitt ) ) );
		$args = Wissen::sitemap( array(), 'page' );
		$this->assertContains( $seite, $args['post__not_in'] );

		self::factory()->post->create( array( 'post_status' => 'publish' ) );
		Wissen::zuruecksetzen();
		$this->assertFalse( Wissen::verborgen() );
		$this->assertStringContainsString( 'hgt-wissen-abschnitt', do_blocks( $abschnitt ) );
	}

	public function test_passende_angebote_und_artikel() {
		$angebot = self::factory()->post->create( array( 'post_type' => 'hgp_angebot' ) );
		$entwurf = self::factory()->post->create(
			array(
				'post_type'   => 'hgp_angebot',
				'post_status' => 'draft',
			)
		);
		$artikel = self::factory()->post->create();
		add_post_meta( $artikel, Wissen::VERWEIS, $angebot );
		add_post_meta( $artikel, Wissen::VERWEIS, $entwurf );
		$this->assertSame( array( $angebot ), Wissen::passende_angebote( $artikel ) );
		$this->assertSame( array( $artikel ), wp_list_pluck( Wissen::passende_artikel( $angebot ), 'ID' ) );
	}
}
