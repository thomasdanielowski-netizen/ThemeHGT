<?php
/**
 * Nur Entwicklungsumgebung: E-Mails nicht senden, sondern protokollieren.
 *
 * - Jede E-Mail wird als JSON-Zeile in wp-content/hgt-mails.log geschrieben.
 * - Ist die Option „hgt_test_mailfehler“ gesetzt, schlägt der Versand fehl (wp_mail_failed).
 *
 * Wird von tools/dev-umgebung.sh verlinkt und ist nicht Teil von Theme oder Plugin.
 *
 * @package Hundegesundheit
 */

add_filter(
	'pre_wp_mail',
	static function ( $ergebnis, $atts ) {
		if ( get_option( 'hgt_test_mailfehler' ) ) {
			do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', 'Simulierter Versandfehler (Entwicklungsumgebung)' ) );
			return false;
		}
		file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			WP_CONTENT_DIR . '/hgt-mails.log',
			wp_json_encode(
				array(
					'an'      => $atts['to'],
					'betreff' => $atts['subject'],
					'kopf'    => $atts['headers'],
					'text'    => $atts['message'],
				),
				JSON_UNESCAPED_UNICODE
			) . "\n",
			FILE_APPEND | LOCK_EX
		);
		return true;
	},
	10,
	2
);
