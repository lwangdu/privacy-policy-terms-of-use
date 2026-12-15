( function ( wp ) {
	const el = wp.element.createElement;
	const render = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	wp.blocks.registerBlockType( 'pptu/cookie-policy', {
		apiVersion: 3,
		title: wp.i18n.__( 'Cookie policy', 'privacy-policy-terms-of-use' ),
		icon: 'privacy',
		category: 'widgets',
		supports: { html: false },
		edit() {
			return el( 'div', wp.blockEditor.useBlockProps(),
				el( render, { block: 'pptu/cookie-policy' } )
			);
		},
		save: () => null,
	} );
}( window.wp ) );
