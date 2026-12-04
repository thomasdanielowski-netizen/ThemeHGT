<?php
/**
 * Ausgabe des Blocks „Angebote“ (Karten).
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 * @var WP_Block             $block      Blockinstanz.
 */

use Hundegesundheit\Praxis\Angebot_Typ;

defined( 'ABSPATH' ) || exit;

$hgp_anzahl = max( 0, (int) ( $attributes['anzahl'] ?? 0 ) );
$hgp_ebene  = in_array( (int) ( $attributes['ueberschriftEbene'] ?? 3 ), array( 2, 3, 4 ), true ) ? (int) $attributes['ueberschriftEbene'] : 3;
// Bilder: „design“ folgt dem Design (Token karte.bild-anzeige), „anzeigen“ setzt sich darüber hinweg,
// „ausblenden“ gibt keine Bilder aus. Ältere Blöcke mit bilderZeigen = false gelten als „ausblenden“.
$hgp_bildwahl = in_array( $attributes['bilder'] ?? '', array( 'design', 'anzeigen', 'ausblenden' ), true ) ? $attributes['bilder'] : 'design';
if ( 'design' === $hgp_bildwahl && false === ( $attributes['bilderZeigen'] ?? true ) ) {
	$hgp_bildwahl = 'ausblenden';
}
$hgp_bilder = 'ausblenden' !== $hgp_bildwahl;

$hgp_abfrage = array(
	'post_type'           => Angebot_Typ::TYP,
	'post_status'         => 'publish',
	'posts_per_page'      => $hgp_anzahl > 0 ? $hgp_anzahl : 50,
	'orderby'             => array(
		'menu_order' => 'ASC',
		'title'      => 'ASC',
	),
	'no_found_rows'       => true,
	'ignore_sticky_posts' => true,
);
if ( ! empty( $attributes['bereich'] ) ) {
	$hgp_abfrage['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- kleine Datenmenge.
		array(
			'taxonomy' => Angebot_Typ::BEREICH,
			'terms'    => array( (int) $attributes['bereich'] ),
		),
	);
}
// „passend“: nur die Angebote, auf die der aktuelle Artikel verweist.
if ( 'passend' === ( $attributes['auswahl'] ?? 'alle' ) ) {
	$hgp_passend = \Hundegesundheit\Praxis\Wissen::passende_angebote( (int) ( $block->context['postId'] ?? get_the_ID() ) );
	if ( ! $hgp_passend ) {
		return;
	}
	$hgp_abfrage['post__in'] = $hgp_passend;
	$hgp_abfrage['orderby']  = 'post__in';
}
if ( ! empty( $attributes['ohneAktuelles'] ) ) {
	$hgp_aktuell = (int) ( $block->context['postId'] ?? get_the_ID() );
	if ( $hgp_aktuell ) {
		$hgp_abfrage['post__not_in'] = array( $hgp_aktuell ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- ein einzelner Eintrag.
	}
}
$hgp_angebote = get_posts( $hgp_abfrage );

if ( ! $hgp_angebote ) {
	// Besucher sehen nichts; das Theme blendet dann den ganzen Abschnitt aus.
	if ( current_user_can( 'edit_posts' ) ) {
		printf(
			'<div %1$s><p class="hgp-hinweis-redaktion" role="note">%2$s <a href="%3$s">%4$s</a></p></div>',
			get_block_wrapper_attributes( array( 'class' => 'hgp-angebote-leer' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped.
			esc_html__( 'Nur für Sie sichtbar: Es sind noch keine Angebote veröffentlicht.', 'hundegesundheit-praxis' ),
			esc_url( admin_url( 'post-new.php?post_type=' . Angebot_Typ::TYP ) ),
			esc_html__( 'Angebot anlegen', 'hundegesundheit-praxis' )
		);
	}
	return;
}

$hgp_groessen = '(min-width: 75rem) 24rem, (min-width: 48rem) 45vw, 100vw';
?>
<ul <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-angebote hgp-ausgabe' . ( 'anzeigen' === $hgp_bildwahl ? ' hgp-angebote--mit-bildern' : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?> role="list">
	<?php
	foreach ( $hgp_angebote as $hgp_angebot ) :
		$hgp_id    = (int) $hgp_angebot->ID;
		$hgp_bild  = $hgp_bilder ? (int) get_post_thumbnail_id( $hgp_id ) : 0;
		$hgp_dauer = trim( (string) get_post_meta( $hgp_id, 'hgp_dauer', true ) );
		$hgp_preis = Angebot_Typ::preis_text( $hgp_id );
		$hgp_text  = has_excerpt( $hgp_id ) ? get_the_excerpt( $hgp_angebot ) : '';
		?>
		<li class="hgp-angebot-karte<?php echo $hgp_bild ? ' hat-bild' : ''; ?>">
			<?php if ( $hgp_bild ) : ?>
				<figure class="hgp-angebot-karte__bild">
					<?php
					echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped.
						$hgp_bild,
						'medium_large',
						false,
						array(
							'sizes' => $hgp_groessen,
							'style' => 'object-position:' . Angebot_Typ::fokus_css( $hgp_bild ),
						)
					);
					?>
				</figure>
			<?php endif; ?>
			<div class="hgp-angebot-karte__inhalt">
				<?php
				printf(
					'<h%1$d class="hgp-angebot-karte__titel"><a href="%2$s">%3$s</a></h%1$d>',
					(int) $hgp_ebene,
					esc_url( get_permalink( $hgp_id ) ),
					esc_html( get_the_title( $hgp_id ) )
				);
				?>
				<?php if ( '' !== $hgp_text ) : ?>
					<p class="hgp-angebot-karte__text"><?php echo esc_html( $hgp_text ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $hgp_dauer || '' !== $hgp_preis ) : ?>
					<dl class="hgp-angebot-karte__fakten">
						<?php if ( '' !== $hgp_dauer ) : ?>
							<div class="hgp-angebot-karte__dauer">
								<dt class="hgp-unsichtbar"><?php esc_html_e( 'Dauer', 'hundegesundheit-praxis' ); ?></dt>
								<dd><?php echo esc_html( $hgp_dauer ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $hgp_preis ) : ?>
							<div class="hgp-angebot-karte__preis">
								<dt class="hgp-unsichtbar"><?php esc_html_e( 'Preis', 'hundegesundheit-praxis' ); ?></dt>
								<dd><?php echo esc_html( $hgp_preis ); ?></dd>
							</div>
						<?php endif; ?>
					</dl>
				<?php endif; ?>
				<span class="hgp-angebot-karte__mehr" aria-hidden="true"><?php esc_html_e( 'Mehr erfahren', 'hundegesundheit-praxis' ); ?></span>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
