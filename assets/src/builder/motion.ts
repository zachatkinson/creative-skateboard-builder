/**
 * Plays each of the builder's moments on an element the templates drew, as a move, a fade or at once (spec: Milestone
 * 11, the motion; D-256, D-305).
 *
 * - **Moves** where the shopper allows motion and the kit's Motion is playful, through the Web Animations API,
 *   `transform` and `opacity` alone.
 * - **Fades**, 150 ms or less and opacity alone, under `prefers-reduced-motion` or on subtle (D-256).
 * - **Changes at once** where the browser animates nothing.
 *
 * The board's moments are in board-moments.ts, the boxes that slide in boxes.ts, the counting total in count.ts, and
 * cut.ts cuts them all short when the shopper acts again. Nothing is stored but what runs: the shopper's preference is
 * read from the media query each time.
 */

/**
 * Each moment's time in milliseconds, from the spec's table.
 */
export const TIMES = {
	deck: 280,
	trucks: 240,
	wheels: 220,
	swapped: 200,
	removed: 180,
	grip: 300,
	turn: 400,
	total: 300,
	cart: 400,
	outline: 600,
} as const;

export type Moment = keyof typeof TIMES;

/**
 * A fade's time, under reduced motion or subtle: 150 ms or less (D-256).
 */
export const FADE = 150;

/**
 * Whether a moment only fades: the shopper's device asks for reduced motion, or the kit's Motion is subtle.
 *
 * @param root The builder.
 */
export function calm( root: Element | null ): boolean {
	return (
		true === root?.classList.contains( 'cbuild--subtle' ) ||
		true === matchMedia?.( '(prefers-reduced-motion: reduce)' ).matches
	);
}

/**
 * The moments running, and the view transition, to cut short.
 */
const running = new Set< Animation >();
let crossing: { skipTransition: () => void } | undefined;

/**
 * Whether a step is crossing over now. For the view transition's life the browser hit-tests its pictures, not the
 * page, so a press lands on no control (#178).
 *
 * @return Whether a crossing runs.
 */
export function crossingOver(): boolean {
	return undefined !== crossing;
}

/**
 * Finish every animation running at once, and skip the view transition: a moment cut short.
 */
export function stopPlaying(): void {
	for ( const animation of [ ...running ] ) {
		animation.finish();
	}
	running.clear();
	crossing?.skipTransition();
	crossing = undefined;
}

/**
 * Play a moment on one element: its frames, or a fade where the moment is calm. An element the browser cannot
 * animate changes at once.
 *
 * @param element The element.
 * @param moment  The moment.
 * @param frames  Its frames, `transform` and `opacity` alone.
 * @param quiet   Whether it only fades.
 * @param delay   How long it waits to start, in milliseconds.
 * @param fade    The fade where it is calm: in, out, or none for a moment that only moves.
 * @param pseudo  The element's pseudo-element it plays on, such as `::after`, where it is not the element itself.
 */
export function play(
	element: Element,
	moment: Moment,
	frames: Keyframe[],
	quiet: boolean,
	delay = 0,
	fade: 'in' | 'out' | 'none' = 'in',
	pseudo?: string
): Animation | undefined {
	if (
		'function' !== typeof element.animate ||
		( quiet && 'none' === fade )
	) {
		return undefined;
	}
	const faded = 'in' === fade ? [ 0, 1 ] : [ 1, 0 ];
	const animation = element.animate(
		quiet ? faded.map( ( opacity ) => ( { opacity } ) ) : frames,
		{
			duration: quiet ? FADE : TIMES[ moment ],
			delay: quiet ? 0 : delay,
			// The builder's easing is the page's --cbuild-ease, whose one home is _tokens.scss, so a theme's curve is
			// the board's too (the 1.15.0 audit's F-1). With none, as with no styles, it moves at an even pace.
			easing:
				( ! quiet &&
					getComputedStyle( element ).getPropertyValue(
						'--cbuild-ease'
					) ) ||
				'linear',
			fill: 'backwards',
			...( pseudo ? { pseudoElement: pseudo } : {} ),
		}
	);
	animation.id = `cbuild-${ moment }`;
	running.add( animation );
	const done = () => running.delete( animation );
	animation.finished.then( done, done );
	return animation;
}

/**
 * Cross a step over with a view transition, the panel sliding the way the shopper is going; a fade where moments only
 * fade; at once where the browser has none. Firefox has no transition types, so the direction is a class on the
 * page's root for every browser (spec: Firefox).
 *
 * @param change  What changes the view.
 * @param forward Whether the shopper is going on, not back.
 * @param quiet   Whether moments only fade.
 */
export function cross(
	change: () => void,
	forward: boolean,
	quiet: boolean
): void {
	if ( 'function' !== typeof document.startViewTransition ) {
		change();
		return;
	}
	const page = document.documentElement;
	page.classList.toggle( 'cbuild-back', ! forward );
	page.classList.toggle( 'cbuild-calm', quiet );
	// The stylesheet's view-transition rules hold only while this mark is on, so a transition of the theme's or
	// another plugin's is left as its author made it.
	page.classList.add( 'cbuild-crossing' );
	const transition = document.startViewTransition( () => {
		change();
		return new Promise< void >( ( done ) => window.setTimeout( done ) );
	} );
	crossing = transition;
	const done = () => {
		// A newer transition keeps the mark; this one, the last or cut short, takes it away.
		if ( crossing === transition || undefined === crossing ) {
			crossing = undefined;
			page.classList.remove( 'cbuild-crossing' );
		}
	};
	transition.finished.then( done, done );
}
