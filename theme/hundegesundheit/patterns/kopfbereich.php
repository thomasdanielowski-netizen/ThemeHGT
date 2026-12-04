<?php
/**
 * Title: Kopfbereich
 * Slug: hundegesundheit/kopfbereich
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 *
 * Name bzw. Logo, Hauptmenü (Kurzname „hauptmenue“) und Anfrage-Schaltfläche.
 * Die Schaltfläche führt zur im Plugin hinterlegten Kontaktseite und entfällt, wenn keine existiert.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"hgt-kopfbereich","backgroundColor":"kopf-hintergrund","textColor":"kopf-text","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull hgt-kopfbereich has-kopf-text-color has-kopf-hintergrund-background-color has-text-color has-background"><!-- wp:group {"align":"wide","className":"hgt-kopfzeile","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide hgt-kopfzeile"><!-- wp:group {"className":"hgt-marke","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group hgt-marke"><!-- wp:site-logo {"width":52,"shouldSyncIcon":false} /-->

<!-- wp:site-title {"level":0} /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"hgt-kopfzeile__rechts","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"right"}} -->
<div class="wp-block-group hgt-kopfzeile__rechts"><!-- wp:navigation {<?php echo hgt_menue_ref_attribut( 'hauptmenue' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nur Ziffern aus absint. ?>"className":"hgt-nav-haupt","submenuVisibility":"click","overlayBackgroundColor":"hintergrund","overlayTextColor":"ueberschrift","layout":{"type":"flex","justifyContent":"right"}} /-->

<!-- wp:buttons {"className":"hgt-kopfzeile__aktion"} -->
<div class="wp-block-buttons hgt-kopfzeile__aktion"><!-- wp:button {"className":"hgt-schaltflaeche-klein","metadata":{"bindings":{"url":{"source":"hgp/seiten","args":{"key":"kontakt_url"}}}}} -->
<div class="wp-block-button hgt-schaltflaeche-klein"><a class="wp-block-button__link wp-element-button"><?php echo esc_html_x( 'Anfrage stellen', 'Schaltfläche im Kopfbereich', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
