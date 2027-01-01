/**
 * Plays the board's moments as a pick changes its parts: each part new to it from the deck up, each swapped, and the
 * outline over each (D-305, D-413).
 */
import type { Drawn } from '../types/state';
import { FADE, TIMES, play, type Moment } from './motion';

/**
 * How far apart each truck, and each wheel, starts.
 */
export const STAGGER = { trucks: 60, wheels: 40 } as const;

/** A layer of the board, as the view draws it. */
type Drawing = Drawn[ 'layers' ][ number ];

/**
 * A layer of the board, as the view gives it: what the moments read of it, its style where it has one (FRT-813).
 */
export type Layer = Pick< Drawing, 'key' | 'src' > &
	Partial< Pick< Drawing, 'style' > >;

/**
 * A moment for one layer: which, on which layer and by its place in the list, and after how long.
 */
type Cue = {
	moment: Moment;
	index: number;
	delay: number;
	layer: Layer;
};

/**
 * The moment of a part new to the board, by its slot. A part of another slot settles as a swap does.
 */
const BY_SLOT: Partial<
	Record< string, 'deck' | 'trucks' | 'wheels' | 'grip' >
> = {
	deck: 'deck',
	trucks: 'trucks',
	wheels: 'wheels',
	grip: 'grip',
};

/**
 * Each calm outline shown, by its layer: the timer that fades it.
 */
const held = new Map< Element, ReturnType< typeof setTimeout > >();

/**
 * The moments a new board shows: each part new to it, from the deck up, and each swapped for another. A part the
 * board no longer has is closed over by the stage's photos (see `close()`), since its element is gone.
 *
 * @param before The board's layers before.
 * @param after  Its layers now.
 */
export function cues( before: Layer[], after: Layer[] ): Cue[] {
	const was = new Map( before.map( ( layer ) => [ layer.key, layer.src ] ) );
	const counted: Partial< Record< Moment, number > > = {};
	const found: Cue[] = [];
	after.forEach( ( layer, index ) => {
		if ( was.has( layer.key ) ) {
			if ( was.get( layer.key ) !== layer.src ) {
				found.push( { moment: 'swapped', index, delay: 0, layer } );
			}
			return;
		}
		const moment = BY_SLOT[ layer.key.replace( /-\d+$/, '' ) ];
		if ( ! moment ) {
			found.push( { moment: 'swapped', index, delay: 0, layer } );
			return;
		}
		const seen = counted[ moment ] ?? 0;
		counted[ moment ] = seen + 1;
		const stagger =
			'trucks' === moment || 'wheels' === moment ? STAGGER[ moment ] : 0;
		found.push( { moment, index, delay: seen * stagger, layer } );
	} );
	return found;
}

/**
 * Which side of the board a layer stands on, from its place across it: -1 on the left, 1 on the right.
 *
 * @param layer The layer.
 */
export function side( layer: Layer ): number {
	const x = layer.style?.match( /--cbuild-layer-x:(-?[\d.]+)%/ );
	return x && Number( x[ 1 ] ) >= 50 ? 1 : -1;
}

/**
 * A moment's frames on its layer, `transform` and `opacity` alone.
 *
 * @param cue The moment.
 */
export function framesFor( cue: Cue ): Keyframe[] {
	const shown = { opacity: 1, transform: 'none' };
	switch ( cue.moment ) {
		case 'deck':
			// The deck settles onto the stage from just above.
			return [
				{ opacity: 0, transform: 'translateY(-4%) scale(1.03)' },
				shown,
			];
		case 'trucks':
			// Onto its holes.
			return [ { opacity: 0, transform: 'translateY(-40%)' }, shown ];
		case 'wheels':
			// Onto its axle end, turning a quarter.
			return [
				{
					opacity: 0,
					transform: `translateX(${ side( cue.layer ) * 60 }%) rotate(-90deg)`,
				},
				shown,
			];
		case 'grip':
			// From the nose to the tail: the stylesheet sets its origin at the nose.
			return [ { transform: 'scaleY(0)' }, { transform: 'none' } ];
		default:
			// The new part settles where the old one was.
			return [ { opacity: 0, transform: 'translateY(-8%)' }, shown ];
	}
}

/**
 * Play the board's moments on its drawn layers.
 *
 * @param board  The board's element.
 * @param before Its layers before.
 * @param after  Its layers now, in the order they are drawn.
 * @param quiet  Whether they only fade.
 */
export function build(
	board: Element | null,
	before: Layer[],
	after: Layer[],
	quiet: boolean
): void {
	eachCue( board, before, after, ( element, cue ) =>
		play( element, cue.moment, framesFor( cue ), quiet, cue.delay )
	);
}

/**
 * Each cue between two boards with the drawn layer it moves, for the moments and the outlines alike (S5-10).
 *
 * @param board  The board's element, or none.
 * @param before Its layers before.
 * @param after  Its layers now, in the order they are drawn.
 * @param run    Told each drawn layer a cue moves, and the cue.
 */
function eachCue(
	board: Element | null,
	before: Layer[],
	after: Layer[],
	run: ( element: Element, cue: Cue ) => void
): void {
	if ( ! board ) {
		return;
	}
	const drawn = layersOf( board );
	for ( const cue of cues( before, after ) ) {
		const element = drawn[ cue.index ];
		if ( element ) {
			run( element, cue );
		}
	}
}

/**
 * The board's drawn layers, in the order they are drawn: its children past the template that draws them.
 *
 * @param board The board's element.
 */
function layersOf( board: Element ): Element[] {
	return [ ...board.children ].filter(
		( child ) => 'TEMPLATE' !== child.tagName
	);
}

/**
 * The outline's frames: drawn in from just inside the part's box, so it never reaches past it, held, and gone.
 */
const OUTLINE: Keyframe[] = [
	{ opacity: 0, transform: 'scale(0.94)' },
	{ opacity: 1, transform: 'none', offset: 0.25 },
	{ opacity: 1, transform: 'none', offset: 0.7 },
	{ opacity: 0, transform: 'none' },
];

/**
 * After a pick, the area of the board each part new to it or swapped stands on is outlined for 600 ms (#138; D-413),
 * so the eye finds what changed; the build's sentence says it in words. The outline is each layer's `::after`, which
 * the stylesheet draws over its box and hides: moved here by `transform` and `opacity` alone, so nothing is laid out
 * again. Where it is calm, the outline shows at once, by the layer's `data-outlined`, and fades out over the last
 * 150 ms: no movement, 600 ms in all. A part removed has no layer left to outline, and the photos closing over it say
 * it.
 *
 * @param board  The board's element.
 * @param before Its layers before.
 * @param after  Its layers now, in the order they are drawn.
 * @param quiet  Whether moments only fade.
 */
export function outline(
	board: Element | null,
	before: Layer[],
	after: Layer[],
	quiet: boolean
): void {
	eachCue( board, before, after, ( layer ) => {
		if ( 'function' !== typeof layer.animate ) {
			return;
		}
		if ( ! quiet ) {
			play(
				layer,
				'outline',
				OUTLINE,
				false,
				0,
				// Stryker disable next-line StringLiteral: the fade is read only where the moment is calm, which this is not.
				'none',
				'::after'
			);
			return;
		}
		clearTimeout( held.get( layer ) );
		layer.setAttribute( 'data-outlined', '' );
		held.set(
			layer,
			setTimeout( () => {
				// Stryker disable next-line CallExpression: a spent timer, cleared or not, does nothing, and the layer's next outline sets its own.
				held.delete( layer );
				layer.removeAttribute( 'data-outlined' );
				play(
					layer,
					'outline',
					// Stryker disable next-line ArrayDeclaration: calm, it only fades, and its frames are not read.
					[],
					true,
					0,
					// Stryker disable next-line StringLiteral: any fade but in or none fades out.
					'out',
					'::after'
				);
			}, TIMES.outline - FADE )
		);
	} );
}

/**
 * Take every calm outline away at once: a moment cut short.
 */
export function dropOutlines(): void {
	for ( const [ layer, timer ] of held ) {
		clearTimeout( timer );
		layer.removeAttribute( 'data-outlined' );
	}
	// Stryker disable next-line CallExpression: a timer cleared stays cleared, and its layer is outlined again only by a new one.
	held.clear();
}
