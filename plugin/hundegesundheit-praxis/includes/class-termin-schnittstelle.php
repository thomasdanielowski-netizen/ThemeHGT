<?php
/**
 * Schreibgeschützte REST-Schnittstelle „hgp/v1/termine“ (nur öffentliche Daten).
 *
 * Liefert künftige Termine veröffentlichter Kurse – genau das, was auch auf der Website steht.
 * Keine personenbezogenen Daten, keine Anfragen, keine internen Kennungen eines Praxisplaners.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * REST-Route für Kurstermine.
 */
final class Termin_Schnittstelle {

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'rest_api_init', array( self::class, 'route' ) );
	}

	/**
	 * Route registrieren.
	 */
	public static function route(): void {
		register_rest_route(
			'hgp/v1',
			'/termine',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'antwort' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'kurs' => array(
						'description' => __( 'Nur Termine dieses Kurses (ID).', 'hundegesundheit-praxis' ),
						'type'        => 'integer',
						'minimum'     => 1,
					),
				),
			)
		);
	}

	/**
	 * Termine als Liste.
	 *
	 * @param \WP_REST_Request $anfrage Anfrage.
	 */
	public static function antwort( \WP_REST_Request $anfrage ): \WP_REST_Response {
		$nur   = (int) $anfrage->get_param( 'kurs' );
		$daten = array();
		foreach ( Kurs_Typ::kommende_kurse() as $kurs ) {
			if ( $nur && $nur !== (int) $kurs->ID ) {
				continue;
			}
			$standardort = trim( (string) get_post_meta( $kurs->ID, 'hgp_kursort', true ) );
			foreach ( Kurs_Typ::termine( $kurs->ID ) as $termin ) {
				$daten[] = array(
					'kurs_id'        => (int) $kurs->ID,
					'kurs_titel'     => html_entity_decode( get_the_title( $kurs ), ENT_QUOTES, 'UTF-8' ),
					'kurs_url'       => get_permalink( $kurs ),
					'schluessel'     => $termin['schluessel'],
					'beginn'         => wp_date( 'c', Kurs_Typ::zeitstempel( $termin['beginn'] ) ),
					'ende'           => '' !== $termin['ende'] ? wp_date( 'c', Kurs_Typ::zeitstempel( $termin['ende'] ) ) : null,
					'ort'            => '' !== $termin['ort'] ? $termin['ort'] : $standardort,
					'verfuegbarkeit' => $termin['verfuegbarkeit'],
					'plaetze'        => $termin['plaetze'],
					'stand'          => '' !== $termin['stand'] ? $termin['stand'] : null,
				);
			}
		}
		usort( $daten, static fn( $a, $b ) => strcmp( $a['beginn'], $b['beginn'] ) );
		return new \WP_REST_Response( $daten );
	}
}
