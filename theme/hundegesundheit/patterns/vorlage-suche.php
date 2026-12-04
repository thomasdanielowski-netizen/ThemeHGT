<?php
/**
 * Title: Vorlage: Suchergebnisse
 * Slug: hundegesundheit/vorlage-suche
 * Categories: hundegesundheit-seiten
 * Inserter: no
 * Description: Inhalt der Vorlage für Suchergebnisse mit Typkennzeichnung.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-seitenkopf-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-seitenkopf-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Suche', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:query-title {"type":"search","level":1} /-->

<!-- wp:search {"label":"<?php echo esc_attr__( 'Webseite durchsuchen', 'hundegesundheit' ); ?>","buttonText":"<?php echo esc_attr__( 'Suchen', 'hundegesundheit' ); ?>","className":"hgt-suche"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt"><!-- wp:query {"queryId":2,"query":{"perPage":10,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"relevance","inherit":true},"align":"wide","className":"hgt-treffer"} -->
<div class="wp-block-query alignwide hgt-treffer"><!-- wp:post-template {"className":"hgt-treffer__liste"} -->
<!-- wp:group {"className":"hgt-treffer__eintrag","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-treffer__eintrag"><!-- wp:paragraph {"className":"hgt-treffer__typ","metadata":{"bindings":{"content":{"source":"hgt/beitragstyp"}}}} -->
<p class="hgt-treffer__typ"></p>
<!-- /wp:paragraph -->

<!-- wp:post-title {"level":2,"isLink":true,"className":"hgt-treffer__titel"} /-->

<!-- wp:post-excerpt {"excerptLength":30,"className":"hgt-treffer__text"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template -->

<!-- wp:query-pagination {"layout":{"type":"flex","justifyContent":"center"}} -->
<!-- wp:query-pagination-previous {"label":"<?php echo esc_attr__( 'Vorherige', 'hundegesundheit' ); ?>"} /-->

<!-- wp:query-pagination-numbers /-->

<!-- wp:query-pagination-next {"label":"<?php echo esc_attr__( 'Nächste', 'hundegesundheit' ); ?>"} /-->
<!-- /wp:query-pagination -->

<!-- wp:query-no-results -->
<!-- wp:paragraph {"className":"hgt-einleitung"} -->
<p class="hgt-einleitung"><?php esc_html_e( 'Zu Ihrer Suche wurde leider nichts gefunden. Versuchen Sie einen anderen Begriff oder nehmen Sie direkt Kontakt auf.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"kontakt_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Kontakt aufnehmen', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- /wp:query-no-results --></div>
<!-- /wp:query --></section>
<!-- /wp:group -->
