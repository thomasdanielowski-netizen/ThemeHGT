<?php
/**
 * Ausgabe „Einsatzgebiet“ – nur bei Arbeitsweise mit Hausbesuchen.
 *
 * @package Hundegesundheit\Praxis
 */

use Hundegesundheit\Praxis\Bindings;
use Hundegesundheit\Praxis\Bloecke;

defined( 'ABSPATH' ) || exit;

$hgp_werte = Bindings::kontakt_werte();
if ( '' === $hgp_werte['einsatzgebiet'] && '' === $hgp_werte['fahrtkosten'] ) {
	Bloecke::redaktionshinweis( __( 'Einsatzgebiet wird nicht angezeigt: Die Arbeitsweise umfasst keine Hausbesuche oder es ist kein Gebiet hinterlegt (Praxis → Einstellungen).', 'hundegesundheit-praxis' ) );
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-einsatzgebiet hgp-ausgabe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?>>
	<dl class="hgp-fakten">
		<?php if ( '' !== $hgp_werte['einsatzgebiet'] ) : ?>
			<div class="hgp-fakten__eintrag">
				<dt><?php esc_html_e( 'Hausbesuche in', 'hundegesundheit-praxis' ); ?></dt>
				<dd><?php echo esc_html( $hgp_werte['einsatzgebiet'] ); ?></dd>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $hgp_werte['fahrtkosten'] ) : ?>
			<div class="hgp-fakten__eintrag">
				<dt><?php esc_html_e( 'Fahrtkosten', 'hundegesundheit-praxis' ); ?></dt>
				<dd><?php echo esc_html( $hgp_werte['fahrtkosten'] ); ?></dd>
			</div>
		<?php endif; ?>
	</dl>
</div>
