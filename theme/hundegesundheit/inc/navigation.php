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
	if ( 'core/navigation' !== ( $block['blockName'] ?? '' ) ) {
		return $block;
	}
	$klasse = (string) ( $block['attrs']['className'] ?? '' );
	// Untermenüs des Hauptmenüs öffnen per Klick (auch in im Website-Editor gespeicherten Kopfbereichen ohne Angabe).
	if ( str_contains( $klasse, 'hgt-nav-haupt' ) && ! isset( $block['attrs']['submenuVisibility'] ) && ! isset( $block['attrs']['openSubmenusOnClick'] ) ) {
		// Ältere Angabe: von 6.8 und neueren Versionen verstanden (submenuVisibility gibt es erst ab 6.9).
		$block['attrs']['openSubmenusOnClick'] = true;
	}
	if ( ! empty( $block['attrs']['ref'] ) ) {
		return $block;
	}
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

/**
 * Öffnet ein Untermenü per Klick, ist sein Hauptpunkt nur noch Schaltfläche, kein Link. Hat der Hauptpunkt eine
 * eigene Seite, steht sie deshalb als erster Eintrag im Untermenü (sofern sie dort nicht schon steht).
 *
 * @param string               $inhalt  Ausgabe.
 * @param array<string, mixed> $block   Geparster Block.
 * @param WP_Block|null        $instanz Block-Instanz (mit Kontext).
 */
function hgt_untermenue_mit_hauptseite( $inhalt, $block, $instanz = null ) {
	if ( 'core/navigation-submenu' !== ( $block['blockName'] ?? '' ) || ! $instanz instanceof WP_Block ) {
		return $inhalt;
	}
	$url       = trim( (string) ( $block['attrs']['url'] ?? '' ) );
	$per_klick = function_exists( 'block_core_navigation_submenu_get_submenu_visibility' )
		? 'click' === block_core_navigation_submenu_get_submenu_visibility( $instanz->context )
		: ! empty( $instanz->context['openSubmenusOnClick'] );
	if ( '' === $url || ! $per_klick ) {
		return $inhalt;
	}
	if ( ! preg_match( '/<ul\b[^>]*\bwp-block-navigation__submenu-container\b[^>]*>/', (string) $inhalt, $treffer, PREG_OFFSET_CAPTURE )
		|| str_contains( substr( (string) $inhalt, $treffer[0][1] ), 'href="' . esc_url( $url ) . '"' ) ) {
		return $inhalt;
	}
	$ende    = $treffer[0][1] + strlen( $treffer[0][0] ) - 1;
	$id      = (int) ( $block['attrs']['id'] ?? 0 );
	$aktuell = $id && get_queried_object_id() === $id;
	$eintrag = '<li class="wp-block-navigation-item wp-block-navigation-link hgt-untermenue-hauptseite' . ( $aktuell ? ' current-menu-item' : '' ) . '">'
		. '<a class="wp-block-navigation-item__content" href="' . esc_url( $url ) . '"' . ( $aktuell ? ' aria-current="page"' : '' ) . '>'
		. '<span class="wp-block-navigation-item__label">' . wp_kses_post( (string) ( $block['attrs']['label'] ?? '' ) ) . '</span></a></li>';
	return substr( (string) $inhalt, 0, $ende + 1 ) . $eintrag . substr( (string) $inhalt, $ende + 1 );
}
add_filter( 'render_block', 'hgt_untermenue_mit_hauptseite', 10, 3 );
