/**
 * The graphic's corner handles and two-finger twist (#377, D-3821; spec: The editor (A2)): a corner dragged scales the
 * graphic about the opposite corner, its shape always kept; with Option or Alt held it turns the graphic about its
 * middle, by 15° steps with Shift too; and any turn comes to rest on a quarter within 3°. The numbers are the server's,
 * whole micrometres round the deck's middle, nose up, turned clockwise; it keeps the placement and the size floor.
 */
import { sized, type Place, type Size } from './place';

/** A point on the deck, in micrometres from its middle: across to the right, along to the tail. */
export interface Point {
	x: number;
	y: number;
}

/** Within how many degrees of a quarter a turn comes to rest on it. */
export const QUARTER_SNAP = 3;

/** The step a turn takes with Shift held. */
export const SHIFT_STEP = 15;

/** The size floor's share of the deck's width: the server's, a tenth (Domain\Graphic\Covering). */
const FLOOR = 10;

/**
 * Degrees as radians.
 *
 * @param degrees The angle.
 */
const radians = ( degrees: number ): number => ( degrees * Math.PI ) / 180;

/**
 * A turn as the editor keeps it: whole degrees within one circle, by 15° with Shift, and on a quarter within 3° of one.
 *
 * @param turn  Degrees, clockwise.
 * @param shift Whether Shift is held.
 */
export function snapped( turn: number, shift: boolean ): number {
	const whole = shift
		? Math.round( turn / SHIFT_STEP ) * SHIFT_STEP
		: Math.round( turn );
	const quarter = Math.round( whole / 90 ) * 90;
	const kept = Math.abs( whole - quarter ) <= QUARTER_SNAP ? quarter : whole;
	return ( ( kept % 360 ) + 360 ) % 360;
}

/**
 * A corner of the graphic as it was placed: `nw`, `ne`, `sw` or `se` of its own unturned frame, as -1 or 1 each way.
 *
 * @param handle The handle's name.
 */
export function corner( handle: string ): Point {
	return {
		x: handle.endsWith( 'w' ) ? -1 : 1,
		y: handle.startsWith( 'n' ) ? -1 : 1,
	};
}

/**
 * A point of the graphic's own frame, from its middle, turned clockwise onto the deck.
 *
 * @param place Where the graphic is.
 * @param local The point, across then down the graphic, from its middle.
 */
function onDeck( place: Place, local: Point ): Point {
	const angle = radians( place.turn );
	return {
		x: place.x + local.x * Math.cos( angle ) - local.y * Math.sin( angle ),
		y: place.y + local.x * Math.sin( angle ) + local.y * Math.cos( angle ),
	};
}

/**
 * The narrowest the editor draws the graphic: its shorter side a tenth of the deck's width, as the server keeps it.
 *
 * @param deck   The deck's cut line, its width across.
 * @param pixels The graphic's size in pixels.
 */
export function least( deck: number, pixels: Size ): number {
	const floor = Math.ceil( deck / FLOOR );
	// Stryker disable next-line EqualityOperator: equivalent, as a square's two sides give the same floor.
	return pixels.width > pixels.height
		? Math.ceil( ( floor * pixels.width ) / Math.max( 1, pixels.height ) )
		: floor;
}

/**
 * The graphic scaled by a corner dragged: about the opposite corner, which stays where it was, its shape kept, no
 * narrower than the floor.
 *
 * @param start  Where the graphic was as the corner was taken.
 * @param handle The corner's name.
 * @param moved  How far the pointer has moved since, in micrometres on the deck.
 * @param pixels The graphic's size in pixels.
 * @param floor  The narrowest it is drawn.
 */
export function scaled(
	start: Place,
	handle: string,
	moved: Point,
	pixels: Size,
	floor: number
): Place {
	const sign = corner( handle );
	const half = {
		x: ( sign.x * start.width ) / 2,
		y: ( sign.y * start.height ) / 2,
	};
	const opposite = onDeck( start, { x: -half.x, y: -half.y } );
	const angle = radians( start.turn );
	// The pointer's move read along the graphic's own sides, then along its diagonal: the scale that keeps its shape.
	const along = {
		x: moved.x * Math.cos( angle ) + moved.y * Math.sin( angle ),
		y: -moved.x * Math.sin( angle ) + moved.y * Math.cos( angle ),
	};
	const diagonal = 4 * ( half.x ** 2 + half.y ** 2 );
	const by =
		diagonal > 0
			? 1 + ( 2 * ( along.x * half.x + along.y * half.y ) ) / diagonal
			: 1;
	const next = sized( start, Math.max( floor, start.width * by ), pixels );
	const middle = onDeck(
		{ ...start, ...opposite },
		{ x: ( sign.x * next.width ) / 2, y: ( sign.y * next.height ) / 2 }
	);
	return { ...next, x: Math.round( middle.x ), y: Math.round( middle.y ) };
}

/**
 * The graphic turned by a corner dragged round its middle with Option or Alt held.
 *
 * @param start  Where the graphic was as the corner was taken.
 * @param handle The corner's name, where the pointer was taken.
 * @param moved  How far the pointer has moved since, in micrometres on the deck.
 * @param shift  Whether Shift is held.
 */
export function turnedBy(
	start: Place,
	handle: string,
	moved: Point,
	shift: boolean
): Place {
	const sign = corner( handle );
	const from = onDeck( start, {
		x: ( sign.x * start.width ) / 2,
		y: ( sign.y * start.height ) / 2,
	} );
	const to = { x: from.x + moved.x, y: from.y + moved.y };
	const angle = ( point: Point ): number =>
		( Math.atan2( point.y - start.y, point.x - start.x ) * 180 ) / Math.PI;
	return {
		...start,
		turn: snapped( start.turn + angle( to ) - angle( from ), shift ),
	};
}

/**
 * The turn two fingers make: how far the line between them has turned, in degrees, clockwise.
 *
 * @param was The two where they began.
 * @param now The two where they are now.
 */
export function twist( was: [ Point, Point ], now: [ Point, Point ] ): number {
	const angle = ( [ one, two ]: [ Point, Point ] ): number =>
		Math.atan2( two.y - one.y, two.x - one.x );
	return ( ( angle( now ) - angle( was ) ) * 180 ) / Math.PI;
}
