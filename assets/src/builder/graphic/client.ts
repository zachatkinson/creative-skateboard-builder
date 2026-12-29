/**
 * The editor's client of the graphics routes (spec: The editor (A2)): it asks a route with the editor's nonce and reads
 * what the route answers, a placed graphic or a refusal's words. It keeps nothing between asks (COH-T-5, D-3104).
 */
import { pageConfig } from '../name';
import { inTime } from '../navigate';
import { signed } from '../route-client';
import type { State } from '../shape';

export type Graphic = NonNullable< State[ 'view' ][ 'graphic' ] >;

/**
 * The header the editor's nonce goes in, which `Rest\GraphicAnswers::nonce()` reads (W6-22, D-3920).
 */
const NONCE_HEADER = 'X-CBuild-Nonce';

/**
 * How long an upload may send nothing, and get no answer, before it is given up as a lost one (the 1.13.0 audit's F8).
 */
export const STALL = 30000;

/**
 * How long the server may take to answer once the upload's last byte has gone: its decode and checks of a large photo,
 * which the benchmarks hold to 15 s on the lane, with room for a host four times as slow (ROT-F-707).
 */
export const DECODE = 60000;
export type Art = Graphic[ 'art' ];

/**
 * The placed graphic an answer holds, or null where it holds none the editor can draw: the fields a move, a drag, the
 * picture, the 3D view and what is said read, each of its type (D-2644). The server decides the rest.
 *
 * @param body The answer, parsed.
 */
export function artOf( body: unknown ): Art | null {
	// A value that is not an object reads as no field of any type; null is the one that can't be read at all.
	if ( null === body ) {
		return null;
	}
	const art = body as Record< string, unknown >;
	const read = ( value: unknown, key: string ) =>
		( value as Record< string, unknown > | null | undefined )?.[ key ];
	const texts = [ art.src, art.at, art.box, art.token, art.spoken ].concat(
		[ 'deck', 'shape' ].map( ( key ) => read( art.styles, key ) )
	);
	const numbers = [ 'x', 'y', 'width', 'height', 'turn' ]
		.map( ( key ) => read( art.place, key ) )
		.concat(
			[ 'width', 'height' ].map( ( key ) => read( art.pixels, key ) )
		)
		.concat(
			[ 'width', 'height' ].map( ( key ) =>
				read( read( art.guides, 'bleed' ), key )
			)
		)
		// The cut line's width: a drag's and a pinch's floor (F2-2).
		.concat( read( read( art.guides, 'cut' ), 'width' ) );
	return texts.every( ( value ) => 'string' === typeof value ) &&
		numbers.every( ( value ) => 'number' === typeof value )
		? ( body as Art )
		: null;
}

/**
 * Why a placement or Remove graphic was not kept: the plugin's words, or the view's where no answer could be read or
 * the plugin did not write it.
 *
 * @param graphic The editor's view.
 * @param answer  The route's answer, or null where the network failed.
 */
export async function refusal(
	graphic: Graphic,
	answer: Response | null
): Promise< string > {
	// Stryker disable next-line ArrowFunction: equivalent, as an unread body of undefined is no refusal, as null is.
	return ours( await answer?.json().catch( () => null ), graphic.unsaved );
}

/**
 * The words of a refusal the plugin wrote, by its code under the plugin's prefix; else the view's own (#402, D-4078).
 * WordPress's own refusals, as `rest_no_route`, and a host's or another plugin's, are in no words the builder chose,
 * so none of them reaches the shopper as it came.
 *
 * @param read  The answer, parsed, or null.
 * @param words The view's words for a request not kept.
 */
export function ours( read: unknown, words: string ): string {
	const body = ( read ?? {} ) as { code?: unknown; message?: unknown };
	return 'string' === typeof body.code &&
		body.code.startsWith( 'cbuild_' ) &&
		'string' === typeof body.message
		? body.message
		: words;
}

/**
 * Ask a graphics route, with the editor's nonce; null where the network failed, or where the route has not answered
 * within LIMIT ms, as the state route's (D-364): the request is then aborted and given up as a lost one, so the editor
 * says so and its Back, Preview in 3D and Remove, which wait for a placement, are free again (ROT-F-702, D-4130).
 *
 * @param graphic The editor's view.
 * @param url     The route.
 * @param method  The method.
 * @param body    What is sent.
 * @param headers Its headers.
 */
export async function asked(
	graphic: Graphic,
	url: string,
	method: string,
	body: BodyInit,
	headers: Record< string, string > = {}
): Promise< Response | null > {
	try {
		return await inTime( ( signal ) =>
			fetch( url, {
				method,
				body,
				credentials: 'same-origin',
				signal,
				headers: signed( pageConfig().rest, {
					...headers,
					[ NONCE_HEADER ]: graphic.nonce,
				} ),
			} )
		);
	} catch {
		return null;
	}
}

/**
 * Send an upload to its route with the editor's nonce, telling how much has gone as it goes, which `fetch` can't: the
 * route's answer, or null where the network failed (#390, D-3826).
 *
 * @param graphic The editor's view.
 * @param url     The route.
 * @param body    The upload.
 * @param gone    Told the share sent, 0 to 1, as it is sent.
 */
export function sent(
	graphic: Graphic,
	url: string,
	body: FormData,
	gone: ( share: number ) => void
): Promise< Response | null > {
	return new Promise( ( resolve ) => {
		const request = new XMLHttpRequest();
		request.open( 'POST', url );
		const headers = signed( pageConfig().rest, {
			[ NONCE_HEADER ]: graphic.nonce,
		} );
		for ( const [ name, value ] of Object.entries( headers ) ) {
			request.setRequestHeader( name, value );
		}
		// An upload that sends nothing for STALL ms is given up as a lost one: the editor says so and is free again
		// (the 1.13.0 audit's F8). Each share sent waits again, so a large file on a slow line is not cut off. Once the
		// last byte has gone, the server's work on it has DECODE ms (ROT-F-707).
		let stalled: ReturnType< typeof setTimeout > | undefined;
		const watch = ( limit: number ) => {
			clearTimeout( stalled );
			stalled = setTimeout( () => request.abort(), limit );
		};
		request.upload.onload = () => watch( DECODE );
		request.upload.onprogress = ( event ) => {
			watch( STALL );
			if ( event.lengthComputable ) {
				gone( event.loaded / Math.max( 1, event.total ) );
			}
		};
		request.onload = () => {
			clearTimeout( stalled );
			try {
				resolve(
					new Response( request.responseText, {
						status: request.status,
					} )
				);
			} catch {
				// A status a Response can't hold is no answer the editor can read.
				resolve( null );
			}
		};
		request.onerror = () => {
			clearTimeout( stalled );
			resolve( null );
		};
		request.onabort = request.onerror;
		request.ontimeout = request.onerror;
		watch( STALL );
		request.send( body );
	} );
}
