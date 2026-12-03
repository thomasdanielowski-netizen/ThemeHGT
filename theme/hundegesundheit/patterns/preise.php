<?php
/**
 * Title: Preise im Überblick
 * Slug: hundegesundheit/preise
 * Categories: hundegesundheit
 * Keywords: preise, kosten, tabelle, dauer
 * Viewport Width: 1400
 * Description: Tabelle aller aktiven Angebote mit Dauer und Preis. Ohne Plugin oder ohne Angebote mit Preis oder Dauer wird der Abschnitt nicht angezeigt.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Preise', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt is-style-flaeche hgt-preise-abschnitt hgt-braucht-praxis","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt is-style-flaeche hgt-preise-abschnitt hgt-braucht-praxis"><!-- wp:group {"align":"wide","className":"hgt-preise-raster","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-preise-raster"><!-- wp:group {"className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Preise', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Dauer und Preise im Überblick', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Alle Angaben auf einen Blick. Fragen Sie gern nach, wenn Sie unsicher sind, welches Angebot passt.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:hgp/preisuebersicht /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
