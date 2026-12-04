<?php
/**
 * Title: Seitenkopf
 * Slug: hundegesundheit/seitenkopf
 * Categories: hundegesundheit-seiten
 * Keywords: titel, überschrift, seitenanfang, einleitung
 * Viewport Width: 1400
 * Description: Dachzeile, Seitenüberschrift und Einleitung am Anfang einer Seite.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Seitenkopf', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt hgt-seitenkopf-abschnitt","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-seitenkopf-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Dachzeile', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Überschrift der Seite', 'hundegesundheit' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"hgt-einleitung"} -->
<p class="hgt-einleitung"><?php esc_html_e( 'Ein bis zwei Sätze, worum es auf dieser Seite geht.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
