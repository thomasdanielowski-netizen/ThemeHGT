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

define( 'HGT_VERSION', '0.1.0' );

require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/bindings.php';
require_once __DIR__ . '/inc/navigation.php';
require_once __DIR__ . '/inc/render-schutz.php';
