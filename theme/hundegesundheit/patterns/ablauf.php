<?php
/**
 * Title: Ablauf in drei Schritten
 * Slug: hundegesundheit/ablauf
 * Categories: hundegesundheit
 * Keywords: ablauf, schritte, so funktioniert es
 * Viewport Width: 1400
 * Description: Abschnittskopf und drei nummerierte Schritte. Die Nummern entstehen automatisch.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

$hgt_schritte = array(
	array( __( 'Kennenlernen', 'hundegesundheit' ), __( 'Im ersten Gespräch erzählen Sie mir von Ihrem Hund, seinem Alltag und Ihren Zielen.', 'hundegesundheit' ) ),
	array( __( 'Einschätzen und planen', 'hundegesundheit' ), __( 'Gemeinsam schauen wir auf Bewegung, Fütterung und Gewohnheiten. Daraus entsteht ein Plan, der zu Ihnen beiden passt.', 'hundegesundheit' ) ),
	array( __( 'Umsetzen und begleiten', 'hundegesundheit' ), __( 'Sie erhalten klare Anleitungen für zu Hause. Auf Wunsch begleite ich Sie bei den nächsten Schritten.', 'hundegesundheit' ) ),
);
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Ablauf', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'So arbeiten wir zusammen', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'In drei Schritten zum passenden Plan', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","className":"hgt-schritte","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-schritte">
<?php foreach ( $hgt_schritte as $hgt_schritt ) : ?>
<!-- wp:group {"className":"hgt-schritt","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-schritt"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html( $hgt_schritt[0] ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html( $hgt_schritt[1] ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<?php endforeach; ?>
</div>
<!-- /wp:group --></section>
<!-- /wp:group -->
