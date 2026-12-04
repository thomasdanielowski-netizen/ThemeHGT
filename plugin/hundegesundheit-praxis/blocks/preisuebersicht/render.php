<?php
/**
 * Ausgabe „Preisübersicht“.
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 */

use Hundegesundheit\Praxis\Angebot_Typ;
use Hundegesundheit\Praxis\Bloecke;

defined( 'ABSPATH' ) || exit;

$hgp_zeilen = array();
foreach ( get_posts(
	array(
		'post_type'      => Angebot_Typ::TYP,
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'  => true,
	)
) as $hgp_angebot ) {
	$hgp_preis = Angebot_Typ::preis_text( $hgp_angebot->ID );
	$hgp_dauer = trim( (string) get_post_meta( $hgp_angebot->ID, 'hgp_dauer', true ) );
	if ( '' === $hgp_preis && '' === $hgp_dauer ) {
		continue;
	}
	$hgp_zeilen[] = array( $hgp_angebot, $hgp_dauer, $hgp_preis );
}

if ( ! $hgp_zeilen ) {
	Bloecke::redaktionshinweis( __( 'Keine aktiven Angebote mit Dauer oder Preis – die Preisübersicht wird nicht angezeigt.', 'hundegesundheit-praxis' ) );
	return;
}
$hgp_beschriftung = trim( (string) ( $attributes['beschriftung'] ?? '' ) );
if ( '' === $hgp_beschriftung ) {
	$hgp_beschriftung = __( 'Angebote mit Dauer und Preis', 'hundegesundheit-praxis' );
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-preisuebersicht hgp-ausgabe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?>>
	<table class="hgp-preise">
		<caption class="hgp-unsichtbar"><?php echo esc_html( $hgp_beschriftung ); ?></caption>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Angebot', 'hundegesundheit-praxis' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Dauer', 'hundegesundheit-praxis' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Preis', 'hundegesundheit-praxis' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $hgp_zeilen as [ $hgp_angebot, $hgp_dauer, $hgp_preis ] ) : ?>
				<tr>
					<th scope="row"><a href="<?php echo esc_url( get_permalink( $hgp_angebot ) ); ?>"><?php echo esc_html( get_the_title( $hgp_angebot ) ); ?></a></th>
					<td><?php echo '' === $hgp_dauer ? '<span aria-hidden="true">–</span><span class="hgp-unsichtbar">' . esc_html__( 'keine Angabe', 'hundegesundheit-praxis' ) . '</span>' : esc_html( $hgp_dauer ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Teile maskiert. ?></td>
					<td><?php echo '' === $hgp_preis ? '<span aria-hidden="true">–</span><span class="hgp-unsichtbar">' . esc_html__( 'keine Angabe', 'hundegesundheit-praxis' ) . '</span>' : esc_html( $hgp_preis ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Teile maskiert. ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
