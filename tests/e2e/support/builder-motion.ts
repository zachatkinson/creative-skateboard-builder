import { test, expect, Page } from './test';
import { fixture, id, heading, choose, pickDeck, settled } from './builder';

export type Seen = {
	id: string;
	name: string;
	duration: number;
	delay: number;
	iterations: number;
	properties: string[];
	pseudo: string;
};

/**
 * Watch the page for a second and a half: every animation it runs, and each view transition started.
 *
 * @param page The page.
 */
export const watch = ( page: Page ) =>
	page.evaluate( () => {
		const record = window as unknown as {
			seen: Map< Animation, unknown >;
			transitions: number;
			watched: boolean;
			amounts: string[];
			places: string[];
			said: { amount: string; status: string }[];
		};
		record.seen = new Map();
		record.transitions = 0;
		record.watched = false;
		record.amounts = [];
		record.places = [];
		record.said = [];
		// Each animation is noted as it is made, as well as at each frame: on a slow runner a frame can come after a
		// 220 ms moment with no delay has already ended, and getAnimations() no longer holds it (CI run 45590634639,
		// webkit-phone, the first wheel's).
		const note = ( animation: Animation ) => {
			if ( record.seen.has( animation ) ) {
				return;
			}
			const effect = animation.effect as KeyframeEffect | null;
			record.seen.set( animation, {
				id: animation.id,
				name: ( animation as CSSAnimation ).animationName ?? '',
				duration: Number( effect?.getComputedTiming().duration ?? 0 ),
				delay: Number( effect?.getTiming().delay ?? 0 ),
				iterations: Number(
					effect?.getComputedTiming().iterations ?? 0
				),
				properties: [
					...new Set(
						( effect?.getKeyframes() ?? [] ).flatMap(
							( keyframe ) =>
								Object.keys( keyframe ).filter(
									( key ) =>
										! [
											'offset',
											'computedOffset',
											'easing',
											'composite',
										].includes( key )
								)
						)
					),
				],
				pseudo: effect?.pseudoElement ?? '',
			} );
		};
		const animate = Element.prototype.animate;
		Element.prototype.animate = function (
			this: Element,
			...args: Parameters< Element[ 'animate' ] >
		) {
			const animation = animate.apply( this, args );
			// Once the caller has named it: the motion module sets its id after animate() returns.
			queueMicrotask( () => note( animation ) );
			return animation;
		};
		const start = document.startViewTransition?.bind( document );
		if ( start ) {
			document.startViewTransition = ( ( update: () => void ) => {
				record.transitions++;
				crossing++;
				const transition = start( update );
				transition.finished.finally( () => crossing-- );
				return transition;
			} ) as typeof document.startViewTransition;
		}
		// Watched for 1.5 s at least, and then until the page has been still for half a second: on a slow runner the
		// step crossed over after a fixed 1.5 s had run out, and its panel's slide went unseen (CI run 45356034288,
		// webkit-desktop). Eight seconds at most.
		const began = performance.now();
		const until = began + 1500;
		let still = began;
		let crossing = 0;
		const frame = () => {
			const amount = document.querySelector(
				'.cbuild-bar__amount > span:first-child'
			)?.textContent;
			// What the status region holds at each frame where it or the bar's amount changed: a screen reader hears
			// the total from it once, never a frame of the count (spec: The counting total).
			const status =
				document.querySelector( '.cbuild__status' )?.textContent ?? '';
			const last = record.said.at( -1 );
			if (
				! last ||
				last.status !== status ||
				( amount && last.amount !== amount )
			) {
				record.said.push( { amount: amount ?? '', status } );
			}
			if ( amount && amount !== record.amounts.at( -1 ) ) {
				record.amounts.push( amount );
				// Where the bar, its total and its controls are at each amount, and their sizes: the count must not move
				// or grow them. Each frame is written as the bar's size with each control's place and size inside it,
				// then where the bar is on the screen, then the page's scroll. The bar sticks to the foot of the screen
				// and stops where the builder ends, so a scroll of the page under it (as the picked card is kept in its
				// place, which WebKit did during the count) moves it on the page, or on the screen, and is no shift.
				const own = document.querySelector( '.cbuild-bar' );
				const frame0 = own?.getBoundingClientRect();
				const inside = [
					...document.querySelectorAll< HTMLElement >(
						'.cbuild-bar, .cbuild-bar__amount, .cbuild-bar a, .cbuild-bar button'
					),
				]
					.filter( ( control ) => null !== control.offsetParent )
					.map( ( control ) => {
						const box = control.getBoundingClientRect();
						return `${ Math.round( box.left - ( frame0?.left ?? 0 ) ) },${ Math.round( box.top - ( frame0?.top ?? 0 ) ) },${ Math.round( box.width ) }x${ Math.round( box.height ) }`;
					} )
					.join( ' ' );
				record.places.push(
					`${ inside } | ${ Math.round(
						frame0?.left ?? 0
					) },${ Math.round( frame0?.top ?? 0 ) } | ${ Math.round(
						window.scrollY
					) }`
				);
			}
			document.getAnimations().forEach( note );
			const now = performance.now();
			if (
				crossing > 0 ||
				document.getAnimations().length > 0 ||
				'true' ===
					document
						.querySelector( '.cbuild' )
						?.getAttribute( 'aria-busy' )
			) {
				still = now;
			}
			if ( now < began + 8000 && ( now < until || now - still < 500 ) ) {
				window.requestAnimationFrame( frame );
			} else {
				record.watched = true;
			}
		};
		window.requestAnimationFrame( frame );
	} );

export const seen = async ( page: Page ) => {
	// The recorder's own end, which it reaches by 8 s at most (watch()): a poll's 5 s ran out while a page kept busy
	// by load was still being watched (#277, D-3207).
	await page.waitForFunction(
		() => ( window as unknown as { watched: boolean } ).watched,
		undefined,
		{ timeout: 0 }
	);
	return page.evaluate( () => {
		const record = window as unknown as {
			seen: Map< Animation, Seen >;
			transitions: number;
			amounts: string[];
			places: string[];
			said: { amount: string; status: string }[];
		};
		return {
			animations: [ ...record.seen.values() ],
			transitions: record.transitions,
			amounts: record.amounts,
			places: record.places,
			said: record.said,
		};
	} );
};

/**
 * The builder's own moments, by the name the motion module gives each.
 *
 * @param animations What the page ran.
 * @param name       The moment's name, such as cbuild-deck.
 */
export const moment = ( animations: Seen[], name: string ) =>
	animations.filter( ( animation ) => name === animation.id );

export const pickAndStep = async ( page: Page ) => {
	await pickDeck( page, '8.0' );
	await settled( page );
	await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
		'aria-busy',
		'false'
	);
	// Next once the count has landed on the server's total, as the test's three moments follow one another. Pressed
	// during the count, the press ends it (a press ends every moment) and takes the deck step's width line away
	// (D-408): on webkit-phone under load the count was still running then, and its last frame was drawn on the
	// shorter step (#152, D-512). The count's own frames are what this test holds still.
	const total = page.locator( '.cbuild-bar__total .screen-reader-text' );
	await expect
		.poll( async () => {
			const amount = await page
				.locator( '.cbuild-bar__amount > :first-child' )
				.textContent();
			return ( await total.textContent() )?.endsWith( ` ${ amount }` );
		} )
		.toBe( true );
	await page
		.locator( '.cbuild' )
		.getByRole( 'button', { name: 'Next: Trucks' } )
		.first()
		.click();
	await expect( heading( page ) ).toHaveText(
		'Step 2 of 7: Choose your trucks'
	);
};

/**
 * Every one of the builder's moments, and of the step's view transition, moves transform and opacity alone.
 *
 * @param animations What the page ran.
 */
export const onlyTransformAndOpacity = ( animations: Seen[] ) => {
	for ( const animation of animations ) {
		if (
			animation.id.startsWith( 'cbuild-' ) ||
			animation.name.startsWith( 'cbuild-' )
		) {
			expect(
				animation.properties.filter(
					( property ) =>
						! [ 'transform', 'opacity' ].includes( property )
				),
				`${ animation.id || animation.name } ${ animation.pseudo }`
			).toEqual( [] );
			// The line that says a slow answer is drawing runs four times (D-308), and its own test holds that.
			if ( 'cbuild-drawing' !== animation.name ) {
				expect( animation.iterations ).toBe( 1 );
			}
		}
	}
};

/**
 * Under reduced motion or subtle: each of the builder's moments a fade, opacity alone, of 150 ms or less.
 *
 * @param animations What the page ran.
 */
export const faded = ( animations: Seen[] ) => {
	for ( const animation of animations ) {
		const what = `${ animation.id || animation.name } ${
			animation.pseudo
		}`;
		expect( animation.duration, what ).toBeLessThanOrEqual( 150 );
		if ( animation.id.startsWith( 'cbuild-' ) ) {
			expect( animation.properties, what ).toEqual( [ 'opacity' ] );
			expect( animation.delay, what ).toBe( 0 );
		}
	}
};

/**
 * Every moment in the spec's table, each as its name, the link that leads to it (null: the builder's own page) and
 * the press that plays it.
 *
 * @param page The page.
 */
export const momentsOf = (
	page: Page
): [
	string,
	Record< string, string | number > | null,
	() => Promise< void >,
][] => {
	const parts = {
		deck: id( 'builder-test-deck-8-0' ),
		trucks: id( 'builder-test-trucks-139' ),
		wheels: id( 'builder-test-wheels-54' ),
		bearings: id( 'builder-test-bearings' ),
		hardware: id( 'builder-test-bolts-1' ),
	};
	const builder = page.locator( '.cbuild' );
	return [
		[ 'deck', null, () => pickDeck( page, '8.0' ) ],
		[
			'step',
			{ deck: parts.deck, step: 'deck' },
			() =>
				builder
					.getByRole( 'button', { name: 'Next: Trucks' } )
					.first()
					.click(),
		],
		[
			'trucks',
			{ deck: parts.deck, step: 'trucks' },
			() => choose( page, 'Builder test trucks 139' ),
		],
		[
			'wheels',
			{ deck: parts.deck, trucks: parts.trucks, step: 'wheels' },
			() => choose( page, 'Builder test wheels 54' ),
		],
		[
			'swapped',
			{ ...parts, step: 'wheels' },
			() => choose( page, 'Builder test wheels 52' ),
		],
		[
			'grip',
			{ ...parts, step: 'grip' },
			() => choose( page, 'Builder test grip' ),
		],
		[
			'removed',
			// The risers are the part a shopper can leave off (D-246).
			{
				...parts,
				risers: id( 'builder-test-risers-1-4' ),
				step: 'risers',
			},
			() => builder.getByRole( 'radio', { name: 'No risers' } ).check(),
		],
		[
			'turn',
			{ deck: parts.deck, step: 'trucks' },
			() =>
				page
					.locator( '#cbuild-picture' )
					.getByRole( 'button', { name: 'Top', exact: true } )
					.click(),
		],
		[
			'cart',
			{ ...parts, grip: id( 'builder-test-grip' ), step: 'review' },
			() =>
				builder
					.getByRole( 'button', { name: 'Add to cart' } )
					.first()
					.click(),
		],
	];
};

/**
 * The builder's start, loaded. Only the tests that begin there load it: the rest open a build of their own, and
 * a load in the hook before each of them was thrown away (ALL-J2-15).
 *
 * @param page The page.
 */
export const atStart = async ( page: Page ) => {
	await page.goto( fixture().page );
	await page.waitForLoadState( 'load' );
};

export function noScriptSkip(): void {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"The moments are the store's; without it the page changes at once."
		);
	} );
}
