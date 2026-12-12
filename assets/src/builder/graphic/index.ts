/**
 * The editor of the shopper's own graphic (spec: The editor (A2)): its own chunk, loaded when the shopper first uses
 * the editor, with its own budget line. It draws a move at once, sends the placement as numbers once the shopper
 * pauses, and shows what the server answers, which decides the placement, the resolution and the safe area. What it
 * says is the server's words, said politely at most once a second. It builds no markup: the template's elements are
 * bound to the view, which this changes.
 */
import { getConfig } from '@wordpress/interactivity';
import { NAME } from '../name';
import { nav } from '../nav';
import { signed } from '../route-client';
import type { Config, State } from '../shape';
import type { Move } from './keys';
import { framed, moved, sized, styles, written, type Place } from './place';

type Graphic = NonNullable< State[ 'view' ][ 'graphic' ] >;
type Art = Graphic[ 'art' ];

/** How long the editor waits after a move before it sends the placement. */
export const PAUSE = 150;

/** The least time between two things the editor says. */
export const SAYING = 1000;

/** How long an upload is on its way before the editor says so: a quick one says nothing (D-2254). */
export const BUSY = 300;

/** Where the graphic was when the server last kept it, while a move drawn since waits for its answer (D-2253). */
let kept: Place | null = null;

let sending: ReturnType< typeof setTimeout > | undefined;

/** How many moves the shopper has made: an answer to an ask made before the last of them is not drawn (D-2159). */
let moves = 0;
let saying: ReturnType< typeof setTimeout > | undefined;
let said = Number.NEGATIVE_INFINITY;

/**
 * The editor's view, where the view has one.
 *
 * @param state The store's state.
 */
function editing( state: State ): Graphic | null {
	return state.view.graphic ?? null;
}

/**
 * Where the graphic is now, as the view has it.
 *
 * @param art The placed graphic.
 */
function current( art: Art ): Place {
	return { ...art.place };
}

/**
 * Draw a placement at once, before the server answers.
 *
 * @param art   The placed graphic.
 * @param place Where it is now.
 */
export function drawn( art: Art, place: Place ): void {
	kept ??= current( art );
	const shown = styles(
		framed( art.box ),
		{
			width: art.guides.bleed.width,
			height: art.guides.bleed.height,
		},
		place
	);
	art.place = place;
	art.at = written( place );
	art.styles.outside = shown.outside;
	art.styles.art = shown.art;
}

/**
 * Move the graphic as a control or a key asks.
 *
 * @param state  The store's state.
 * @param wanted What the shopper asked.
 */
export function move( state: State, wanted: Move ): void {
	const art = editing( state )?.art;
	if ( ! art?.shown ) {
		return;
	}
	drawn( art, moved( current( art ), wanted, art.pixels ) );
	later( state );
}

/**
 * Send the placement once the shopper pauses.
 *
 * @param state The store's state.
 */
export function later( state: State ): void {
	// Stryker disable next-line UpdateOperator: equivalent, as only a change in the count is read.
	moves++;
	clearTimeout( sending );
	sending = setTimeout( () => {
		void placed( state );
	}, PAUSE );
}

/**
 * Fit to deck, Fill to edges or Reset: the server's.
 *
 * @param state The store's state.
 * @param which Which.
 */
export async function frame( state: State, which: string ): Promise< void > {
	clearTimeout( sending );
	await placed( state, { frame: which } );
}

/**
 * Send a placement or a framing, and show the server's answer.
 *
 * @param state      The store's state.
 * @param sent       The framing, as `frame`; with none, the placement the view has now.
 * @param sent.frame
 */
export async function placed(
	state: State,
	sent?: { frame: string }
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	const made = moves;
	const answer = await asked(
		graphic,
		graphic.routes.place.replace( 'TOKEN', graphic.art.token ),
		'PUT',
		JSON.stringify( {
			kit: graphic.kit,
			deck: graphic.deck,
			...( sent ?? { at: graphic.art.at } ),
		} ),
		{ 'Content-Type': 'application/json' }
	);
	// A move made since is drawn already and sent once the shopper pauses: its own answer is the one drawn.
	if ( made !== moves ) {
		return;
	}
	// An answer that says ok but holds no graphic the editor can draw is a lost one (D-2644).
	// Stryker disable next-line ArrowFunction: equivalent, as an unread body of undefined is no graphic, as null is.
	const body = answer?.ok ? await answer.json().catch( () => null ) : null;
	const art = artOf( body );
	if ( null === art ) {
		// Refused or lost, the placement is not kept: the editor says why, and the graphic goes back to where the server
		// last kept it, which the picture, the 3D view and the cart still hold (D-2253).
		graphic.said = answer?.ok
			? graphic.unsaved
			: await refusal( graphic, answer );
		if ( null !== kept ) {
			const back = kept;
			drawn( graphic.art, back );
		}
		kept = null;
		return;
	}
	kept = null;
	graphic.said = '';
	graphic.art = art;
	pictured( state, art );
	say( state, [ art.resolution, art.safe ].filter( Boolean ).join( ' ' ) );
}

/**
 * The placed graphic an answer holds, or null where it holds none the editor can draw: the fields a move, the picture
 * and the 3D view read, each of its type (D-2644). The server decides the rest.
 *
 * @param body The answer, parsed.
 */
function artOf( body: unknown ): Art | null {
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
async function refusal(
	graphic: Graphic,
	answer: Response | null
): Promise< string > {
	const read = ( await answer?.json().catch( () => null ) ) as {
		message?: unknown;
	} | null;
	return 'string' === typeof read?.message ? read.message : graphic.unsaved;
}

/**
 * Show the server's placement in the picture and the 3D view at once (D-2162): the graphic's layer over the deck, there
 * with no image until one is placed, takes the graphic and its new place, as does the deck's photo where it stands in
 * for the board (D-2250), and the 3D deck's underside takes the graphic where it lies. The view is not asked again, so
 * a move made meanwhile is not undone. An answer asked ahead was asked before the move, and is forgotten.
 *
 * @param state The store's state.
 * @param art   The placed graphic, as the server answered.
 */
export function pictured( state: State, art: Art ): void {
	nav( state ).forget();
	const layer = state.view.picture?.board?.layers.find(
		( one ) => 'graphic-1' === one.key
	);
	if ( layer ) {
		layer.src = art.src;
		layer.width = art.pixels.width;
		layer.height = art.pixels.height;
		layer.inner = art.styles.deck;
	}
	// A deck drawn by its photo takes the graphic in the photo's place, cut by the cut line's box (D-2250).
	const photo = state.view.picture?.items?.find( ( one ) => one.art )?.art;
	if ( photo ) {
		photo.src = art.src;
		photo.shape = art.styles.shape;
		photo.inner = art.styles.deck;
	}
	// The caption and the 3D canvas's name say the graphic (UX-11, D-2265): Remove graphic asks for the view again.
	const picture = state.view.picture;
	if ( picture?.graphic ) {
		picture.description = picture.graphic;
	}
	const deck = state.view.scene?.deck;
	if ( deck ) {
		deck.texture.bottom = art.src;
		deck.art = { ...art.place };
	}
}

/**
 * Ask the server for the view again, at the address it has: once the graphic is taken off, the picture and the 3D
 * view draw the deck as it is.
 *
 * @param state The store's state.
 */
export function again( state: State ): void {
	const go = nav( state );
	go.forget();
	go.go( {
		fields: new URL( state.view.url ).searchParams,
		history: 'replace',
		fallback: () => undefined,
	} );
}

/**
 * Say something politely, at most once a second: the last of what came in the meantime.
 *
 * @param state The store's state.
 * @param words What to say.
 */
export function say( state: State, words: string ): void {
	clearTimeout( saying );
	saying = setTimeout(
		() => {
			state.graphicSaid = words;
			said = Date.now();
		},
		Math.max( 0, said + SAYING - Date.now() )
	);
}

/**
 * Upload the graphic the form holds, and place it with Fit to deck.
 *
 * @param state The store's state.
 * @param form  The upload's form.
 */
export async function upload(
	state: State,
	form: HTMLFormElement
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	const file =
		form.querySelector< HTMLInputElement >( 'input[type=file]' )
			?.files?.[ 0 ];
	if ( undefined === file ) {
		form.reportValidity();
		return;
	}
	// One file at a time: a second press while one is on its way sends nothing (D-2254).
	if ( state.graphicSending ) {
		return;
	}
	const body = new FormData();
	body.append( 'graphic', file );
	// The kit the shopper is building: the server takes an upload only for a kit whose switch is on (D-2220).
	body.append( 'kit', String( graphic.kit ) );
	graphic.said = '';
	state.graphicSending = true;
	// Past a moment, the editor says the image is on its way, shown and said politely (D-2254).
	const busy = setTimeout( () => {
		graphic.sending = graphic.uploading;
		state.graphicSaid = graphic.uploading;
	}, BUSY );
	try {
		await uploaded( state, graphic, body, form );
	} finally {
		clearTimeout( busy );
		graphic.sending = '';
		state.graphicSending = false;
		// Its own words go once the answer comes, so the next upload is said again (#302); words said since are left.
		if ( graphic.uploading === state.graphicSaid ) {
			state.graphicSaid = '';
		}
	}
}

/**
 * Send an upload, and place it with Fit to deck once the server keeps it; or say why not.
 *
 * @param state   The store's state.
 * @param graphic The editor's view.
 * @param body    The upload.
 * @param form    The upload's form, emptied once the graphic is placed.
 */
async function uploaded(
	state: State,
	graphic: Graphic,
	body: FormData,
	form: HTMLFormElement
): Promise< void > {
	const answer = await asked( graphic, graphic.routes.upload, 'POST', body );
	const read = ( await answer?.json().catch( () => null ) ) as {
		token?: unknown;
		message?: unknown;
	} | null;
	if ( ! answer?.ok || 'string' !== typeof read?.token ) {
		// The server's own words, or the view's where no answer could be read: the network failed, or the host refused
		// the file before the plugin saw it (D-2222).
		// Words alone: a message of another type is no refusal the editor can say (D-2644).
		graphic.said =
			'string' === typeof read?.message ? read.message : graphic.failed;
		clear( form );
		return;
	}
	graphic.art.token = read.token;
	await placed( state, { frame: 'fit' } );
	form.reset();
}

/**
 * Once the store has drawn a refusal above the form, the form's control in focus brought clear of what sticks over the
 * page, by its scroll padding: the refusal pushed the Upload button under a phone's bar (WCAG 2.4.11; ALL-G-3, D-2428).
 *
 * @param form The upload's form.
 */
function clear( form: HTMLFormElement ): void {
	window.requestAnimationFrame( () => {
		const focused = form.ownerDocument.activeElement;
		if ( focused instanceof HTMLElement && form.contains( focused ) ) {
			focused.scrollIntoView( { block: 'nearest' } );
		}
	} );
}

/**
 * Take the graphic off the deck. The server deletes the upload where no saved build, line of the cart or order holds it
 * (#300, D-2737). The Remove graphic button goes with the editor, so focus moves to the file field, and what happened is
 * said once (D-2226).
 *
 * @param state The store's state.
 * @param field The upload's file field, where focus goes.
 */
export async function remove(
	state: State,
	field: HTMLElement | null = null
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	const answer = await asked(
		graphic,
		graphic.routes.remove,
		'DELETE',
		JSON.stringify( { kit: graphic.kit } ),
		{ 'Content-Type': 'application/json' }
	);
	if ( ! answer?.ok ) {
		// Refused or lost, the graphic stays, and the editor says why (D-2253).
		graphic.said = await refusal( graphic, answer );
		return;
	}
	graphic.said = '';
	graphic.art.shown = false;
	again( state );
	field?.focus();
	say( state, graphic.removed );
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
async function asked(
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

/** A pointer on the deck: its ID, where it is, and how wide the deck is drawn, in pixels. */
export interface Pointer {
	id: number;
	x: number;
	y: number;
	across: number;
}

/** A pointer down on the deck: where the gesture began for it, and where it is now. */
interface Held {
	from: { x: number; y: number };
	at: { x: number; y: number };
}

/** The pointers on the deck, by ID. */
const held = new Map< number, Held >();

/** Where the graphic was when the gesture began, or last changed its pointers. */
// Stryker disable next-line ObjectLiteral: equivalent, as grab() sets it before drag() or drop() reads it.
let start: Place = { x: 0, y: 0, width: 1, height: 1, turn: 0 };

/**
 * Begin the gesture again from where every pointer is now, as one goes down or lifts.
 *
 * @param art The placed graphic.
 */
function rebased( art: Art ): void {
	for ( const pointer of held.values() ) {
		pointer.from = { ...pointer.at };
	}
	start = current( art );
}

/**
 * A pointer goes down on the deck: one drags the graphic, two pinch it.
 *
 * @param state The store's state.
 * @param event The pointer.
 */
export function grab( state: State, event: Pointer ): void {
	const art = editing( state )?.art;
	if ( art?.shown ) {
		const at = { x: event.x, y: event.y };
		held.set( event.id, { from: at, at } );
		rebased( art );
	}
}

/**
 * A pointer moves: the graphic follows one, and scales with the spread of two, its middle kept.
 *
 * @param state The store's state.
 * @param event The pointer.
 */
export function drag( state: State, event: Pointer ): void {
	const art = editing( state )?.art;
	const pointer = held.get( event.id );
	if ( undefined === art || undefined === pointer ) {
		return;
	}
	pointer.at = { x: event.x, y: event.y };
	const pair = [ ...held.values() ];
	if ( pair.length > 1 ) {
		const [ one, two ] = pair as [ Held, Held ];
		const was = Math.hypot(
			one.from.x - two.from.x,
			one.from.y - two.from.y
		);
		const now = Math.hypot( one.at.x - two.at.x, one.at.y - two.at.y );
		drawn(
			art,
			sized(
				start,
				( start.width * now ) / Math.max( 1, was ),
				art.pixels
			)
		);
		return;
	}
	const scale = event.across > 0 ? framed( art.box ).width / event.across : 0;
	drawn( art, {
		...start,
		x: Math.round( start.x + ( pointer.at.x - pointer.from.x ) * scale ),
		y: Math.round( start.y + ( pointer.at.y - pointer.from.y ) * scale ),
	} );
}

/**
 * A pointer lifts: the placement is sent once the shopper pauses.
 *
 * @param state The store's state.
 * @param event The pointer.
 */
export function drop( state: State, event: Pointer ): void {
	const art = editing( state )?.art;
	if ( undefined !== art && held.delete( event.id ) ) {
		rebased( art );
		later( state );
	}
}
