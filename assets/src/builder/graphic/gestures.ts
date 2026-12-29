/**
 * The editor's pointer gestures on the deck (spec: The editor (A2)): one pointer drags the graphic, or a corner handle
 * scales it, or turns it with Option or Alt held (#377, D-3821); two pinch and twist it. The placement is sent once
 * the last lifts and the shopper pauses (COH-T-5, D-3104).
 */
import type { State } from '../shape';
import { sized, framed, written, type Place } from './place';
import type { Art } from './client';
import { current, drawn, editing, later, touched } from './moves';
import { least, scaled, snapped, turnedBy, twist, type Point } from './handles';

/**
 * A pointer on the deck: its ID, where it is, how wide the deck is drawn, in pixels, the corner handle it was taken
 * by, if any, and whether Option or Alt and Shift are held.
 */
export interface Pointer {
	id: number;
	x: number;
	y: number;
	across: number;
	handle?: string | undefined;
	alt?: boolean;
	shift?: boolean;
}

/** A pointer down on the deck: where the gesture began for it, and where it is now. */
interface Held {
	from: Point;
	at: Point;
}

/** The pointers on the deck, by ID. */
const held = new Map< number, Held >();

/** Where the graphic was when the gesture began, or last changed its pointers. */
// Stryker disable next-line ObjectLiteral: equivalent, as grab() sets it before drag() or drop() reads it.
let start: Place = { x: 0, y: 0, width: 1, height: 1, turn: 0 };

/**
 * Where the graphic was when the gesture's first pointer went down: the last lift sends only where it moved from there,
 * however many pointers came and went (RR-J-2, D-4215).
 */
// Stryker disable next-line ObjectLiteral: equivalent, as grab() sets it before drop() reads it.
let began: Place = { x: 0, y: 0, width: 1, height: 1, turn: 0 };

/** The corner handle a one-pointer gesture began on, or empty for a drag of the graphic. */
// Stryker disable next-line StringLiteral: equivalent, as grab() sets it before drag() reads it.
let handle = '';

/** Whether the corner turns the graphic, as Option or Alt said when the gesture last began. */
// Stryker disable next-line BooleanLiteral: equivalent, as grab() sets it before drag() reads it.
let turning = false;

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
 * A pointer goes down on the deck: one drags the graphic or takes a corner, two pinch and twist it.
 *
 * @param state The store's state.
 * @param event The pointer.
 */
export function grab( state: State, event: Pointer ): void {
	const art = editing( state )?.art;
	if ( art?.shown ) {
		const at = { x: event.x, y: event.y };
		if ( 0 === held.size ) {
			began = current( art );
		}
		held.set( event.id, { from: at, at } );
		// A second pointer pinches, which reads no corner, and a lift forgets the corner (drop()).
		handle = event.handle ?? '';
		turning = true === event.alt;
		rebased( art );
	}
}

/**
 * Two pointers: the graphic scales with their spread and turns with the line between them, its middle kept.
 *
 * @param art The placed graphic.
 */
function pinched( art: Art ): void {
	const [ one, two ] = [ ...held.values() ] as [ Held, Held ];
	const was = Math.hypot( one.from.x - two.from.x, one.from.y - two.from.y );
	const now = Math.hypot( one.at.x - two.at.x, one.at.y - two.at.y );
	const size = sized(
		start,
		Math.max(
			least( art.guides.cut.width, art.pixels ),
			( start.width * now ) / Math.max( 1, was )
		),
		art.pixels
	);
	drawn( art, {
		...size,
		turn: snapped(
			start.turn + twist( [ one.from, two.from ], [ one.at, two.at ] ),
			false
		),
	} );
}

/**
 * A pointer moves: the graphic follows one, or its corner does, and two pinch and twist it. An answer landing since is
 * not drawn over it (D-4202).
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
	touched();
	if ( held.size > 1 ) {
		pinched( art );
		return;
	}
	const scale = event.across > 0 ? framed( art.box ).width / event.across : 0;
	const moved = {
		x: ( pointer.at.x - pointer.from.x ) * scale,
		y: ( pointer.at.y - pointer.from.y ) * scale,
	};
	if ( '' === handle ) {
		drawn( art, {
			...start,
			x: Math.round( start.x + moved.x ),
			y: Math.round( start.y + moved.y ),
		} );
		return;
	}
	drawn(
		art,
		turning
			? turnedBy( start, handle, moved, true === event.shift )
			: scaled(
					start,
					handle,
					moved,
					art.pixels,
					least( art.guides.cut.width, art.pixels )
				)
	);
}

/**
 * A pointer lifts: once the last has, the placement is sent when the shopper pauses, where the gesture moved the
 * graphic from where its first pointer found it. A tap moves nothing, and sends nothing (ROT-F-708, D-4215).
 *
 * @param state The store's state.
 * @param event The pointer.
 */
export function drop( state: State, event: Pointer ): void {
	const art = editing( state )?.art;
	if ( undefined !== art && held.delete( event.id ) ) {
		handle = '';
		rebased( art );
		if ( 0 === held.size && written( start ) !== written( began ) ) {
			later( state );
		}
	}
}
