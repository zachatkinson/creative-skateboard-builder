/**
 * The editor's pointer gestures on the deck (spec: The editor (A2)): one pointer drags the graphic, two pinch it, and
 * the placement is sent once the last lifts and the shopper pauses (COH-T-5, D-3104).
 */
import type { State } from '../shape';
import { sized, framed, type Place } from './place';
import type { Art } from './client';
import { current, drawn, editing, later } from './moves';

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
