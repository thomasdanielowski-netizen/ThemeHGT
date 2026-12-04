( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	wp.blocks.registerBlockType( 'hgp/demo-hinweis', {
		edit: function ( props ) {
			return el(
				'div',
				wp.blockEditor.useBlockProps( { className: 'hgp-hinweis-redaktion' } ),
				el( wp.components.TextareaControl, {
					label: __( 'Hinweis für die Redaktion (für Besucher unsichtbar)', 'hundegesundheit-praxis' ),
					value: props.attributes.text,
					onChange: function ( wert ) {
						props.setAttributes( { text: wert } );
					},
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
