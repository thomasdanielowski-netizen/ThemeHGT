<?php
/**
 * Datenschutz-Werkzeuge: Export und Löschung von Anfragen nach E-Mail-Adresse,
 * Textvorschlag für die Datenschutzerklärung.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Anbindung an die Datenschutz-Werkzeuge von WordPress.
 */
final class Datenschutz {

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'eraser' ) );
		add_action( 'admin_init', array( self::class, 'textvorschlag' ) );
	}

	/**
	 * Exporter registrieren.
	 *
	 * @param array<string, mixed> $liste Exporter.
	 * @return array<string, mixed>
	 */
	public static function exporter( array $liste ): array {
		$liste['hundegesundheit-praxis'] = array(
			'exporter_friendly_name' => __( 'Anfragen (Hundegesundheit Praxis)', 'hundegesundheit-praxis' ),
			'callback'               => array( self::class, 'exportieren' ),
		);
		return $liste;
	}

	/**
	 * Eraser registrieren.
	 *
	 * @param array<string, mixed> $liste Eraser.
	 * @return array<string, mixed>
	 */
	public static function eraser( array $liste ): array {
		$liste['hundegesundheit-praxis'] = array(
			'eraser_friendly_name' => __( 'Anfragen (Hundegesundheit Praxis)', 'hundegesundheit-praxis' ),
			'callback'             => array( self::class, 'loeschen' ),
		);
		return $liste;
	}

	/**
	 * Anfragen einer E-Mail-Adresse.
	 *
	 * @param string $email Adresse.
	 * @param int    $seite Seite.
	 * @return int[]
	 */
	private static function ids( string $email, int $seite ): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => Anfrage_Typ::TYP,
					'post_status'    => array_keys( Anfrage_Typ::status_namen() ),
					'posts_per_page' => 50,
					'paged'          => $seite,
					'fields'         => 'ids',
					'meta_key'       => '_hgp_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Datenschutzanfrage.
					'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Datenschutzanfrage.
				)
			)
		);
	}

	/**
	 * Export.
	 *
	 * @param string $email Adresse.
	 * @param int    $seite Seite.
	 * @return array{data: array<int, mixed>, done: bool}
	 */
	public static function exportieren( string $email, int $seite = 1 ): array {
		$daten = array();
		$ids   = self::ids( $email, $seite );
		foreach ( $ids as $id ) {
			$d = Anfrage_Typ::daten( $id );
			if ( ! $d ) {
				continue;
			}
			$daten[] = array(
				'group_id'    => 'hgp-anfragen',
				'group_label' => __( 'Anfragen', 'hundegesundheit-praxis' ),
				'item_id'     => 'hgp-anfrage-' . $id,
				'data'        => array(
					array(
						'name'  => __( 'Eingegangen', 'hundegesundheit-praxis' ),
						'value' => $d['datum'],
					),
					array(
						'name'  => __( 'Name', 'hundegesundheit-praxis' ),
						'value' => $d['name'],
					),
					array(
						'name'  => __( 'E-Mail', 'hundegesundheit-praxis' ),
						'value' => $d['email'],
					),
					array(
						'name'  => __( 'Telefon', 'hundegesundheit-praxis' ),
						'value' => $d['telefon'],
					),
					array(
						'name'  => __( 'Worum geht es', 'hundegesundheit-praxis' ),
						'value' => $d['bezug'],
					),
					array(
						'name'  => __( 'Nachricht', 'hundegesundheit-praxis' ),
						'value' => $d['nachricht'],
					),
				),
			);
		}
		return array(
			'data' => $daten,
			'done' => count( $ids ) < 50,
		);
	}

	/**
	 * Löschung.
	 *
	 * @param string $email Adresse.
	 * @param int    $seite Seite (wird ignoriert, gelöschte Einträge verschwinden aus der Abfrage).
	 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
	 */
	public static function loeschen( string $email, int $seite = 1 ): array {
		unset( $seite );
		$ids = self::ids( $email, 1 );
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		return array(
			'items_removed'  => (bool) $ids,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $ids ) < 50,
		);
	}

	/**
	 * Textvorschlag für die Datenschutzerklärung (Werkzeuge → Datenschutz).
	 */
	public static function textvorschlag(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$tage = (int) Einstellungen::wert( 'loeschfrist_tage' );
		$text = '<p class="privacy-policy-tutorial">' . esc_html__( 'Vorschlag – bitte an Ihre tatsächliche Verarbeitung anpassen und rechtlich prüfen lassen.', 'hundegesundheit-praxis' ) . '</p>'
			. '<p>' . esc_html__( 'Wenn Sie uns über das Anfrageformular kontaktieren, speichern wir Ihren Namen, Ihre E-Mail-Adresse, optional Ihre Telefonnummer, das gewählte Thema und Ihre Nachricht, um Ihre Anfrage zu beantworten. Ihre IP-Adresse wird nicht gespeichert; zum Schutz vor Missbrauch wird sie für kurze Zeit nur in nicht umkehrbar verschlüsselter Form verwendet.', 'hundegesundheit-praxis' ) . '</p>'
			. '<p>' . esc_html(
				$tage > 0
					? sprintf(
						/* translators: %d: Tage */
						__( 'Erledigte Anfragen werden nach %d Tagen automatisch gelöscht.', 'hundegesundheit-praxis' ),
						$tage
					)
					: __( 'Anfragen werden gelöscht, sobald sie für die Bearbeitung nicht mehr benötigt werden.', 'hundegesundheit-praxis' )
			) . '</p>';
		wp_add_privacy_policy_content( __( 'Hundegesundheit Praxis', 'hundegesundheit-praxis' ), wp_kses_post( $text ) );
	}
}
