<?php
/**
 * Title: Leitsatz
 * Slug: hundegesundheit/zitat
 * Categories: hundegesundheit
 * Keywords: zitat, leitsatz, motto, haltung
 * Viewport Width: 1400
 * Description: Ein persönlicher Leitsatz, groß gesetzt. Bitte keine erfundenen Kundenstimmen verwenden.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Leitsatz', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt is-style-akzent hgt-zitat-abschnitt","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt is-style-akzent hgt-zitat-abschnitt"><!-- wp:quote {"className":"hgt-zitat"} -->
<blockquote class="wp-block-quote hgt-zitat"><!-- wp:paragraph -->
<p><?php esc_html_e( 'Jeder Hund bringt seine eigene Geschichte mit. Ich höre zu, schaue genau hin – und suche gemeinsam mit Ihnen den Weg, der zu Ihnen beiden passt.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></blockquote>
<!-- /wp:quote --></section>
<!-- /wp:group -->
