/**
 * The editor's client of the graphics routes (spec: The editor (A2)): it asks a route with the editor's nonce and reads
 * what the route answers, a placed graphic or a refusal's words. It keeps nothing between asks (COH-T-5, D-3104).
 */
import { getConfig } from '@wordpress/interactivity';
import { NAME } from '../name';
import { signed } from '../route-client';
import type { Config, State } from '../shape';

export type Graphic = NonNullable< State[ 'view' ][ 'graphic' ] >;
export type Art = Graphic[ 'art' ];

/**
 * The placed graphic an answer holds, or null where it holds none the editor can draw: the fields a move, the picture
 * and the 3D view read, each of its type (D-2644). The server decides the rest.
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
	const bleed = read( art.guides, 'bleed' );
	const texts = [ art.src, art.at, art.box, art.token ].concat(
		[ 'deck', 'shape' ].map( ( key ) => read( art.styles, key ) )
	);
	const numbers = [ 'x', 'y', 'width', 'height', 'turn' ]
		.map( ( key ) => read( art.place, key ) )
		.concat(
			[ 'width', 'height' ].map( ( key ) => read( art.pixels, key ) )
		)
		.concat( [ 'width', 'height' ].map( ( key ) => read( bleed, key ) ) );
	return texts.every( ( value ) => 'string' === typeof value ) &&
		numbers.every( ( value ) => 'number' === typeof value )
		? ( body as Art )
		: null;
}

/**
 * Why a placement or Remove graphic was not kept: the server's words, or the view's where no answer could be read.
 *
 * @param graphic The editor's view.
 * @param answer  The route's answer, or null where the network failed.
 */
export async function refusal(
	graphic: Graphic,
	answer: Response | null
): Promise< string > {
	const read = ( await answer?.json().catch( () => null ) ) as {
		message?: unknown;
	} | null;
	return 'string' === typeof read?.message ? read.message : graphic.unsaved;
}

/**
 * Ask a graphics route, with the editor's nonce; null where the network failed.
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
		return await fetch( url, {
			method,
			body,
			credentials: 'same-origin',
			headers: signed( ( getConfig( NAME ) as Partial< Config > ).rest, {
				...headers,
				'X-CBuild-Nonce': graphic.nonce,
			} ),
		} );
	} catch {
		return null;
	}
}
