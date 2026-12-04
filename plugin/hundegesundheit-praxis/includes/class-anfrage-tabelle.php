<?php
/**
 * Tabelle der Anfragen (WP_List_Table).
 *
 * @package Hundegesundheit\Praxis
 */

namespace Hundegesundheit\Praxis;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Liste mit Statusfiltern, Zeilen- und Sammelaktionen.
 */
final class Anfrage_Tabelle extends \WP_List_Table {

	/**
	 * Aktueller Statusfilter.
	 *
	 * @var string
	 */
	private string $filter;

	/**
	 * Konstruktor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'anfrage',
				'plural'   => 'anfragen',
				'ajax'     => false,
			)
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Filter.
		$filter       = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : Anfrage_Typ::OFFEN;
		$this->filter = 'alle' === $filter || array_key_exists( $filter, Anfrage_Typ::status_namen() ) ? $filter : Anfrage_Typ::OFFEN;
	}

	/**
	 * Spalten.
	 *
	 * @return array<string, string>
	 */
	public function get_columns() {
		return array(
			'cb'      => '<input type="checkbox">',
			'name'    => __( 'Name', 'hundegesundheit-praxis' ),
			'bezug'   => __( 'Worum geht es', 'hundegesundheit-praxis' ),
			'datum'   => __( 'Eingegangen', 'hundegesundheit-praxis' ),
			'status'  => __( 'Status', 'hundegesundheit-praxis' ),
			'versand' => __( 'E-Mail', 'hundegesundheit-praxis' ),
		);
	}

	/**
	 * Daten laden.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$pro_seite             = 20;
		$abfrage               = array(
			'post_type'      => Anfrage_Typ::TYP,
			'post_status'    => 'alle' === $this->filter ? array_keys( Anfrage_Typ::status_namen() ) : $this->filter,
			'posts_per_page' => $pro_seite,
			'paged'          => $this->get_pagenum(),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nur Filter.
		if ( isset( $_GET['versand'] ) && 'fehlgeschlagen' === $_GET['versand'] ) {
			$abfrage['post_status'] = array( Anfrage_Typ::OFFEN, Anfrage_Typ::ERLEDIGT );
			$abfrage['meta_key']    = '_hgp_versand'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- kleine Datenmenge.
			$abfrage['meta_value']  = 'fehlgeschlagen'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- kleine Datenmenge.
		}
		$ergebnis    = new \WP_Query( $abfrage );
		$this->items = array_filter( array_map( array( Anfrage_Typ::class, 'daten' ), wp_list_pluck( $ergebnis->posts, 'ID' ) ) );
		$this->set_pagination_args(
			array(
				'total_items' => (int) $ergebnis->found_posts,
				'per_page'    => $pro_seite,
			)
		);
	}

	/**
	 * Filter oberhalb der Tabelle.
	 *
	 * @return array<string, string>
	 */
	protected function get_views() {
		$basis  = admin_url( 'admin.php?page=' . Anfrage_Verwaltung::SEITE );
		$ansich = array();
		foreach ( array_merge( Anfrage_Typ::status_namen(), array( 'alle' => __( 'Alle', 'hundegesundheit-praxis' ) ) ) as $status => $name ) {
			$anzahl            = 'alle' === $status
				? array_sum( array_map( array( Anfrage_Typ::class, 'anzahl' ), array_keys( Anfrage_Typ::status_namen() ) ) )
				: Anfrage_Typ::anzahl( $status );
			$aktiv             = $status === $this->filter;
			$ansich[ $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
				esc_url( add_query_arg( 'status', $status, $basis ) ),
				$aktiv ? ' class="current" aria-current="page"' : '',
				esc_html( $name ),
				$anzahl
			);
		}
		return $ansich;
	}

	/**
	 * Sammelaktionen.
	 *
	 * @return array<string, string>
	 */
	protected function get_bulk_actions() {
		return array(
			'erledigt' => __( 'Als erledigt markieren', 'hundegesundheit-praxis' ),
			'oeffnen'  => __( 'Wieder öffnen', 'hundegesundheit-praxis' ),
			'loeschen' => __( 'Endgültig löschen', 'hundegesundheit-praxis' ),
		);
	}

	/**
	 * Eigene Auswahl für Sammelaktionen (das Feld „action“ gehört admin-post.php).
	 *
	 * @param string $which top|bottom.
	 */
	protected function bulk_actions( $which = '' ) {
		$name = 'top' === $which ? 'sammelaktion' : 'sammelaktion2';
		$id   = 'hgp-' . $name;
		printf( '<label for="%1$s" class="screen-reader-text">%2$s</label>', esc_attr( $id ), esc_html__( 'Sammelaktion wählen', 'hundegesundheit-praxis' ) );
		printf( '<select name="%1$s" id="%2$s"><option value="">%3$s</option>', esc_attr( $name ), esc_attr( $id ), esc_html__( 'Sammelaktionen', 'hundegesundheit-praxis' ) );
		foreach ( $this->get_bulk_actions() as $wert => $text ) {
			printf( '<option value="%1$s">%2$s</option>', esc_attr( $wert ), esc_html( $text ) );
		}
		echo '</select> ';
		submit_button( __( 'Übernehmen', 'hundegesundheit-praxis' ), 'action', '', false, array( 'id' => 'hgp-uebernehmen-' . $which ) );
	}

	/**
	 * Auswahlkästchen.
	 *
	 * @param array<string, mixed> $item Anfrage.
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<label class="screen-reader-text" for="hgp-auswahl-%1$d">%2$s</label><input type="checkbox" id="hgp-auswahl-%1$d" name="anfragen[]" value="%1$d">',
			(int) $item['id'],
			/* translators: %s: Name */
			esc_html( sprintf( __( 'Anfrage von %s auswählen', 'hundegesundheit-praxis' ), $item['name'] ) )
		);
	}

	/**
	 * Spalte Name mit Zeilenaktionen.
	 *
	 * @param array<string, mixed> $item Anfrage.
	 */
	protected function column_name( $item ) {
		$url      = admin_url( 'admin.php?page=' . Anfrage_Verwaltung::SEITE . '&anfrage=' . (int) $item['id'] );
		$aktionen = array( 'ansehen' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ansehen', 'hundegesundheit-praxis' ) . '</a>' );
		foreach ( Anfrage_Verwaltung::aktionen_fuer( $item ) as $aktion => $text ) {
			$aktionen[ $aktion ] = sprintf(
				'<a href="%1$s"%2$s>%3$s</a>',
				esc_url( Anfrage_Verwaltung::aktion_url( $aktion, (int) $item['id'] ) ),
				'loeschen' === $aktion ? ' class="submitdelete"' : '',
				esc_html( $text )
			);
		}
		return sprintf( '<strong><a class="row-title" href="%1$s">%2$s</a></strong><br>%3$s%4$s', esc_url( $url ), esc_html( $item['name'] ), esc_html( $item['email'] ), $this->row_actions( $aktionen ) );
	}

	/**
	 * Übrige Spalten.
	 *
	 * @param array<string, mixed> $item        Anfrage.
	 * @param string               $column_name Spalte.
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'bezug':
				return esc_html( $item['bezug'] );
			case 'datum':
				return esc_html( mysql2date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $item['datum'] ) );
			case 'status':
				return esc_html( Anfrage_Typ::status_namen()[ $item['status'] ] ?? $item['status'] );
			case 'versand':
				return esc_html( Anfrage_Mail::versand_text( $item['versand'] ) );
		}
		return '';
	}

	/**
	 * Text bei leerer Liste.
	 */
	public function no_items() {
		esc_html_e( 'Keine Anfragen in dieser Ansicht.', 'hundegesundheit-praxis' );
	}
}
