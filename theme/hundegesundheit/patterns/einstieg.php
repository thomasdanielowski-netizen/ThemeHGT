<?php
/**
 * Title: Einstieg mit großem Foto
 * Slug: hundegesundheit/einstieg
 * Categories: hundegesundheit, featured
 * Keywords: hero, einstieg, startseite, titelbild
 * Viewport Width: 1400
 * Description: Großes Foto mit Dachzeile, Hauptüberschrift, Einleitung und zwei Schaltflächen. Die Bildanordnung richtet sich nach der Designvorlage.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Einstieg', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-hero","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-hero"><!-- wp:group {"align":"wide","className":"hgt-hero__raster","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-hero__raster"><!-- wp:cover {"dimRatio":0,"isUserOverlayColor":true,"className":"hgt-hero__bild","layout":{"type":"constrained"}} -->
<div class="wp-block-cover hgt-hero__bild"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"></div></div>
<!-- /wp:cover -->

<!-- wp:group {"className":"hgt-hero__text","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-hero__text"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Hundegesundheit & Bewegung', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Gesund in Bewegung – ein ganzes Hundeleben lang', 'hundegesundheit' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"hgt-einleitung"} -->
<p class="hgt-einleitung"><?php esc_html_e( 'Gesundheitstraining, Ernährungsberatung und Seniorenfitness für Ihren Hund: individuell geplant, verständlich erklärt und mit Freude im Alltag umgesetzt.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"angebote_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Angebote entdecken', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"kontakt_url"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Kontakt aufnehmen', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
