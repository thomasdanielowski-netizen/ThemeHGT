<?php
/**
 * Title: Vorlage: Angebotsübersicht
 * Slug: hundegesundheit/vorlage-angebote
 * Categories: hundegesundheit-seiten
 * Inserter: no
 * Description: Inhalt der Vorlage für die Übersicht aller Angebote: Seitenkopf, Karten, Preise, Kontakt-Aufruf.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-seitenkopf-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-seitenkopf-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Überblick', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:query-title {"type":"archive","showPrefix":false,"level":1} /-->

<!-- wp:term-description {"className":"hgt-einleitung"} /-->

<!-- wp:paragraph {"className":"hgt-einleitung"} -->
<p class="hgt-einleitung"><?php esc_html_e( 'Wählen Sie ein Angebot, um mehr über Ablauf, Dauer und Preis zu erfahren.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-braucht-praxis","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-braucht-praxis"><!-- wp:hgp/angebote {"align":"wide","ueberschriftEbene":2} /--></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"hundegesundheit/preise"} /-->

<!-- wp:pattern {"slug":"hundegesundheit/kontakt-aufruf"} /-->
