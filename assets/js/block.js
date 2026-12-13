/* New Post Alerts – "Subscribe form" block (rendered by PHP). */
( function ( wp ) {
	if ( ! wp || ! wp.blocks ) { return; }
	var el = wp.element.createElement;
	var ServerSideRender = wp.serverSideRender;
	var useBlockProps = wp.blockEditor && wp.blockEditor.useBlockProps;

	wp.blocks.registerBlockType( 'afojet/new-post-alerts-subscribe', {
		apiVersion: 2,
		title: 'New Post Alerts subscribe form',
		description: 'Let readers subscribe to new posts on WhatsApp.',
		category: 'widgets',
		icon: 'megaphone',
		keywords: [ 'whatsapp', 'subscribe', 'newsletter' ],
		supports: { html: false },
		edit: function () {
			var props = useBlockProps ? useBlockProps() : {};
			return el( 'div', props, el( ServerSideRender, { block: 'afojet/new-post-alerts-subscribe' } ) );
		},
		save: function () { return null; }
	} );
} )( window.wp );
