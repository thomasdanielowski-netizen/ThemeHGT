<?php
/**
 * Menüzuordnung ohne fest eingetragene IDs.
 *
 * Template-Teile des Themes kennen die Menü-IDs einer Installation nicht. Navigationsblöcke mit
 * der Klasse „hgt-nav-haupt“ bzw. „hgt-nav-rechtliches“ erhalten das Menü mit der Kurzbezeichnung
 * „hauptmenue“ bzw. „rechtliches“: in Mustern beim Laden (Editor und Frontend), in gespeicherten
 * Inhalten ohne Zuordnung beim Rendern.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zuordnung Klasse => Kurzbezeichnung des Menüs.
 *
 * @return array<string, string>
 */
function hgt_menue_zuordnung(): array {
	return array(
		'hgt-nav-haupt'       => 'hauptmenue',
		'hgt-nav-rechtliches' => 'rechtliches',
	);
}

/**
 * ID eines veröffentlichten Navigationsmenüs anhand der Kurzbezeichnung.
 *
 * @param string $kurzname Kurzbezeichnung (post_name).
 */
function hgt_menue_id( string $kurzname ): int {
	static $cache = array();
	if ( ! array_key_exists( $kurzname, $cache ) ) {
		$treffer            = get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'name'           => $kurzname,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$cache[ $kurzname ] = $treffer ? (int) $treffer[0] : 0;
	}
	return $cache[ $kurzname ];
}

/**
 * JSON-Fragment `"ref":ID,` für Muster – leer, wenn das Menü (noch) nicht existiert.
 *
 * @param string $kurzname Kurzbezeichnung des Menüs.
 */
function hgt_menue_ref_attribut( string $kurzname ): string {
	$id = hgt_menue_id( $kurzname );
	return $id ? '"ref":' . absint( $id ) . ',' : '';
}

/**
 * Laufzeit-Ergänzung für gespeicherte Inhalte ohne Zuordnung (z. B. Muster, die vor dem Anlegen
 * der Menüs gespeichert wurden).
 *
 * @param array<string, mixed> $block Geparster Block.
 * @return array<string, mixed>
 */
function hgt_menue_beim_rendern( $block ) {
	if ( 'core/navigation' !== ( $block['blockName'] ?? '' ) || ! empty( $block['attrs']['ref'] ) ) {
		return $block;
	}
	$klasse = (string) ( $block['attrs']['className'] ?? '' );
	foreach ( hgt_menue_zuordnung() as $kennung => $kurzname ) {
		if ( str_contains( $klasse, $kennung ) ) {
			$id = hgt_menue_id( $kurzname );
			if ( $id ) {
				$block['attrs']['ref'] = $id;
			}
			break;
		}
	}
	return $block;
}
add_filter( 'render_block_data', 'hgt_menue_beim_rendern' );

/**
 * Ein Menü „Rechtliches“ ohne Zuordnung soll nicht stillschweigend das Hauptmenü zeigen.
 *
 * @param string               $inhalt Ausgabe.
 * @param array<string, mixed> $block  Geparster Block.
 */
function hgt_rechtliches_ohne_menue( $inhalt, $block ) {
	if ( 'core/navigation' === ( $block['blockName'] ?? '' )
		&& empty( $block['attrs']['ref'] )
		&& str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'hgt-nav-rechtliches' ) ) {
		return '';
	}
	return $inhalt;
}
add_filter( 'render_block', 'hgt_rechtliches_ohne_menue', 10, 2 );
