<?php
/**
 * Verwaltung „Praxis → Anfragen“: Liste, Detailansicht, Aktionen, Hinweise.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Seiten und Aktionen der Anfrageverwaltung.
 */
final class Anfrage_Verwaltung {

	public const SEITE = 'hgp-anfragen';

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'admin_menu', array( self::class, 'menue' ), 9 );
		add_action( 'admin_post_hgp_anfrage_aktion', array( self::class, 'aktion' ) );
		add_action( 'admin_notices', array( self::class, 'hinweise' ) );
		add_action( 'admin_bar_menu', array( self::class, 'adminleiste' ), 100 );
	}

	/**
	 * Hauptmenü „Praxis“ mit „Anfragen“ als erster Seite.
	 */
	public static function menue(): void {
		$offen = Anfrage_Typ::anzahl( Anfrage_Typ::OFFEN );
		$titel = __( 'Praxis', 'hundegesundheit-praxis' );
		if ( $offen > 0 ) {
			$titel .= sprintf(
				' <span class="awaiting-mod count-%1$d"><span class="pending-count" aria-hidden="true">%1$d</span><span class="screen-reader-text">%2$s</span></span>',
				$offen,
				/* translators: %d: Anzahl offener Anfragen */
				esc_html( sprintf( _n( '%d offene Anfrage', '%d offene Anfragen', $offen, 'hundegesundheit-praxis' ), $offen ) )
			);
		}
		add_menu_page( __( 'Praxis', 'hundegesundheit-praxis' ), $titel, Anfrage_Typ::RECHT, self::SEITE, array( self::class, 'seite' ), 'dashicons-pets', 22 );
		add_submenu_page( self::SEITE, __( 'Anfragen', 'hundegesundheit-praxis' ), __( 'Anfragen', 'hundegesundheit-praxis' ), Anfrage_Typ::RECHT, self::SEITE, array( self::class, 'seite' ) );
	}

	/**
	 * Seite: Liste oder Detailansicht.
	 */
	public static function seite(): void {
		if ( ! current_user_can( Anfrage_Typ::RECHT ) ) {
			return;
		}
		$id = isset( $_GET['anfrage'] ) ? absint( $_GET['anfrage'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
		echo '<div class="wrap">';
		self::meldung();
		if ( $id ) {
			self::detail( $id );
		} else {
			self::liste();
		}
		echo '</div>';
	}

	/**
	 * Liste mit Filtern.
	 */
	private static function liste(): void {
		require_once __DIR__ . '/class-anfrage-tabelle.php';
		$tabelle = new Anfrage_Tabelle();
		$tabelle->prepare_items();
		?>
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Anfragen', 'hundegesundheit-praxis' ); ?></h1>
		<hr class="wp-header-end">
		<?php if ( Einstellungen::wert( 'testmodus' ) ) : ?>
			<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Testmodus aktiv:', 'hundegesundheit-praxis' ); ?></strong> <?php esc_html_e( 'Neue Anfragen werden gespeichert, aber nicht per E-Mail versendet. Besucher sehen einen entsprechenden Hinweis.', 'hundegesundheit-praxis' ); ?>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Admin_Einstellungen::MENUE . '#hgp-anfragen-einstellungen' ) ); ?>"><?php esc_html_e( 'Einstellungen', 'hundegesundheit-praxis' ); ?></a>
				<?php endif; ?>
			</p></div>
		<?php endif; ?>
		<?php $tabelle->views(); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="hgp_anfrage_aktion">
			<?php $tabelle->display(); ?>
		</form>
		<?php
	}

	/**
	 * Detailansicht (schreibgeschützt).
	 *
	 * @param int $id Anfrage.
	 */
	private static function detail( int $id ): void {
		$d = Anfrage_Typ::daten( $id );
		if ( ! $d ) {
			echo '<h1>' . esc_html__( 'Anfrage nicht gefunden', 'hundegesundheit-praxis' ) . '</h1>';
			return;
		}
		$zurueck = admin_url( 'admin.php?page=' . self::SEITE );
		$betreff = rawurlencode(
			/* translators: %s: Bezug */
			sprintf( __( 'Ihre Anfrage: %s', 'hundegesundheit-praxis' ), $d['bezug'] )
		);
		?>
		<p><a href="<?php echo esc_url( $zurueck ); ?>">← <?php esc_html_e( 'Alle Anfragen', 'hundegesundheit-praxis' ); ?></a></p>
		<h1><?php echo esc_html( sprintf( /* translators: %s: Name */ __( 'Anfrage von %s', 'hundegesundheit-praxis' ), $d['name'] ) ); ?></h1>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Eingegangen', 'hundegesundheit-praxis' ); ?></th><td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $d['datum'] ) ); ?></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Status', 'hundegesundheit-praxis' ); ?></th><td><?php echo esc_html( Anfrage_Typ::status_namen()[ $d['status'] ] ?? $d['status'] ); ?></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'E-Mail-Versand', 'hundegesundheit-praxis' ); ?></th><td>
				<?php echo esc_html( Anfrage_Mail::versand_text( $d['versand'] ) ); ?>
				<?php if ( 'fehlgeschlagen' === $d['versand'] && '' !== $d['fehler'] ) : ?>
					<br><span class="description"><?php echo esc_html( $d['fehler'] ); ?></span>
				<?php endif; ?>
				<?php if ( $d['spamgruende'] ) : ?>
					<br><span class="description"><?php echo esc_html( __( 'Grund für den Spamverdacht:', 'hundegesundheit-praxis' ) . ' ' . implode( ', ', $d['spamgruende'] ) ); ?></span>
				<?php endif; ?>
			</td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Worum geht es', 'hundegesundheit-praxis' ); ?></th><td><?php echo esc_html( $d['bezug'] ); ?></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Name', 'hundegesundheit-praxis' ); ?></th><td><?php echo esc_html( $d['name'] ); ?></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'E-Mail', 'hundegesundheit-praxis' ); ?></th><td><a href="<?php echo esc_url( 'mailto:' . $d['email'] . '?subject=' . $betreff, array( 'mailto' ) ); ?>"><?php echo esc_html( $d['email'] ); ?></a></td></tr>
			<?php if ( '' !== $d['telefon'] ) : ?>
				<tr><th scope="row"><?php esc_html_e( 'Telefon', 'hundegesundheit-praxis' ); ?></th><td><a href="<?php echo esc_url( Einstellungen::telefon_link( $d['telefon'] ), array( 'tel' ) ); ?>"><?php echo esc_html( $d['telefon'] ); ?></a></td></tr>
			<?php endif; ?>
			<tr><th scope="row"><?php esc_html_e( 'Nachricht', 'hundegesundheit-praxis' ); ?></th><td><div style="white-space:pre-wrap;max-width:48rem"><?php echo esc_html( $d['nachricht'] ); ?></div></td></tr>
		</table>
		<p class="hgp-aktionen">
			<a class="button button-primary" href="<?php echo esc_url( 'mailto:' . $d['email'] . '?subject=' . $betreff, array( 'mailto' ) ); ?>"><?php esc_html_e( 'Per E-Mail antworten', 'hundegesundheit-praxis' ); ?></a>
			<?php foreach ( self::aktionen_fuer( $d ) as $aktion => $text ) : ?>
				<a class="button<?php echo 'loeschen' === $aktion ? ' button-link-delete' : ''; ?>" href="<?php echo esc_url( self::aktion_url( $aktion, $id ) ); ?>"><?php echo esc_html( $text ); ?></a>
			<?php endforeach; ?>
		</p>
		<?php
	}

	/**
	 * Mögliche Aktionen je Anfrage.
	 *
	 * @param array<string, mixed> $d Daten.
	 * @return array<string, string>
	 */
	public static function aktionen_fuer( array $d ): array {
		$aktionen = array();
		if ( Anfrage_Typ::OFFEN === $d['status'] ) {
			$aktionen['erledigt'] = __( 'Als erledigt markieren', 'hundegesundheit-praxis' );
		}
		if ( Anfrage_Typ::ERLEDIGT === $d['status'] ) {
			$aktionen['oeffnen'] = __( 'Wieder öffnen', 'hundegesundheit-praxis' );
		}
		if ( Anfrage_Typ::SPAM === $d['status'] ) {
			$aktionen['kein_spam'] = __( 'Kein Spam – zustellen', 'hundegesundheit-praxis' );
		}
		if ( 'fehlgeschlagen' === $d['versand'] ) {
			$aktionen['senden'] = __( 'Erneut senden', 'hundegesundheit-praxis' );
		}
		$aktionen['loeschen'] = __( 'Endgültig löschen', 'hundegesundheit-praxis' );
		return $aktionen;
	}

	/**
	 * URL einer Einzelaktion.
	 *
	 * @param string $aktion Aktion.
	 * @param int    $id     Anfrage.
	 */
	public static function aktion_url( string $aktion, int $id ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'hgp_anfrage_aktion',
					'aktion'  => $aktion,
					'anfrage' => $id,
				),
				admin_url( 'admin-post.php' )
			),
			'hgp_anfrage_' . $aktion . '_' . $id
		);
	}

	/**
	 * Einzel- und Sammelaktionen ausführen.
	 */
	public static function aktion(): void {
		if ( ! current_user_can( Anfrage_Typ::RECHT ) ) {
			wp_die( esc_html__( 'Sie dürfen Anfragen nicht verwalten.', 'hundegesundheit-praxis' ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification -- Nonces werden unten je Fall geprüft.
		if ( isset( $_POST['anfragen'] ) || isset( $_POST['sammelaktion'] ) || isset( $_POST['sammelaktion2'] ) ) {
			check_admin_referer( 'bulk-anfragen' ); // Nonce-Feld der Listentabelle.
			$aktion = sanitize_key( wp_unslash( $_POST['sammelaktion'] ?? '' ) );
			if ( '' === $aktion ) {
				$aktion = sanitize_key( wp_unslash( $_POST['sammelaktion2'] ?? '' ) );
			}
			$ids = array_filter( array_map( 'absint', (array) wp_unslash( $_POST['anfragen'] ?? array() ) ) );
			if ( ! $ids || '' === $aktion ) {
				wp_safe_redirect( add_query_arg( 'hgp_erledigt', 'keine_auswahl', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . self::SEITE ) ) );
				exit;
			}
		} else {
			$aktion = sanitize_key( wp_unslash( $_GET['aktion'] ?? '' ) );
			$id     = absint( $_GET['anfrage'] ?? 0 );
			check_admin_referer( 'hgp_anfrage_' . $aktion . '_' . $id );
			$ids = array( $id );
		}
		// phpcs:enable
		$anzahl = 0;
		foreach ( $ids as $id ) {
			if ( Anfrage_Typ::TYP === get_post_type( $id ) && self::ausfuehren( $aktion, $id ) ) {
				++$anzahl;
			}
		}
		$ziel = admin_url( 'admin.php?page=' . self::SEITE );
		if ( 1 === count( $ids ) && 'loeschen' !== $aktion && isset( $_GET['aktion'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- oben geprüft.
			$ziel = add_query_arg( 'anfrage', $ids[0], $ziel );
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'hgp_erledigt' => $aktion,
					'hgp_anzahl'   => $anzahl,
					'hgp_auswahl'  => count( $ids ),
				),
				$ziel
			)
		);
		exit;
	}

	/**
	 * Eine Aktion auf eine Anfrage anwenden.
	 *
	 * @param string $aktion Aktion.
	 * @param int    $id     Anfrage.
	 */
	public static function ausfuehren( string $aktion, int $id ): bool {
		$d = Anfrage_Typ::daten( $id );
		// Nur die Aktionen, die für den jeweiligen Status vorgesehen sind (auch bei Sammelaktionen):
		// Test- und Spamverdacht-Anfragen werden so nie versehentlich zu offenen oder erledigten Anfragen.
		if ( ! $d || ! array_key_exists( $aktion, self::aktionen_fuer( $d ) ) ) {
			return false;
		}
		switch ( $aktion ) {
			case 'erledigt':
				Anfrage_Typ::status_setzen( $id, Anfrage_Typ::ERLEDIGT );
				return true;
			case 'oeffnen':
				Anfrage_Typ::status_setzen( $id, Anfrage_Typ::OFFEN );
				return true;
			case 'kein_spam':
				Anfrage_Typ::status_setzen( $id, Anfrage_Typ::OFFEN );
				delete_post_meta( $id, '_hgp_spamgruende' );
				return Anfrage_Mail::senden( $id );
			case 'senden':
				return Anfrage_Mail::senden( $id );
			case 'loeschen':
				return (bool) wp_delete_post( $id, true );
		}
		return false;
	}

	/**
	 * Rückmeldung nach einer Aktion.
	 */
	private static function meldung(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
		if ( empty( $_GET['hgp_erledigt'] ) ) {
			return;
		}
		$aktion = sanitize_key( wp_unslash( $_GET['hgp_erledigt'] ) );
		if ( 'keine_auswahl' === $aktion ) {
			printf( '<div class="notice notice-warning is-dismissible" role="status"><p>%s</p></div>', esc_html__( 'Bitte wählen Sie mindestens eine Anfrage und eine Sammelaktion aus.', 'hundegesundheit-praxis' ) );
			return;
		}
		$anzahl = absint( $_GET['hgp_anzahl'] ?? 0 );
		// phpcs:enable
		$texte = array(
			/* translators: %d: Anzahl */
			'erledigt'  => __( 'Als erledigt markiert: %d', 'hundegesundheit-praxis' ),
			/* translators: %d: Anzahl */
			'oeffnen'   => __( 'Wieder geöffnet: %d', 'hundegesundheit-praxis' ),
			/* translators: %d: Anzahl */
			'kein_spam' => __( 'Zugestellt: %d', 'hundegesundheit-praxis' ),
			/* translators: %d: Anzahl */
			'senden'    => __( 'Erfolgreich gesendet: %d', 'hundegesundheit-praxis' ),
			/* translators: %d: Anzahl */
			'loeschen'  => __( 'Endgültig gelöscht: %d', 'hundegesundheit-praxis' ),
		);
		if ( isset( $texte[ $aktion ] ) ) {
			$art     = ( in_array( $aktion, array( 'senden', 'kein_spam' ), true ) && 0 === $anzahl ) ? 'error' : 'success';
			$zusatz  = 'error' === $art ? ' ' . __( 'Der Versand ist fehlgeschlagen. Prüfen Sie die E-Mail-Einstellungen der Website (z. B. ein SMTP-Plugin).', 'hundegesundheit-praxis' ) : '';
			$auswahl = absint( $_GET['hgp_auswahl'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Anzeige.
			if ( $auswahl > $anzahl && ! in_array( $aktion, array( 'senden', 'kein_spam' ), true ) ) {
				/* translators: %d: Anzahl übersprungener Anfragen */
				$zusatz .= ' ' . sprintf( __( '%d Anfragen wurden übersprungen, weil die Aktion für ihren Status nicht vorgesehen ist.', 'hundegesundheit-praxis' ), $auswahl - $anzahl );
			}
			printf( '<div class="notice notice-%1$s is-dismissible" role="status"><p>%2$s</p></div>', esc_attr( $art ), esc_html( sprintf( $texte[ $aktion ], $anzahl ) . $zusatz ) );
		}
	}

	/**
	 * Hinweis auf nicht zugestellte Anfragen (für alle, die Anfragen verwalten).
	 */
	public static function hinweise(): void {
		if ( ! current_user_can( Anfrage_Typ::RECHT ) ) {
			return;
		}
		$anzahl = Anfrage_Typ::anzahl_fehlgeschlagen();
		if ( $anzahl < 1 ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %d: Anzahl */
					_n( '%d Anfrage konnte nicht per E-Mail zugestellt werden. Sie ist gespeichert und kann erneut gesendet werden.', '%d Anfragen konnten nicht per E-Mail zugestellt werden. Sie sind gespeichert und können erneut gesendet werden.', $anzahl, 'hundegesundheit-praxis' ),
					$anzahl
				)
			),
			esc_url( admin_url( 'admin.php?page=' . self::SEITE . '&versand=fehlgeschlagen' ) ),
			esc_html__( 'Anfragen ansehen', 'hundegesundheit-praxis' )
		);
	}

	/**
	 * „Testmodus aktiv“ in der Werkzeugleiste.
	 *
	 * @param \WP_Admin_Bar $leiste Werkzeugleiste.
	 */
	public static function adminleiste( \WP_Admin_Bar $leiste ): void {
		if ( ! Einstellungen::wert( 'testmodus' ) || ! current_user_can( Anfrage_Typ::RECHT ) ) {
			return;
		}
		$leiste->add_node(
			array(
				'id'    => 'hgp-testmodus',
				'title' => esc_html__( 'Anfragen: Testmodus aktiv', 'hundegesundheit-praxis' ),
				'href'  => admin_url( 'admin.php?page=' . self::SEITE ),
			)
		);
	}
}
