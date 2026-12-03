/**
 * Galerie bearbeiten: Bilder auswählen und sortieren, Bildunterschrift, Alternativtext,
 * Fokuspunkt und Bildkategorien je Bild. Fokuspunkt, Alternativtext und Kategorien gehören
 * zum Bild selbst und gelten überall, wo es verwendet wird.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var c = wp.components;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var useEntityProp = wp.coreData.useEntityProp;
	var MediaUpload = ( wp.blockEditor && wp.blockEditor.MediaUpload ) || ( wp.mediaUtils && wp.mediaUtils.MediaUpload );
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	var raster = { display: 'grid', gap: '16px' };

	function bildUrl( media, groesse ) {
		if ( ! media ) {
			return '';
		}
		var g = media.media_details && media.media_details.sizes;
		return ( g && g[ groesse ] && g[ groesse ].source_url ) || media.source_url;
	}

	function BildBearbeiten( props ) {
		var media = props.media;
		var meta = ( media && media.meta ) || {};
		var start = meta.hgp_fokus || { x: 0.5, y: 0.5 };
		var zustand = useState( {
			fokus: start,
			alt: media ? media.alt_text : '',
			unterschrift: props.eintrag.unterschrift || '',
			kategorien: ( media && media.hgp_bildkategorie ) || [],
			neu: '',
			speichert: false,
		} );
		var z = zustand[ 0 ];
		var setZ = function ( teil ) {
			zustand[ 1 ]( Object.assign( {}, z, teil ) );
		};
		var begriffe = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', 'hgp_bildkategorie', { per_page: 100, hide_empty: false } ) || [];
		}, [] );
		var core = useDispatch( 'core' );

		function speichern() {
			setZ( { speichert: true } );
			core.saveEntityRecord( 'postType', 'attachment', {
				id: media.id,
				alt_text: z.alt,
				meta: Object.assign( {}, meta, { hgp_fokus: z.fokus } ),
				hgp_bildkategorie: z.kategorien,
			} ).then( function () {
				props.onFertig( z.unterschrift );
			} );
		}

		function kategorieAnlegen() {
			var name = z.neu.trim();
			if ( ! name ) {
				return;
			}
			core.saveEntityRecord( 'taxonomy', 'hgp_bildkategorie', { name: name } ).then( function ( begriff ) {
				if ( begriff && begriff.id ) {
					setZ( { kategorien: z.kategorien.concat( [ begriff.id ] ), neu: '' } );
				}
			} );
		}

		return el(
			c.Modal,
			{ title: __( 'Bild bearbeiten', 'hundegesundheit-praxis' ), onRequestClose: props.onAbbrechen, size: 'medium' },
			el(
				'div',
				{ style: raster },
				el( c.FocalPointPicker, {
					__nextHasNoMarginBottom: true,
					label: __( 'Fokuspunkt (bleibt beim Zuschneiden sichtbar)', 'hundegesundheit-praxis' ),
					url: bildUrl( media, 'large' ),
					value: z.fokus,
					onChange: function ( wert ) {
						setZ( { fokus: wert } );
					},
				} ),
				el( c.TextControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Alternativtext (beschreibt das Bild für Menschen, die es nicht sehen)', 'hundegesundheit-praxis' ),
					value: z.alt,
					onChange: function ( wert ) {
						setZ( { alt: wert } );
					},
				} ),
				! z.alt.trim() && el( c.Notice, { status: 'warning', isDismissible: false }, __( 'Ohne Alternativtext ist das Bild für Screenreader nicht verständlich.', 'hundegesundheit-praxis' ) ),
				el( c.TextControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Bildunterschrift in dieser Galerie (optional)', 'hundegesundheit-praxis' ),
					help: __( 'Leer: die Bildunterschrift aus der Mediathek wird verwendet.', 'hundegesundheit-praxis' ),
					value: z.unterschrift,
					onChange: function ( wert ) {
						setZ( { unterschrift: wert } );
					},
				} ),
				el(
					'fieldset',
					{ style: { border: 0, margin: 0, padding: 0, display: 'grid', gap: '8px' } },
					el( 'legend', { style: { fontWeight: 600, marginBottom: '8px' } }, __( 'Bildkategorien (für den Filter)', 'hundegesundheit-praxis' ) ),
					begriffe.map( function ( b ) {
						return el( c.CheckboxControl, {
							key: b.id,
							__nextHasNoMarginBottom: true,
							label: b.name,
							checked: z.kategorien.indexOf( b.id ) !== -1,
							onChange: function ( an ) {
								var neu = z.kategorien.filter( function ( x ) {
									return x !== b.id;
								} );
								setZ( { kategorien: an ? neu.concat( [ b.id ] ) : neu } );
							},
						} );
					} ),
					el(
						'div',
						{ style: { display: 'flex', gap: '8px', alignItems: 'flex-end' } },
						el( c.TextControl, {
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							label: __( 'Neue Kategorie', 'hundegesundheit-praxis' ),
							value: z.neu,
							onChange: function ( wert ) {
								setZ( { neu: wert } );
							},
						} ),
						el( c.Button, { variant: 'secondary', onClick: kategorieAnlegen, __next40pxDefaultSize: true }, __( 'Anlegen', 'hundegesundheit-praxis' ) )
					)
				),
				el(
					'div',
					{ style: { display: 'flex', gap: '8px', justifyContent: 'flex-end' } },
					el( c.Button, { variant: 'tertiary', onClick: props.onAbbrechen }, __( 'Abbrechen', 'hundegesundheit-praxis' ) ),
					el( c.Button, { variant: 'primary', onClick: speichern, isBusy: z.speichert, disabled: z.speichert }, __( 'Übernehmen', 'hundegesundheit-praxis' ) )
				)
			)
		);
	}

	function GalerieBilder() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );
		var paar = useEntityProp( 'postType', 'hgp_galerie', 'meta' );
		var meta = paar[ 0 ] || {};
		var bilder = Array.isArray( meta.hgp_bilder ) ? meta.hgp_bilder : [];
		var ids = bilder.map( function ( b ) {
			return b.id;
		} );
		var medien = useSelect( function ( select ) {
			if ( ! ids.length ) {
				return {};
			}
			var liste = select( 'core' ).getEntityRecords( 'postType', 'attachment', { include: ids, per_page: 100, context: 'edit' } ) || [];
			var karte = {};
			liste.forEach( function ( m ) {
				karte[ m.id ] = m;
			} );
			return karte;
		}, [ ids.join( ',' ) ] );
		var bearbeiten = useState( null );

		if ( 'hgp_galerie' !== postType ) {
			return null;
		}

		function setzeBilder( neu ) {
			paar[ 1 ]( Object.assign( {}, meta, { hgp_bilder: neu } ) );
		}

		function verschieben( index, richtung ) {
			var ziel = index + richtung;
			if ( ziel < 0 || ziel >= bilder.length ) {
				return;
			}
			var neu = bilder.slice();
			var tmp = neu[ index ];
			neu[ index ] = neu[ ziel ];
			neu[ ziel ] = tmp;
			setzeBilder( neu );
		}

		function auswahl( medienListe ) {
			var alt = {};
			bilder.forEach( function ( b ) {
				alt[ b.id ] = b.unterschrift || '';
			} );
			setzeBilder( medienListe.map( function ( m ) {
				return { id: m.id, unterschrift: alt[ m.id ] || '' };
			} ) );
		}

		var offen = bearbeiten[ 0 ];
		var ohneAlt = bilder.filter( function ( b ) {
			return medien[ b.id ] && ! ( medien[ b.id ].alt_text || '' ).trim();
		} ).length;

		return el(
			wp.element.Fragment,
			null,
			el(
				Panel,
				{ name: 'hgp-galerie-bilder', title: __( 'Bilder der Galerie', 'hundegesundheit-praxis' ), className: 'hgp-galerie-bilder' },
				el(
					'div',
					{ style: raster },
					el( MediaUpload, {
						allowedTypes: [ 'image' ],
						multiple: true,
						gallery: true,
						value: ids,
						onSelect: auswahl,
						render: function ( o ) {
							return el( c.Button, { variant: 'primary', onClick: o.open, __next40pxDefaultSize: true }, ids.length ? __( 'Bilder auswählen und sortieren', 'hundegesundheit-praxis' ) : __( 'Bilder hinzufügen', 'hundegesundheit-praxis' ) );
						},
					} ),
					ids.length > 1 && el( 'p', { style: { margin: 0 } }, __( 'In der Mediathek können Sie die Reihenfolge per Ziehen ändern – oder hier mit den Pfeilen.', 'hundegesundheit-praxis' ) ),
					ohneAlt > 0 && el( c.Notice, { status: 'warning', isDismissible: false }, sprintf( /* translators: %d: Anzahl Bilder */ __( '%d Bild(er) ohne Alternativtext.', 'hundegesundheit-praxis' ), ohneAlt ) ),
					el(
						'ol',
						{ style: { listStyle: 'none', margin: 0, padding: 0, display: 'grid', gap: '8px' } },
						bilder.map( function ( b, i ) {
							var m = medien[ b.id ];
							var name = ( m && ( m.alt_text || ( m.title && m.title.raw ) ) ) || sprintf( /* translators: %d: Nummer */ __( 'Bild %d', 'hundegesundheit-praxis' ), i + 1 );
							return el(
								'li',
								{ key: b.id, style: { display: 'grid', gridTemplateColumns: '48px 1fr', gap: '8px', alignItems: 'center' } },
								m ? el( 'img', { src: bildUrl( m, 'thumbnail' ), alt: '', width: 48, height: 48, style: { objectFit: 'cover', borderRadius: '4px' } } ) : el( c.Spinner ),
								el(
									'div',
									null,
									el( 'div', { style: { fontSize: '12px', lineHeight: 1.3, marginBottom: '4px' } }, ( i + 1 ) + '. ' + name, m && ! ( m.alt_text || '' ).trim() ? ' ⚠' : '' ),
									el(
										'div',
										{ style: { display: 'flex', gap: '4px', flexWrap: 'wrap' } },
										el( c.Button, { size: 'small', variant: 'secondary', label: sprintf( /* translators: %s: Bildname */ __( '%s nach oben', 'hundegesundheit-praxis' ), name ), showTooltip: true, disabled: i === 0, accessibleWhenDisabled: true, onClick: function () {
											verschieben( i, -1 );
										} }, '↑' ),
										el( c.Button, { size: 'small', variant: 'secondary', label: sprintf( /* translators: %s: Bildname */ __( '%s nach unten', 'hundegesundheit-praxis' ), name ), showTooltip: true, disabled: i === bilder.length - 1, accessibleWhenDisabled: true, onClick: function () {
											verschieben( i, 1 );
										} }, '↓' ),
										el( c.Button, { size: 'small', variant: 'secondary', disabled: ! m, onClick: function () {
											bearbeiten[ 1 ]( i );
										} }, __( 'Bearbeiten', 'hundegesundheit-praxis' ) ),
										el( c.Button, { size: 'small', variant: 'tertiary', isDestructive: true, label: sprintf( /* translators: %s: Bildname */ __( '%s entfernen', 'hundegesundheit-praxis' ), name ), onClick: function () {
											setzeBilder( bilder.filter( function ( x, j ) {
												return j !== i;
											} ) );
										} }, __( 'Entfernen', 'hundegesundheit-praxis' ) )
									)
								)
							);
						} )
					)
				)
			),
			el(
				Panel,
				{ name: 'hgp-galerie-darstellung', title: __( 'Darstellung', 'hundegesundheit-praxis' ) },
				el( c.SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Standard-Layout', 'hundegesundheit-praxis' ),
					help: __( 'Kann im Block „Galerie“ je Seite abweichend gewählt werden.', 'hundegesundheit-praxis' ),
					value: meta.hgp_layout || 'natuerlich',
					options: [
						{ label: __( 'Natürlich (ohne Beschnitt)', 'hundegesundheit-praxis' ), value: 'natuerlich' },
						{ label: __( 'Raster (gleich große Kacheln)', 'hundegesundheit-praxis' ), value: 'raster' },
						{ label: __( 'Reihe (seitlich blättern)', 'hundegesundheit-praxis' ), value: 'reihe' },
						{ label: __( 'Hauptbild mit Vorschaubildern', 'hundegesundheit-praxis' ), value: 'haupt' },
						{ label: __( 'Mosaik (erstes Bild groß)', 'hundegesundheit-praxis' ), value: 'mosaik' },
					],
					onChange: function ( wert ) {
						paar[ 1 ]( Object.assign( {}, meta, { hgp_layout: wert } ) );
					},
				} )
			),
			null !== offen && bilder[ offen ] && el( BildBearbeiten, {
				key: bilder[ offen ].id,
				eintrag: bilder[ offen ],
				media: medien[ bilder[ offen ].id ],
				onAbbrechen: function () {
					bearbeiten[ 1 ]( null );
				},
				onFertig: function ( unterschrift ) {
					setzeBilder( bilder.map( function ( x, j ) {
						return j === offen ? Object.assign( {}, x, { unterschrift: unterschrift } ) : x;
					} ) );
					bearbeiten[ 1 ]( null );
				},
			} )
		);
	}

	wp.plugins.registerPlugin( 'hgp-galerie-bilder', { render: GalerieBilder } );
} )( window.wp );
