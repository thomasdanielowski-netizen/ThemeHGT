<?php
/**
 * Zentrale Plugin-Klasse: verbindet alle Bestandteile mit WordPress.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Startet das Plugin und registriert alle Hooks.
 */
final class Plugin {

	/**
	 * Registriert alle Hooks. Wird genau einmal beim Laden des Plugins aufgerufen.
	 */
	public static function starten(): void {
		add_action( 'init', array( self::class, 'textdomain_laden' ), 0 );
		add_action( 'init', array( Angebot_Typ::class, 'registrieren' ) );
		add_action( 'init', array( Kurs_Typ::class, 'registrieren' ) );
		add_action( 'init', array( Galerie_Typ::class, 'registrieren' ) );
		add_filter( 'hgp_anfrage_bezuege', array( Kurs_Typ::class, 'bezuege' ) );
		add_action( 'init', array( Einstellungen::class, 'registrieren' ) );
		add_action( 'init', array( Bindings::class, 'registrieren' ) );
		add_action( 'init', array( Anfrage_Typ::class, 'registrieren' ) );
		add_action( 'init', array( Anfrage_Typ::class, 'aktualisieren' ), 20 );
		add_action( 'init', array( Bloecke::class, 'registrieren' ) );
		Vorlagen::registrieren();
		Anfrage_Formular::registrieren();
		Anfrage_Aufraeumen::registrieren();
		Datenschutz::registrieren();
		Wissen::registrieren();
		Termin_Schnittstelle::registrieren();
		Anfrage_Verwaltung::registrieren();

		if ( is_admin() ) {
			Admin_Einstellungen::registrieren();
			Angebot_Liste::registrieren();
			Hinweise::registrieren();
			Assistent::registrieren();
			Demo_Verwaltung::registrieren();
			Beispiel_Angebot::registrieren();
		}

		add_filter( 'render_block', array( Bindings::class, 'leere_bloecke_entfernen' ), 9, 3 );
		add_action( 'enqueue_block_editor_assets', array( Bindings::class, 'editor_skript' ) );
		add_action( 'enqueue_block_editor_assets', array( Angebot_Typ::class, 'editor_skript' ) );
		add_action( 'enqueue_block_editor_assets', array( Kurs_Typ::class, 'editor_skript' ) );
		add_action( 'enqueue_block_editor_assets', array( Galerie_Typ::class, 'editor_skript' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'artikel_skript' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'hgp demo', Cli_Demo::class );
		}
	}

	/**
	 * Panel „Passende Angebote“ im Editor von Beiträgen.
	 */
	public static function artikel_skript(): void {
		$bildschirm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $bildschirm || 'post' !== $bildschirm->post_type ) {
			return;
		}
		$asset = include HGP_PFAD . 'assets/js/artikel-panel.asset.php';
		wp_enqueue_script( 'hgp-artikel-panel', HGP_URL . 'assets/js/artikel-panel.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'hgp-artikel-panel', 'hundegesundheit-praxis' );
	}

	/**
	 * Lädt die Übersetzungen (Deutsch ist die Ausgangssprache).
	 */
	public static function textdomain_laden(): void {
		load_plugin_textdomain( 'hundegesundheit-praxis', false, dirname( plugin_basename( HGP_DATEI ) ) . '/languages' );
	}

	/**
	 * Aktivierung: Inhaltstypen registrieren und Permalinks neu aufbauen.
	 */
	public static function aktivieren(): void {
		Angebot_Typ::registrieren();
		Kurs_Typ::registrieren();
		Anfrage_Typ::registrieren();
		Anfrage_Typ::rollen_einrichten();
		Beispiel_Angebot::bei_aktivierung();
		flush_rewrite_rules();
	}

	/**
	 * Deaktivierung: Permalinks bereinigen. Es werden keine Daten gelöscht.
	 */
	public static function deaktivieren(): void {
		wp_clear_scheduled_hook( Anfrage_Aufraeumen::EREIGNIS );
		flush_rewrite_rules();
	}
}
