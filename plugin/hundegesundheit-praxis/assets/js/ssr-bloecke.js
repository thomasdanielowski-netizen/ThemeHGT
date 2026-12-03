/**
 * Editor-Ansicht der serverseitig gerenderten Blöcke: echte Ausgabe plus wenige Einstellungen.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	function ebene( props ) {
		return el( c.SelectControl, {
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
			label: __( 'Überschriftenebene', 'hundegesundheit-praxis' ),
			value: String( props.attributes.ueberschriftEbene ),
			options: [ { label: 'H2', value: '2' }, { label: 'H3', value: '3' }, { label: 'H4', value: '4' } ],
			onChange: function ( wert ) {
				props.setAttributes( { ueberschriftEbene: parseInt( wert, 10 ) } );
			},
		} );
	}

	function schalter( props, name, label ) {
		return el( c.ToggleControl, {
			__nextHasNoMarginBottom: true,
			label: label,
			checked: !! props.attributes[ name ],
			onChange: function ( wert ) {
				var neu = {};
				neu[ name ] = wert;
				props.setAttributes( neu );
			},
		} );
	}

	var einstellungen = {
		'hgp/angebot-details': function ( props ) {
			return [ ebene( props ), schalter( props, 'anfrageZeigen', __( 'Schaltfläche „Anfrage stellen“ anzeigen', 'hundegesundheit-praxis' ) ) ];
		},
		'hgp/kontaktdaten': function ( props ) {
			return [ schalter( props, 'adresseZeigen', __( 'Praxisadresse anzeigen (falls vorhanden)', 'hundegesundheit-praxis' ) ) ];
		},
		'hgp/preisuebersicht': function ( props ) {
			return [
				el( c.TextControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Tabellenbeschriftung für Screenreader', 'hundegesundheit-praxis' ),
					value: props.attributes.beschriftung,
					placeholder: __( 'Angebote mit Dauer und Preis', 'hundegesundheit-praxis' ),
					onChange: function ( wert ) {
						props.setAttributes( { beschriftung: wert } );
					},
				} ),
			];
		},
		'hgp/einsatzgebiet': null,
	};

	Object.keys( einstellungen ).forEach( function ( name ) {
		wp.blocks.registerBlockType( name, {
			edit: function ( props ) {
				var felder = einstellungen[ name ] ? einstellungen[ name ]( props ) : null;
				return el(
					'div',
					be.useBlockProps(),
					felder &&
						el(
							be.InspectorControls,
							null,
							el( c.PanelBody, { title: __( 'Einstellungen', 'hundegesundheit-praxis' ) }, felder )
						),
					el( ServerSideRender, {
						block: name,
						attributes: props.attributes,
						urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {},
					} )
				);
			},
			save: function () {
				return null;
			},
		} );
	} );
} )( window.wp );
