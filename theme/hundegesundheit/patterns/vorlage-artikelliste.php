<?php
/**
 * Title: Vorlage: Artikelliste
 * Slug: hundegesundheit/vorlage-artikelliste
 * Categories: hundegesundheit-seiten
 * Inserter: no
 * Description: Inhalt der Vorlagen für Beitragsübersicht und Archive (Kategorie, Schlagwort, Datum).
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-seitenkopf-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-seitenkopf-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Wissen', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:query-title {"type":"archive","showPrefix":false,"level":1} /-->

<!-- wp:term-description {"className":"hgt-einleitung"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt"><!-- wp:query {"queryId":5,"query":{"perPage":12,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":true},"align":"wide","className":"hgt-artikel"} -->
<div class="wp-block-query alignwide hgt-artikel"><!-- wp:post-template {"className":"hgt-artikel__liste","layout":{"type":"grid","columnCount":3}} -->
<!-- wp:group {"className":"hgt-artikel__karte","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-artikel__karte"><!-- wp:post-featured-image {"aspectRatio":"3/2","sizeSlug":"medium_large","className":"hgt-artikel__bild"} /-->

<!-- wp:group {"className":"hgt-artikel__inhalt","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-artikel__inhalt"><!-- wp:post-terms {"term":"category","className":"hgt-artikel__kategorie"} /-->

<!-- wp:post-title {"level":2,"isLink":true,"className":"hgt-artikel__titel"} /-->

<!-- wp:post-excerpt {"excerptLength":22,"className":"hgt-artikel__text"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- /wp:post-template -->

<!-- wp:query-pagination {"layout":{"type":"flex","justifyContent":"center"}} -->
<!-- wp:query-pagination-previous {"label":"<?php echo esc_attr__( 'Neuere', 'hundegesundheit' ); ?>"} /-->

<!-- wp:query-pagination-numbers /-->

<!-- wp:query-pagination-next {"label":"<?php echo esc_attr__( 'Ältere', 'hundegesundheit' ); ?>"} /-->
<!-- /wp:query-pagination -->

<!-- wp:query-no-results -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Hier gibt es noch keine Artikel.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group -->
