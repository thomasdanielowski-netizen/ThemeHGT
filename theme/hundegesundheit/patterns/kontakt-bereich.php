<?php
/**
 * Title: Kontaktbereich mit Formular
 * Slug: hundegesundheit/kontakt-bereich
 * Categories: hundegesundheit
 * Keywords: kontakt, formular, anfrage, telefon, e-mail
 * Viewport Width: 1400
 * Description: Anfrageformular und direkte Kontaktwege nebeneinander. Ohne Plugin entfällt der Bereich.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Kontaktbereich', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt"><!-- wp:group {"align":"wide","className":"hgt-kontakt","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kontakt"><!-- wp:group {"className":"hgt-kontakt__formular hgt-braucht-praxis","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-kontakt__formular hgt-braucht-praxis"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Anfrage stellen', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:hgp/anfrageformular /--></div>
<!-- /wp:group -->

<!-- wp:group {"tagName":"aside","className":"hgt-kontakt__direkt hgt-braucht-praxis","layout":{"type":"default"}} -->
<aside class="wp-block-group hgt-kontakt__direkt hgt-braucht-praxis"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Direkter Kontakt', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:hgp/kontaktdaten /-->

<!-- wp:hgp/einsatzgebiet /--></aside>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
