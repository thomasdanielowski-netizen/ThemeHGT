<?php
/**
 * Title: Neues aus dem Wissensbereich
 * Slug: hundegesundheit/wissen-teaser
 * Categories: hundegesundheit
 * Keywords: wissen, artikel, ratgeber, blog
 * Viewport Width: 1400
 * Description: Die drei neuesten Artikel. Der Abschnitt erscheint erst, wenn ein echter Artikel veröffentlicht ist.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Wissen', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt hgt-wissen-abschnitt","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-wissen-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Wissen', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Gut zu wissen', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"hundegesundheit/artikel-raster"} /-->

<!-- wp:buttons {"align":"wide","className":"hgt-abschnitt__aktion"} -->
<div class="wp-block-buttons alignwide hgt-abschnitt__aktion"><!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"wissen_url"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Alle Artikel', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->
