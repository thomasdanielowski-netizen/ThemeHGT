<?php
/**
 * Plugin Name:       Hundegesundheit Praxis
 * Plugin URI:        https://github.com/thomasdanielowski-netizen/ThemeHGT
 * Description:       Angebote, Kurse, Galerien und Anfragen für Webseiten im Bereich Hundegesundheit. Ergänzt das Theme „Hundegesundheit“ und funktioniert auch mit anderen Block-Themes. Inhalte bleiben bei einem Themewechsel erhalten.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Author:            Hundegesundheit-Projekt
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hundegesundheit-praxis
 * Domain Path:       /languages
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

define( 'HGP_VERSION', '0.1.0' );
define( 'HGP_DATEI', __FILE__ );
define( 'HGP_PFAD', plugin_dir_path( __FILE__ ) );
define( 'HGP_URL', plugin_dir_url( __FILE__ ) );

/*
 * Einfacher Autoloader nach WordPress-Dateikonvention:
 * Hundegesundheit\Praxis\Angebot_Typ => includes/class-angebot-typ.php
 */
spl_autoload_register(
	static function ( string $klasse ): void {
		$praefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $klasse, $praefix ) ) {
			return;
		}
		$relativ = substr( $klasse, strlen( $praefix ) );
		$datei   = HGP_PFAD . 'includes/class-' . strtolower( str_replace( '_', '-', $relativ ) ) . '.php';
		if ( is_readable( $datei ) ) {
			require_once $datei;
		}
	}
);

register_activation_hook( __FILE__, array( Plugin::class, 'aktivieren' ) );
register_deactivation_hook( __FILE__, array( Plugin::class, 'deaktivieren' ) );

Plugin::starten();
