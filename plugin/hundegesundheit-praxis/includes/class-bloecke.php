<?php
/**
 * Registriert alle Blöcke des Plugins.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Blockregistrierung über block.json.
 */
final class Bloecke {

	/**
	 * Gemeinsames Editor-Skript und Stile, dann alle Blockordner unter blocks/ registrieren.
	 */
	public static function registrieren(): void {
		$asset = include HGP_PFAD . 'assets/js/ssr-bloecke.asset.php';
		wp_register_script( 'hgp-ssr-bloecke', HGP_URL . 'assets/js/ssr-bloecke.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'hgp-ssr-bloecke', 'hundegesundheit-praxis' );
		$css = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) || ! file_exists( HGP_PFAD . 'assets/css/bloecke.min.css' ) ? 'assets/css/bloecke.css' : 'assets/css/bloecke.min.css';
		wp_register_style( 'hgp-bloecke', HGP_URL . $css, array(), (string) filemtime( HGP_PFAD . $css ) );

		$dateien = glob( HGP_PFAD . 'blocks/*/block.json' );
		foreach ( is_array( $dateien ) ? $dateien : array() as $datei ) {
			register_block_type( dirname( $datei ) );
		}
	}

	/**
	 * Hinweis für Redakteure, nur in der Editor-Vorschau (nie für Besucher).
	 *
	 * @param string $text Hinweistext.
	 */
	public static function redaktionshinweis( string $text ): void {
		if ( ! self::im_editor() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		printf(
			'<div %1$s><p class="hgp-hinweis-redaktion" role="note">%2$s</p></div>',
			get_block_wrapper_attributes( array( 'class' => 'hgp-leer' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped.
			esc_html( $text )
		);
	}

	/**
	 * Wird gerade für die Editor-Vorschau gerendert (REST-Route „block-renderer“)?
	 */
	public static function im_editor(): bool {
		return function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request();
	}
}
