/**
 * Kursdetails und Kurstermine in der Seitenleiste des Editors.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var c = wp.components;
	var useSelect = wp.data.useSelect;
	var useEntityProp = wp.coreData.useEntityProp;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	var abstand = { display: 'grid', gap: '20px' };

	function useMeta() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );
		var paar = useEntityProp( 'postType', 'hgp_kurs', 'meta' );
		var meta = paar[ 0 ] || {};
		function setze( schluessel ) {
			return function ( wert ) {
				var neu = {};
				neu[ schluessel ] = wert;
				paar[ 1 ]( Object.assign( {}, meta, neu ) );
			};
		}
		return { postType: postType, meta: meta, setze: setze };
	}

	function text( label, wert, onChange, extra ) {
		return el( c.TextControl, Object.assign( { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true, label: label, value: wert || '', onChange: onChange }, extra || {} ) );
	}

	function KursDetails() {
		var m = useMeta();
		if ( 'hgp_kurs' !== m.postType ) {
			return null;
		}
		var meta = m.meta;
		var preisart = meta.hgp_preisart || 'keine';
		return el(
			Panel,
			{ name: 'hgp-kurs-details', title: __( 'Kursdetails', 'hundegesundheit-praxis' ), className: 'hgp-kurs-details' },
			el(
				'div',
				{ style: abstand },
				text( __( 'Umfang', 'hundegesundheit-praxis' ), meta.hgp_dauer, m.setze( 'hgp_dauer' ), { help: __( 'z. B. „4 Termine à 60 Minuten“', 'hundegesundheit-praxis' ) } ),
				el( c.TextareaControl, { __nextHasNoMarginBottom: true, label: __( 'Für wen ist der Kurs?', 'hundegesundheit-praxis' ), rows: 2, value: meta.hgp_zielgruppe || '', onChange: m.setze( 'hgp_zielgruppe' ) } ),
				el( c.TextareaControl, { __nextHasNoMarginBottom: true, label: __( 'Voraussetzungen', 'hundegesundheit-praxis' ), rows: 2, value: meta.hgp_voraussetzungen || '', onChange: m.setze( 'hgp_voraussetzungen' ) } ),
				text( __( 'Kursort', 'hundegesundheit-praxis' ), meta.hgp_kursort, m.setze( 'hgp_kursort' ), { help: __( 'Gilt für alle Termine, wenn dort kein eigener Ort steht. Leer lassen, wenn noch offen.', 'hundegesundheit-praxis' ) } ),
				el( c.SelectControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Preisangabe', 'hundegesundheit-praxis' ),
					value: preisart,
					options: [
						{ label: __( 'Keine Preisangabe', 'hundegesundheit-praxis' ), value: 'keine' },
						{ label: __( 'Fester Preis', 'hundegesundheit-praxis' ), value: 'fest' },
						{ label: __( 'Ab-Preis', 'hundegesundheit-praxis' ), value: 'ab' },
						{ label: __( 'Preis auf Anfrage', 'hundegesundheit-praxis' ), value: 'anfrage' },
					],
					onChange: m.setze( 'hgp_preisart' ),
				} ),
				( 'fest' === preisart || 'ab' === preisart ) &&
					text( __( 'Betrag in Cent', 'hundegesundheit-praxis' ), String( meta.hgp_preis_cent || '' ), function ( w ) {
						m.setze( 'hgp_preis_cent' )( parseInt( w, 10 ) || 0 );
					}, { type: 'number', min: 0, help: __( 'z. B. 12000 für 120,00 €', 'hundegesundheit-praxis' ) } ),
				( 'fest' === preisart || 'ab' === preisart ) &&
					text( __( 'Einheit', 'hundegesundheit-praxis' ), meta.hgp_preis_einheit, m.setze( 'hgp_preis_einheit' ), { help: __( 'z. B. „für den ganzen Kurs“', 'hundegesundheit-praxis' ) } ),
				el( c.ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Schaltflächen „Anfrage zu diesem Termin“ anzeigen', 'hundegesundheit-praxis' ),
					checked: false !== meta.hgp_anfrage_anzeigen,
					onChange: m.setze( 'hgp_anfrage_anzeigen' ),
				} )
			)
		);
	}

	function heute() {
		var d = new Date();
		return d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' );
	}

	function KursTermine() {
		var m = useMeta();
		if ( 'hgp_kurs' !== m.postType ) {
			return null;
		}
		var termine = Array.isArray( m.meta.hgp_termine ) ? m.meta.hgp_termine : [];
		function aendern( index, feld, wert ) {
			var neu = termine.map( function ( t, i ) {
				if ( i !== index ) {
					return t;
				}
				var kopie = Object.assign( {}, t );
				kopie[ feld ] = wert;
				if ( 'verfuegbarkeit' === feld || 'plaetze' === feld ) {
					kopie.stand = heute();
				}
				return kopie;
			} );
			m.setze( 'hgp_termine' )( neu );
		}
		function entfernen( index ) {
			m.setze( 'hgp_termine' )( termine.filter( function ( t, i ) {
				return i !== index;
			} ) );
		}
		function hinzufuegen() {
			m.setze( 'hgp_termine' )( termine.concat( [ { schluessel: Math.random().toString( 36 ).slice( 2, 10 ), beginn: '', ende: '', ort: '', verfuegbarkeit: 'offen', plaetze: null, stand: heute(), hinweis: '', extern_id: '' } ] ) );
		}
		return el(
			Panel,
			{ name: 'hgp-kurs-termine', title: __( 'Kurstermine', 'hundegesundheit-praxis' ), className: 'hgp-kurs-termine' },
			el(
				'div',
				{ style: abstand },
				termine.length === 0 && el( 'p', null, __( 'Noch keine Termine. Vergangene Termine werden auf der Website automatisch ausgeblendet.', 'hundegesundheit-praxis' ) ),
				termine.map( function ( t, i ) {
					return el(
						'fieldset',
						{ key: t.schluessel || i, style: { border: '1px solid var(--wp-components-color-gray-300, currentColor)', borderRadius: '4px', padding: '12px', display: 'grid', gap: '12px' } },
						el( 'legend', { style: { fontWeight: 600, padding: '0 4px' } }, __( 'Termin', 'hundegesundheit-praxis' ) + ' ' + ( i + 1 ) ),
						text( __( 'Beginn', 'hundegesundheit-praxis' ), t.beginn, function ( w ) {
							aendern( i, 'beginn', w );
						}, { type: 'datetime-local' } ),
						text( __( 'Ende (optional)', 'hundegesundheit-praxis' ), t.ende, function ( w ) {
							aendern( i, 'ende', w );
						}, { type: 'datetime-local' } ),
						text( __( 'Ort (optional)', 'hundegesundheit-praxis' ), t.ort, function ( w ) {
							aendern( i, 'ort', w );
						} ),
						el( c.SelectControl, {
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							label: __( 'Verfügbarkeit', 'hundegesundheit-praxis' ),
							value: t.verfuegbarkeit || 'offen',
							options: [
								{ label: __( 'Noch Plätze frei', 'hundegesundheit-praxis' ), value: 'offen' },
								{ label: __( 'Nur noch wenige Plätze', 'hundegesundheit-praxis' ), value: 'wenige' },
								{ label: __( 'Ausgebucht', 'hundegesundheit-praxis' ), value: 'ausgebucht' },
								{ label: __( 'Fällt aus', 'hundegesundheit-praxis' ), value: 'abgesagt' },
							],
							onChange: function ( w ) {
								aendern( i, 'verfuegbarkeit', w );
							},
						} ),
						text( __( 'Freie Plätze (optional)', 'hundegesundheit-praxis' ), null === t.plaetze || undefined === t.plaetze ? '' : String( t.plaetze ), function ( w ) {
							aendern( i, 'plaetze', '' === w ? null : Math.max( 0, parseInt( w, 10 ) || 0 ) );
						}, { type: 'number', min: 0, help: t.stand ? __( 'Stand:', 'hundegesundheit-praxis' ) + ' ' + t.stand.split( '-' ).reverse().join( '.' ) : '' } ),
						text( __( 'Hinweis (optional)', 'hundegesundheit-praxis' ), t.hinweis, function ( w ) {
							aendern( i, 'hinweis', w );
						} ),
						el( c.Button, { variant: 'secondary', isDestructive: true, onClick: function () {
							entfernen( i );
						} }, __( 'Termin entfernen', 'hundegesundheit-praxis' ) )
					);
				} ),
				el( c.Button, { variant: 'secondary', onClick: hinzufuegen }, __( 'Termin hinzufügen', 'hundegesundheit-praxis' ) )
			)
		);
	}

	wp.plugins.registerPlugin( 'hgp-kurs-details', { render: KursDetails } );
	wp.plugins.registerPlugin( 'hgp-kurs-termine', { render: KursTermine } );
} )( window.wp );
