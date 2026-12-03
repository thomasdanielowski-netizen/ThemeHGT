<?php
/**
 * Title: Vorlage: Kursübersicht
 * Slug: hundegesundheit/vorlage-kurse
 * Categories: hundegesundheit-seiten
 * Inserter: no
 * Description: Inhalt der Vorlage für die Übersicht aller Kurse mit kommenden Terminen.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-seitenkopf-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-seitenkopf-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Termine', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:query-title {"type":"archive","showPrefix":false,"level":1} /-->

<!-- wp:paragraph {"className":"hgt-einleitung"} -->
<p class="hgt-einleitung"><?php esc_html_e( 'Kurse und Workshops mit festen Terminen. Eine Anfrage ist noch keine verbindliche Anmeldung.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"hgt-abschnitt hgt-braucht-praxis","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-braucht-praxis"><!-- wp:hgp/kurse {"align":"wide","ueberschriftEbene":2,"leerHinweis":"<?php echo esc_attr__( 'Derzeit sind keine Termine geplant. Fragen Sie gern nach – neue Termine werden hier veröffentlicht.', 'hundegesundheit' ); ?>"} /--></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"hundegesundheit/kontakt-aufruf"} /-->
