<?php
/**
 * Tests: Hintergrund des Einstiegs (Fläche/Foto), eigene Kartenfarben mit Deckkraft, einzeiliger Fuß.
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Theme\Einstieg_Hintergrund;
use Hundegesundheit\Theme\Einstieg_Logo;
use Hundegesundheit\Theme\Globale_Stile;
use Hundegesundheit\Theme\Textkarte;

/**
 * Einstieg und Fuß.
 */
class Einstieg_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
	}

	public function tear_down() {
		apply_filters( 'hgt_design_anwenden', null, 'klar', Globale_Stile::kennung() );
		parent::tear_down();
	}

	/**
	 * Wirksame Einstieg-Tokens.
	 *
	 * @return array<string, string>
	 */
	private function hero(): array {
		return (array) wp_get_global_settings( array( 'custom', 'layout', 'hero' ) );
	}

	/**
	 * Einstellungen speichern.
	 *
	 * @param string $variante    Textkarte.
	 * @param string $hintergrund Hintergrund.
	 * @param int    $deckkraft   Deckkraft.
	 */
	private function speichern( string $variante, string $hintergrund, int $deckkraft = 100 ): void {
		$daten = Globale_Stile::daten();
		Textkarte::eintragen( $daten, $variante, $deckkraft );
		Einstieg_Hintergrund::eintragen( $daten, $hintergrund );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
	}

	public function test_foto_als_hintergrund_und_zurueck() {
		foreach ( array( 'klar-schlicht', 'hell' ) as $design ) {
			$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, $design, Globale_Stile::kennung() ) );
			$vorher = $this->hero();

			$this->speichern( Textkarte::WEISS, Einstieg_Hintergrund::FOTO );
			$this->assertSame( Einstieg_Hintergrund::FOTO, Einstieg_Hintergrund::aktuell() );
			$hero = $this->hero();
			$this->assertSame( 'flex', $hero['bild-anzeige'], $design );
			$this->assertSame( 'absolute', $hero['bild-position'], $design );
			$this->assertSame( 'auto', $hero['bild-verhaeltnis'], $design );
			$this->assertSame( '1', $hero['bild-hintergrund'], $design );

			$this->speichern( Textkarte::WEISS, Einstieg_Hintergrund::DESIGN );
			$nachher = $this->hero();
			foreach ( array( 'bild-anzeige', 'bild-verhaeltnis', 'abstand-oben', 'mobil-abstand-oben', 'bild-radius' ) as $schluessel ) {
				$this->assertSame( $vorher[ $schluessel ] ?? null, $nachher[ $schluessel ] ?? null, "$design: $schluessel" );
			}
			$this->assertArrayNotHasKey( 'bild-position', $nachher );
		}
	}

	public function test_eigene_farben_mit_deckkraft() {
		$tokens = Textkarte::tokens( Textkarte::FARBIG, 60 );
		$this->assertSame( 'color-mix(in srgb, var(--wp--preset--color--textkarte) 60%, transparent)', $tokens['text-hintergrund'] );
		$this->assertStringContainsString( '--wp--preset--color--textkarte-text', $tokens['text-ueberschrift'] );
		$this->assertSame( 'none', $tokens['text-schatten'] );
		$this->assertSame( 'var(--wp--preset--color--textkarte)', Textkarte::tokens( Textkarte::FARBIG )['text-hintergrund'] );

		$this->speichern( Textkarte::FARBIG, Einstieg_Hintergrund::DESIGN, 35 );
		$this->assertSame( 35, Textkarte::deckkraft() );
		$this->speichern( Textkarte::WEISS, Einstieg_Hintergrund::DESIGN );
		$this->assertSame( 100, Textkarte::deckkraft(), 'Andere Varianten setzen die Deckkraft zurück.' );
	}

	public function test_lesbarkeit_beruecksichtigt_untergrund() {
		$this->assertSame( '#808080', Textkarte::mischen( '#ffffff', '#000000', 50 ) );

		// Klar Schlicht, durchsichtige Karte auf der Fläche: dunkle Schrift auf dem dunklen Teil des Verlaufs reicht nicht.
		$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, 'klar-schlicht', Globale_Stile::kennung() ) );
		$this->assertFalse( Textkarte::liegt_auf_foto( Textkarte::FARBIG ) );
		$this->assertLessThan( Textkarte::MINDESTKONTRAST, min( Textkarte::kontraste( Textkarte::FARBIG, '#ffffff', '#1b2a30', 0 ) ) );
		$this->assertGreaterThanOrEqual( Textkarte::MINDESTKONTRAST, min( Textkarte::kontraste( Textkarte::FARBIG, '#ffffff', '#1b2a30', 100 ) ) );

		// Auf dem Foto: ungünstigster Fall (heller und dunkler Bildbereich).
		$this->speichern( Textkarte::FARBIG, Einstieg_Hintergrund::FOTO, 70 );
		$this->assertTrue( Textkarte::liegt_auf_foto( Textkarte::FARBIG ) );
		$this->assertSame( array( 'ffffff', '000000' ), Textkarte::untergruende( Textkarte::FARBIG ) );
		$this->assertGreaterThanOrEqual( Textkarte::MINDESTKONTRAST, min( Textkarte::kontraste( Textkarte::FARBIG, '#ffffff', '#1b2a30', 70 ) ) );
		$this->assertLessThan( Textkarte::MINDESTKONTRAST, min( Textkarte::kontraste( Textkarte::TRANSPARENT ) ) );
	}

	public function test_schriftfarbe_wird_auch_in_aelterer_palette_ergaenzt() {
		$daten = Globale_Stile::daten();
		// Ältere gespeicherte Palette ohne den neuen Eintrag.
		$daten['settings']['color']['palette']['theme'] = array_values(
			array_filter( Globale_Stile::palette(), static fn( $e ) => 'textkarte-text' !== $e['slug'] )
		);
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
		$this->assertSame( strtoupper( Globale_Stile::farbe( 'ueberschrift' ) ), strtoupper( Textkarte::schriftfarbe() ) );

		$daten = Globale_Stile::daten();
		Globale_Stile::palette_setzen( $daten, 'textkarte-text', '#123456' );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
		$this->assertSame( '#123456', Textkarte::schriftfarbe() );
		$eintrag = array_values( array_filter( Globale_Stile::palette(), static fn( $e ) => 'textkarte-text' === $e['slug'] ) )[0];
		$this->assertStringContainsString( 'Schrift der Textkarte', $eintrag['name'] );
	}

	/**
	 * Bild in der Mediathek anlegen.
	 */
	private function bild(): int {
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' );
		return (int) self::factory()->attachment->create_upload_object( HGP_PFAD . 'demo/bilder/hero-beagle-wiese.jpg' );
	}

	public function test_logo_im_einstieg() {
		$bild  = $this->bild();
		$daten = Globale_Stile::daten();
		$this->assertTrue( Einstieg_Logo::eintragen( $daten, true, $bild, 85, 30, 360, 140 ) );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );

		$logo = Einstieg_Logo::aktuell();
		$this->assertTrue( $logo['an'] );
		$this->assertSame( array( $bild, 85, 30, 360, 140 ), array( $logo['id'], $logo['x'], $logo['y'], $logo['breite'], $logo['breite_mobil'] ) );
		$this->assertSame( array( 85, 30 ), array( $logo['x_mobil'], $logo['y_mobil'] ), 'Ohne eigene Handy-Position gilt die Desktop-Position.' );

		// Eigene Position für das Handy.
		$daten = Globale_Stile::daten();
		$this->assertTrue( Einstieg_Logo::eintragen( $daten, true, $bild, 85, 30, 360, 140, 50, 5 ) );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
		$logo = Einstieg_Logo::aktuell();
		$this->assertSame( array( 85, 30, 50, 5 ), array( $logo['x'], $logo['y'], $logo['x_mobil'], $logo['y_mobil'] ) );
		$this->assertStringContainsString( '--wp--custom--layout--hero--logo-x-mobil: 50%', wp_get_global_stylesheet( array( 'variables' ) ) );
		$css = wp_get_global_stylesheet( array( 'variables' ) );
		$this->assertStringContainsString( '--wp--custom--layout--hero--logo-breite: 360px', $css );
		$this->assertMatchesRegularExpression( '/--wp--custom--layout--hero--logo-bild: url\("[^"()]+hero-beagle-wiese[^"()]*\.jpg"\)/', $css );

		// Bleibt beim Designwechsel erhalten.
		$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, 'warm', Globale_Stile::kennung() ) );
		$this->assertSame( $bild, Einstieg_Logo::aktuell()['id'] );

		// Grenzen und Ausschalten.
		$daten = Globale_Stile::daten();
		$this->assertTrue( Einstieg_Logo::eintragen( $daten, true, $bild, 150, -5, 5, 5000 ) );
		$hero = $daten['settings']['custom']['layout']['hero'];
		$this->assertSame( array( '100%', '0%', '40px', '800px' ), array( $hero['logo-x'], $hero['logo-y'], $hero['logo-breite'], $hero['logo-breite-mobil'] ) );
		$this->assertFalse( Einstieg_Logo::eintragen( $daten, false, $bild, 50, 50, 200, 100 ) );
		$this->assertArrayNotHasKey( 'logo-bild', $daten['settings']['custom']['layout']['hero'] );
	}

	public function test_logo_mittig_im_kreis() {
		$bild = $this->bild();
		$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, 'klar-schlicht', Globale_Stile::kennung() ) );
		$this->assertTrue( Einstieg_Logo::kreis_verfuegbar() );

		$daten = Globale_Stile::daten();
		$this->assertTrue( Einstieg_Logo::eintragen( $daten, true, $bild, 71, 46, 400, 180, 50, 4, Einstieg_Logo::KREIS, 60 ) );
		$this->assertTrue( Globale_Stile::speichern( $daten, Globale_Stile::kennung() ) );
		$logo = Einstieg_Logo::aktuell();
		$this->assertSame( Einstieg_Logo::KREIS, $logo['modus'] );
		$this->assertSame( 60, $logo['kreis_anteil'] );
		$css = wp_get_global_stylesheet( array( 'variables' ) );
		$this->assertStringContainsString( '--wp--custom--layout--hero--logo-links: calc(var(--wp--custom--layout--hero--kreis-x) - var(--wp--custom--layout--hero--kreis-radius) * 0.60)', $css );
		$this->assertStringContainsString( '--wp--custom--layout--hero--logo-groesse: contain', $css );

		// Design ohne Kreis: wird zu „frei“, die Position bleibt.
		$this->assertTrue( apply_filters( 'hgt_design_anwenden', null, 'warm', Globale_Stile::kennung() ) );
		$this->assertFalse( Einstieg_Logo::kreis_verfuegbar() );
		$logo = Einstieg_Logo::aktuell();
		$this->assertSame( Einstieg_Logo::FREI, $logo['modus'] );
		$this->assertSame( array( 71, 46 ), array( $logo['x'], $logo['y'] ) );
		$this->assertStringNotContainsString( 'logo-groesse: contain', wp_get_global_stylesheet( array( 'variables' ) ) );

		// „Kreis“ angefordert in einem Design ohne Kreis: frei.
		$daten = Globale_Stile::daten();
		$this->assertTrue( Einstieg_Logo::eintragen( $daten, true, $bild, 10, 10, 200, 100, null, null, Einstieg_Logo::KREIS, 60 ) );
		$this->assertSame( Einstieg_Logo::FREI, $daten['settings']['custom']['layout']['hero']['logo-modus'] );
		$this->assertArrayNotHasKey( 'logo-oben', $daten['settings']['custom']['layout']['hero'] );
	}

	public function test_logo_nur_aus_bildern_und_voreinstellung_website_logo() {
		$daten = Globale_Stile::daten();
		$seite = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->assertFalse( Einstieg_Logo::eintragen( $daten, true, $seite, 50, 50, 200, 100 ), 'Keine Seite als Bild.' );
		delete_option( 'site_logo' );
		remove_theme_mod( 'custom_logo' );
		$this->assertFalse( Einstieg_Logo::eintragen( $daten, true, 0, 50, 50, 200, 100 ), 'Ohne Bild und ohne Website-Logo nichts.' );

		$bild = $this->bild();
		update_option( 'site_logo', $bild );
		$this->assertTrue( Einstieg_Logo::eintragen( $daten, true, 0, 50, 50, 200, 100 ) );
		$this->assertSame( (string) $bild, $daten['settings']['custom']['layout']['hero']['logo-id'] );
		delete_option( 'site_logo' );
	}

	public function test_fussbereich_enthaelt_einzeilige_fassung() {
		$muster = WP_Block_Patterns_Registry::get_instance()->get_registered( 'hundegesundheit/fussbereich' );
		$this->assertNotEmpty( $muster );
		$this->assertStringContainsString( 'hgt-fuss-zeile-links', $muster['content'] );
		$this->assertStringContainsString( esc_url( wp_login_url() ), $muster['content'] );
		$this->assertStringContainsString( 'Anmeldung für das Praxisteam', $muster['content'] );
	}
}
