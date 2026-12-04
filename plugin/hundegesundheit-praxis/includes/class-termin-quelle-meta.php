<?php
/**
 * Standard-Terminquelle: Termine aus dem Metafeld „hgp_termine“ des Kurses.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Termine aus den Kursdaten.
 */
final class Termin_Quelle_Meta implements Termin_Quelle {

	/**
	 * Termine eines Kurses.
	 *
	 * @param int $kurs_id Kurs.
	 * @return array<int, array<string, mixed>>
	 */
	public function termine( int $kurs_id ): array {
		$termine = get_post_meta( $kurs_id, 'hgp_termine', true );
		return Kurs_Typ::termine_bereinigen( is_array( $termine ) ? $termine : array() );
	}
}
