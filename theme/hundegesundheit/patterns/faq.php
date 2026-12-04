<?php
/**
 * Title: Häufige Fragen
 * Slug: hundegesundheit/faq
 * Categories: hundegesundheit
 * Keywords: faq, fragen, antworten, aufklappen
 * Viewport Width: 1400
 * Description: Fragen und Antworten zum Aufklappen. Funktioniert ohne JavaScript und mit Tastatur.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;

$hgt_fragen = array(
	array( __( 'Ist meine Anfrage verbindlich?', 'hundegesundheit' ), __( 'Nein. Ihre Anfrage ist unverbindlich. Wir klären gemeinsam, ob und wie es weitergeht.', 'hundegesundheit' ) ),
	array( __( 'Wie schnell erhalte ich eine Antwort?', 'hundegesundheit' ), __( 'So bald wie möglich. Wenn es eilt, rufen Sie am besten an.', 'hundegesundheit' ) ),
	array( __( 'Was sollte ich vorbereiten?', 'hundegesundheit' ), __( 'Notieren Sie kurz, was Ihnen an Ihrem Hund aufgefallen ist und welche Fragen Sie haben. Unterlagen von Ihrer Tierarztpraxis können hilfreich sein.', 'hundegesundheit' ) ),
);
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Häufige Fragen', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt hgt-faq-abschnitt","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-faq-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-faq","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-faq"><!-- wp:group {"className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Gut zu wissen', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Häufige Fragen', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"hgt-faq__liste","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-faq__liste">
<?php
foreach ( $hgt_fragen as $hgt_frage ) :
	?>
	<!-- wp:details -->
<details class="wp-block-details"><summary><?php echo esc_html( $hgt_frage[0] ); ?></summary><!-- wp:paragraph -->
<p><?php echo esc_html( $hgt_frage[1] ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
