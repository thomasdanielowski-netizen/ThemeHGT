<?php
/**
 * Title: Artikel als Karten
 * Slug: hundegesundheit/artikel-raster
 * Categories: hundegesundheit
 * Inserter: no
 * Description: Die neuesten Beiträge als Karten (Bild, Kategorie, Titel, Auszug).
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:query {"queryId":4,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"align":"wide","className":"hgt-artikel"} -->
<div class="wp-block-query alignwide hgt-artikel"><!-- wp:post-template {"className":"hgt-artikel__liste","layout":{"type":"grid","columnCount":3}} -->
<!-- wp:group {"className":"hgt-artikel__karte","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-artikel__karte"><!-- wp:post-featured-image {"aspectRatio":"3/2","sizeSlug":"medium_large","className":"hgt-artikel__bild"} /-->

<!-- wp:group {"className":"hgt-artikel__inhalt","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-artikel__inhalt"><!-- wp:post-terms {"term":"category","className":"hgt-artikel__kategorie"} /-->

<!-- wp:post-title {"level":3,"isLink":true,"className":"hgt-artikel__titel"} /-->

<!-- wp:post-excerpt {"excerptLength":22,"className":"hgt-artikel__text"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
