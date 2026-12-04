<?php
/**
 * Title: Kontakt-Aufruf
 * Slug: hundegesundheit/kontakt-aufruf
 * Categories: hundegesundheit, call-to-action
 * Keywords: kontakt, anfrage, telefon, e-mail
 * Viewport Width: 1400
 * Description: Auffälliger Abschluss mit Anfrage-Schaltfläche, Telefon und E-Mail aus den Plugin-Einstellungen. Nicht hinterlegte Kontaktwege entfallen.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Kontakt-Aufruf', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt hgt-cta is-style-kontrast hgt-braucht-link","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt hgt-cta is-style-kontrast hgt-braucht-link"><!-- wp:group {"align":"wide","className":"hgt-cta__inhalt","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-cta__inhalt"><!-- wp:group {"className":"hgt-cta__text","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-cta__text"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Sie möchten mehr erfahren?', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Erzählen Sie mir von Ihrem Hund. Ich melde mich so bald wie möglich bei Ihnen.', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"kontakt_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Anfrage stellen', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"hgp/kontakt","args":{"key":"telefon_link"}},"text":{"source":"hgp/kontakt","args":{"key":"telefon"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"hgp/kontakt","args":{"key":"email_link"}},"text":{"source":"hgp/kontakt","args":{"key":"email"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
