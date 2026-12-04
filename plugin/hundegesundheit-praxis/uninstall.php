<?php
/**
 * Deinstallation (Löschen des Plugins unter „Plugins“).
 *
 * Inhalte werden nur entfernt, wenn unter „Praxis → Einstellungen“ ausdrücklich
 * „Alle Daten des Plugins beim Löschen endgültig entfernen“ gewählt wurde. Technische Reste
 * (geplante Aufgabe, Sperreinträge, Zwischenspeicher) werden immer entfernt.
 *
 * Seiten, Beiträge und Mediathek-Bilder bleiben in jedem Fall erhalten.
 *
 * @package Hundegesundheit\Praxis
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'hgp_deinstallieren' ) ) {
	/**
	 * Daten einer Website entfernen.
	 */
	function hgp_deinstallieren(): void {
		global $wpdb;

		// Immer: technische Reste.
		wp_clear_scheduled_hook( 'hgp_anfragen_aufraeumen' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'hgp_sperre_' ) . '%' ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_hgp_' ) . '%', $wpdb->esc_like( '_transient_timeout_hgp_' ) . '%' ) );
		// phpcs:enable
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		delete_option( 'hgp_aufraeumen_zuletzt' );

		$einstellungen = get_option( 'hgp_einstellungen', array() );
		if ( empty( $einstellungen['daten_loeschen'] ) ) {
			return;
		}

		// Inhalte der eigenen Typen (inklusive interner Status und Revisionen).
		$typen = array( 'hgp_angebot', 'hgp_kurs', 'hgp_anfrage', 'hgp_galerie' );
		do {
			$ids = get_posts(
				array(
					'post_type'      => $typen,
					'post_status'    => array_keys( get_post_stati() ),
					'posts_per_page' => 100,
					'fields'         => 'ids',
				)
			);
			foreach ( $ids as $id ) {
				wp_delete_post( (int) $id, true );
			}
		} while ( $ids );

		// Kategorien (Bildkategorien hängen an Bildern; die Bilder selbst bleiben).
		foreach ( array( 'hgp_bereich', 'hgp_kursart', 'hgp_bildkategorie' ) as $taxonomie ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$begriffe = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $taxonomie ) );
			foreach ( $begriffe as $begriff ) {
				if ( ! taxonomy_exists( $taxonomie ) ) {
					register_taxonomy( $taxonomie, array() );
				}
				wp_delete_term( (int) $begriff, $taxonomie );
			}
		}

		// Rolle und Berechtigung. Personen mit der Rolle „Praxisteam“ erhalten „Abonnent“.
		foreach ( get_users( array( 'role' => 'hgp_praxisteam' ) ) as $person ) {
			$person->set_role( 'subscriber' );
		}
		remove_role( 'hgp_praxisteam' );
		foreach ( wp_roles()->role_objects as $rolle ) {
			$rolle->remove_cap( 'hgp_anfragen_verwalten' );
		}

		// Meta an Bildern und Beiträgen, die dem Plugin gehören.
		foreach ( array( 'hgp_fokus', 'hgp_passendes_angebot' ) as $schluessel ) {
			delete_metadata( 'post', 0, $schluessel, '', true );
		}

		foreach ( array( 'hgp_einstellungen', 'hgp_db_version', 'hgp_einrichtung_erledigt', 'hgp_testmodus_entschieden', 'hgp_beispiele_angebot' ) as $option ) {
			delete_option( $option );
		}
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $hgp_website ) {
		switch_to_blog( (int) $hgp_website );
		hgp_deinstallieren();
		restore_current_blog();
	}
} else {
	hgp_deinstallieren();
}
