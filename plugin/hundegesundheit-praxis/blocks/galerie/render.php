<?php
/**
 * Ausgabe „Galerie“.
 *
 * Ohne JavaScript ist jedes Bild ein Link auf die Originaldatei und alle Bilder bleiben sichtbar.
 * Mit JavaScript: Filter nach Bildkategorien und große Bildansicht (natives <dialog>).
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 * @var WP_Block             $block      Blockinstanz.
 */

use Hundegesundheit\Praxis\Angebot_Typ;
use Hundegesundheit\Praxis\Bloecke;
use Hundegesundheit\Praxis\Galerie_Typ;

defined( 'ABSPATH' ) || exit;

$hgp_galerie = Galerie_Typ::aktuelle_im_editor( (int) ( $block->context['postId'] ?? 0 ) );
if ( ! $hgp_galerie ) {
	$hgp_galerie = Galerie_Typ::galerie( (int) ( $attributes['galerie'] ?? 0 ) );
}
$hgp_bilder = $hgp_galerie ? Galerie_Typ::bilder( $hgp_galerie ) : array();
$hgp_anzahl = max( 0, (int) ( $attributes['anzahl'] ?? 0 ) );
if ( $hgp_anzahl ) {
	$hgp_bilder = array_slice( $hgp_bilder, 0, $hgp_anzahl );
}
if ( ! $hgp_bilder ) {
	Bloecke::redaktionshinweis( __( 'Diese Galerie enthält noch keine Bilder oder ist nicht veröffentlicht (Menü „Galerien“).', 'hundegesundheit-praxis' ) );
	return;
}

$hgp_layout = (string) ( $attributes['layout'] ?? '' );
if ( ! in_array( $hgp_layout, Galerie_Typ::LAYOUTS, true ) ) {
	$hgp_layout = (string) get_post_meta( $hgp_galerie, 'hgp_layout', true );
	$hgp_layout = in_array( $hgp_layout, Galerie_Typ::LAYOUTS, true ) ? $hgp_layout : 'natuerlich';
}
$hgp_unterschriften = (bool) ( $attributes['unterschriften'] ?? true );
$hgp_beschnitten    = in_array( $hgp_layout, array( 'raster', 'mosaik', 'haupt' ), true );

// Kategorien, die tatsächlich vorkommen (für den Filter).
$hgp_kategorien = array();
foreach ( $hgp_bilder as $hgp_bild ) {
	foreach ( $hgp_bild['kategorien'] as $hgp_begriff ) {
		$hgp_kategorien[ $hgp_begriff->slug ] = $hgp_begriff->name;
	}
}
asort( $hgp_kategorien, SORT_LOCALE_STRING );
$hgp_mit_filter = ! empty( $attributes['filter'] ) && count( $hgp_kategorien ) > 1;
$hgp_kennung    = wp_unique_id( 'hgp-galerie-' );
// Texte für das Skript als Datenattribut (Inhalte von Blöcken durchlaufen die Typografie-Filter).
$hgp_texte    = wp_json_encode(
	array(
		/* translators: 1: aktuelles Bild, 2: Anzahl */
		'zaehler' => __( 'Bild %1$d von %2$d', 'hundegesundheit-praxis' ),
		/* translators: %d: Anzahl sichtbarer Bilder */
		'status'  => __( '%d Bilder angezeigt', 'hundegesundheit-praxis' ),
	)
);
$hgp_groessen = array(
	'natuerlich' => '(min-width: 75rem) 24rem, (min-width: 48rem) 45vw, 100vw',
	'raster'     => '(min-width: 75rem) 18rem, (min-width: 48rem) 30vw, 50vw',
	'reihe'      => '(min-width: 48rem) 28rem, 80vw',
	'haupt'      => '(min-width: 75rem) 18rem, 33vw',
	'mosaik'     => '(min-width: 75rem) 18rem, 50vw',
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-galerie hgp-galerie--' . $hgp_layout . ' hgp-ausgabe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?> data-hgp-galerie data-hgp-texte="<?php echo esc_attr( (string) $hgp_texte ); ?>">
	<?php if ( $hgp_mit_filter ) : ?>
		<div class="hgp-galerie__filter" role="group" aria-label="<?php esc_attr_e( 'Bilder filtern', 'hundegesundheit-praxis' ); ?>" hidden>
			<button type="button" class="hgp-galerie__filterknopf" aria-pressed="true" data-hgp-kategorie=""><?php esc_html_e( 'Alle', 'hundegesundheit-praxis' ); ?></button>
			<?php foreach ( $hgp_kategorien as $hgp_slug => $hgp_name ) : ?>
				<button type="button" class="hgp-galerie__filterknopf" aria-pressed="false" data-hgp-kategorie="<?php echo esc_attr( $hgp_slug ); ?>"><?php echo esc_html( $hgp_name ); ?></button>
			<?php endforeach; ?>
		</div>
		<p class="hgp-unsichtbar" aria-live="polite" data-hgp-status></p>
	<?php endif; ?>

	<ul class="hgp-galerie__liste" role="list">
		<?php
		foreach ( $hgp_bilder as $hgp_nr => $hgp_bild ) :
			$hgp_id      = (int) $hgp_bild['id'];
			$hgp_gross   = wp_get_attachment_image_src( $hgp_id, 'full' );
			$hgp_srcset  = (string) wp_get_attachment_image_srcset( $hgp_id, 'full' );
			$hgp_slugs   = implode( ' ', wp_list_pluck( $hgp_bild['kategorien'], 'slug' ) );
			$hgp_groesse = ( 'haupt' === $hgp_layout && 0 === $hgp_nr ) || ( 'mosaik' === $hgp_layout && 0 === $hgp_nr ) ? 'large' : 'medium_large';
			$hgp_attr    = array(
				'sizes'   => ( 'haupt' === $hgp_layout && 0 === $hgp_nr ) ? '(min-width: 75rem) 72rem, 100vw' : $hgp_groessen[ $hgp_layout ],
				'loading' => 'lazy',
			);
			if ( $hgp_beschnitten ) {
				$hgp_attr['style'] = 'object-position:' . Angebot_Typ::fokus_css( $hgp_id );
			}
			?>
			<li class="hgp-galerie__eintrag" data-hgp-kategorien="<?php echo esc_attr( $hgp_slugs ); ?>">
				<figure class="hgp-galerie__bild">
					<a class="hgp-galerie__link" href="<?php echo esc_url( $hgp_gross ? $hgp_gross[0] : '' ); ?>" data-hgp-srcset="<?php echo esc_attr( $hgp_srcset ); ?>" data-hgp-breite="<?php echo esc_attr( $hgp_gross ? (string) $hgp_gross[1] : '' ); ?>" data-hgp-hoehe="<?php echo esc_attr( $hgp_gross ? (string) $hgp_gross[2] : '' ); ?>">
						<?php echo wp_get_attachment_image( $hgp_id, $hgp_groesse, false, $hgp_attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?>
						<span class="hgp-unsichtbar"><?php esc_html_e( '(große Ansicht öffnen)', 'hundegesundheit-praxis' ); ?></span>
					</a>
					<?php if ( $hgp_unterschriften && '' !== $hgp_bild['unterschrift'] ) : ?>
						<figcaption class="hgp-galerie__unterschrift"><?php echo esc_html( $hgp_bild['unterschrift'] ); ?></figcaption>
					<?php endif; ?>
				</figure>
			</li>
		<?php endforeach; ?>
	</ul>

	<dialog class="hgp-lightbox" id="<?php echo esc_attr( $hgp_kennung ); ?>-ansicht" aria-label="<?php esc_attr_e( 'Große Bildansicht', 'hundegesundheit-praxis' ); ?>">
		<div class="hgp-lightbox__rahmen">
			<p class="hgp-lightbox__zaehler" aria-live="polite" data-hgp-zaehler></p>
			<button type="button" class="hgp-lightbox__knopf hgp-lightbox__schliessen" data-hgp-aktion="schliessen"><span aria-hidden="true">×</span><span class="hgp-unsichtbar"><?php esc_html_e( 'Große Bildansicht schließen', 'hundegesundheit-praxis' ); ?></span></button>
			<figure class="hgp-lightbox__figur">
				<img class="hgp-lightbox__img" alt="" data-hgp-bild>
				<figcaption class="hgp-lightbox__unterschrift" data-hgp-unterschrift></figcaption>
			</figure>
			<button type="button" class="hgp-lightbox__knopf hgp-lightbox__zurueck" data-hgp-aktion="zurueck"><span aria-hidden="true">‹</span><span class="hgp-unsichtbar"><?php esc_html_e( 'Vorheriges Bild', 'hundegesundheit-praxis' ); ?></span></button>
			<button type="button" class="hgp-lightbox__knopf hgp-lightbox__weiter" data-hgp-aktion="weiter"><span aria-hidden="true">›</span><span class="hgp-unsichtbar"><?php esc_html_e( 'Nächstes Bild', 'hundegesundheit-praxis' ); ?></span></button>
		</div>
	</dialog>
</div>
