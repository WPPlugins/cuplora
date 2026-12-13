/**
 * Editor side of the Cuplora Advisor block.
 *
 * Plain JavaScript, no build step. The block is rendered on the server
 * (render.php), so the editor only shows a placeholder.
 */
( function ( blocks, element, i18n, blockEditor ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'cuplora/advisor', {
		edit: function () {
			var blockProps = blockEditor.useBlockProps( {
				style: {
					padding: '24px',
					border: '1px dashed #c3c4c7',
					borderRadius: '8px',
					textAlign: 'center',
				},
			} );

			return el(
				'div',
				blockProps,
				el( 'strong', null, __( 'Cuplora Advisor', 'cuplora' ) ),
				el(
					'p',
					null,
					__( 'The coffee & tea quiz appears here on the live page. Change its text and colour under Cuplora → Settings.', 'cuplora' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor );
