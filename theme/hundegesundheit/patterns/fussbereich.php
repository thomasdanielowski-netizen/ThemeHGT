<?php
/**
 * Title: Fußbereich
 * Slug: hundegesundheit/fussbereich
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 *
 * Name und Untertitel, Kontakt (aus den Plugin-Einstellungen), Menü „Rechtliches“
 * (Kurzname „rechtliches“) und Urheberrechtshinweis mit aktuellem Jahr.
 * Einzeilige Fassung (z. B. Design „Klar Schlicht“): Tokens fuss.* blenden die Spalten aus und die
 * Zeile mit rechtlichen Links und Anmeldung ein.
 * Spalten ohne Link (z. B. keine Kontaktdaten hinterlegt) entfallen vollständig.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"hgt-fussbereich","backgroundColor":"fuss-hintergrund","textColor":"fuss-text","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull hgt-fussbereich has-fuss-text-color has-fuss-hintergrund-background-color has-text-color has-background"><!-- wp:group {"align":"wide","className":"hgt-fuss-raster","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-fuss-raster"><!-- wp:group {"className":"hgt-fuss-marke","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-fuss-marke"><!-- wp:site-title {"level":0} /-->

<!-- wp:site-tagline /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"hgt-fuss-spalte hgt-braucht-link","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-fuss-spalte hgt-braucht-link"><!-- wp:heading {"level":2,"className":"hgt-fuss-titel"} -->
<h2 class="wp-block-heading hgt-fuss-titel"><?php echo esc_html_x( 'Kontakt', 'Überschrift im Fußbereich', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-textlink","metadata":{"bindings":{"url":{"source":"hgp/kontakt","args":{"key":"telefon_link"}},"text":{"source":"hgp/kontakt","args":{"key":"telefon"}}}}} -->
<div class="wp-block-button is-style-textlink"><a class="wp-block-button__link wp-element-button"></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-textlink","metadata":{"bindings":{"url":{"source":"hgp/kontakt","args":{"key":"email_link"}},"text":{"source":"hgp/kontakt","args":{"key":"email"}}}}} -->
<div class="wp-block-button is-style-textlink"><a class="wp-block-button__link wp-element-button"></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-textlink","metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"kontakt_url"}}}}} -->
<div class="wp-block-button is-style-textlink"><a class="wp-block-button__link wp-element-button"><?php echo esc_html_x( 'Anfrageformular', 'Link im Fußbereich', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"hgt-fuss-spalte hgt-braucht-link","layout":{"type":"default"}} -->
<div class="wp-block-group hgt-fuss-spalte hgt-braucht-link"><!-- wp:heading {"level":2,"className":"hgt-fuss-titel"} -->
<h2 class="wp-block-heading hgt-fuss-titel"><?php echo esc_html_x( 'Rechtliches', 'Überschrift im Fußbereich', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:navigation {<?php echo hgt_menue_ref_attribut( 'rechtliches' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nur Ziffern aus absint. ?>"className":"hgt-nav-rechtliches","overlayMenu":"never","layout":{"type":"flex","orientation":"vertical"}} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","className":"hgt-fuss-unten","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide hgt-fuss-unten"><!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"hgt/copyright"}}}} -->
<p></p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"hgt-fuss-zeile-links","layout":{"type":"flex","flexWrap":"wrap"}} -->
<div class="wp-block-group hgt-fuss-zeile-links"><!-- wp:navigation {<?php echo hgt_menue_ref_attribut( 'rechtliches' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nur Ziffern aus absint. ?>"className":"hgt-nav-rechtliches","overlayMenu":"never","layout":{"type":"flex","orientation":"horizontal","flexWrap":"wrap"}} /-->

<!-- wp:paragraph {"className":"hgt-fuss-anmeldung"} -->
<p class="hgt-fuss-anmeldung"><a href="<?php echo esc_url( wp_login_url() ); ?>"><?php echo esc_html_x( 'Anmeldung für das Praxisteam', 'Link im Fußbereich', 'hundegesundheit' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
