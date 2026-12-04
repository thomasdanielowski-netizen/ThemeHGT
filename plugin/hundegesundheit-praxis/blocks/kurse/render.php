<?php
/**
 * Ausgabe „Kurse“ (Karten mit nächstem Termin).
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 */

use Hundegesundheit\Praxis\Angebot_Typ;
use Hundegesundheit\Praxis\Bloecke;
use Hundegesundheit\Praxis\Kurs_Typ;

defined( 'ABSPATH' ) || exit;

$hgp_kurse = Kurs_Typ::kommende_kurse( max( 0, (int) ( $attributes['anzahl'] ?? 0 ) ) );
$hgp_ebene = in_array( (int) ( $attributes['ueberschriftEbene'] ?? 3 ), array( 2, 3, 4 ), true ) ? (int) $attributes['ueberschriftEbene'] : 3;

if ( ! $hgp_kurse ) {
	$hgp_leer = trim( (string) ( $attributes['leerHinweis'] ?? '' ) );
	if ( '' !== $hgp_leer ) {
		// Bewusst gesetzter Hinweis für Besucher (z. B. auf der Kursübersicht).
		printf( '<p %1$s>%2$s</p>', get_block_wrapper_attributes( array( 'class' => 'hgp-kurse-leer hgp-ausgabe' ) ), esc_html( $hgp_leer ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped.
		return;
	}
	Bloecke::redaktionshinweis( __( 'Es gibt keine veröffentlichten Kurse mit kommenden Terminen. Der Bereich wird Besuchern nicht angezeigt.', 'hundegesundheit-praxis' ) );
	return;
}
?>
<ul <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-angebote hgp-kurse hgp-ausgabe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?> role="list">
	<?php
	foreach ( $hgp_kurse as $hgp_kurs ) :
		$hgp_id      = (int) $hgp_kurs->ID;
		$hgp_bild    = (int) get_post_thumbnail_id( $hgp_id );
		$hgp_termine = Kurs_Typ::termine( $hgp_id );
		$hgp_preis   = Angebot_Typ::preis_text( $hgp_id );
		?>
		<li class="hgp-angebot-karte hgp-kurs-karte<?php echo $hgp_bild ? ' hat-bild' : ''; ?>">
			<?php if ( $hgp_bild ) : ?>
				<figure class="hgp-angebot-karte__bild">
					<?php
					echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped.
						$hgp_bild,
						'medium_large',
						false,
						array(
							'sizes' => '(min-width: 75rem) 24rem, (min-width: 48rem) 45vw, 100vw',
							'style' => 'object-position:' . Angebot_Typ::fokus_css( $hgp_bild ),
						)
					);
					?>
				</figure>
			<?php endif; ?>
			<div class="hgp-angebot-karte__inhalt">
				<p class="hgp-kurs-karte__termin">
					<?php
					/* translators: %s: Datum des nächsten Termins */
					echo esc_html( sprintf( __( 'Nächster Termin: %s', 'hundegesundheit-praxis' ), Kurs_Typ::termin_kurz( $hgp_termine[0] ) ) );
					?>
				</p>
				<?php
				printf(
					'<h%1$d class="hgp-angebot-karte__titel"><a href="%2$s">%3$s</a></h%1$d>',
					(int) $hgp_ebene,
					esc_url( get_permalink( $hgp_id ) ),
					esc_html( get_the_title( $hgp_id ) )
				);
				?>
				<?php if ( has_excerpt( $hgp_id ) ) : ?>
					<p class="hgp-angebot-karte__text"><?php echo esc_html( get_the_excerpt( $hgp_kurs ) ); ?></p>
				<?php endif; ?>
				<dl class="hgp-angebot-karte__fakten">
					<div class="hgp-angebot-karte__dauer">
						<dt class="hgp-unsichtbar"><?php esc_html_e( 'Termine', 'hundegesundheit-praxis' ); ?></dt>
						<dd>
							<?php
							/* translators: %d: Anzahl Termine */
							echo esc_html( sprintf( _n( '%d kommender Termin', '%d kommende Termine', count( $hgp_termine ), 'hundegesundheit-praxis' ), count( $hgp_termine ) ) );
							?>
						</dd>
					</div>
					<?php if ( '' !== $hgp_preis ) : ?>
						<div class="hgp-angebot-karte__preis">
							<dt class="hgp-unsichtbar"><?php esc_html_e( 'Preis', 'hundegesundheit-praxis' ); ?></dt>
							<dd><?php echo esc_html( $hgp_preis ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>
				<span class="hgp-angebot-karte__mehr" aria-hidden="true"><?php esc_html_e( 'Termine ansehen', 'hundegesundheit-praxis' ); ?></span>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
