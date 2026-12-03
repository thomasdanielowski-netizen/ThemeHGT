<?php
/**
 * Standardvorlagen für Angebote – funktionieren in jedem Block-Theme.
 *
 * Ein Theme mit eigenen Dateien „single-hgp_angebot.html“ bzw. „archive-hgp_angebot.html“ hat Vorrang.
 * Bei klassischen Themes werden die Angebotsdetails unter den Inhalt gesetzt.
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

/**
 * Registrierung der Blockvorlagen.
 */
final class Vorlagen {

	/**
	 * Hooks registrieren.
	 */
	public static function registrieren(): void {
		add_action( 'init', array( self::class, 'vorlagen' ), 20 );
		add_filter( 'the_content', array( self::class, 'klassisches_theme' ), 20 );
	}

	/**
	 * Vorlagen registrieren.
	 */
	public static function vorlagen(): void {
		if ( ! function_exists( 'register_block_template' ) ) {
			return;
		}
		register_block_template(
			'hundegesundheit-praxis//single-' . Angebot_Typ::TYP,
			array(
				'title'       => __( 'Einzelnes Angebot', 'hundegesundheit-praxis' ),
				'description' => __( 'Seite eines Angebots mit Details und Anfrage-Schaltfläche.', 'hundegesundheit-praxis' ),
				'post_types'  => array( Angebot_Typ::TYP ),
				'content'     => self::rahmen(
					'<!-- wp:post-title {"level":1} /-->
<!-- wp:post-featured-image {"aspectRatio":"3/2"} /-->
<!-- wp:post-content {"layout":{"type":"constrained"}} /-->
<!-- wp:hgp/angebot-details /-->'
				),
			)
		);
		register_block_template(
			'hundegesundheit-praxis//archive-' . Angebot_Typ::TYP,
			array(
				'title'       => __( 'Angebotsübersicht', 'hundegesundheit-praxis' ),
				'description' => __( 'Übersicht aller aktiven Angebote.', 'hundegesundheit-praxis' ),
				'content'     => self::rahmen(
					'<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">' . esc_html__( 'Angebote', 'hundegesundheit-praxis' ) . '</h1>
<!-- /wp:heading -->
<!-- wp:hgp/angebote {"align":"wide"} /-->'
				),
			)
		);
		self::kursvorlagen();
	}

	/**
	 * Vorlagen für Kurse.
	 */
	public static function kursvorlagen(): void {
		register_block_template(
			'hundegesundheit-praxis//single-' . Kurs_Typ::TYP,
			array(
				'title'       => __( 'Einzelner Kurs', 'hundegesundheit-praxis' ),
				'description' => __( 'Seite eines Kurses mit Terminen.', 'hundegesundheit-praxis' ),
				'post_types'  => array( Kurs_Typ::TYP ),
				'content'     => self::rahmen(
					'<!-- wp:post-title {"level":1} /-->
<!-- wp:post-featured-image {"aspectRatio":"3/2"} /-->
<!-- wp:hgp/angebot-details {"teil":"fakten"} /-->
<!-- wp:post-content {"layout":{"type":"constrained"}} /-->
<!-- wp:hgp/kurs-termine /-->'
				),
			)
		);
		register_block_template(
			'hundegesundheit-praxis//archive-' . Kurs_Typ::TYP,
			array(
				'title'       => __( 'Kursübersicht', 'hundegesundheit-praxis' ),
				'description' => __( 'Übersicht der Kurse mit kommenden Terminen.', 'hundegesundheit-praxis' ),
				'content'     => self::rahmen(
					'<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">' . esc_html__( 'Kurse', 'hundegesundheit-praxis' ) . '</h1>
<!-- /wp:heading -->
<!-- wp:hgp/kurse {"align":"wide","leerHinweis":"' . esc_attr__( 'Derzeit sind keine Termine geplant.', 'hundegesundheit-praxis' ) . '"} /-->'
				),
			)
		);
	}

	/**
	 * Kopf- und Fußbereich des aktiven Themes um den Inhalt legen.
	 *
	 * @param string $inhalt Blockmarkup.
	 */
	private static function rahmen( string $inhalt ): string {
		return '<!-- wp:template-part {"slug":"header","tagName":"header","area":"header"} /-->
<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} -->
<main class="wp-block-group">' . $inhalt . '</main>
<!-- /wp:group -->
<!-- wp:template-part {"slug":"footer","tagName":"footer","area":"footer"} /-->';
	}

	/**
	 * Klassische Themes: Details unter dem Inhalt eines Angebots.
	 *
	 * @param string $inhalt Inhalt.
	 */
	public static function klassisches_theme( $inhalt ) {
		if ( wp_is_block_theme() || ! is_singular( array( Angebot_Typ::TYP, Kurs_Typ::TYP ) ) || ! in_the_loop() || ! is_main_query() ) {
			return $inhalt;
		}
		$zusatz = '<!-- wp:hgp/angebot-details /-->';
		if ( is_singular( Kurs_Typ::TYP ) ) {
			$zusatz .= '<!-- wp:hgp/kurs-termine /-->';
		}
		return $inhalt . do_blocks( $zusatz );
	}
}
