<?php
/**
 * Hinweise in der Verwaltung: Rechtstexte, die noch Platzhalter sind.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Verwaltungshinweise.
 */
final class Hinweise {

	public const PLATZHALTER_KLASSE = 'hgt-rechtlicher-platzhalter';

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'admin_notices', array( self::class, 'rechtstexte' ) );
	}

	/**
	 * Veröffentlichte Seiten, die noch den Rechtstext-Platzhalter enthalten.
	 *
	 * @return \WP_Post[]
	 */
	public static function seiten_mit_platzhalter(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- kleine Abfrage, nur in der Verwaltung.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s LIMIT 10", '%' . $wpdb->esc_like( self::PLATZHALTER_KLASSE ) . '%' ) );
		return array_filter( array_map( 'get_post', array_map( 'intval', $ids ) ) );
	}

	/**
	 * Hinweis für Administratoren.
	 */
	public static function rechtstexte(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$seiten = self::seiten_mit_platzhalter();
		if ( ! $seiten ) {
			return;
		}
		$links = array_map(
			static fn( \WP_Post $seite ): string => sprintf( '<a href="%1$s">%2$s</a>', esc_url( get_edit_post_link( $seite->ID ) ), esc_html( get_the_title( $seite ) ) ),
			$seiten
		);
		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s %3$s</p></div>',
			esc_html__( 'Rechtstexte fehlen:', 'hundegesundheit-praxis' ),
			esc_html__( 'Diese veröffentlichten Seiten enthalten noch Platzhalter statt geprüfter Texte:', 'hundegesundheit-praxis' ),
			implode( ', ', $links ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben maskiert.
		);
	}
}
