/**
 * Felder eines Angebots in der Seitenleiste des Editors („Angebotsdetails“).
 * Werte werden als Metafelder mit dem Beitrag gespeichert.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var __ = wp.i18n.__;
	var c = wp.components;
	var useSelect = wp.data.useSelect;
	var useEntityProp = wp.coreData.useEntityProp;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	var daten = window.hgpAngebot || {};

	function centZuText( cent ) {
		if ( ! cent ) {
			return '';
		}
		return ( cent / 100 ).toFixed( 2 ).replace( '.', ',' );
	}

	function textZuCent( text ) {
		var bereinigt = String( text ).replace( /\s|€/g, '' ).replace( /\.(?=\d{3}(\D|$))/g, '' ).replace( ',', '.' );
		var zahl = parseFloat( bereinigt );
		return isNaN( zahl ) || zahl < 0 ? 0 : Math.round( zahl * 100 );
	}

	function AngebotFelder() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );
		var paar = useEntityProp( 'postType', 'hgp_angebot', 'meta' );
		var meta = paar[ 0 ] || {};
		var setMeta = paar[ 1 ];
		var betragState = useState( null );
		var betragText = betragState[ 0 ];
		var setBetragText = betragState[ 1 ];

		if ( 'hgp_angebot' !== postType ) {
			return null;
		}

		function setze( schluessel ) {
			return function ( wert ) {
				var neu = {};
				neu[ schluessel ] = wert;
				setMeta( Object.assign( {}, meta, neu ) );
			};
		}

		var preisart = meta.hgp_preisart || 'keine';
		var ortOptionen = [ { label: __( 'Wie in den Einstellungen', 'hundegesundheit-praxis' ), value: 'global' } ];
		( daten.orte || [] ).forEach( function ( ort ) {
			ortOptionen.push( ort );
		} );
		var ortErlaubt = ortOptionen.some( function ( o ) {
			return o.value === ( meta.hgp_ort || 'global' );
		} );

		return el(
			Panel,
			{ name: 'hgp-angebot-felder', title: __( 'Angebotsdetails', 'hundegesundheit-praxis' ), className: 'hgp-angebot-felder' },
			el(
				'div',
				{ style: { display: 'grid', gap: '20px' } },
			el( c.TextControl, {
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
				label: __( 'Dauer', 'hundegesundheit-praxis' ),
				help: __( 'z. B. „60 Minuten“. Leer lassen, wenn keine Angabe passt.', 'hundegesundheit-praxis' ),
				value: meta.hgp_dauer || '',
				onChange: setze( 'hgp_dauer' ),
			} ),
			el( c.TextareaControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Für wen ist das Angebot?', 'hundegesundheit-praxis' ),
				value: meta.hgp_zielgruppe || '',
				rows: 2,
				onChange: setze( 'hgp_zielgruppe' ),
			} ),
			el( c.TextareaControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Ablauf (ein Schritt pro Zeile)', 'hundegesundheit-praxis' ),
				value: meta.hgp_ablauf || '',
				rows: 4,
				onChange: setze( 'hgp_ablauf' ),
			} ),
			el( c.TextareaControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Leistungsumfang (ein Punkt pro Zeile)', 'hundegesundheit-praxis' ),
				value: meta.hgp_leistungsumfang || '',
				rows: 4,
				onChange: setze( 'hgp_leistungsumfang' ),
			} ),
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
				onChange: setze( 'hgp_preisart' ),
			} ),
			( 'fest' === preisart || 'ab' === preisart ) &&
				el(
					Fragment,
					null,
					el( c.TextControl, {
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
						label: __( 'Betrag in Euro', 'hundegesundheit-praxis' ),
						help: __( 'z. B. 45 oder 45,50', 'hundegesundheit-praxis' ),
						inputMode: 'decimal',
						value: null === betragText ? centZuText( meta.hgp_preis_cent ) : betragText,
						onChange: function ( wert ) {
							setBetragText( wert );
							setze( 'hgp_preis_cent' )( textZuCent( wert ) );
						},
					} ),
					el( c.TextControl, {
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
						label: __( 'Einheit', 'hundegesundheit-praxis' ),
						help: __( 'z. B. „je Termin“ oder „für 5 Termine“', 'hundegesundheit-praxis' ),
						value: meta.hgp_preis_einheit || '',
						onChange: setze( 'hgp_preis_einheit' ),
					} ),
					! meta.hgp_preis_cent &&
						el( c.Notice, { status: 'warning', isDismissible: false }, __( 'Ohne Betrag wird kein Preis angezeigt.', 'hundegesundheit-praxis' ) )
				),
			daten.ortOffen
				? el(
						c.Notice,
						{ status: 'info', isDismissible: false },
						__( 'Arbeitsweise „Noch offen“: Bei diesem Angebot wird kein Ort angezeigt.', 'hundegesundheit-praxis' ),
						' ',
						el( 'a', { href: daten.einstellungenUrl }, __( 'Einstellungen öffnen', 'hundegesundheit-praxis' ) )
				  )
				: el(
						Fragment,
						null,
						el( c.SelectControl, {
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							label: __( 'Ort', 'hundegesundheit-praxis' ),
							value: ortErlaubt ? meta.hgp_ort || 'global' : 'global',
							options: ortOptionen,
							onChange: setze( 'hgp_ort' ),
						} ),
						! ortErlaubt &&
							el(
								c.Notice,
								{ status: 'warning', isDismissible: false },
								__( 'Der gespeicherte Ort passt nicht zur Arbeitsweise in den Einstellungen. Angezeigt wird der Ort aus den Einstellungen.', 'hundegesundheit-praxis' )
							),
						el( c.TextControl, {
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							label: __( 'Hinweis zum Ort', 'hundegesundheit-praxis' ),
							help: __( 'optional, z. B. „auch draußen möglich“', 'hundegesundheit-praxis' ),
							value: meta.hgp_ortshinweis || '',
							onChange: setze( 'hgp_ortshinweis' ),
						} )
				  ),
			el( c.ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Schaltfläche „Anfrage stellen“ anzeigen', 'hundegesundheit-praxis' ),
				help: daten.kontaktseite
					? __( 'Führt zur Kontaktseite; das Angebot ist im Formular vorausgewählt.', 'hundegesundheit-praxis' )
					: __( 'Es ist keine Kontaktseite festgelegt – die Schaltfläche wird erst angezeigt, wenn eine festgelegt ist.', 'hundegesundheit-praxis' ),
				checked: false !== meta.hgp_anfrage_anzeigen,
				onChange: setze( 'hgp_anfrage_anzeigen' ),
			} ),
			false !== meta.hgp_anfrage_anzeigen &&
				el( c.TextControl, {
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					label: __( 'Beschriftung der Schaltfläche', 'hundegesundheit-praxis' ),
					placeholder: __( 'Anfrage stellen', 'hundegesundheit-praxis' ),
					value: meta.hgp_anfrage_text || '',
					onChange: setze( 'hgp_anfrage_text' ),
				} )
			)
		);
	}

	wp.plugins.registerPlugin( 'hgp-angebot-felder', { render: AngebotFelder } );
} )( window.wp );
