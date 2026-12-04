<?php
/**
 * Title: Über mich – Bild und Text
 * Slug: hundegesundheit/ueber-mich
 * Categories: hundegesundheit
 * Keywords: über mich, vorstellung, team, person
 * Viewport Width: 1400
 * Description: Persönliche Vorstellung mit Hochformat-Foto. Ergänzen Sie Ihren Werdegang mit eigenen, zutreffenden Angaben.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Über mich', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt is-style-flaeche","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt is-style-flaeche"><!-- wp:group {"align":"wide","className":"hgt-ueber","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-ueber"><!-- wp:cover {"dimRatio":0,"isUserOverlayColor":true,"className":"hgt-ueber__bild","layout":{"type":"constrained"}} -->
<div class="wp-block-cover hgt-ueber__bild"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"></div></div>
<!-- /wp:cover -->

<!-- wp:group {"className":"hgt-ueber__text","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-ueber__text"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Über mich', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Mit Ruhe, Wissen und viel Gefühl für Hunde', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Hunde zeigen uns jeden Tag, was ihnen guttut – wenn wir genau hinsehen. In meiner Arbeit verbinde ich Bewegung, Ernährung und Achtsamkeit zu einem Plan, der zu Ihrem Hund passt.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Ich nehme mir Zeit für Ihre Fragen und begleite Sie Schritt für Schritt – vom ersten Kennenlernen bis zu dem Moment, in dem die neuen Routinen ganz selbstverständlich zum Alltag gehören.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Mehr über mich', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
