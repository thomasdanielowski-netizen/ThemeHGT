<?php
/**
 * Ausgabe „Passende Artikel“.
 *
 * @package Hundegesundheit\Praxis
 *
 * @var array<string, mixed> $attributes Blockattribute.
 * @var WP_Block             $block      Blockinstanz.
 */

use Hundegesundheit\Praxis\Bloecke;
use Hundegesundheit\Praxis\Wissen;

defined( 'ABSPATH' ) || exit;

$hgp_id      = (int) ( $block->context['postId'] ?? get_the_ID() );
$hgp_artikel = $hgp_id ? Wissen::passende_artikel( $hgp_id, max( 1, (int) ( $attributes['anzahl'] ?? 3 ) ) ) : array();
$hgp_ebene   = in_array( (int) ( $attributes['ueberschriftEbene'] ?? 3 ), array( 2, 3, 4 ), true ) ? (int) $attributes['ueberschriftEbene'] : 3;

if ( ! $hgp_artikel ) {
	Bloecke::redaktionshinweis( __( 'Noch kein veröffentlichter Artikel verweist auf dieses Angebot. Den Verweis setzen Sie im Artikel unter „Passende Angebote“.', 'hundegesundheit-praxis' ) );
	return;
}
?>
<ul <?php echo get_block_wrapper_attributes( array( 'class' => 'hgp-artikel-liste hgp-ausgabe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- von WordPress escaped. ?> role="list">
	<?php foreach ( $hgp_artikel as $hgp_beitrag ) : ?>
		<li class="hgp-artikel-karte">
			<?php
			printf(
				'<h%1$d class="hgp-artikel-karte__titel"><a href="%2$s">%3$s</a></h%1$d>',
				(int) $hgp_ebene,
				esc_url( get_permalink( $hgp_beitrag ) ),
				esc_html( get_the_title( $hgp_beitrag ) )
			);
			?>
			<p class="hgp-artikel-karte__text"><?php echo esc_html( wp_trim_words( get_the_excerpt( $hgp_beitrag ), 24 ) ); ?></p>
		</li>
	<?php endforeach; ?>
</ul>
