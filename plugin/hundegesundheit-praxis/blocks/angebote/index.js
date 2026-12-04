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

	// Ältere Blöcke speichern „Bilder anzeigen: aus“ als bilderZeigen = false.
	function bildwahl( a ) {
		return 'design' === a.bilder && false === a.bilderZeigen ? 'ausblenden' : a.bilder;
	}

	var BILDWAHL = [
		{ wert: 'design', label: __( 'Wie im Design vorgesehen', 'hundegesundheit-praxis' ) },
		{ wert: 'anzeigen', label: __( 'Bilder anzeigen', 'hundegesundheit-praxis' ) },
		{ wert: 'ausblenden', label: __( 'Bilder ausblenden', 'hundegesundheit-praxis' ) },
	];

	wp.blocks.registerBlockType( 'hgp/angebote', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = be.useBlockProps();
			var bilder = bildwahl( a );
			return el(
				'div',
				blockProps,
				// Werkzeugleiste (Gruppe „other“): auch in gesperrten Abschnitten erreichbar, z. B. auf der Startseite.
				el(
					be.BlockControls,
					{ group: 'other' },
					el( c.ToolbarDropdownMenu, {
						icon: 'format-image',
						label: __( 'Bilder auf den Karten', 'hundegesundheit-praxis' ),
						controls: BILDWAHL.map( function ( o ) {
							return {
								title: o.label,
								role: 'menuitemradio',
								isActive: bilder === o.wert,
								onClick: function () {
									props.setAttributes( { bilder: o.wert, bilderZeigen: true } );
								},
							};
						} ),
					} )
				),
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
						el( c.SelectControl, {
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							label: __( 'Bilder auf den Karten', 'hundegesundheit-praxis' ),
							help: __( 'Das Bild einer Karte ist das Beitragsbild des Angebots. Angebote ohne Beitragsbild erscheinen ohne Bild.', 'hundegesundheit-praxis' ),
							value: bilder,
							options: BILDWAHL.map( function ( o ) {
								return { label: o.label, value: o.wert };
							} ),
							onChange: function ( wert ) {
								props.setAttributes( { bilder: wert, bilderZeigen: true } );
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
				// Vorschau ohne klickbare Links: Ein Klick wählt den Block aus, statt die Karte im Editor zu öffnen.
				el(
					c.Disabled,
					null,
					el( ServerSideRender, {
						block: 'hgp/angebote',
						// Eigene CSS-Klassen trägt bereits der Editor-Rahmen – nicht doppelt anwenden.
						attributes: Object.assign( {}, a, { className: undefined } ),
						urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {},
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
