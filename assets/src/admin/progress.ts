/**
 * A running import's progress, read again from the page itself a few seconds after each answer, so the bar moves
 * without a press of Check again (D-631). What the server says replaces the bar's value and its sentence; nothing is
 * drawn here. Once the page has no bar, the import has ended, and the page is loaded again to show how.
 */

/** How often a running import's progress is read again, in milliseconds. */
export const EVERY = 5000;

/** The ID of the bar, in `templates/admin/import.php`. */
const BAR = 'cbuild-progress';

/** The ID of the sentence beside the bar, in the same template. */
const SAID = 'cbuild-progress-said';

/**
 * Asks the server for the page. An answer that is not the page has no bar either: it is refused, a failure asked again,
 * not the import's end. That is a host's 502, 503 or 504 (ALL-F-1, D-2422), and an answer sent on elsewhere: the page
 * itself is never redirected, so one that was is a lapsed session's login page, which answers 200 (D-2640). WordPress's
 * own login check on the screen asks the admin to sign in again, and the next ask gets the page.
 *
 * @param url The page's address.
 */
function askPage( url: string ): Promise< string > {
	return window
		.fetch( url, { credentials: 'same-origin' } )
		.then( ( answer ) =>
			answer.ok && ! answer.redirected
				? answer.text()
				: Promise.reject( new Error( String( answer.status ) ) )
		);
}

/**
 * Writes the bar's value and its sentence as the page the server sent says them.
 *
 * @param doc  The page.
 * @param html The page the server sent.
 * @return Whether it had them: a page without both is an import that has ended.
 */
function written( doc: Document, html: string ): boolean {
	const page = new DOMParser().parseFromString( html, 'text/html' );
	const bar = page.getElementById( BAR );
	const said = page.getElementById( SAID );
	if ( null === bar || null === said ) {
		return false;
	}
	const here = doc.getElementById( BAR );
	here?.setAttribute( 'max', bar.getAttribute( 'max' ) ?? '1' );
	here?.setAttribute( 'value', bar.getAttribute( 'value' ) ?? '0' );
	const words = doc.getElementById( SAID );
	if ( null !== words && words.textContent !== said.textContent ) {
		words.textContent = said.textContent;
	}
	return true;
}

/**
 * Follows a running import's progress, where the page shows one.
 *
 * @param doc    The page.
 * @param ask    What asks the server for the page, by its address.
 * @param reload What loads the page again.
 * @return What stops it.
 */
export function follow(
	doc: Document = document,
	ask: ( url: string ) => Promise< string > = askPage,
	reload: () => void = () => window.location.reload()
): () => void {
	if ( null === doc.getElementById( BAR ) ) {
		return () => {};
	}
	let stopped = false;
	const look = () => {
		const url = new URL( doc.location.href );
		// The notice the address asked for, such as "The import has started.", is said once.
		url.searchParams.delete( 'notice' );
		ask( url.toString() )
			// A request that fails is asked again at the next turn. Only the request's failure is let go: one in what
			// follows is the script's own, and is not hidden.
			.catch( () => null )
			.then( ( html ) => {
				if ( stopped || null === html ) {
					return;
				}
				if ( ! written( doc, html ) ) {
					stop();
					reload();
				}
			} )
			// The next ask waits for this answer, so a slow one never lands after a newer one, and a slow host is not
			// sent a pile of asks (the front-end whole read's F4-7, D-3939).
			.finally( next );
	};
	let timer = 0;
	function next() {
		if ( ! stopped ) {
			timer = window.setTimeout( look, EVERY );
		}
	}
	function stop() {
		stopped = true;
		window.clearTimeout( timer );
	}
	next();
	return stop;
}
