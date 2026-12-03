<?php
/**
 * Title: Angebote als Karten
 * Slug: hundegesundheit/angebote
 * Categories: hundegesundheit
 * Keywords: angebote, leistungen, preise, karten
 * Viewport Width: 1400
 * Description: Abschnittskopf und die aktiven Angebote aus dem Plugin „Hundegesundheit Praxis“. Ohne Plugin oder ohne veröffentlichte Angebote wird der Abschnitt nicht angezeigt.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Angebote', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt hgt-braucht-praxis","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-braucht-praxis"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Angebote', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Was Ihrem Hund guttut', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Von der ersten Bewegungseinschätzung bis zum passenden Futterplan – wählen Sie das Angebot, das zu Ihrem Hund und Ihrem Alltag passt.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:hgp/angebote {"align":"wide"} /-->

<!-- wp:buttons {"align":"wide","className":"hgt-abschnitt__aktion"} -->
<div class="wp-block-buttons alignwide hgt-abschnitt__aktion"><!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"angebote_url"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Alle Angebote im Überblick', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->
