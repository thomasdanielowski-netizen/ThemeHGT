<?php
/**
 * Title: Fehlerseite (nicht gefunden)
 * Slug: hundegesundheit/fehlerseite
 * Categories: hundegesundheit
 * Inserter: no
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt"><!-- wp:group {"className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Seite nicht gefunden', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Diese Seite gibt es leider nicht (mehr).', 'hundegesundheit' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"hgt-einleitung"} -->
<p class="hgt-einleitung"><?php esc_html_e( 'Vielleicht hilft Ihnen die Suche weiter – oder Sie nehmen direkt Kontakt auf.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:search {"label":"<?php echo esc_attr__( 'Webseite durchsuchen', 'hundegesundheit' ); ?>","buttonText":"<?php echo esc_attr__( 'Suchen', 'hundegesundheit' ); ?>"} /-->

<!-- wp:buttons {"className":"hgt-abschnitt__aktion"} -->
<div class="wp-block-buttons hgt-abschnitt__aktion"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"angebote_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Zu den Angeboten', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"kontakt_url"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Kontakt aufnehmen', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->
