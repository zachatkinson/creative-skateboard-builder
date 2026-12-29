/**
 * Where the shopper moves the graphic, drawn at once while the server checks it (spec: The editor (A2), The server
 * decides). The numbers are the server's: whole micrometres round the deck's middle, nose up, x across to the right
 * and y along to the tail, the width the graphic prints at, and its clockwise turn in degrees. The server keeps the
 * placement on the deck and works out its resolution and safe area; this only draws the move until it answers.
 */
import type { Move, Turn } from '../graphic-keys';
import type { Art } from './client';

/** A placement, with the height its width gives: the server's, as the view sends it (FRT-812). */
export type Place = Art[ 'place' ];

/** A width and a length, or a height. */
export interface Size {
	width: number;
	height: number;
}

/** A step of the arrows and the move buttons: 1/8 in. */
export const STEP = 3175;

/** How many steps Shift with an arrow moves it (#377, D-3821): 1 in. */
export const FAR = 8;

/** The step a turn takes with Shift held, its 1° turns' and its corner's (#377, D-3821). */
export const SHIFT_STEP = 15;

/** How much Larger and Smaller scale by. */
export const SCALE = 1.05;

/** How far each turn turns the graphic, in degrees: below 0 to the left. In the chunk, which alone turns it (#377). */
export const TURNS: Readonly< Record< Turn, number > > = {
	left90: -90,
	right90: 90,
	left1: -1,
	right1: 1,
	left15: -15,
	right15: 15,
};

/**
 * A placement moved. With Shift a move goes eight steps (an inch) and a 1° turn 15° (#377, D-3821).
 *
 * @param place  Where it is.
 * @param move   What the shopper asked.
 * @param pixels The graphic's size in pixels, which keeps its shape as it scales.
 * @param far    Whether Shift is held.
 */
export function moved(
	place: Place,
	move: Move,
	pixels: Size,
	far = false
): Place {
	const step = far ? FAR * STEP : STEP;
	switch ( move ) {
		case 'up':
			return { ...place, y: place.y - step };
		case 'down':
			return { ...place, y: place.y + step };
		case 'left':
			return { ...place, x: place.x - step };
		case 'right':
			return { ...place, x: place.x + step };
		case 'larger':
			return sized( place, place.width * SCALE, pixels );
		case 'smaller':
			return sized( place, place.width / SCALE, pixels );
		default:
			return turned( place, move, far );
	}
}

/**
 * A placement at another printed width, its middle kept.
 *
 * @param place  Where it is.
 * @param width  The width it prints at.
 * @param pixels The graphic's size in pixels.
 */
export function sized( place: Place, width: number, pixels: Size ): Place {
	const whole = Math.max( 1, Math.round( width ) );
	return {
		...place,
		width: whole,
		height: Math.round( ( whole * pixels.height ) / pixels.width ),
	};
}

/**
 * A placement turned.
 *
 * @param place Where it is.
 * @param move  Which way and how far.
 * @param far   Whether Shift is held: a 1° turn goes 15°.
 */
function turned( place: Place, move: Turn, far: boolean ): Place {
	const by =
		TURNS[ move ] *
		( far && 1 === Math.abs( TURNS[ move ] ) ? SHIFT_STEP : 1 );
	return { ...place, turn: circled( place.turn + by ) };
}

/**
 * A turn within one circle, 0 up to 360 degrees, whichever way it went round (F2-15).
 *
 * @param turn Degrees, clockwise.
 */
export function circled( turn: number ): number {
	return ( ( turn % 360 ) + 360 ) % 360;
}

/**
 * Radians as degrees.
 *
 * @param angle The angle.
 */
export function degrees( angle: number ): number {
	return ( angle * 180 ) / Math.PI;
}

/**
 * Degrees as radians: degrees()'s inverse, beside it (FRT-811).
 *
 * @param turn The angle, in degrees.
 */
export function radians( turn: number ): number {
	return ( turn * Math.PI ) / 180;
}

/**
 * A placement as the route takes it: `x,y,width,turn`.
 *
 * @param place The placement.
 */
export function written( place: Place ): string {
	return [ place.x, place.y, place.width, place.turn ]
		.map( ( number ) => Math.round( number ) )
		.join( ',' );
}

/**
 * A number with at most four decimals, as the server writes a share (Support\LayerPlace::decimal()).
 *
 * @param number The number.
 */
export function decimal( number: number ): string {
	return number.toFixed( 4 ).replace( /\.?0+$/, '' );
}

/**
 * The graphic's styles, as the server writes them (Front\BuilderView\ArtView): past the bleed in the frame, and in the
 * bleed that clips it.
 *
 * @param frame The frame's width and length.
 * @param bleed The bleed's width and length.
 * @param place The placement.
 */
export function styles(
	frame: Size,
	bleed: Size,
	place: Place
): { outside: string; art: string } {
	const left = place.x - Math.trunc( place.width / 2 );
	const top = place.y - Math.trunc( place.height / 2 );
	const box = ( whole: Size ): string =>
		[
			[ 'x', left + Math.trunc( whole.width / 2 ), whole.width ],
			[ 'y', top + Math.trunc( whole.height / 2 ), whole.height ],
			[ 'width', place.width, whole.width ],
			[ 'height', place.height, whole.height ],
		]
			.map(
				( [ name, part, of ] ) =>
					`--cbuild-layer-${ name }:${ decimal(
						( 100 * Number( part ) ) / Math.max( 1, Number( of ) )
					) }%`
			)
			.join( ';' ) + `;rotate:${ place.turn }deg`;
	return { outside: box( frame ), art: box( bleed ) };
}

/**
 * The frame's width and length, from the editor's box, `left top width length`. A part that is no number is 0, which
 * the styles draw as nothing, not as `NaN%` (D-2644).
 *
 * @param box The box.
 */
export function framed( box: string ): Size {
	const [ , , width = 0, height = 0 ] = box
		.split( ' ' )
		.map( ( part ) => Number( part ) )
		.map( ( number ) => ( Number.isFinite( number ) ? number : 0 ) );
	return { width, height };
}
