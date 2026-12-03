<?php
/**
 * Ausgabe „Angebotsdetails“.
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 * @var WP_Block             $block      Blockinstanz.
 */

use Hundegesundheit\Praxis\Angebot_Typ;
use Hundegesundheit\Praxis\Bloecke;
use Hundegesundheit\Praxis\Kurs_Typ;

defined( 'ABSPATH' ) || exit;

$hgp_id       = (int) ( $block->context['postId'] ?? get_the_ID() );
$hgp_ist_kurs = Kurs_Typ::TYP === get_post_type( $hgp_id );
if ( ! $hgp_id || ( Angebot_Typ::TYP !== get_post_type( $hgp_id ) && ! $hgp_ist_kurs ) ) {
	Bloecke::redaktionshinweis( __( 'Die Details erscheinen nur auf der Seite eines Angebots oder Kurses.', 'hundegesundheit-praxis' ) );
	return;
}

$hgp_teil         = in_array( $attributes['teil'] ?? 'alle', array( 'alle', 'fakten', 'inhalt', 'anfrage' ), true ) ? (string) $attributes['teil'] : 'alle';
$hgp_ebene        = in_array( (int) ( $attributes['ueberschriftEbene'] ?? 2 ), array( 2, 3, 4 ), true ) ? (int) $attributes['ueberschriftEbene'] : 2;
$hgp_fakten       = array_filter(
	$hgp_ist_kurs
		? array(
			__( 'Umfang', 'hundegesundheit-praxis' )  => trim( (string) get_post_meta( $hgp_id, 'hgp_dauer', true ) ),
			__( 'Preis', 'hundegesundheit-praxis' )   => Angebot_Typ::preis_text( $hgp_id ),
			__( 'Kursort', 'hundegesundheit-praxis' ) => trim( (string) get_post_meta( $hgp_id, 'hgp_kursort', true ) ),
			__( 'Für wen', 'hundegesundheit-praxis' ) => trim( (string) get_post_meta( $hgp_id, 'hgp_zielgruppe', true ) ),
			__( 'Voraussetzungen', 'hundegesundheit-praxis' ) => trim( (string) get_post_meta( $hgp_id, 'hgp_voraussetzungen', true ) ),
		)
		: array(
			__( 'Dauer', 'hundegesundheit-praxis' )   => trim( (string) get_post_meta( $hgp_id, 'hgp_dauer', true ) ),
			__( 'Preis', 'hundegesundheit-praxis' )   => Angebot_Typ::preis_text( $hgp_id ),
			__( 'Ort', 'hundegesundheit-praxis' )     => Angebot_Typ::ort_text( $hgp_id ),
			__( 'Für wen', 'hundegesundheit-praxis' ) => trim( (string) get_post_meta( $hgp_id, 'hgp_zielgruppe', true ) ),
		),
	'strlen'
);
$hgp_ablauf       = Angebot_Typ::zeilen( $hgp_id, 'hgp_ablauf' );
$hgp_umfang       = Angebot_Typ::zeilen( $hgp_id, 'hgp_leistungsumfang' );
$hgp_anfrage      = ( $attributes['anfrageZeigen'] ?? true ) && Angebot_Typ::anfrage_anzeigen( $hgp_id ) ? ( $hgp_ist_kurs ? Kurs_Typ::anfrage_url( $hgp_id ) : Angebot_Typ::anfrage_url( $hgp_id ) ) : '';
$hgp_beschriftung = trim( (string) get_post_meta( $hgp_id, 'hgp_anfrage_text', true ) );
if ( '' === $hgp_beschriftung ) {
	$hgp_beschriftung = __( 'Anfrage stellen', 'hundegesundheit-praxis' );
}

// Nur den gewünschten Teil ausgeben (z. B. Fakten im Kopf, Ablauf weiter unten).
if ( 'alle' !== $hgp_teil ) {
	if ( 'fakten' !== $hgp_teil ) {
		$hgp_fakten = array();
	}
	if ( 'inhalt' !== $hgp_teil ) {
		$hgp_ablauf = array();
		$hgp_umfang = array();
	}
	if ( 'anfrage' !== $hgp_teil ) {
		$hgp_anfrage = '';
	}
}

if ( ! $hgp_fakten && ! $hgp_ablauf && ! $hgp_umfang && '' === $hgp_anfrage ) {
	Bloecke::redaktionshinweis( __( 'Für dieses Angebot sind noch keine Details hinterlegt. Ergänzen Sie sie in der Seitenleiste unter „Angebotsdetails“.', 'hundegesundheit-praxis' ) );
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-angebot-details hgp-ausgabe hgp-angebot-details--' . $hgp_teil ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?>>
	<?php if ( $hgp_fakten ) : ?>
		<dl class="hgp-fakten">
			<?php foreach ( $hgp_fakten as $hgp_titel => $hgp_wert ) : ?>
				<div class="hgp-fakten__eintrag">
					<dt><?php echo esc_html( $hgp_titel ); ?></dt>
					<dd><?php echo esc_html( $hgp_wert ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>
	<?php if ( $hgp_ablauf ) : ?>
		<section class="hgp-angebot-details__abschnitt hgp-angebot-details__ablauf">
			<?php printf( '<h%1$d>%2$s</h%1$d>', (int) $hgp_ebene, esc_html__( 'So läuft es ab', 'hundegesundheit-praxis' ) ); ?>
			<ol class="hgp-schrittliste">
				<?php foreach ( $hgp_ablauf as $hgp_schritt ) : ?>
					<li><?php echo esc_html( $hgp_schritt ); ?></li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>
	<?php if ( $hgp_umfang ) : ?>
		<section class="hgp-angebot-details__abschnitt hgp-angebot-details__umfang">
			<?php printf( '<h%1$d>%2$s</h%1$d>', (int) $hgp_ebene, esc_html__( 'Das ist enthalten', 'hundegesundheit-praxis' ) ); ?>
			<ul class="hgp-hakenliste">
				<?php foreach ( $hgp_umfang as $hgp_punkt ) : ?>
					<li><?php echo esc_html( $hgp_punkt ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<?php if ( '' !== $hgp_anfrage ) : ?>
		<div class="wp-block-buttons hgp-angebot-details__anfrage">
			<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $hgp_anfrage ); ?>"><?php echo esc_html( $hgp_beschriftung ); ?></a></div>
		</div>
	<?php endif; ?>
</div>
