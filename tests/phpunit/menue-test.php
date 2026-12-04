<?php
/**
 * Tests: Menü auswählen, ordnen und benennen (Design → Menü).
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Theme\Menue;

/**
 * Menüdienst.
 */
class Menue_Test extends WP_UnitTestCase {

	/** @var int[] */
	private array $seiten = array();

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		foreach ( array( 'Über mich', 'Kontakt', 'Galerie' ) as $titel ) {
			$this->seiten[ $titel ] = self::factory()->post->create(
				array(
					'post_type'   => 'page',
					'post_title'  => $titel,
					'post_status' => 'publish',
				)
			);
		}
		foreach ( get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		) as $id ) {
			wp_delete_post( $id, true );
		}
	}

	/**
	 * Einträge des Menüs als Liste „Bezeichnung“ in Reihenfolge.
	 *
	 * @param string $kurzname Menü.
	 * @return string[]
	 */
	private function im_menue( string $kurzname ): array {
		$liste = array_filter( Menue::eintraege( $kurzname ), static fn( $e ) => $e['anzeigen'] );
		return array_values( array_map( static fn( $e ) => $e['bezeichnung'], $liste ) );
	}

	/**
	 * Schlüssel eines Eintrags anhand der Bezeichnung.
	 *
	 * @param string $kurzname    Menü.
	 * @param string $bezeichnung Bezeichnung.
	 */
	private function schluessel( string $kurzname, string $bezeichnung ): string {
		foreach ( Menue::eintraege( $kurzname ) as $eintrag ) {
			if ( $eintrag['bezeichnung'] === $bezeichnung ) {
				return $eintrag['schluessel'];
			}
		}
		$this->fail( 'Eintrag nicht gefunden: ' . $bezeichnung );
	}

	public function test_neues_menue_mit_auswahl_reihenfolge_und_bezeichnung() {
		$this->assertSame( array(), $this->im_menue( 'hauptmenue' ) );
		$this->assertSame( '', Menue::kennung( 'hauptmenue' ) );

		$id = Menue::speichern(
			'hauptmenue',
			array(
				array( 'schluessel' => 'seite-' . $this->seiten['Kontakt'] ),
				array(
					'schluessel'  => 'seite-' . $this->seiten['Über mich'],
					'bezeichnung' => 'Wer ich bin',
				),
			),
			''
		);
		$this->assertIsInt( $id );
		$this->assertSame( 'hauptmenue', get_post_field( 'post_name', $id ) );
		$this->assertSame( 'publish', get_post_status( $id ) );
		$this->assertSame( array( 'Kontakt', 'Wer ich bin' ), $this->im_menue( 'hauptmenue' ) );

		// Gerendert in dieser Reihenfolge, Galerie nicht im Menü.
		$html = do_blocks( '<!-- wp:navigation {"ref":' . $id . ',"overlayMenu":"never"} /-->' );
		$this->assertMatchesRegularExpression( '/Kontakt.*Wer ich bin/s', $html );
		$this->assertStringNotContainsString( 'Galerie', $html );
	}

	public function test_umordnen_ausblenden_und_vorhandene_eintraege_erhalten() {
		$eigener = '<!-- wp:navigation-link {"label":"Partnerpraxis","url":"https://example.org/","kind":"custom","opensInNewTab":true} /-->';
		$id      = self::factory()->post->create(
			array(
				'post_type'    => 'wp_navigation',
				'post_name'    => 'hauptmenue',
				'post_title'   => 'Hauptmenü',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:navigation-link {"label":"Über mich","type":"page","id":' . $this->seiten['Über mich'] . ',"url":"' . get_permalink( $this->seiten['Über mich'] ) . '","kind":"post-type"} /-->' . "\n"
					. $eigener . "\n"
					. '<!-- wp:navigation-link {"label":"Kontakt","url":"' . get_permalink( $this->seiten['Kontakt'] ) . '","kind":"custom"} /-->',
			)
		);
		// Kontakt ist per Adresse verlinkt und wird trotzdem als Seite erkannt.
		$eintraege = Menue::eintraege( 'hauptmenue' );
		$this->assertSame( array( 'Über mich', 'Partnerpraxis', 'Kontakt', 'Galerie' ), array_slice( array_column( $eintraege, 'bezeichnung' ), 0, 4 ) );
		$this->assertSame( array( true, true, true, false ), array_slice( array_column( $eintraege, 'anzeigen' ), 0, 4 ) );
		$this->assertSame( 'Eigener Link', $eintraege[1]['art'] );

		$kennung = Menue::kennung( 'hauptmenue' );
		$this->assertIsInt(
			Menue::speichern(
				'hauptmenue',
				array(
					array( 'schluessel' => $this->schluessel( 'hauptmenue', 'Kontakt' ) ),
					array( 'schluessel' => $this->schluessel( 'hauptmenue', 'Galerie' ) ),
					array( 'schluessel' => $this->schluessel( 'hauptmenue', 'Partnerpraxis' ) ),
				),
				$kennung
			)
		);
		$this->assertSame( array( 'Kontakt', 'Galerie', 'Partnerpraxis' ), $this->im_menue( 'hauptmenue' ) );
		// Der eigene Link bleibt unverändert (inkl. „in neuem Tab öffnen“), es ist dasselbe Menü mit Revision.
		$inhalt = get_post_field( 'post_content', $id );
		$this->assertStringContainsString( $eigener, $inhalt );
		$this->assertStringNotContainsString( 'Über mich', $inhalt );
		$this->assertCount(
			1,
			get_posts(
				array(
					'post_type'   => 'wp_navigation',
					'post_status' => 'any',
					'fields'      => 'ids',
				)
			)
		);
		$this->assertNotEmpty( wp_get_post_revisions( $id ) );
	}

	public function test_konflikt_wenn_menue_inzwischen_geaendert() {
		Menue::speichern( 'hauptmenue', array( array( 'schluessel' => 'seite-' . $this->seiten['Kontakt'] ) ), '' );
		$kennung = Menue::kennung( 'hauptmenue' );
		$beitrag = Menue::beitrag( 'hauptmenue' );
		// Änderung an anderer Stelle (z. B. Website-Editor).
		wp_update_post(
			array(
				'ID'           => $beitrag->ID,
				'post_content' => $beitrag->post_content . "\n<!-- wp:navigation-link {\"label\":\"Neu\",\"url\":\"/neu/\",\"kind\":\"custom\"} /-->",
			)
		);
		$ergebnis = Menue::speichern( 'hauptmenue', array(), $kennung );
		$this->assertWPError( $ergebnis );
		$this->assertSame( 'hgt_konflikt', $ergebnis->get_error_code() );
		$this->assertSame( array( 'Kontakt', 'Neu' ), $this->im_menue( 'hauptmenue' ) );
	}

	public function test_nur_veroeffentlichte_seiten_und_bekannte_menues() {
		$entwurf = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'Geheim',
				'post_status' => 'draft',
			)
		);
		$this->assertNotContains( 'Geheim', array_column( Menue::eintraege( 'hauptmenue' ), 'bezeichnung' ) );
		Menue::speichern(
			'hauptmenue',
			array(
				array( 'schluessel' => 'seite-' . $entwurf ),
				array( 'schluessel' => 'seite-' . self::factory()->post->create() ),
				array( 'schluessel' => 'seite-' . $this->seiten['Galerie'] ),
				array( 'schluessel' => 'seite-' . $this->seiten['Galerie'] ),
			),
			''
		);
		$this->assertSame( array( 'Galerie' ), $this->im_menue( 'hauptmenue' ) );
		$this->assertWPError( Menue::speichern( 'fremdes-menue', array(), '' ) );
	}

	public function test_uebersichten_mit_render_schutz() {
		$archive = Menue::archive();
		if ( ! isset( $archive['hgp_angebot'] ) ) {
			$this->markTestSkipped( 'Plugin nicht aktiv.' );
		}
		Menue::speichern(
			'hauptmenue',
			array(
				array(
					'schluessel'  => 'archiv-hgp_angebot',
					'bezeichnung' => 'Leistungen',
				),
			),
			''
		);
		$inhalt = Menue::beitrag( 'hauptmenue' )->post_content;
		$this->assertStringContainsString( '"className":"hgt-braucht-angebote"', $inhalt );
		$this->assertStringContainsString( '"label":"Leistungen"', $inhalt );
		$eintraege = Menue::eintraege( 'hauptmenue' );
		$this->assertSame( 'Leistungen', $eintraege[0]['bezeichnung'] );
		$this->assertStringContainsString( 'Angebote', $eintraege[0]['hinweis'] );
	}

	public function test_untermenue_einruecken_ueberschrift_und_ausruecken() {
		$k = 'seite-' . $this->seiten['Kontakt'];
		$u = 'seite-' . $this->seiten['Über mich'];
		$g = 'seite-' . $this->seiten['Galerie'];
		Menue::speichern(
			'hauptmenue',
			array(
				array( 'schluessel' => $u ),
				array(
					'schluessel' => $g,
					'ebene'      => 1,
				),
				array(
					'schluessel'  => 'neu-ueberschrift',
					'bezeichnung' => 'Praxis',
				),
				array(
					'schluessel' => $k,
					'ebene'      => 1,
				),
				array(
					'schluessel'  => 'neu-ueberschrift-2',
					'bezeichnung' => 'Unbekannt',
				),
			),
			''
		);
		$inhalt  = Menue::beitrag( 'hauptmenue' )->post_content;
		$bloecke = array_values( array_filter( parse_blocks( $inhalt ), static fn( $b ) => ! empty( $b['blockName'] ) ) );
		$this->assertSame( array( 'core/navigation-submenu', 'core/navigation-submenu' ), array_column( $bloecke, 'blockName' ) );
		$this->assertSame( $this->seiten['Über mich'], $bloecke[0]['attrs']['id'] );
		$this->assertSame( 'Galerie', $bloecke[0]['innerBlocks'][0]['attrs']['label'] );
		$this->assertSame( array( 'label' => 'Praxis' ), $bloecke[1]['attrs'] );
		$this->assertSame( 'Kontakt', $bloecke[1]['innerBlocks'][0]['attrs']['label'] );

		// Lesen: Unterpunkte direkt nach ihrem Hauptpunkt, Ebene 1; Überschrift ohne Ziel.
		$eintraege = array_values( array_filter( Menue::eintraege( 'hauptmenue' ), static fn( $e ) => $e['anzeigen'] ) );
		$this->assertSame( array( 'Über mich', 'Galerie', 'Praxis', 'Kontakt' ), array_column( $eintraege, 'bezeichnung' ) );
		$this->assertSame( array( 0, 1, 0, 1 ), array_column( $eintraege, 'ebene' ) );
		$this->assertSame( array( false, false, true, false ), array_column( $eintraege, 'ohne_ziel' ) );
		$this->assertSame( array( 'block-0', 'block-0-0', 'block-1', 'block-1-0' ), array_column( $eintraege, 'schluessel' ) );

		// Ausrücken: Galerie wird Hauptpunkt, „Über mich“ wieder einfacher Link; Kontakt ausgeblendet →
		// die Überschrift „Praxis“ ohne Unterpunkt entfällt mit Hinweis.
		Menue::speichern(
			'hauptmenue',
			array(
				array( 'schluessel' => 'block-0' ),
				array(
					'schluessel' => 'block-0-0',
					'ebene'      => 0,
				),
				array( 'schluessel' => 'block-1' ),
			),
			Menue::kennung( 'hauptmenue' )
		);
		$bloecke = array_values( array_filter( parse_blocks( Menue::beitrag( 'hauptmenue' )->post_content ), static fn( $b ) => ! empty( $b['blockName'] ) ) );
		$this->assertSame( array( 'core/navigation-link', 'core/navigation-link' ), array_column( $bloecke, 'blockName' ) );
		$this->assertSame( array( 'Über mich', 'Galerie' ), array_column( array_column( $bloecke, 'attrs' ), 'label' ) );
		$this->assertSame( array( 'Praxis' ), Menue::$verworfen );
	}

	public function test_untermenue_per_klick_mit_hauptseite_als_erstem_eintrag() {
		$id    = Menue::speichern(
			'hauptmenue',
			array(
				array( 'schluessel' => 'seite-' . $this->seiten['Über mich'] ),
				array(
					'schluessel' => 'seite-' . $this->seiten['Galerie'],
					'ebene'      => 1,
				),
			),
			''
		);
		$klick = do_blocks( '<!-- wp:navigation {"ref":' . $id . ',"overlayMenu":"never","submenuVisibility":"click"} /-->' );
		$this->assertStringContainsString( 'wp-block-navigation-submenu__toggle', $klick );
		$this->assertMatchesRegularExpression( '/<ul [^>]*wp-block-navigation__submenu-container[^>]*><li class="[^"]*hgt-untermenue-hauptseite[^"]*"><a [^>]*href="' . preg_quote( get_permalink( $this->seiten['Über mich'] ), '/' ) . '"/', $klick );
		$this->assertMatchesRegularExpression( '/Über mich<\/span><\/a><\/li>.*Galerie/s', $klick );
		// Beim Öffnen per Darüberfahren bleibt der Hauptpunkt ein Link; kein zusätzlicher Eintrag.
		$hover = do_blocks( '<!-- wp:navigation {"ref":' . $id . ',"overlayMenu":"never","submenuVisibility":"hover"} /-->' );
		$this->assertStringNotContainsString( 'hgt-untermenue-hauptseite', $hover );
		// Hauptmenü ohne Angabe öffnet per Klick.
		$this->assertSame(
			'click',
			hgt_menue_beim_rendern(
				array(
					'blockName' => 'core/navigation',
					'attrs'     => array(
						'className' => 'hgt-nav-haupt',
						'ref'       => $id,
					),
				)
			)['attrs']['submenuVisibility']
		);
	}
}
