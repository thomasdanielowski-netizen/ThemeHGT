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
			return [
				el( c.SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Was anzeigen?', 'hundegesundheit-praxis' ),
					value: props.attributes.teil,
					options: [
						{ label: __( 'Alles', 'hundegesundheit-praxis' ), value: 'alle' },
						{ label: __( 'Nur Fakten (Dauer, Preis, Ort, Zielgruppe)', 'hundegesundheit-praxis' ), value: 'fakten' },
						{ label: __( 'Nur Ablauf und Leistungsumfang', 'hundegesundheit-praxis' ), value: 'inhalt' },
						{ label: __( 'Nur Schaltfläche „Anfrage stellen“', 'hundegesundheit-praxis' ), value: 'anfrage' },
					],
					onChange: function ( wert ) {
						props.setAttributes( { teil: wert } );
					},
				} ),
				ebene( props ),
				schalter( props, 'anfrageZeigen', __( 'Schaltfläche „Anfrage stellen“ anzeigen', 'hundegesundheit-praxis' ) ),
			];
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
		'hgp/galerie': function ( props ) {
			var a = props.attributes;
			var galerien = wp.data.useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'postType', 'hgp_galerie', { per_page: 50, status: 'publish' } ) || [];
			}, [] );
			return [
				el( c.SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Galerie', 'hundegesundheit-praxis' ),
					value: String( a.galerie ),
					options: [ { label: __( 'Erste veröffentlichte Galerie', 'hundegesundheit-praxis' ), value: '0' } ].concat( galerien.map( function ( g ) {
						return { label: g.title.rendered || '#' + g.id, value: String( g.id ) };
					} ) ),
					onChange: function ( wert ) {
						props.setAttributes( { galerie: parseInt( wert, 10 ) || 0 } );
					},
				} ),
				el( c.SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Layout', 'hundegesundheit-praxis' ),
					value: a.layout,
					options: [
						{ label: __( 'Wie in der Galerie festgelegt', 'hundegesundheit-praxis' ), value: '' },
						{ label: __( 'Natürlich (ohne Beschnitt)', 'hundegesundheit-praxis' ), value: 'natuerlich' },
						{ label: __( 'Raster', 'hundegesundheit-praxis' ), value: 'raster' },
						{ label: __( 'Reihe', 'hundegesundheit-praxis' ), value: 'reihe' },
						{ label: __( 'Hauptbild mit Vorschaubildern', 'hundegesundheit-praxis' ), value: 'haupt' },
						{ label: __( 'Mosaik', 'hundegesundheit-praxis' ), value: 'mosaik' },
					],
					onChange: function ( wert ) {
						props.setAttributes( { layout: wert } );
					},
				} ),
				el( c.RangeControl, {
					label: __( 'Anzahl der Bilder (0 = alle)', 'hundegesundheit-praxis' ),
					value: a.anzahl,
					min: 0,
					max: 24,
					onChange: function ( wert ) {
						props.setAttributes( { anzahl: wert || 0 } );
					},
				} ),
				schalter( props, 'filter', __( 'Filter nach Bildkategorien anzeigen', 'hundegesundheit-praxis' ) ),
				schalter( props, 'unterschriften', __( 'Bildunterschriften anzeigen', 'hundegesundheit-praxis' ) ),
			];
		},
		'hgp/passende-artikel': function ( props ) {
			return [ ebene( props ) ];
		},
		'hgp/kurs-termine': function ( props ) {
			return [ ebene( props ) ];
		},
		'hgp/kurse': function ( props ) {
			return [
				el( c.RangeControl, {
					label: __( 'Anzahl der Kurse (0 = alle)', 'hundegesundheit-praxis' ),
					value: props.attributes.anzahl,
					min: 0,
					max: 12,
					onChange: function ( wert ) {
						props.setAttributes( { anzahl: wert || 0 } );
					},
				} ),
				ebene( props ),
			];
		},
		'hgp/anfrageformular': function ( props ) {
			return [
				el( c.TextControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Beschriftung der Schaltfläche', 'hundegesundheit-praxis' ),
					placeholder: __( 'Anfrage senden', 'hundegesundheit-praxis' ),
					value: props.attributes.schaltflaeche,
					onChange: function ( wert ) {
						props.setAttributes( { schaltflaeche: wert } );
					},
				} ),
				el( c.TextareaControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Bestätigung nach dem Absenden', 'hundegesundheit-praxis' ),
					placeholder: __( 'Vielen Dank! Ihre Anfrage ist angekommen. Sie erhalten so bald wie möglich eine Antwort.', 'hundegesundheit-praxis' ),
					value: props.attributes.bestaetigung,
					onChange: function ( wert ) {
						props.setAttributes( { bestaetigung: wert } );
					},
				} ),
			];
		},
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
					// Vorschau ist nicht bedienbar – Eingaben gehören auf die Website, nicht in den Editor.
					el(
						c.Disabled,
						null,
						el( ServerSideRender, {
							block: name,
							// Eigene CSS-Klassen trägt bereits der Editor-Rahmen – nicht doppelt anwenden.
							attributes: Object.assign( {}, props.attributes, { className: undefined } ),
							urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {},
						} )
					)
				);
			},
			save: function () {
				return null;
			},
		} );
	} );
} )( window.wp );
