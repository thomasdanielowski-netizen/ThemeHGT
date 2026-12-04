<?php
/**
 * Verarbeitung des Anfrageformulars – cachefest und ohne JavaScript.
 *
 * - Das Formular sendet per POST an die eigene Seite. POST-Anfragen umgehen Seiten-Caches.
 * - Es gibt bewusst keine Nonce und keinen Zeitstempel: Das Formular funktioniert auch aus einem
 *   beliebig alten Seiten-Cache. Ein anonymes Kontaktformular löst keine Aktion im Namen einer
 *   angemeldeten Person aus; CSRF-Schutz brächte hier keinen Nutzen, würde aber gecachte Seiten brechen.
 * - Die Ausfüllzeit ist kein Spamsignal – auch nicht mit JavaScript. Autofill und schnelles
 *   Ausfüllen werden regulär angenommen.
 * - Fehler: Die Seite wird direkt mit HTTP 422, eingetragenen Werten und Fehlermeldungen ausgegeben
 *   (keine personenbezogenen Daten in der URL).
 * - Erfolg: 303-Weiterleitung auf „?anfrage=danke“ (statisch, ohne personenbezogene Daten).
 * - Doppelte Übermittlungen erzeugen genau eine Anfrage und eine E-Mail (atomare Sperre).
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Formularverarbeitung und Zustand für die Ausgabe.
 */
final class Anfrage_Formular {

	public const BLOCK         = 'hgp/anfrageformular';
	public const HONIGTOPF     = 'hgp_kontrollfeld';
	public const MAX_NAME      = 100;
	public const MAX_EMAIL     = 254;
	public const MAX_TELEFON   = 40;
	public const MAX_NACHRICHT = 2000;
	public const SPERRE_SEK    = 600;
	public const RATE_ANZAHL   = 5;
	public const RATE_SEK      = 600;

	/**
	 * Zustand nach einer fehlerhaften Übermittlung (für die Ausgabe im Block).
	 *
	 * @var array{werte: array<string, string>, fehler: array<string, string>, allgemein: string}|null
	 */
	private static ?array $zustand = null;

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'template_redirect', array( self::class, 'verarbeiten' ), 1 );
	}

	/**
	 * Zustand für die Ausgabe.
	 *
	 * @return array{werte: array<string, string>, fehler: array<string, string>, allgemein: string}|null
	 */
	public static function zustand(): ?array {
		return self::$zustand;
	}

	/**
	 * Nur für Tests: Zustand setzen bzw. leeren.
	 *
	 * @param array<string, mixed>|null $zustand Zustand.
	 */
	public static function zustand_setzen( ?array $zustand ): void {
		self::$zustand = $zustand;
	}

	/**
	 * POST auf eine Seite mit dem Formular verarbeiten.
	 */
	public static function verarbeiten(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- bewusst ohne Nonce, siehe Klassenkommentar.
		$methode = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( 'post' !== $methode || empty( $_POST['hgp_anfrage'] ) ) {
			return;
		}
		// Bewusst ohne has_block(): Das Formular kann auch in einem synchronisierten Muster, einer Vorlage
		// oder einem Vorlagenteil stehen. Jede Übermittlung wird angenommen und an die Adresse zurückgeleitet.
		$eingabe = array();
		foreach ( array( 'name', 'email', 'telefon', 'bezug', 'nachricht', 'datenschutz', self::HONIGTOPF ) as $feld ) {
			$schluessel       = self::HONIGTOPF === $feld ? $feld : 'hgp_' . $feld;
			$eingabe[ $feld ] = isset( $_POST[ $schluessel ] ) ? (string) wp_unslash( $_POST[ $schluessel ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wird in auswerten() bereinigt.
		}
		// phpcs:enable

		$ergebnis = self::auswerten( $eingabe, self::ip_kennung() );
		if ( 'fehler' === $ergebnis['art'] ) {
			self::$zustand = $ergebnis['zustand'];
			status_header( 422 );
			nocache_headers();
			header( 'Cache-Control: no-store, private' );
			return;
		}
		nocache_headers();
		$ziel = array( 'anfrage' => 'danke' );
		// Bei Kursanfragen ergänzt die Bestätigung, dass dies keine verbindliche Anmeldung ist.
		if ( str_starts_with( (string) sanitize_text_field( $eingabe['bezug'] ), 'kurs:' ) ) {
			$ziel['art'] = 'kurs';
		}
		wp_safe_redirect( add_query_arg( $ziel, self::ziel_url() ) . '#anfrage', 303 );
		exit;
	}

	/**
	 * Adresse, an die das Formular sendet und zu der es zurückleitet: die aufgerufene Seite selbst
	 * (ohne die Parameter der Bestätigung).
	 */
	public static function ziel_url(): string {
		$objekt = get_queried_object();
		if ( is_singular() && $objekt instanceof \WP_Post ) {
			$url = (string) get_permalink( $objekt );
		} else {
			// Herkunft aus home_url() (nicht aus dem Host-Kopf der Anfrage), Pfad aus der Anfrage.
			$pfad    = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$teile   = wp_parse_url( home_url( '/' ) );
			$port    = isset( $teile['port'] ) ? ':' . $teile['port'] : '';
			$url     = ( $teile['scheme'] ?? 'https' ) . '://' . ( $teile['host'] ?? '' ) . $port . '/' . ltrim( (string) wp_parse_url( $pfad, PHP_URL_PATH ), '/' );
			$abfrage = (string) wp_parse_url( $pfad, PHP_URL_QUERY );
			if ( '' !== $abfrage ) {
				$url .= '?' . $abfrage;
			}
		}
		return remove_query_arg( array( 'anfrage', 'art' ), $url ? $url : home_url( '/' ) );
	}

	/**
	 * Eingaben prüfen, Spamstufen anwenden, speichern und senden.
	 *
	 * @param array<string, string> $eingabe    Rohwerte.
	 * @param string                $ip_kennung Gesalzener Hash der IP (nur für die Ratenbegrenzung).
	 * @return array{art: string, id?: int, zustand?: array<string, mixed>}
	 *         art: „gespeichert“, „doppelt“, „honigtopf“ oder „fehler“.
	 */
	public static function auswerten( array $eingabe, string $ip_kennung ): array {
		// Stufe 1: Honigtopf – stille Scheinbestätigung, nichts wird gespeichert.
		if ( '' !== trim( $eingabe[ self::HONIGTOPF ] ?? '' ) ) {
			return array( 'art' => 'honigtopf' );
		}

		// Browser senden Zeilenumbrüche als CRLF, zählen sie für maxlength aber als ein Zeichen.
		$eingabe['nachricht'] = str_replace( array( "\r\n", "\r" ), "\n", (string) ( $eingabe['nachricht'] ?? '' ) );

		$werte     = array(
			'name'        => self::kuerzen( sanitize_text_field( $eingabe['name'] ?? '' ), self::MAX_NAME ),
			'email'       => self::kuerzen( sanitize_email( $eingabe['email'] ?? '' ), self::MAX_EMAIL ),
			'telefon'     => self::kuerzen( sanitize_text_field( $eingabe['telefon'] ?? '' ), self::MAX_TELEFON ),
			'bezug'       => sanitize_text_field( $eingabe['bezug'] ?? '' ),
			'nachricht'   => sanitize_textarea_field( $eingabe['nachricht'] ?? '' ),
			'datenschutz' => '' !== ( $eingabe['datenschutz'] ?? '' ) ? '1' : '',
		);
		$roh_email = trim( (string) ( $eingabe['email'] ?? '' ) );
		$fehler    = array();

		if ( '' === $werte['name'] ) {
			$fehler['name'] = __( 'Bitte geben Sie Ihren Namen an.', 'hundegesundheit-praxis' );
		}
		if ( '' === $roh_email ) {
			$fehler['email'] = __( 'Bitte geben Sie Ihre E-Mail-Adresse an.', 'hundegesundheit-praxis' );
		} elseif ( ! is_email( $werte['email'] ) ) {
			$fehler['email'] = __( 'Bitte prüfen Sie Ihre E-Mail-Adresse, zum Beispiel name@beispiel.de.', 'hundegesundheit-praxis' );
			$werte['email']  = self::kuerzen( sanitize_text_field( $roh_email ), self::MAX_EMAIL );
		}
		if ( '' !== $werte['telefon'] && ! preg_match( '/^[0-9+()\/\-.\s]{3,}$/', $werte['telefon'] ) ) {
			$fehler['telefon'] = __( 'Bitte geben Sie die Telefonnummer nur mit Ziffern und üblichen Trennzeichen an.', 'hundegesundheit-praxis' );
		}
		$bezug = self::bezug_aufloesen( $werte['bezug'] );
		if ( null === $bezug ) {
			// Aus einer älteren (gecachten) Seite: Kurstermin inzwischen vergangen.
			// Der Bezug bleibt erkennbar, statt still zur allgemeinen Frage zu werden.
			$bezug = self::bezug_veraltet( $werte['bezug'] );
			if ( null === $bezug ) {
				$werte['bezug'] = 'allgemein';
				$bezug          = (string) self::bezug_aufloesen( 'allgemein' );
			}
		}
		if ( '' === trim( $werte['nachricht'] ) ) {
			$fehler['nachricht'] = __( 'Bitte schreiben Sie eine kurze Nachricht.', 'hundegesundheit-praxis' );
		} elseif ( mb_strlen( $werte['nachricht'] ) > self::MAX_NACHRICHT ) {
			$fehler['nachricht'] = sprintf(
				/* translators: %d: Höchstzahl Zeichen */
				__( 'Ihre Nachricht ist zu lang. Bitte kürzen Sie sie auf höchstens %d Zeichen.', 'hundegesundheit-praxis' ),
				self::MAX_NACHRICHT
			);
		}
		if ( Einstellungen::wert( 'datenschutz_pflicht' ) && '1' !== $werte['datenschutz'] ) {
			$fehler['datenschutz'] = __( 'Bitte bestätigen Sie, dass Sie den Datenschutzhinweis gelesen haben.', 'hundegesundheit-praxis' );
		}

		if ( $fehler ) {
			return self::fehler( $werte, $fehler );
		}

		// Doppelte Übermittlung (Doppelklick, Neuladen, parallele Anfragen): genau ein Eintrag.
		$hash = md5( strtolower( $werte['email'] ) . '|' . $werte['bezug'] . '|' . preg_replace( '/\s+/u', ' ', trim( mb_strtolower( $werte['nachricht'] ) ) ) );
		if ( ! self::sperre_setzen( $hash ) ) {
			return array( 'art' => 'doppelt' );
		}

		// Stufe 2: Ratenbegrenzung – verständliche Meldung, Eingaben bleiben erhalten.
		if ( '' !== $ip_kennung && ! self::rate_erlaubt( $ip_kennung ) ) {
			self::sperre_loesen( $hash );
			return self::fehler(
				$werte,
				array(),
				__( 'Von Ihrem Anschluss wurden in kurzer Zeit sehr viele Anfragen gesendet. Bitte warten Sie einige Minuten und senden Sie das Formular dann erneut – Ihre Eingaben bleiben erhalten.', 'hundegesundheit-praxis' )
			);
		}

		// Stufe 3: weiche Signale – speichern, aber nicht mailen.
		$gruende = self::spam_gruende( $werte );

		$status = Anfrage_Typ::OFFEN;
		if ( Einstellungen::wert( 'testmodus' ) ) {
			$status = Anfrage_Typ::TEST;
		} elseif ( $gruende ) {
			$status = Anfrage_Typ::SPAM;
		}

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => Anfrage_Typ::TYP,
					'post_status'  => $status,
					/* translators: %s: Name */
					'post_title'   => sprintf( __( 'Anfrage von %s', 'hundegesundheit-praxis' ), $werte['name'] ),
					'post_content' => $werte['nachricht'],
				)
			),
			true,
			false
		);
		if ( is_wp_error( $id ) || ! $id ) {
			self::sperre_loesen( $hash );
			return self::fehler( $werte, array(), __( 'Ihre Anfrage konnte gerade nicht gespeichert werden. Bitte versuchen Sie es erneut oder nutzen Sie Telefon oder E-Mail.', 'hundegesundheit-praxis' ) );
		}
		update_post_meta( $id, '_hgp_name', $werte['name'] );
		update_post_meta( $id, '_hgp_email', $werte['email'] );
		update_post_meta( $id, '_hgp_telefon', $werte['telefon'] );
		update_post_meta( $id, '_hgp_bezug', $werte['bezug'] );
		update_post_meta( $id, '_hgp_bezug_titel', $bezug );
		update_post_meta( $id, '_hgp_hash', $hash );
		if ( $gruende ) {
			update_post_meta( $id, '_hgp_spamgruende', $gruende );
		}

		if ( Anfrage_Typ::OFFEN === $status ) {
			Anfrage_Mail::senden( (int) $id );
		} else {
			update_post_meta( $id, '_hgp_versand', 'zurueckgehalten' );
		}

		/**
		 * Nach dem Speichern einer Anfrage (z. B. für eine spätere Praxisplaner-Anbindung).
		 *
		 * @param int    $id     Anfrage.
		 * @param string $status Status.
		 */
		do_action( 'hgp_anfrage_gespeichert', (int) $id, $status );

		return array(
			'art' => 'gespeichert',
			'id'  => (int) $id,
		);
	}

	/**
	 * Auswahlmöglichkeiten für „Worum geht es?“.
	 *
	 * @return array<string, string> Wert => Beschriftung.
	 */
	public static function bezuege(): array {
		$liste = array( 'allgemein' => __( 'Allgemeine Frage', 'hundegesundheit-praxis' ) );
		foreach ( get_posts(
			array(
				'post_type'      => Angebot_Typ::TYP,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'no_found_rows'  => true,
			)
		) as $angebot ) {
			$liste[ 'angebot:' . $angebot->ID ] = get_the_title( $angebot );
		}

		/**
		 * Weitere Auswahlmöglichkeiten (z. B. Kurstermine).
		 *
		 * @param array<string, string> $liste Wert => Beschriftung.
		 */
		return (array) apply_filters( 'hgp_anfrage_bezuege', $liste );
	}

	/**
	 * Bezug prüfen (nur veröffentlichte Ziele) und als Text liefern.
	 *
	 * @param string $wert Wert aus dem Formular.
	 */
	public static function bezug_aufloesen( string $wert ): ?string {
		$liste = self::bezuege();
		return isset( $liste[ $wert ] ) ? $liste[ $wert ] : null;
	}

	/**
	 * Beschriftung für einen Kurstermin, der nicht mehr auswählbar ist (Termin inzwischen vergangen oder
	 * entfernt, Formular aus einer älteren Seite). Nur für veröffentlichte Kurse.
	 *
	 * @param string $wert Wert aus dem Formular, z. B. „kurs:12:abc“.
	 */
	public static function bezug_veraltet( string $wert ): ?string {
		if ( ! preg_match( '/^kurs:(\d+):[a-z0-9_-]*$/', $wert, $teile ) ) {
			return null;
		}
		$id = (int) $teile[1];
		if ( Kurs_Typ::TYP !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return null;
		}
		return sprintf(
			/* translators: %s: Kurstitel */
			__( 'Kurs: %s (gewählter Termin nicht mehr verfügbar)', 'hundegesundheit-praxis' ),
			html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' )
		);
	}

	/**
	 * Gründe für einen Spamverdacht.
	 *
	 * @param array<string, string> $werte Bereinigte Werte.
	 * @return string[]
	 */
	public static function spam_gruende( array $werte ): array {
		$gruende = array();
		if ( preg_match_all( '~https?://|www\.~i', $werte['nachricht'] ) > 2 ) {
			$gruende[] = __( 'Mehr als zwei Links in der Nachricht', 'hundegesundheit-praxis' );
		}
		$name      = mb_strtolower( trim( $werte['name'] ) );
		$nachricht = mb_strtolower( trim( $werte['nachricht'] ) );
		if ( '' !== $name && ( $name === $nachricht || mb_strtolower( $werte['email'] ) === $nachricht ) ) {
			$gruende[] = __( 'Identische Feldinhalte', 'hundegesundheit-praxis' );
		}

		/**
		 * Spamprüfung erweitern. Gründe führen zu „Spamverdacht“: gespeichert, aber nicht gemailt.
		 *
		 * @param string[]              $gruende Gründe.
		 * @param array<string, string> $werte   Bereinigte Werte.
		 */
		return array_values( (array) apply_filters( 'hgp_spampruefung', $gruende, $werte ) );
	}

	/**
	 * Fehlerergebnis.
	 *
	 * @param array<string, string> $werte     Werte.
	 * @param array<string, string> $fehler    Feldfehler.
	 * @param string                $allgemein Allgemeine Meldung.
	 * @return array{art: string, zustand: array<string, mixed>}
	 */
	private static function fehler( array $werte, array $fehler, string $allgemein = '' ): array {
		return array(
			'art'     => 'fehler',
			'zustand' => array(
				'werte'     => $werte,
				'fehler'    => $fehler,
				'allgemein' => $allgemein,
			),
		);
	}

	/**
	 * Atomare Sperre gegen doppelte Übermittlung (INSERT IGNORE auf den eindeutigen Optionsnamen).
	 *
	 * @param string $hash Inhalts-Hash.
	 * @return bool true, wenn diese Übermittlung die erste ist.
	 */
	public static function sperre_setzen( string $hash ): bool {
		global $wpdb;
		$name = 'hgp_sperre_' . $hash;
		// Abgelaufene Sperre entfernen.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomare Sperre, bewusst ohne Cache.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d", $name, time() - self::SPERRE_SEK ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomare Sperre, bewusst ohne Cache.
		$eingefuegt = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')", $name, (string) time() ) );
		return 1 === (int) $eingefuegt;
	}

	/**
	 * Sperre wieder lösen (wenn nicht gespeichert wurde).
	 *
	 * @param string $hash Inhalts-Hash.
	 */
	private static function sperre_loesen( string $hash ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- siehe sperre_setzen().
		$wpdb->delete( $wpdb->options, array( 'option_name' => 'hgp_sperre_' . $hash ) );
	}

	/**
	 * Ratenbegrenzung je gesalzenem IP-Hash.
	 *
	 * @param string $kennung Hash.
	 */
	private static function rate_erlaubt( string $kennung ): bool {
		$schluessel = 'hgp_rate_' . $kennung;
		$anzahl     = (int) get_transient( $schluessel );
		if ( $anzahl >= self::RATE_ANZAHL ) {
			return false;
		}
		set_transient( $schluessel, $anzahl + 1, self::RATE_SEK );
		return true;
	}

	/**
	 * Gesalzener, gekürzter Hash der IP-Adresse. Die IP selbst wird nirgends gespeichert.
	 */
	private static function ip_kennung(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return '' === $ip ? '' : substr( wp_hash( $ip, 'nonce' ), 0, 20 );
	}

	/**
	 * Text auf Höchstlänge kürzen.
	 *
	 * @param string $text   Text.
	 * @param int    $laenge Länge.
	 */
	private static function kuerzen( string $text, int $laenge ): string {
		return mb_substr( $text, 0, $laenge );
	}
}
