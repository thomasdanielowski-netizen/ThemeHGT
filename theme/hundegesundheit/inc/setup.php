<?php
/**
 * Grundeinrichtung: Theme-Unterstützung, Stile, Musterkategorie, Blockstile.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme-Unterstützung und Editor-Stile.
 */
function hgt_einrichten(): void {
	load_theme_textdomain( 'hundegesundheit', get_template_directory() . '/languages' );

	add_theme_support( 'editor-styles' );
	// Dieselbe Komponenten-CSS im Editor wie im Frontend: der Editor zeigt die echte Gestaltung.
	add_editor_style( 'assets/css/komponenten.css' );

	// Nur die eigenen, geprüften Muster anbieten.
	remove_theme_support( 'core-block-patterns' );
}
add_action( 'after_setup_theme', 'hgt_einrichten' );

/**
 * Komponenten-CSS im Frontend. Sie liest ausschließlich Tokens der aktiven Stilvariation.
 */
function hgt_stile_laden(): void {
	$pfad = get_theme_file_path( 'assets/css/komponenten.css' );
	wp_enqueue_style(
		'hgt-komponenten',
		get_theme_file_uri( 'assets/css/komponenten.css' ),
		array(),
		HGT_VERSION . '-' . ( file_exists( $pfad ) ? (string) filemtime( $pfad ) : '0' )
	);
}
add_action( 'wp_enqueue_scripts', 'hgt_stile_laden' );

/**
 * Musterkategorie und Blockstile.
 */
function hgt_registrieren(): void {
	register_block_pattern_category(
		'hundegesundheit',
		array(
			'label'       => __( 'Hundegesundheit – Abschnitte', 'hundegesundheit' ),
			'description' => __( 'Fertig gestaltete Abschnitte. Texte und Bilder sind bearbeitbar, Layout und Abstände geschützt.', 'hundegesundheit' ),
		)
	);
	register_block_pattern_category(
		'hundegesundheit-seiten',
		array(
			'label' => __( 'Hundegesundheit – Ganze Seiten', 'hundegesundheit' ),
		)
	);

	// Abschnittsflächen: Farben kommen aus der Palette der aktiven Designvorlage.
	register_block_style(
		'core/group',
		array(
			'name'  => 'flaeche',
			'label' => __( 'Abschnittsfläche', 'hundegesundheit' ),
		)
	);
	register_block_style(
		'core/group',
		array(
			'name'  => 'akzent',
			'label' => __( 'Akzentfläche', 'hundegesundheit' ),
		)
	);
	register_block_style(
		'core/group',
		array(
			'name'  => 'kontrast',
			'label' => __( 'Kontrastfläche', 'hundegesundheit' ),
		)
	);
	register_block_style(
		'core/button',
		array(
			'name'  => 'textlink',
			'label' => __( 'Textlink', 'hundegesundheit' ),
		)
	);
}
add_action( 'init', 'hgt_registrieren' );

/**
 * Redakteure arbeiten mit fertigen Bausteinen; Sperren aufheben und Code bearbeiten
 * dürfen nur Personen, die auch die Gestaltung verwalten.
 *
 * @param array<string, mixed>         $einstellungen Editor-Einstellungen.
 * @param WP_Block_Editor_Context|null $kontext       Editor-Kontext.
 * @return array<string, mixed>
 */
function hgt_editor_einstellungen( array $einstellungen, $kontext = null ): array {
	// Seiten mit Kopf- und Fußbereich bearbeiten – so wie sie Besucher sehen (WP 6.8).
	if ( $kontext instanceof WP_Block_Editor_Context && $kontext->post && in_array( $kontext->post->post_type, array( 'page', 'hgp_angebot', 'hgp_kurs' ), true ) ) {
		$einstellungen['defaultRenderingMode'] = 'template-locked';
	}
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		$einstellungen['canLockBlocks']      = false;
		$einstellungen['codeEditingEnabled'] = false;
	}
	return $einstellungen;
}
add_filter( 'block_editor_settings_all', 'hgt_editor_einstellungen', 10, 2 );

/**
 * Seiten standardmäßig mit Vorlage anzeigen (ab WP 7: Beitragstyp-Unterstützung).
 * Eine im Editor gewählte Ansicht der Person hat Vorrang.
 */
function hgt_seiten_mit_vorlage(): void {
	add_post_type_support( 'page', 'editor', array( 'default-mode' => 'template-locked' ) );
	foreach ( array( 'hgp_angebot', 'hgp_kurs' ) as $typ ) {
		if ( post_type_exists( $typ ) ) {
			add_post_type_support( $typ, 'editor', array( 'default-mode' => 'template-locked' ) );
		}
	}
}
add_action( 'init', 'hgt_seiten_mit_vorlage', 20 );
