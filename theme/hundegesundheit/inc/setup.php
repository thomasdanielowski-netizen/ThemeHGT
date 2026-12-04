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
	add_editor_style( hgt_komponenten_datei() );

	// Nur die eigenen, geprüften Muster anbieten.
	remove_theme_support( 'core-block-patterns' );
}
add_action( 'after_setup_theme', 'hgt_einrichten' );

/**
 * Komponenten-CSS: minifizierte Fassung (npm run css), mit SCRIPT_DEBUG die lesbare Quelle.
 */
function hgt_komponenten_datei(): string {
	$min = 'assets/css/komponenten.min.css';
	return ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) || ! file_exists( get_theme_file_path( $min ) ) ? 'assets/css/komponenten.css' : $min;
}

/**
 * Komponenten-CSS im Frontend. Sie liest ausschließlich Tokens der aktiven Stilvariation.
 */
function hgt_stile_laden(): void {
	$datei = hgt_komponenten_datei();
	$pfad  = get_theme_file_path( $datei );
	wp_enqueue_style(
		'hgt-komponenten',
		get_theme_file_uri( $datei ),
		array(),
		HGT_VERSION . '-' . ( file_exists( $pfad ) ? (string) filemtime( $pfad ) : '0' )
	);
}
add_action( 'wp_enqueue_scripts', 'hgt_stile_laden' );

/**
 * Schriften des aktiven Designs vorladen (nur aufrechte Schnitte für Text und Überschriften).
 * Verringert Layoutverschiebungen beim Schriftwechsel.
 */
function hgt_schriften_vorladen(): void {
	$familien = wp_get_global_settings( array( 'typography', 'fontFamilies', 'theme' ) );
	$dateien  = array();
	foreach ( is_array( $familien ) ? $familien : array() as $familie ) {
		if ( ! in_array( $familie['slug'] ?? '', array( 'text', 'ueberschrift' ), true ) ) {
			continue;
		}
		foreach ( (array) ( $familie['fontFace'] ?? array() ) as $schnitt ) {
			$quelle = (array) ( $schnitt['src'] ?? array() );
			$quelle = (string) reset( $quelle );
			if ( 'normal' === ( $schnitt['fontStyle'] ?? 'normal' ) && str_starts_with( $quelle, 'file:./' ) ) {
				$dateien[] = get_theme_file_uri( substr( $quelle, 7 ) );
			}
		}
	}
	foreach ( array_unique( $dateien ) as $datei ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $datei ) );
	}
}
add_action( 'wp_head', 'hgt_schriften_vorladen', 2 );

/**
 * Emoji-Ersatzskript von WordPress abschalten: Heutige Browser stellen Emojis selbst dar, und das Skript
 * wäre sonst auf jeder Seite das einzige JavaScript außerhalb der Blöcke.
 * Mit add_filter( 'hgt_emoji_skript', '__return_true' ) bleibt es erhalten.
 */
function hgt_emoji_abschalten(): void {
	if ( apply_filters( 'hgt_emoji_skript', false ) ) {
		return;
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
}
add_action( 'init', 'hgt_emoji_abschalten' );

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

/**
 * Vorschau unter „Design & Farben“ (eingebettete Startseite): ohne Werkzeugleiste, nicht im Suchindex.
 */
function hgt_vorschau_modus(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Darstellung für Berechtigte.
	if ( isset( $_GET['hgt_vorschau'] ) && current_user_can( 'edit_theme_options' ) ) {
		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}
}
add_action( 'init', 'hgt_vorschau_modus' );
