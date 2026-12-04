<?php
/**
 * Title: Drei Merkmale
 * Slug: hundegesundheit/merkmale
 * Categories: hundegesundheit
 * Keywords: vorteile, merkmale, stärken
 * Viewport Width: 1400
 * Description: Drei kurze Aussagen zur Arbeitsweise, z. B. direkt unter dem Einstieg.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

$hgt_merkmale = array(
	array( __( 'Individuell', 'hundegesundheit' ), __( 'Jeder Plan richtet sich nach Alter, Konstitution und Alltag Ihres Hundes.', 'hundegesundheit' ) ),
	array( __( 'Verständlich', 'hundegesundheit' ), __( 'Sie erfahren, warum eine Übung oder Futterumstellung sinnvoll ist – und wie Sie sie umsetzen.', 'hundegesundheit' ) ),
	array( __( 'Alltagstauglich', 'hundegesundheit' ), __( 'Kleine, machbare Schritte statt komplizierter Programme.', 'hundegesundheit' ) ),
);
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Merkmale', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt hgt-merkmale-abschnitt","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-merkmale-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-merkmale","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-merkmale">
<?php foreach ( $hgt_merkmale as $hgt_merkmal ) : ?>
<!-- wp:group {"className":"hgt-merkmal","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-merkmal"><!-- wp:paragraph {"className":"hgt-merkmal__titel"} -->
<p class="hgt-merkmal__titel"><?php echo esc_html( $hgt_merkmal[0] ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php echo esc_html( $hgt_merkmal[1] ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<?php endforeach; ?>
</div>
<!-- /wp:group --></section>
<!-- /wp:group -->
