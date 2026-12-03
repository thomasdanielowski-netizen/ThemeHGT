/**
 * Panel „Passende Angebote“ im Beitragseditor: Verweise von einem Artikel auf Angebote.
 * Die Angebotsseiten zeigen ihrerseits die Artikel, die auf sie verweisen.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var c = wp.components;
	var useSelect = wp.data.useSelect;
	var useEntityProp = wp.coreData.useEntityProp;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	function PassendeAngebote() {
		var daten = useSelect( function ( select ) {
			return {
				postType: select( 'core/editor' ).getCurrentPostType(),
				angebote: select( 'core' ).getEntityRecords( 'postType', 'hgp_angebot', { per_page: 50, status: 'publish', orderby: 'menu_order', order: 'asc' } ),
			};
		}, [] );
		var paar = useEntityProp( 'postType', 'post', 'meta' );
		var meta = paar[ 0 ] || {};
		if ( 'post' !== daten.postType ) {
			return null;
		}
		var gewaehlt = Array.isArray( meta.hgp_passendes_angebot ) ? meta.hgp_passendes_angebot : [];
		function umschalten( id, an ) {
			var neu = gewaehlt.filter( function ( x ) {
				return x !== id;
			} );
			if ( an ) {
				neu.push( id );
			}
			paar[ 1 ]( Object.assign( {}, meta, { hgp_passendes_angebot: neu } ) );
		}
		var inhalt;
		if ( ! daten.angebote ) {
			inhalt = el( c.Spinner );
		} else if ( ! daten.angebote.length ) {
			inhalt = el( 'p', null, __( 'Es gibt noch keine aktiven Angebote.', 'hundegesundheit-praxis' ) );
		} else {
			inhalt = el(
				'fieldset',
				{ style: { display: 'grid', gap: '8px', border: 0, padding: 0, margin: 0 } },
				el( 'legend', { className: 'screen-reader-text' }, __( 'Passende Angebote', 'hundegesundheit-praxis' ) ),
				daten.angebote.map( function ( a ) {
					return el( c.CheckboxControl, {
						key: a.id,
						__nextHasNoMarginBottom: true,
						label: a.title.raw || a.title.rendered,
						checked: gewaehlt.indexOf( a.id ) !== -1,
						onChange: function ( an ) {
							umschalten( a.id, an );
						},
					} );
				} )
			);
		}
		return el(
			Panel,
			{ name: 'hgp-passende-angebote', title: __( 'Passende Angebote', 'hundegesundheit-praxis' ) },
			el( 'p', null, __( 'Diese Angebote erscheinen unter dem Artikel. Der Artikel erscheint umgekehrt auf den Angebotsseiten.', 'hundegesundheit-praxis' ) ),
			inhalt
		);
	}

	wp.plugins.registerPlugin( 'hgp-passende-angebote', { render: PassendeAngebote } );
} )( window.wp );
