<?php
/**
 * Title: Vorlage: Einzelner Kurs
 * Slug: hundegesundheit/vorlage-kurs
 * Categories: hundegesundheit-seiten
 * Inserter: no
 * Description: Inhalt der Vorlage für die Seite eines Kurses: Kopf mit Fakten und Bild, Beschreibung und Termine.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-angebot-kopf","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-angebot-kopf"><!-- wp:group {"align":"wide","className":"hgt-angebot-kopf__raster","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-angebot-kopf__raster"><!-- wp:group {"className":"hgt-angebot-kopf__text","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-angebot-kopf__text"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Kurs', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:post-title {"level":1} /-->

<!-- wp:post-excerpt {"className":"hgt-einleitung"} /-->

<!-- wp:hgp/angebot-details {"teil":"fakten","className":"hgt-angebot-kopf__fakten"} /--></div>
<!-- /wp:group -->

<!-- wp:post-featured-image {"aspectRatio":"4/3","className":"hgt-angebot-kopf__bild"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-angebot-inhalt hgt-kurs-inhalt","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-angebot-inhalt hgt-kurs-inhalt"><!-- wp:group {"className":"hgt-angebot-inhalt__text","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-angebot-inhalt__text"><!-- wp:post-content {"layout":{"type":"default"}} /-->

<!-- wp:hgp/angebot-details {"teil":"inhalt"} /--></div>
<!-- /wp:group -->

<!-- wp:hgp/kurs-termine {"className":"hgt-kurs-inhalt__termine"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"hundegesundheit/kontakt-aufruf"} /-->
