<?php
/**
 * Tests Phase 3: Anfragen (Formular, Spamstufen, Doppelsperre, Versand, Fristen, Datenschutz).
 *
 * @package Hundegesundheit
 */

use Hundegesundheit\Praxis\Anfrage_Aufraeumen;
use Hundegesundheit\Praxis\Anfrage_Formular;
use Hundegesundheit\Praxis\Anfrage_Mail;
use Hundegesundheit\Praxis\Anfrage_Typ;
use Hundegesundheit\Praxis\Anfrage_Verwaltung;
use Hundegesundheit\Praxis\Datenschutz;
use Hundegesundheit\Praxis\Einstellungen;

/**
 * Anfragen.
 */
class Anfragen_Test extends WP_UnitTestCase {

	/**
	 * Gesendete Mails.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $mails = array();

	public function set_up() {
		parent::set_up();
		$this->mails = array();
		add_filter(
			'pre_wp_mail',
			function ( $ergebnis, $atts ) {
				$this->mails[] = $atts;
				return true;
			},
			10,
			2
		);
		update_option( Einstellungen::OPTION, array( 'empfaenger' => 'praxis@example.org' ) );
	}

	private function eingabe( array $abweichend = array() ): array {
		return array_merge(
			array(
				'name'                      => 'Erika Muster',
				'email'                     => 'erika@example.org',
				'telefon'                   => '0123 45678',
				'bezug'                     => 'allgemein',
				'nachricht'                 => 'Mein Hund ist 9 Jahre alt und möchte aktiv bleiben.',
				'datenschutz'               => '',
				Anfrage_Formular::HONIGTOPF => '',
			),
			$abweichend
		);
	}

	private function anzahl_anfragen(): int {
		return count(
			get_posts(
				array(
					'post_type'      => Anfrage_Typ::TYP,
					'post_status'    => array_keys( Anfrage_Typ::status_namen() ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			)
		);
	}

	public function test_gueltige_anfrage_wird_gespeichert_und_einmal_gemailt() {
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe(), 'ip1' );
		$this->assertSame( 'gespeichert', $ergebnis['art'] );
		$d = Anfrage_Typ::daten( $ergebnis['id'] );
		$this->assertSame( Anfrage_Typ::OFFEN, $d['status'] );
		$this->assertSame( 'gesendet', $d['versand'] );
		$this->assertCount( 1, $this->mails );
		$this->assertSame( 'praxis@example.org', $this->mails[0]['to'] );
		$this->assertContains( 'Reply-To: "Erika Muster" <erika@example.org>', $this->mails[0]['headers'] );
		$this->assertStringContainsString( 'Mein Hund ist 9 Jahre alt', $this->mails[0]['message'] );
	}

	public function test_doppelte_uebermittlung_ergibt_genau_eine_anfrage() {
		$erste  = Anfrage_Formular::auswerten( $this->eingabe(), 'ip1' );
		$zweite = Anfrage_Formular::auswerten( $this->eingabe( array( 'nachricht' => "  Mein Hund ist 9 Jahre alt   und möchte aktiv bleiben. " ) ), 'ip1' );
		$this->assertSame( 'gespeichert', $erste['art'] );
		$this->assertSame( 'doppelt', $zweite['art'] );
		$this->assertSame( 1, $this->anzahl_anfragen() );
		$this->assertCount( 1, $this->mails );
	}

	public function test_sperre_ist_atomar() {
		$this->assertTrue( Anfrage_Formular::sperre_setzen( 'abc' ) );
		$this->assertFalse( Anfrage_Formular::sperre_setzen( 'abc' ) );
	}

	public function test_honigtopf_speichert_nichts() {
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( Anfrage_Formular::HONIGTOPF => 'http://spam' ) ), 'ip1' );
		$this->assertSame( 'honigtopf', $ergebnis['art'] );
		$this->assertSame( 0, $this->anzahl_anfragen() );
		$this->assertCount( 0, $this->mails );
	}

	public function test_pflichtfelder_und_werte_bleiben_erhalten() {
		$ergebnis = Anfrage_Formular::auswerten(
			$this->eingabe(
				array(
					'name'      => '',
					'email'     => 'keine-adresse',
					'nachricht' => '',
				)
			),
			'ip1'
		);
		$this->assertSame( 'fehler', $ergebnis['art'] );
		$this->assertSame( array( 'name', 'email', 'nachricht' ), array_keys( $ergebnis['zustand']['fehler'] ) );
		$this->assertSame( 'keine-adresse', $ergebnis['zustand']['werte']['email'], 'Fehlerhafte Eingabe bleibt zum Korrigieren erhalten.' );
		$this->assertSame( '0123 45678', $ergebnis['zustand']['werte']['telefon'] );
		$this->assertSame( 0, $this->anzahl_anfragen() );
	}

	public function test_zu_lange_nachricht() {
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'nachricht' => str_repeat( 'a', 2001 ) ) ), 'ip1' );
		$this->assertArrayHasKey( 'nachricht', $ergebnis['zustand']['fehler'] );
	}

	public function test_viele_links_ergeben_spamverdacht_ohne_mail() {
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'nachricht' => 'https://a.test https://b.test www.c.test' ) ), 'ip1' );
		$this->assertSame( Anfrage_Typ::SPAM, Anfrage_Typ::daten( $ergebnis['id'] )['status'] );
		$this->assertCount( 0, $this->mails );

		// „Kein Spam – zustellen“ sendet nachträglich.
		$this->assertTrue( Anfrage_Verwaltung::ausfuehren( 'kein_spam', $ergebnis['id'] ) );
		$this->assertSame( Anfrage_Typ::OFFEN, Anfrage_Typ::daten( $ergebnis['id'] )['status'] );
		$this->assertCount( 1, $this->mails );
	}

	public function test_keine_zeitbasierte_ablehnung() {
		// Es gibt kein Zeitfeld – eine sofortige Übermittlung ist regulär.
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'hgp_zeit' => (string) time() ) ), 'ip1' );
		$this->assertSame( Anfrage_Typ::OFFEN, Anfrage_Typ::daten( $ergebnis['id'] )['status'] );
	}

	public function test_testmodus_speichert_ohne_mail() {
		update_option(
			Einstellungen::OPTION,
			array(
				'testmodus'  => true,
				'empfaenger' => 'praxis@example.org',
			)
		);
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe(), 'ip1' );
		$this->assertSame( Anfrage_Typ::TEST, Anfrage_Typ::daten( $ergebnis['id'] )['status'] );
		$this->assertCount( 0, $this->mails );
	}

	public function test_versandfehler_bleibt_erhalten_und_kann_wiederholt_werden() {
		remove_all_filters( 'pre_wp_mail' );
		add_filter(
			'pre_wp_mail',
			static function () {
				do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', 'SMTP nicht erreichbar' ) );
				return false;
			}
		);
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe(), 'ip1' );
		$d        = Anfrage_Typ::daten( $ergebnis['id'] );
		$this->assertSame( 'fehlgeschlagen', $d['versand'] );
		$this->assertSame( 'SMTP nicht erreichbar', $d['fehler'] );
		$this->assertSame( 1, Anfrage_Typ::anzahl_fehlgeschlagen() );

		remove_all_filters( 'pre_wp_mail' );
		add_filter( 'pre_wp_mail', '__return_true' );
		$this->assertTrue( Anfrage_Mail::senden( $ergebnis['id'] ) );
		$this->assertSame( 'gesendet', Anfrage_Typ::daten( $ergebnis['id'] )['versand'] );
		$this->assertSame( 2, Anfrage_Typ::daten( $ergebnis['id'] )['versuche'] );
	}

	public function test_ratenbegrenzung_behaelt_eingaben() {
		for ( $i = 0; $i < Anfrage_Formular::RATE_ANZAHL; $i++ ) {
			$this->assertSame( 'gespeichert', Anfrage_Formular::auswerten( $this->eingabe( array( 'nachricht' => 'Nachricht ' . $i ) ), 'ip-rate' )['art'] );
		}
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'nachricht' => 'Noch eine' ) ), 'ip-rate' );
		$this->assertSame( 'fehler', $ergebnis['art'] );
		$this->assertNotSame( '', $ergebnis['zustand']['allgemein'] );
		$this->assertSame( 'Noch eine', $ergebnis['zustand']['werte']['nachricht'] );
		// Nach der Ratenbegrenzung ist die Sperre wieder frei: später darf dieselbe Nachricht gesendet werden.
		delete_transient( 'hgp_rate_ip-rate' );
		$this->assertSame( 'gespeichert', Anfrage_Formular::auswerten( $this->eingabe( array( 'nachricht' => 'Noch eine' ) ), 'ip-rate' )['art'] );
	}

	public function test_bezug_nur_veroeffentlichte_angebote() {
		$entwurf  = self::factory()->post->create(
			array(
				'post_type'   => 'hgp_angebot',
				'post_status' => 'draft',
			)
		);
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe( array( 'bezug' => 'angebot:' . $entwurf ) ), 'ip1' );
		$this->assertSame( 'Allgemeine Frage', Anfrage_Typ::daten( $ergebnis['id'] )['bezug'] );
	}

	public function test_loeschfristen() {
		$jetzt = time();
		$alt   = gmdate( 'Y-m-d H:i:s', $jetzt - 200 * DAY_IN_SECONDS );
		$ids   = array();
		foreach ( array( 'erledigt_alt', 'erledigt_neu', 'offen_alt', 'spam_alt', 'test_alt', 'test_neu' ) as $art ) {
			$ids[ $art ] = self::factory()->post->create(
				array(
					'post_type'     => Anfrage_Typ::TYP,
					'post_status'   => str_starts_with( $art, 'erledigt' ) ? Anfrage_Typ::ERLEDIGT : ( str_starts_with( $art, 'spam' ) ? Anfrage_Typ::SPAM : ( str_starts_with( $art, 'test' ) ? Anfrage_Typ::TEST : Anfrage_Typ::OFFEN ) ),
					'post_date_gmt' => str_ends_with( $art, '_alt' ) ? $alt : gmdate( 'Y-m-d H:i:s', $jetzt - DAY_IN_SECONDS ),
					'post_date'     => str_ends_with( $art, '_alt' ) ? $alt : gmdate( 'Y-m-d H:i:s', $jetzt - DAY_IN_SECONDS ),
				)
			);
		}
		update_post_meta( $ids['erledigt_alt'], '_hgp_erledigt_am', $jetzt - 181 * DAY_IN_SECONDS );
		update_post_meta( $ids['erledigt_neu'], '_hgp_erledigt_am', $jetzt - 10 * DAY_IN_SECONDS );

		Anfrage_Aufraeumen::ausfuehren( $jetzt );
		$this->assertNull( get_post( $ids['erledigt_alt'] ) );
		$this->assertNotNull( get_post( $ids['erledigt_neu'] ) );
		$this->assertNotNull( get_post( $ids['offen_alt'] ), 'Offene Anfragen bleiben bei Umfang „erledigt“.' );
		$this->assertNull( get_post( $ids['spam_alt'] ) );
		$this->assertNull( get_post( $ids['test_alt'] ) );
		$this->assertNotNull( get_post( $ids['test_neu'] ) );

		update_option(
			Einstellungen::OPTION,
			array(
				'loeschfrist_tage'   => 0,
				'loeschfrist_umfang' => 'alle',
			)
		);
		Anfrage_Aufraeumen::ausfuehren( $jetzt );
		$this->assertNotNull( get_post( $ids['offen_alt'] ), 'Frist 0 = aus.' );

		update_option(
			Einstellungen::OPTION,
			array(
				'loeschfrist_tage'   => 180,
				'loeschfrist_umfang' => 'alle',
			)
		);
		Anfrage_Aufraeumen::ausfuehren( $jetzt );
		$this->assertNull( get_post( $ids['offen_alt'] ) );
	}

	public function test_datenschutz_export_und_loeschung() {
		$ergebnis = Anfrage_Formular::auswerten( $this->eingabe(), 'ip1' );
		$export   = Datenschutz::exportieren( 'erika@example.org' );
		$this->assertCount( 1, $export['data'] );
		$this->assertTrue( $export['done'] );

		$loeschung = Datenschutz::loeschen( 'erika@example.org' );
		$this->assertTrue( $loeschung['items_removed'] );
		$this->assertNull( get_post( $ergebnis['id'] ) );
	}

	public function test_anfragen_sind_nicht_oeffentlich() {
		$typ = get_post_type_object( Anfrage_Typ::TYP );
		$this->assertFalse( $typ->public );
		$this->assertFalse( $typ->publicly_queryable );
		$this->assertFalse( $typ->show_in_rest );
		$this->assertTrue( $typ->exclude_from_search );
		$this->assertFalse( $typ->can_export );

		$abonnent = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->assertFalse( user_can( $abonnent, Anfrage_Typ::RECHT ) );
		$team = self::factory()->user->create( array( 'role' => Anfrage_Typ::ROLLE ) );
		$this->assertTrue( user_can( $team, Anfrage_Typ::RECHT ) );
		$this->assertFalse( user_can( $team, 'manage_options' ) );
	}

	public function test_frische_installation() {
		$this->assertFalse( Anfrage_Typ::ist_frische_installation(), 'Empfänger ist gesetzt → nicht frisch.' );
		delete_option( Einstellungen::OPTION );
		$this->assertTrue( Anfrage_Typ::ist_frische_installation() );
		self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => 'meine-seite',
			)
		);
		$this->assertFalse( Anfrage_Typ::ist_frische_installation() );
	}

	public function test_standardseite_zaehlt_nicht_als_eigene_seite() {
		delete_option( Einstellungen::OPTION );
		foreach ( array( 'sample-page', 'beispielseite', 'beispiel-seite' ) as $slug ) {
			$id = self::factory()->post->create(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_name'   => $slug,
				)
			);
			$this->assertTrue( Anfrage_Typ::ist_frische_installation(), $slug );
			wp_delete_post( $id, true );
		}
	}

	public function test_vorhandene_anfrage_beendet_frische_installation() {
		delete_option( Einstellungen::OPTION );
		$this->assertTrue( Anfrage_Typ::ist_frische_installation() );
		foreach ( array_keys( Anfrage_Typ::status_namen() ) as $status ) {
			$id = self::factory()->post->create(
				array(
					'post_type'   => Anfrage_Typ::TYP,
					'post_status' => $status,
				)
			);
			$this->assertFalse( Anfrage_Typ::ist_frische_installation(), $status );
			wp_delete_post( $id, true );
		}
	}
}
