<?php
/**
 * Ausgabe „Kurstermine“.
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 * @var WP_Block             $block      Blockinstanz.
 */

use Hundegesundheit\Praxis\Angebot_Typ;
use Hundegesundheit\Praxis\Bloecke;
use Hundegesundheit\Praxis\Kurs_Typ;

defined( 'ABSPATH' ) || exit;

$hgp_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! $hgp_id || Kurs_Typ::TYP !== get_post_type( $hgp_id ) ) {
	Bloecke::redaktionshinweis( __( 'Die Kurstermine erscheinen nur auf der Seite eines Kurses.', 'hundegesundheit-praxis' ) );
	return;
}
$hgp_termine = Kurs_Typ::termine( $hgp_id );
$hgp_ebene   = in_array( (int) ( $attributes['ueberschriftEbene'] ?? 2 ), array( 2, 3, 4 ), true ) ? (int) $attributes['ueberschriftEbene'] : 2;
$hgp_anfrage = Angebot_Typ::anfrage_anzeigen( $hgp_id );
$hgp_ort     = trim( (string) get_post_meta( $hgp_id, 'hgp_kursort', true ) );

if ( ! $hgp_termine ) {
	Bloecke::redaktionshinweis( __( 'Dieser Kurs hat keine kommenden Termine. Ergänzen Sie Termine in der Seitenleiste unter „Kurstermine“.', 'hundegesundheit-praxis' ) );
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-kurs-termine hgp-ausgabe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?> aria-labelledby="hgp-termine-titel">
	<?php printf( '<h%1$d id="hgp-termine-titel" class="hgp-kurs-termine__titel">%2$s</h%1$d>', (int) $hgp_ebene, esc_html__( 'Kommende Termine', 'hundegesundheit-praxis' ) ); ?>
	<ul class="hgp-terminliste" role="list">
		<?php
		foreach ( $hgp_termine as $hgp_termin ) :
			$hgp_url = $hgp_anfrage && Kurs_Typ::anfragbar( $hgp_termin ) ? Kurs_Typ::anfrage_url( $hgp_id, $hgp_termin['schluessel'] ) : '';
			$hgp_wo  = '' !== $hgp_termin['ort'] ? $hgp_termin['ort'] : $hgp_ort;
			?>
			<li class="hgp-termin hgp-termin--<?php echo esc_attr( $hgp_termin['verfuegbarkeit'] ); ?>">
				<div class="hgp-termin__angaben">
					<p class="hgp-termin__zeit"><?php echo esc_html( Kurs_Typ::termin_text( $hgp_termin ) ); ?></p>
					<?php if ( '' !== $hgp_wo ) : ?>
						<p class="hgp-termin__ort"><?php echo esc_html( $hgp_wo ); ?></p>
					<?php endif; ?>
					<p class="hgp-termin__status"><?php echo esc_html( Kurs_Typ::verfuegbarkeit_text( $hgp_termin ) ); ?></p>
					<?php if ( '' !== $hgp_termin['hinweis'] ) : ?>
						<p class="hgp-termin__hinweis"><?php echo esc_html( $hgp_termin['hinweis'] ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( '' !== $hgp_url ) : ?>
					<div class="wp-block-button is-style-outline hgp-termin__aktion">
						<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $hgp_url ); ?>">
							<?php esc_html_e( 'Zu diesem Termin anfragen', 'hundegesundheit-praxis' ); ?>
							<span class="hgp-unsichtbar"><?php echo esc_html( '(' . Kurs_Typ::termin_kurz( $hgp_termin ) . ')' ); ?></span>
						</a>
					</div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="hgp-kurs-termine__hinweis"><?php esc_html_e( 'Eine Anfrage ist noch keine verbindliche Anmeldung. Angaben zu freien Plätzen geben den genannten Stand wieder.', 'hundegesundheit-praxis' ); ?></p>
</section>
