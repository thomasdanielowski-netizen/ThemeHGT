<?php
/**
 * Title: Galerieausschnitt (Bild-Mosaik)
 * Slug: hundegesundheit/galerie-ausschnitt
 * Categories: hundegesundheit, gallery
 * Keywords: galerie, bilder, fotos, mosaik, einblicke
 * Viewport Width: 1400
 * Description: Fünf Bilder in einem Mosaik mit Verweis zur Galerie. Ohne Bilder wird der Abschnitt nicht angezeigt.
 *
 * @package Hundegesundheit\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo esc_attr__( 'Galerieausschnitt', 'hundegesundheit' ); ?>"},"align":"full","className":"hgt-abschnitt is-style-flaeche hgt-braucht-bild","templateLock":"contentOnly","layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull hgt-abschnitt is-style-flaeche hgt-braucht-bild"><!-- wp:group {"align":"wide","className":"hgt-kopf","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-kopf"><!-- wp:paragraph {"className":"hgt-dachzeile"} -->
<p class="hgt-dachzeile"><?php esc_html_e( 'Einblicke', 'hundegesundheit' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Momente aus dem Hundealltag', 'hundegesundheit' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","className":"hgt-mosaik","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide hgt-mosaik">
<?php for ( $hgt_i = 0; $hgt_i < 5; $hgt_i++ ) : ?>
<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img alt=""/></figure>
<!-- /wp:image -->
<?php endfor; ?>
</div>
<!-- /wp:group -->

<!-- wp:buttons {"align":"wide","className":"hgt-abschnitt__aktion"} -->
<div class="wp-block-buttons alignwide hgt-abschnitt__aktion"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Zur Galerie', 'hundegesundheit' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->
