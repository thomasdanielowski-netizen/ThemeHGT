<?php
/**
 * Theme-eigene Block-Bindings: Urheberrechtshinweis mit aktuellem Jahr.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Quelle „hgt/copyright“: „© 2026 Name der Website“ – immer mit aktuellem Jahr.
 */
function hgt_bindings_registrieren(): void {
	register_block_bindings_source(
		'hgt/copyright',
		array(
			'label'              => __( 'Urheberrechtshinweis mit aktuellem Jahr', 'hundegesundheit' ),
			'get_value_callback' => 'hgt_copyright_text',
		)
	);
}
add_action( 'init', 'hgt_bindings_registrieren' );

/**
 * Text des Urheberrechtshinweises.
 */
function hgt_copyright_text(): string {
	return esc_html( '© ' . wp_date( 'Y' ) . ' ' . wp_strip_all_tags( get_bloginfo( 'name' ) ) );
}

/**
 * Im Editor denselben Text anzeigen.
 */
function hgt_bindings_editor(): void {
	wp_register_script( 'hgt-editor-bindings', '', array( 'wp-blocks' ), HGT_VERSION, true );
	wp_enqueue_script( 'hgt-editor-bindings' );
	wp_add_inline_script(
		'hgt-editor-bindings',
		sprintf(
			'( function ( b, text ) { if ( b && b.registerBlockBindingsSource ) { b.registerBlockBindingsSource( { name: "hgt/copyright", getValues: function ( o ) { var e = {}; Object.keys( o.bindings || {} ).forEach( function ( k ) { e[ k ] = text; } ); return e; }, canUserEditValue: function () { return false; } } ); } } )( window.wp && window.wp.blocks, %s );',
			wp_json_encode( html_entity_decode( hgt_copyright_text(), ENT_QUOTES, 'UTF-8' ) )
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'hgt_bindings_editor' );
