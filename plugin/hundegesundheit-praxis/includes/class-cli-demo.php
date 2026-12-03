<?php
/**
 * WP-CLI-Befehle für Beispielinhalte.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Beispielinhalte importieren oder entfernen.
 */
final class Cli_Demo {

	/**
	 * Importiert die Beispielinhalte. Vorhandenes wird nie überschrieben.
	 *
	 * ## OPTIONS
	 *
	 * [--startseite-setzen]
	 * : Setzt die Beispiel-Startseite, falls noch keine statische Startseite festgelegt ist.
	 *
	 * @param array<int, string>   $argumente Positionsargumente.
	 * @param array<string, mixed> $optionen  Optionen.
	 */
	public function importieren( array $argumente, array $optionen ): void {
		$bericht = ( new Demo_Import() )->importieren( array( 'startseite_setzen' => isset( $optionen['startseite-setzen'] ) ) );
		foreach ( $bericht['erstellt'] as $zeile ) {
			\WP_CLI::log( '+ ' . $zeile );
		}
		foreach ( $bericht['uebersprungen'] as $zeile ) {
			\WP_CLI::log( '= ' . $zeile );
		}
		foreach ( $bericht['fehler'] as $zeile ) {
			\WP_CLI::warning( $zeile );
		}
		\WP_CLI::success( sprintf( '%d erstellt, %d übersprungen, %d Fehler.', count( $bericht['erstellt'] ), count( $bericht['uebersprungen'] ), count( $bericht['fehler'] ) ) );
	}

	/**
	 * Bringt unveränderte Beispielseiten auf den aktuellen Stand. Bearbeitete Inhalte bleiben unverändert.
	 *
	 * @param array<int, string>   $argumente Positionsargumente.
	 * @param array<string, mixed> $optionen  Optionen.
	 */
	public function aktualisieren( array $argumente, array $optionen ): void {
		unset( $argumente, $optionen );
		$bericht = ( new Demo_Import() )->aktualisieren();
		foreach ( $bericht['erstellt'] as $zeile ) {
			\WP_CLI::log( '~ ' . $zeile );
		}
		foreach ( $bericht['uebersprungen'] as $zeile ) {
			\WP_CLI::log( '= ' . $zeile );
		}
		foreach ( $bericht['fehler'] as $zeile ) {
			\WP_CLI::warning( $zeile );
		}
		\WP_CLI::success( sprintf( '%d aktualisiert, %d unverändert gelassen.', count( $bericht['erstellt'] ), count( $bericht['uebersprungen'] ) ) );
	}

	/**
	 * Entfernt importierte Beispielinhalte.
	 *
	 * ## OPTIONS
	 *
	 * [--auch-bearbeitete]
	 * : Auch Elemente entfernen, die nach dem Import bearbeitet wurden.
	 *
	 * @param array<int, string>   $argumente Positionsargumente.
	 * @param array<string, mixed> $optionen  Optionen.
	 */
	public function entfernen( array $argumente, array $optionen ): void {
		$bericht = Demo_Import::entfernen( isset( $optionen['auch-bearbeitete'] ) );
		foreach ( $bericht['entfernt'] as $zeile ) {
			\WP_CLI::log( '- ' . $zeile );
		}
		foreach ( $bericht['behalten'] as $zeile ) {
			\WP_CLI::log( '= ' . $zeile );
		}
		\WP_CLI::success( sprintf( '%d entfernt, %d behalten.', count( $bericht['entfernt'] ), count( $bericht['behalten'] ) ) );
	}
}
