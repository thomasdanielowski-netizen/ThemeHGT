<?php
/**
 * Render-Schutz: verhindert leere oder irreführende Bereiche.
 *
 * Wirkt auf gespeicherte Inhalte (Seiten, im Website-Editor gespeicherte Vorlagen) und
 * damit auch dann, wenn das Plugin „Hundegesundheit Praxis“ deaktiviert wurde:
 *
 * 1. Kernblöcke, die an eine nicht vorhandene Datenquelle „hgp/…“ gebunden sind, entfallen.
 * 2. Abschnitte mit der Klasse „hgt-braucht-praxis“ entfallen, wenn sie keine Plugin-Ausgabe enthalten
 *    (Plugin fehlt oder es gibt z. B. keine veröffentlichten Angebote).
 * 3. Bild- und Coverblöcke ohne Bild entfallen.
 * 4. Schaltflächen ohne Ziel entfallen (keine funktionslosen Schaltflächen).
 * 5. Leere Hüllen entfallen: Schaltflächengruppen ohne Schaltfläche, Gruppen mit „hgt-leer-entfernen“
 *    ohne Inhalt, mit „hgt-braucht-bild“ ohne Bild und mit „hgt-braucht-link“ ohne Link.
 * 6. Elemente mit „hgt-braucht-angebote“ bzw. „hgt-braucht-kurse“ (z. B. Menülinks zu Übersichten)
 *    entfallen, solange es keine veröffentlichten Angebote bzw. keine Kurse mit kommenden Terminen gibt.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prüft, ob ein Block an eine hgp-Quelle gebunden ist, die nicht registriert ist.
 *
 * @param array<string, mixed> $block Geparster Block.
 */
function hgt_hat_fehlende_bindung( array $block ): bool {
	$bindungen = $block['attrs']['metadata']['bindings'] ?? null;
	if ( ! is_array( $bindungen ) ) {
		return false;
	}
	foreach ( $bindungen as $bindung ) {
		$quelle = (string) ( $bindung['source'] ?? '' );
		if ( str_starts_with( $quelle, 'hgp/' ) && null === get_block_bindings_source( $quelle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Gibt es veröffentlichte Angebote (Plugin aktiv)?
 */
function hgt_hat_angebote(): bool {
	static $ergebnis = null;
	if ( null === $ergebnis ) {
		$ergebnis = post_type_exists( 'hgp_angebot' ) && (int) ( wp_count_posts( 'hgp_angebot' )->publish ?? 0 ) > 0;
	}
	return $ergebnis;
}

/**
 * Gibt es Kurse mit kommenden Terminen (Plugin aktiv)?
 */
function hgt_hat_kurse(): bool {
	static $ergebnis = null;
	if ( null === $ergebnis ) {
		$ergebnis = class_exists( '\\Hundegesundheit\\Praxis\\Kurs_Typ' ) && (bool) \Hundegesundheit\Praxis\Kurs_Typ::kommende_kurse( 1 );
	}
	return $ergebnis;
}

/**
 * Hauptfilter des Render-Schutzes.
 *
 * @param string               $inhalt Ausgabe des Blocks.
 * @param array<string, mixed> $block  Geparster Block.
 */
function hgt_render_schutz( $inhalt, $block ) {
	$name   = (string) ( $block['blockName'] ?? '' );
	$klasse = (string) ( $block['attrs']['className'] ?? '' );

	if ( '' === $name || is_admin() ) {
		return $inhalt;
	}

	if ( hgt_hat_fehlende_bindung( $block ) ) {
		return '';
	}

	if ( str_contains( $klasse, 'hgt-braucht-angebote' ) && ! hgt_hat_angebote() ) {
		return '';
	}

	if ( str_contains( $klasse, 'hgt-braucht-kurse' ) && ! hgt_hat_kurse() ) {
		return '';
	}

	if ( str_contains( $klasse, 'hgt-braucht-praxis' ) && ! str_contains( (string) $inhalt, 'hgp-ausgabe' ) ) {
		return '';
	}

	if ( 'core/image' === $name && ! preg_match( '/<img\b[^>]*\bsrc=["\'][^"\']+/i', (string) $inhalt ) ) {
		return '';
	}

	if ( 'core/cover' === $name && str_contains( $klasse, '__bild' ) && empty( $block['attrs']['url'] ) && empty( $block['attrs']['useFeaturedImage'] ) ) {
		return '';
	}

	// Schaltfläche ohne Ziel wäre funktionslos.
	if ( 'core/button' === $name && ! preg_match( '/<a\b[^>]*\bhref=["\'][^"\']+/i', (string) $inhalt ) && ! str_contains( (string) $inhalt, '<button' ) ) {
		return '';
	}

	if ( 'core/buttons' === $name && ! preg_match( '/<(a|button)\b/i', (string) $inhalt ) ) {
		return '';
	}

	if ( str_contains( $klasse, 'hgt-braucht-bild' ) && ! str_contains( (string) $inhalt, '<img' ) ) {
		return '';
	}

	if ( str_contains( $klasse, 'hgt-braucht-link' ) && ! preg_match( '/<a\b[^>]*\bhref=/i', (string) $inhalt ) ) {
		return '';
	}

	if ( str_contains( $klasse, 'hgt-leer-entfernen' ) && '' === trim( wp_strip_all_tags( (string) $inhalt ) ) && ! str_contains( (string) $inhalt, '<img' ) ) {
		return '';
	}

	return $inhalt;
}
add_filter( 'render_block', 'hgt_render_schutz', 20, 2 );

/**
 * Ausgeblendete Blöcke (metadata.blockVisibility = false, z. B. über „Design → Startseite“) auch dort nicht
 * ausgeben, wo WordPress die Blocksichtbarkeit noch nicht selbst unterstützt.
 *
 * @param string               $inhalt Ausgabe.
 * @param array<string, mixed> $block  Geparster Block.
 */
function hgt_ausgeblendet_ohne_kernunterstuetzung( $inhalt, $block ) {
	return false === ( $block['attrs']['metadata']['blockVisibility'] ?? null ) ? '' : $inhalt;
}
if ( ! function_exists( 'wp_render_block_visibility_support' ) ) {
	add_filter( 'render_block', 'hgt_ausgeblendet_ohne_kernunterstuetzung', 10, 2 );
}
