<?php
/**
 * Block-Bindings-Quellen für Kontaktdaten und Seitenverweise.
 *
 * Kernblöcke (Absatz, Schaltfläche) können so Kontaktdaten anzeigen, ohne dass sie im Inhalt stehen.
 * Ist ein gebundener Wert leer, wird der Block nicht ausgegeben – es entstehen keine leeren
 * Schaltflächen und keine irreführenden Ersatzangaben.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Registriert die Quellen hgp/kontakt und hgp/seiten.
 */
final class Bindings {

	public const KONTAKT = 'hgp/kontakt';
	public const SEITEN  = 'hgp/seiten';

	/**
	 * Quellen registrieren.
	 */
	public static function registrieren(): void {
		register_block_bindings_source(
			self::KONTAKT,
			array(
				'label'              => __( 'Kontaktdaten (Hundegesundheit Praxis)', 'hundegesundheit-praxis' ),
				'get_value_callback' => array( self::class, 'kontakt_wert' ),
			)
		);
		register_block_bindings_source(
			self::SEITEN,
			array(
				'label'              => __( 'Seitenverweise (Hundegesundheit Praxis)', 'hundegesundheit-praxis' ),
				'get_value_callback' => array( self::class, 'seiten_wert' ),
			)
		);
	}

	/**
	 * Alle Kontaktwerte, bereits nach Arbeitsweise gefiltert.
	 *
	 * @return array<string, string>
	 */
	public static function kontakt_werte(): array {
		$e       = Einstellungen::alle();
		$telefon = trim( (string) $e['telefon'] );
		$email   = is_email( $e['email'] ) ? (string) $e['email'] : '';

		return array(
			'telefon'       => $telefon,
			'telefon_link'  => Einstellungen::telefon_link( $telefon ),
			'email'         => $email,
			'email_link'    => '' === $email ? '' : 'mailto:' . $email,
			// Orte nur, wenn die Arbeitsweise sie tatsächlich vorsieht.
			'adresse'       => Einstellungen::hat_praxis() ? (string) $e['praxis_adresse'] : '',
			'einsatzgebiet' => Einstellungen::hat_hausbesuche() ? (string) $e['einsatzgebiet'] : '',
			'fahrtkosten'   => Einstellungen::hat_hausbesuche() ? (string) $e['fahrtkosten'] : '',
		);
	}

	/**
	 * Alle Seitenverweise.
	 *
	 * @return array<string, string>
	 */
	public static function seiten_werte(): array {
		$kontakt_id  = (int) Einstellungen::wert( 'kontaktseite' );
		$kontakt_url = ( $kontakt_id && 'publish' === get_post_status( $kontakt_id ) ) ? (string) get_permalink( $kontakt_id ) : '';

		$angebote_url = '';
		$zahl         = wp_count_posts( Angebot_Typ::TYP );
		if ( isset( $zahl->publish ) && (int) $zahl->publish > 0 ) {
			$angebote_url = (string) get_post_type_archive_link( Angebot_Typ::TYP );
		}

		$kurse_url = Kurs_Typ::kommende_kurse( 1 ) ? (string) get_post_type_archive_link( Kurs_Typ::TYP ) : '';
		$wissen_id = Wissen::seite_id();
		$wissen    = ( $wissen_id && ! Wissen::verborgen() && 'publish' === get_post_status( $wissen_id ) ) ? (string) get_permalink( $wissen_id ) : '';

		return array(
			'kontakt_url'  => $kontakt_url,
			'angebote_url' => $angebote_url,
			'kurse_url'    => $kurse_url,
			'wissen_url'   => $wissen,
		);
	}

	/**
	 * Wert für hgp/kontakt.
	 *
	 * @param array<string, mixed> $argumente Argumente der Bindung, Schlüssel „key“.
	 */
	public static function kontakt_wert( array $argumente ): ?string {
		$werte      = self::kontakt_werte();
		$schluessel = (string) ( $argumente['key'] ?? '' );
		$wert       = $werte[ $schluessel ] ?? null;
		if ( null === $wert ) {
			return null;
		}
		// Mehrzeilige Angaben (Adresse, Einsatzgebiet) behalten ihre Zeilenumbrüche.
		return in_array( $schluessel, array( 'adresse', 'einsatzgebiet', 'fahrtkosten' ), true )
			? nl2br( esc_html( str_replace( "\r\n", "\n", $wert ) ), false )
			: esc_html( $wert );
	}

	/**
	 * Wert für hgp/seiten.
	 *
	 * @param array<string, mixed> $argumente Argumente der Bindung, Schlüssel „key“.
	 */
	public static function seiten_wert( array $argumente ): ?string {
		$werte = self::seiten_werte();
		return $werte[ $argumente['key'] ?? '' ] ?? null;
	}

	/**
	 * Entfernt Blöcke, deren gebundener Wert aus einer hgp-Quelle leer ist.
	 *
	 * @param string         $inhalt   Ausgabe des Blocks.
	 * @param array          $block    Geparster Block.
	 * @param \WP_Block|null $instanz  Blockinstanz.
	 */
	public static function leere_bloecke_entfernen( $inhalt, $block, $instanz = null ) {
		$bindungen = $block['attrs']['metadata']['bindings'] ?? null;
		if ( ! is_array( $bindungen ) ) {
			return $inhalt;
		}
		foreach ( $bindungen as $attribut => $bindung ) {
			$quelle_name = $bindung['source'] ?? '';
			if ( ! in_array( $quelle_name, array( self::KONTAKT, self::SEITEN ), true ) ) {
				continue;
			}
			$quelle = get_block_bindings_source( $quelle_name );
			if ( ! $quelle ) {
				continue;
			}
			$wert = $quelle->get_value( (array) ( $bindung['args'] ?? array() ), $instanz, (string) $attribut );
			if ( null === $wert || '' === trim( wp_strip_all_tags( (string) $wert ) ) ) {
				return '';
			}
		}
		return $inhalt;
	}

	/**
	 * Im Editor dieselben Werte anzeigen wie im Frontend.
	 */
	public static function editor_skript(): void {
		$asset = include HGP_PFAD . 'assets/js/editor-bindings.asset.php';
		wp_enqueue_script( 'hgp-editor-bindings', HGP_URL . 'assets/js/editor-bindings.js', $asset['dependencies'], $asset['version'], true );
		wp_add_inline_script(
			'hgp-editor-bindings',
			'window.hgpBindings = ' . wp_json_encode(
				array(
					'kontakt' => self::kontakt_werte(),
					'seiten'  => self::seiten_werte(),
					'labels'  => array(
						'kontakt' => __( 'Kontaktdaten (Hundegesundheit Praxis)', 'hundegesundheit-praxis' ),
						'seiten'  => __( 'Seitenverweise (Hundegesundheit Praxis)', 'hundegesundheit-praxis' ),
						'leer'    => __( '(nicht hinterlegt – wird ausgeblendet)', 'hundegesundheit-praxis' ),
					),
				)
			) . ';',
			'before'
		);
	}
}
