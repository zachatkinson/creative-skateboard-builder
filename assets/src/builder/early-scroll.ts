/**
 * Keeps a panel the shopper scrolled before its builder was ready where they left it (#94). Its listener goes on the
 * document as the script runs, before the store's.
 */

/**
 * Each panel the shopper scrolled before its builder was ready, and where they left it (#94). Hydrating a region takes
 * its `data-wp-each` items out and puts them back. WebKit lays the panel out in between, with its contents shorter, and
 * cuts its scroll back to the top; nothing puts it back. So, until the builder is ready, the panel is put back where
 * the shopper left it after each change inside it. A change ends its task before the next scroll event, so the note
 * is still the shopper's.
 */
const scrolled = new Map< Element, number >();

const keep = new MutationObserver( () => {
	scrolled.forEach( ( kept, panel ) => {
		panel.scrollTop = kept;
	} );
} );

/**
 * Notes where the shopper left a panel whose builder is not ready yet.
 *
 * @param event The scroll, listened for on the document, as a panel's own does not bubble.
 */
function scrollEarly( event: Event ): void {
	const panel = event.target;
	if (
		panel instanceof Element &&
		panel.matches( '.cbuild:not([data-ready]) .cbuild__body' )
	) {
		if ( ! scrolled.has( panel ) ) {
			keep.observe( panel, { childList: true, subtree: true } );
		}
		scrolled.set( panel, panel.scrollTop );
	}
}

/**
 * Lets a ready builder's panel scroll as the store moves it.
 *
 * @param builder The builder now ready.
 */
export function scrollReady( builder: Element ): void {
	builder.querySelectorAll( '.cbuild__body' ).forEach( ( panel ) => {
		scrolled.delete( panel );
	} );
	if ( 0 === scrolled.size ) {
		keep.disconnect();
	}
}

document.addEventListener( 'scroll', scrollEarly, true );
