/**
 * Editor-Ansicht des Blocks „Angebote“: zeigt die echten Karten (serverseitig gerendert)
 * und bietet wenige, verständliche Einstellungen.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'hgp/angebote', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = be.useBlockProps();
			return el(
				'div',
				blockProps,
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Anzeige', 'hundegesundheit-praxis' ) },
						el( c.RangeControl, {
							label: __( 'Anzahl der Angebote (0 = alle)', 'hundegesundheit-praxis' ),
							value: a.anzahl,
							min: 0,
							max: 12,
							onChange: function ( wert ) {
								props.setAttributes( { anzahl: wert || 0 } );
							},
						} ),
						el( c.SelectControl, {
							label: __( 'Welche Angebote?', 'hundegesundheit-praxis' ),
							value: a.auswahl,
							options: [
								{ label: __( 'Alle aktiven Angebote', 'hundegesundheit-praxis' ), value: 'alle' },
								{ label: __( 'Nur die zum Artikel passenden', 'hundegesundheit-praxis' ), value: 'passend' },
							],
							onChange: function ( wert ) {
								props.setAttributes( { auswahl: wert } );
							},
						} ),
						el( c.ToggleControl, {
							label: __( 'Aktuelles Angebot auslassen (für „Weitere Angebote“)', 'hundegesundheit-praxis' ),
							checked: a.ohneAktuelles,
							onChange: function ( wert ) {
								props.setAttributes( { ohneAktuelles: wert } );
							},
						} ),
						el( c.ToggleControl, {
							label: __( 'Bilder anzeigen', 'hundegesundheit-praxis' ),
							checked: a.bilderZeigen,
							onChange: function ( wert ) {
								props.setAttributes( { bilderZeigen: wert } );
							},
						} ),
						el( c.SelectControl, {
							label: __( 'Überschriftenebene der Karten', 'hundegesundheit-praxis' ),
							value: String( a.ueberschriftEbene ),
							options: [
								{ label: 'H2', value: '2' },
								{ label: 'H3', value: '3' },
								{ label: 'H4', value: '4' },
							],
							onChange: function ( wert ) {
								props.setAttributes( { ueberschriftEbene: parseInt( wert, 10 ) } );
							},
						} )
					)
				),
				el( ServerSideRender, { block: 'hgp/angebote', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
