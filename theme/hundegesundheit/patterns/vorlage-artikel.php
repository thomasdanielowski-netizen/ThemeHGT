<?php
/**
 * Title: Vorlage: Einzelner Artikel
 * Slug: hundegesundheit/vorlage-artikel
 * Categories: hundegesundheit-seiten
 * Inserter: no
 * Description: Inhalt der Vorlage für einen Artikel: Kopf, Bild, Text in Lesebreite, passende Angebote, Kontakt-Aufruf.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"article","align":"full","className":"hgt-artikel-seite","layout":{"type":"constrained"}} -->
<article class="wp-block-group alignfull hgt-artikel-seite"><!-- wp:group {"align":"full","className":"hgt-abschnitt hgt-seitenkopf-abschnitt","layout":{"type":"constrained","contentSize":"46rem"}} -->
<div class="wp-block-group alignfull hgt-abschnitt hgt-seitenkopf-abschnitt"><!-- wp:group {"className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-kopf"><!-- wp:post-terms {"term":"category","className":"hgt-dachzeile"} /-->

<!-- wp:post-title {"level":1} /-->

<!-- wp:post-date {"className":"hgt-artikel-seite__datum"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"hgt-abschnitt hgt-artikel-seite__inhalt","layout":{"type":"constrained","contentSize":"46rem"}} -->
<div class="wp-block-group alignfull hgt-abschnitt hgt-artikel-seite__inhalt"><!-- wp:post-featured-image {"aspectRatio":"16/9","className":"hgt-artikel-seite__bild"} /-->

<!-- wp:post-content {"layout":{"type":"default"}} /--></div>
<!-- /wp:group --></article>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt is-style-flaeche hgt-braucht-praxis","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt is-style-flaeche hgt-braucht-praxis"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Passende Angebote', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Unterstützung für Ihren Hund', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:hgp/angebote {"auswahl":"passend","align":"wide"} /--></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"hundegesundheit/kontakt-aufruf"} /-->
