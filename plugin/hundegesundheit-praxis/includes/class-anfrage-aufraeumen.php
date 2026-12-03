<?php
/**
 * Automatische Löschung nach Fristen.
 *
 * - Erledigte Anfragen: nach der eingestellten Frist (Voreinstellung 180 Tage ab „erledigt“).
 *   Alternativ „alle“: alle Anfragen nach der Frist ab Eingang. Frist 0 = aus.
 * - Spamverdacht: nach 30 Tagen. Testanfragen: nach 7 Tagen.
 * - Abgelaufene Sperren gegen Doppelübermittlung werden entfernt.
 *
 * Läuft täglich über WP-Cron; falls dieser ausbleibt, beim Aufruf der Verwaltung (höchstens täglich).
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Löschfristen.
 */
final class Anfrage_Aufraeumen {

	public const EREIGNIS  = 'hgp_anfragen_aufraeumen';
	public const SPAM_TAGE = 30;
	public const TEST_TAGE = 7;

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( self::EREIGNIS, array( self::class, 'ausfuehren' ) );
		add_action( 'init', array( self::class, 'planen' ) );
		add_action( 'admin_init', array( self::class, 'ersatz' ) );
	}

	/**
	 * Täglichen Lauf planen.
	 */
	public static function planen(): void {
		if ( ! wp_next_scheduled( self::EREIGNIS ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::EREIGNIS );
		}
	}

	/**
	 * Ersatzauslösung, falls WP-Cron länger nicht lief.
	 */
	public static function ersatz(): void {
		if ( time() - (int) get_option( 'hgp_aufraeumen_zuletzt', 0 ) > DAY_IN_SECONDS + HOUR_IN_SECONDS ) {
			self::ausfuehren();
		}
	}

	/**
	 * Löschen nach Fristen.
	 *
	 * @param int|null $jetzt Zeitpunkt (für Tests).
	 * @return int Anzahl gelöschter Anfragen.
	 */
	public static function ausfuehren( ?int $jetzt = null ): int {
		$jetzt = $jetzt ?? time();
		update_option( 'hgp_aufraeumen_zuletzt', $jetzt, false );

		$ids  = array();
		$tage = (int) Einstellungen::wert( 'loeschfrist_tage' );
		if ( $tage > 0 ) {
			if ( 'alle' === Einstellungen::wert( 'loeschfrist_umfang' ) ) {
				$ids = array_merge( $ids, self::aelter_als( array( Anfrage_Typ::OFFEN, Anfrage_Typ::ERLEDIGT ), $jetzt - $tage * DAY_IN_SECONDS ) );
			} else {
				$ids = array_merge(
					$ids,
					get_posts(
						array(
							'post_type'      => Anfrage_Typ::TYP,
							'post_status'    => Anfrage_Typ::ERLEDIGT,
							'posts_per_page' => 100, // Je Lauf höchstens 100 je Gruppe; der nächste Lauf erledigt den Rest.
							'fields'         => 'ids',
							'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- täglicher Lauf.
								array(
									'key'     => '_hgp_erledigt_am',
									'value'   => $jetzt - $tage * DAY_IN_SECONDS,
									'compare' => '<',
									'type'    => 'NUMERIC',
								),
							),
						)
					)
				);
			}
		}
		$ids = array_merge( $ids, self::aelter_als( array( Anfrage_Typ::SPAM ), $jetzt - self::SPAM_TAGE * DAY_IN_SECONDS ) );
		$ids = array_merge( $ids, self::aelter_als( array( Anfrage_Typ::TEST ), $jetzt - self::TEST_TAGE * DAY_IN_SECONDS ) );

		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			wp_delete_post( $id, true );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aufräumen der Sperren.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d", $wpdb->esc_like( 'hgp_sperre_' ) . '%', $jetzt - Anfrage_Formular::SPERRE_SEK ) );

		return count( array_unique( $ids ) );
	}

	/**
	 * Anfragen mit Status, eingegangen vor einem Zeitpunkt.
	 *
	 * @param string[] $status Status.
	 * @param int      $grenze Zeitpunkt.
	 * @return int[]
	 */
	private static function aelter_als( array $status, int $grenze ): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => Anfrage_Typ::TYP,
					'post_status'    => $status,
					'posts_per_page' => 100, // Je Lauf höchstens 100 je Gruppe; der nächste Lauf erledigt den Rest.
					'fields'         => 'ids',
					'date_query'     => array(
						array(
							'before' => gmdate( 'Y-m-d H:i:s', $grenze ),
							'column' => 'post_date_gmt',
						),
					),
				)
			)
		);
	}
}
