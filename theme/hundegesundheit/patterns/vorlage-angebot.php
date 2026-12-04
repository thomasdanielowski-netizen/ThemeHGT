<?php
/**
 * Title: Vorlage: Einzelnes Angebot
 * Slug: hundegesundheit/vorlage-angebot
 * Categories: hundegesundheit-seiten
 * Inserter: no
 * Description: Inhalt der Vorlage für die Seite eines Angebots. Kopf mit Fakten und Bild, Inhalt mit Ablauf und Leistungsumfang, weitere Angebote, Kontakt-Aufruf.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-angebot-kopf","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-angebot-kopf"><!-- wp:group {"align":"wide","className":"hgt-angebot-kopf__raster","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-angebot-kopf__raster"><!-- wp:group {"className":"hgt-angebot-kopf__text","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-angebot-kopf__text"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Angebot', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:post-title {"level":1} /-->

<!-- wp:post-excerpt {"className":"hgt-einleitung"} /-->

<!-- wp:hgp/angebot-details {"teil":"fakten","className":"hgt-angebot-kopf__fakten"} /-->

<!-- wp:hgp/angebot-details {"teil":"anfrage","className":"hgt-angebot-kopf__anfrage"} /--></div>
<!-- /wp:group -->

<!-- wp:post-featured-image {"aspectRatio":"4/3","className":"hgt-angebot-kopf__bild"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-angebot-inhalt-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-angebot-inhalt-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-angebot-inhalt","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-angebot-inhalt"><!-- wp:post-content {"className":"hgt-angebot-inhalt__text","layout":{"type":"default"}} /-->

<!-- wp:hgp/angebot-details {"teil":"inhalt","className":"hgt-angebot-inhalt__details"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt is-style-flaeche hgt-braucht-praxis","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt is-style-flaeche hgt-braucht-praxis"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Angebote', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Das könnte Sie auch interessieren', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:hgp/angebote {"anzahl":3,"ohneAktuelles":true,"align":"wide"} /--></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-braucht-praxis","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-braucht-praxis"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Wissen', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Zum Weiterlesen', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:hgp/passende-artikel {"align":"wide"} /--></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"hundegesundheit/kontakt-aufruf"} /-->
