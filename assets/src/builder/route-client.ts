/**
 * Speaks the state route's protocol (C-33): the address a move asks it at, and what its answer means, a view, the rate
 * limit's refusal in its own words, or a failure. When to ask is the navigator's (`navigate.ts`).
 */
import type { View } from './navigate';

/** What the route is asked with: its address for the kit, the post, the page's language, and the fetch. */
export interface Route {
	/** The state route's address for the kit, as WordPress writes it. */
	endpoint: string;
	/** The post the builder is on. */
	page: number;
	/** The page's language. */
	locale: string;
	/** A signed-in shopper's REST nonce, or none for a visitor (D-2158). */
	rest?: string | undefined;
	fetch: ( input: string, init?: RequestInit ) => Promise< Response >;
}

const PARAM = 'cbuild';

/**
 * The route's refusal past its rate limit, in its own words.
 */
export class Limited {
	/**
	 * @param message What the route says, which names when to try again.
	 */
	constructor( readonly message: string ) {}
}

/**
 * A refusal in the words given, or null, the form's fallback, where there are none to say.
 *
 * @param message The words, which may be none or no text.
 */
export function limited( message: unknown ): Limited | null {
	return 'string' === typeof message && '' !== message
		? new Limited( message )
		: null;
}

/**
 * The state route's address for a move: the build link's fields alone, then the page, the language and the view.
 *
 * @param deps   The endpoint, page and language.
 * @param fields The move's fields.
 */
export function route(
	deps: Route,
	fields: Iterable< [ string, string ] >
): string {
	const url = new URL( deps.endpoint );
	let any = false;
	for ( const [ name, value ] of fields ) {
		if ( name.startsWith( PARAM + '[' ) ) {
			url.searchParams.append( name, value );
			any = true;
		}
	}
	if ( ! any ) {
		// The clean page: a build link that says nothing, so that the answer still carries the view.
		url.searchParams.append( PARAM, '' );
	}
	// A builder on an archive or a template has no post: the route takes none then, and would refuse 0.
	if ( deps.page > 0 ) {
		url.searchParams.append( 'page', String( deps.page ) );
	}
	url.searchParams.append( 'locale', deps.locale );
	// The view alone, which is all the store draws: WordPress trims the answer to it (rest_filter_response_fields,
	// wp-includes/rest-api.php:953). The raw shelf and options stay in the route's answer for anyone else (#89).
	url.searchParams.append( '_fields', 'view' );
	return url.toString();
}

/**
 * The view an answer carries, or null: a view is whatever the server sent with an address in it.
 *
 * @param body The answer, parsed.
 */
export function viewOf( body: unknown ): View | null {
	const view = ( body as { view?: { url?: unknown } } | null )?.view;
	return typeof view?.url === 'string' ? ( view as View ) : null;
}

/**
 * A request's headers with a signed-in shopper's REST nonce, which WordPress needs to read the cookie as them: without
 * it, every REST route reads the shopper as a visitor (D-2158). A visitor has none, and sends none.
 *
 * @param rest    The REST nonce, or none.
 * @param headers The request's own headers.
 */
export function signed(
	rest: string | undefined,
	headers: Record< string, string >
): Record< string, string > {
	return rest ? { ...headers, 'X-WP-Nonce': rest } : headers;
}

/**
 * The route's view for a move's fields, its refusal past the rate limit, or null for any failure.
 *
 * @param to     The route.
 * @param fields The move's fields.
 * @param signal Aborts the request.
 * @param limit  A timer that gives the request up, cleared once it is answered or has failed.
 */
export async function ask(
	to: Route,
	fields: Iterable< [ string, string ] >,
	signal: AbortSignal,
	limit?: ReturnType< typeof setTimeout >
): Promise< View | Limited | null > {
	let body: unknown;
	try {
		const url = route( to, fields );
		const init = {
			signal,
			headers: signed( to.rest, { Accept: 'application/json' } ),
		};
		// A request the network failed is asked once again: WebKit fails it before the page is asked to unload, and the
		// second is still awaited when it is, so a Back is not lost to the fallback (#436, D-4252). One aborted is not,
		// nor one asked ahead, the one given a limit: nothing waits on it, and a request asked as the page moves away is
		// refused aloud in WebKit (D-4253).
		let response: Response;
		try {
			response = await to.fetch( url, init );
		} catch ( error ) {
			if ( limit || signal.aborted ) {
				throw error;
			}
			response = await to.fetch( url, init );
		}
		if ( 429 === response.status ) {
			// Whatever the answer is, null or text included, as an object: its message, if it has one.
			const { message } = Object( await response.json() ) as {
				message?: unknown;
			};
			return limited( message );
		}
		if ( ! response.ok ) {
			return null;
		}
		body = await response.json();
	} catch {
		// Unread, the body stays undefined, which is no view.
	} finally {
		clearTimeout( limit );
	}
	return viewOf( body );
}
