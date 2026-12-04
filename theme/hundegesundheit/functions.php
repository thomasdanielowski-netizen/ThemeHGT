<?php
/**
 * Theme „Hundegesundheit“ – Einstieg.
 *
 * Das Theme verantwortet ausschließlich Gestaltung und Darstellung. Dauerhafte Inhalte
 * (Angebote, Kurse, Anfragen) verwaltet das Plugin „Hundegesundheit Praxis“.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'HGT_VERSION', '1.0.0' );

require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/bindings.php';
require_once __DIR__ . '/inc/navigation.php';
require_once __DIR__ . '/inc/render-schutz.php';
require_once __DIR__ . '/inc/class-globale-stile.php';
require_once __DIR__ . '/inc/class-textkarte.php';
require_once __DIR__ . '/inc/class-einstieg-hintergrund.php';
require_once __DIR__ . '/inc/class-einstieg-logo.php';
require_once __DIR__ . '/inc/class-farbgedaechtnis.php';
require_once __DIR__ . '/inc/class-menue.php';
require_once __DIR__ . '/inc/class-startseite.php';
require_once __DIR__ . '/inc/schnittstelle.php';

Hundegesundheit\Theme\Farbgedaechtnis::registrieren();

if ( is_admin() ) {
	require_once __DIR__ . '/inc/design-seite.php';
	require_once __DIR__ . '/inc/menue-seite.php';
	require_once __DIR__ . '/inc/startseite-seite.php';
}
