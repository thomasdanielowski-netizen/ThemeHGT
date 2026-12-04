<?php
/**
 * Redaktionshinweis: nur für angemeldete Personen mit Bearbeitungsrechten sichtbar.
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 */

defined( 'ABSPATH' ) || exit;

$hgp_text = trim( (string) ( $attributes['text'] ?? '' ) );
if ( '' === $hgp_text || ! current_user_can( 'edit_posts' ) ) {
	return;
}
printf(
	'<p %1$s role="note"><strong>%2$s</strong> %3$s</p>',
	get_block_wrapper_attributes( array( 'class' => 'hgp-hinweis-redaktion' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped.
	esc_html__( 'Nur für Sie sichtbar:', 'hundegesundheit-praxis' ),
	esc_html( $hgp_text )
);
