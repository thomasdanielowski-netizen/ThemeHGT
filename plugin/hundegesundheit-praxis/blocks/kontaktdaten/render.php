<?php
/**
 * Ausgabe „Kontaktdaten“.
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 */

use Hundegesundheit\Praxis\Bindings;
use Hundegesundheit\Praxis\Bloecke;

defined( 'ABSPATH' ) || exit;

$hgp_werte   = Bindings::kontakt_werte();
$hgp_adresse = ( $attributes['adresseZeigen'] ?? true ) ? $hgp_werte['adresse'] : '';

if ( '' === $hgp_werte['telefon'] && '' === $hgp_werte['email'] && '' === $hgp_adresse ) {
	Bloecke::redaktionshinweis( __( 'Es sind keine Kontaktdaten hinterlegt (Praxis → Einstellungen). Der Block wird nicht angezeigt.', 'hundegesundheit-praxis' ) );
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-kontaktdaten hgp-ausgabe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?>>
	<dl class="hgp-fakten">
		<?php if ( '' !== $hgp_werte['telefon'] ) : ?>
			<div class="hgp-fakten__eintrag hgp-kontaktdaten__telefon">
				<dt><?php esc_html_e( 'Telefon', 'hundegesundheit-praxis' ); ?></dt>
				<dd><a href="<?php echo esc_url( $hgp_werte['telefon_link'], array( 'tel' ) ); ?>"><?php echo esc_html( $hgp_werte['telefon'] ); ?></a></dd>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $hgp_werte['email'] ) : ?>
			<div class="hgp-fakten__eintrag hgp-kontaktdaten__email">
				<dt><?php esc_html_e( 'E-Mail', 'hundegesundheit-praxis' ); ?></dt>
				<dd><a href="<?php echo esc_url( $hgp_werte['email_link'], array( 'mailto' ) ); ?>"><?php echo esc_html( $hgp_werte['email'] ); ?></a></dd>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $hgp_adresse ) : ?>
			<div class="hgp-fakten__eintrag hgp-kontaktdaten__adresse">
				<dt><?php esc_html_e( 'Praxis', 'hundegesundheit-praxis' ); ?></dt>
				<dd><address><?php echo nl2br( esc_html( $hgp_adresse ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- maskiert. ?></address></dd>
			</div>
		<?php endif; ?>
	</dl>
</div>
