<?php
/**
 * Registriert alle Blöcke des Plugins.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Blockregistrierung über block.json.
 */
final class Bloecke {

	/**
	 * Alle Blockordner unter blocks/ registrieren.
	 */
	public static function registrieren(): void {
		$dateien = glob( HGP_PFAD . 'blocks/*/block.json' );
		foreach ( is_array( $dateien ) ? $dateien : array() as $datei ) {
			register_block_type( dirname( $datei ) );
		}
	}
}
