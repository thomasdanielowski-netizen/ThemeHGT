<?php
/**
 * Tests zu den Korrekturen aus dem Code-Review: Entfernen der Beispielinhalte, Formular,
 * Designwechsel, Anfrageaktionen, Adressausgabe und Aktiv-Schalter.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Anfrage_Formular;
use Hundegesundheit\Praxis\Anfrage_Typ;
use Hundegesundheit\Praxis\Anfrage_Verwaltung;
use Hundegesundheit\Praxis\Angebot_Liste;
use Hundegesundheit\Praxis\Bindings;
use Hundegesundheit\Praxis\Demo_Import;
use Hundegesundheit\Praxis\Einstellungen;
use Hundegesundheit\Theme\Globale_Stile;

/**
 * Korrekturen aus dem Code-Review.
 */
class Korrekturen_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
		add_filter( 'pre_wp_mail', '__return_true' );
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' );
		update_option( Einstellungen::OPTION, array( 'empfaenger' => 'praxis@example.org' ) );
	}

	/**
	 * Formulareingabe.
	 *
	 * @param array<string, string> $abweichend Abweichende Werte.
	 * @return array<string, string>
	 */
	private function eingabe( array $abweichend = array() ): array {
		return array_merge(
			array(
				'name'                      => 'Erika Muster',
				'email'                     => 'erika@example.org',
				'telefon'                   => '',
				'bezug'                     => 'allgemein',
				'nachricht'                 => 'Hallo',
				'datenschutz'               => '',
				Anfrage_Formular::HONIGTOPF => '',
			),
			$abweichend
		);
	}

	/**
	 * Galerie der Beispielinhalte.
	 */
	private function demo_galerie(): int {
		return Demo_Import::finden( 'galerie-demo' );
	}

	public function test_bearbeitete_demo_galerie_bleibt_beim_entfernen_erhalten() {
		( new Demo_Import() )->importieren();
		$galerie = $this->demo_galerie();
		$this->assertGreaterThan( 0, $galerie );
		$this->assertFalse( Demo_Import::wurde_bearbeitet( get_post( $galerie ) ) );

		// Nur in der Seitenleiste bearbeitet: Reihenfolge der Bilder geändert.
		$bilder = get_post_meta( $galerie, 'hgp_bilder', true );
		update_post_meta( $galerie, 'hgp_bilder', array_reverse( $bilder ) );
		$this->assertTrue( Demo_Import::wurde_bearbeitet( get_post( $galerie ) ) );

		Demo_Import::entfernen();
		$this->assertSame( 'publish', get_post_status( $galerie ), 'Bearbeitete Galerie bleibt ohne Bestätigung erhalten.' );

		// Mit Bestätigung: in den Papierkorb, nicht endgültig gelöscht.
		Demo_Import::entfernen( true );
		$this->assertSame( 'trash', get_post_status( $galerie ) );
	}

	public function test_geaenderter_preis_zaehlt_als_bearbeitung() {
		( new Demo_Import() )->importieren();
		$angebot = Demo_Import::finden( 'angebot-gesundheitstraining' );
		$this->assertGreaterThan( 0, $angebot );
		$this->assertFalse( Demo_Import::wurde_bearbeitet( get_post( $angebot ) ) );
		update_post_meta( $angebot, 'hgp_dauer', '90 Minuten' );
		$this->assertTrue( Demo_Import::wurde_bearbeitet( get_post( $angebot ) ) );
	}

	public function test_aeltere_importe_ohne_feld_hash_gelten_als_bearbeitet() {
		( new Demo_Import() )->importieren();
		$galerie = $this->demo_galerie();
		delete_post_meta( $galerie, Demo_Import::META_HASH );
		$this->assertTrue( Demo_Import::wurde_bearbeitet( get_post( $galerie ) ) );
	}

	public function test_bilder_in_eigener_galerie_und_logo_bleiben_erhalten() {
		( new Demo_Import() )->importieren();
		$demo_bilder = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => Demo_Import::SCHLUESSEL, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Test.
			)
		);
		$this->assertGreaterThan( 2, count( $demo_bilder ) );
		[ $in_galerie, $als_logo ] = array( (int) $demo_bilder[0], (int) $demo_bilder[1] );

		$eigene = self::factory()->post->create(
			array(
				'post_type'   => 'hgp_galerie',
				'post_status' => 'publish',
			)
		);
		update_post_meta(
			$eigene,
			'hgp_bilder',
			array(
				array(
					'id'           => $in_galerie,
					'unterschrift' => '',
				),
			)
		);
		update_option( 'site_logo', $als_logo );

		Demo_Import::entfernen( true );

		$this->assertNotNull( get_post( $in_galerie ), 'Bild aus einer eigenen Galerie bleibt erhalten.' );
		$this->assertNotNull( get_post( $als_logo ), 'Logo bleibt erhalten.' );
		delete_option( 'site_logo' );
	}

	public function test_designwechsel_behaelt_eigenes_css() {
		$daten                  = Globale_Stile::daten();
		$daten['styles']['css'] = '.meine-klasse { outline: 0; }';
		$daten['styles']['blocks']['core/paragraph']['css'] = '& { letter-spacing: 0; }';
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );

		foreach ( array( 'warm', 'hell', 'klar' ) as $design ) {
			$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, $design, Globale_Stile::kennung() ) );
			$stile = Globale_Stile::daten()['styles'];
			$this->assertSame( '.meine-klasse { outline: 0; }', $stile['css'] ?? '', $design );
			$this->assertSame( '& { letter-spacing: 0; }', $stile['blocks']['core/paragraph']['css'] ?? '', $design );
		}
	}

	public function test_zeilenumbrueche_zaehlen_wie_im_browser() {
		// 1990 Zeichen in 20 Zeilen: im Browser zulässig, als CRLF übertragen.
		$nachricht = implode( "\r\n", array_fill( 0, 20, str_repeat( 'a', 98 ) ) );
		$this->assertSame( 1979, mb_strlen( str_replace( "\r\n", "\n", $nachricht ) ) );
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'nachricht' => $nachricht ) ), 'ip-crlf' );
		$this->assertSame( 'gespeichert', $ergebnis['art'] );
		$this->assertStringNotContainsString( "\r", Anfrage_Typ::daten( $ergebnis['id'] )['nachricht'] );
	}

	public function test_vergangener_kurstermin_behaelt_den_kurs() {
		$kurs     = self::factory()->post->create(
			array(
				'post_type'   => 'hgp_kurs',
				'post_status' => 'publish',
				'post_title'  => 'Fit im Alltag',
			)
		);
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'bezug' => 'kurs:' . $kurs . ':vergangen' ) ), 'ip-kurs' );
		$this->assertSame( 'gespeichert', $ergebnis['art'] );
		$this->assertSame( 'Kurs: Fit im Alltag (gewählter Termin nicht mehr verfügbar)', Anfrage_Typ::daten( $ergebnis['id'] )['bezug'] );

		// Unbekannte oder unveröffentlichte Ziele bleiben eine allgemeine Frage.
		$entwurf  = self::factory()->post->create(
			array(
				'post_type'   => 'hgp_kurs',
				'post_status' => 'draft',
			)
		);
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'bezug' => 'kurs:' . $entwurf . ':x' ) ), 'ip-kurs2' );
		$this->assertSame( 'Allgemeine Frage', Anfrage_Typ::daten( $ergebnis['id'] )['bezug'] );
	}

	public function test_aktionen_nur_fuer_passenden_status() {
		$test = self::factory()->post->create(
			array(
				'post_type'   => Anfrage_Typ::TYP,
				'post_status' => Anfrage_Typ::TEST,
			)
		);
		$spam = self::factory()->post->create(
			array(
				'post_type'   => Anfrage_Typ::TYP,
				'post_status' => Anfrage_Typ::SPAM,
			)
		);
		$this->assertFalse( Anfrage_Verwaltung::ausfuehren( 'erledigt', $test ) );
		$this->assertFalse( Anfrage_Verwaltung::ausfuehren( 'oeffnen', $spam ) );
		$this->assertSame( Anfrage_Typ::TEST, get_post_status( $test ) );
		$this->assertSame( Anfrage_Typ::SPAM, get_post_status( $spam ) );

		$this->assertTrue( Anfrage_Verwaltung::ausfuehren( 'loeschen', $test ) );
		$this->assertNull( get_post( $test ) );
	}

	public function test_mehrzeilige_adresse_behaelt_zeilenumbrueche() {
		update_option(
			Einstellungen::OPTION,
			array(
				'arbeitsweise'   => 'praxis',
				'praxis_adresse' => "Musterweg 1\r\n12345 Musterstadt",
			)
		);
		$this->assertSame( 'Musterweg 1<br>' . "\n" . '12345 Musterstadt', Bindings::kontakt_wert( array( 'key' => 'adresse' ) ) );
	}

	public function test_aktiv_schalter_nur_fuer_veroeffentlicht_und_entwurf() {
		foreach ( array(
			'publish' => true,
			'draft'   => true,
			'private' => false,
			'pending' => false,
		) as $status => $erwartet ) {
			$id = self::factory()->post->create(
				array(
					'post_type'   => 'hgp_angebot',
					'post_status' => $status,
				)
			);
			$this->assertSame( $erwartet, Angebot_Liste::umschaltbar( $id ), $status );
		}
	}
}
