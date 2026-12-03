/**
 * "Build a complete with this deck" follows the variation chosen in WooCommerce's form (Front\StartButton), printed
 * after WooCommerce's variation script. The build step (tools/inline-assets.cjs, L1-15) writes it as one line with no
 * comments.
 *
 * WooCommerce's `found_variation` and `reset_data` events (assets/js/frontend/add-to-cart-variation.js:318, :320 in
 * 11.3.0) carry no DOM event, so jQuery's are read: the plugin's one use of jQuery on a shop's pages, an exception to
 * the rule against it, since a plain listener does not hear them (the 1.6.0 audit's S7-5). The links are the
 * server's, one a variation, in the button's `data-cbuild-starts`; a variation not among them keeps the button's own,
 * in `data-cbuild-start`.
 *
 * @param view The page's window, which holds WooCommerce's jQuery.
 */
( function ( view: Window ): void {
	type Found = { variation_id: number } | undefined;
	type Wrapped = {
		on: (
			events: string,
			heard: ( event: unknown, found: Found ) => void
		) => Wrapped;
		each: ( each: ( this: HTMLElement ) => void ) => Wrapped;
		data: ( key: string ) => unknown;
		attr: ( name: string, value: string ) => Wrapped;
	};
	type Query = {
		( ready: ( $: Query ) => void ): void;
		( what: string | HTMLElement ): Wrapped;
	};
	const jQuery = ( view as unknown as { jQuery?: Query } ).jQuery;
	jQuery?.( ( $ ) => {
		$( '.variations_form' ).on(
			'found_variation reset_data',
			( event, found ) => {
				$( '.cbuild-start__link[data-cbuild-starts]' ).each(
					function () {
						const link = $( this );
						const starts = ( link.data( 'cbuildStarts' ) ||
							{} ) as Record< string, string >;
						const own = String( link.data( 'cbuildStart' ) );
						const chosen = found
							? starts[ found.variation_id ]
							: undefined;
						link.attr( 'href', chosen || own );
					}
				);
			}
		);
	} );
} )( window );

// A module to its tests, which import it; the build drops this line, and the page gets a script (L1-15).
export {};
