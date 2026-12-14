import {
	now as pageNow,
	holdAnswers,
	painted,
	shiftsSince,
	watchShifts,
} from './support/held';
import { shiftsOf, recordShifts } from './support/shifts';
import { test, expect, Page, emojiDone } from './support/test';
import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import {
	fixture,
	id,
	linkTo,
	heading,
	choose,
	pickDeck,
	settled,
	isRoute,
} from './support/builder';

/**
 * The builder's moments: each step's crossing, a pick's settling and outline, the parts' arrivals, and each moment's
 * time on a slowed CPU. Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

// Spec (configurator): Milestone 11, the motion (D-256, D-305). Each moment moves for its time in the spec's table, by
// `transform` and `opacity` alone; under reduced motion or the kit's subtle each is a fade of 150 ms or less; a step
// crosses over by a view transition, faded where motion is calm, and at once where the browser has none.
test.describe( 'Motion', () => {
	type Seen = {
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
	const watch = ( page: Page ) =>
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
					duration: Number(
						effect?.getComputedTiming().duration ?? 0
					),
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
					document.querySelector( '.cbuild__status' )?.textContent ??
					'';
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
				if (
					now < began + 8000 &&
					( now < until || now - still < 500 )
				) {
					window.requestAnimationFrame( frame );
				} else {
					record.watched = true;
				}
			};
			window.requestAnimationFrame( frame );
		} );

	const seen = async ( page: Page ) => {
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
	const moment = ( animations: Seen[], name: string ) =>
		animations.filter( ( animation ) => name === animation.id );

	const pickAndStep = async ( page: Page ) => {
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
				return ( await total.textContent() )?.endsWith(
					` ${ amount }`
				);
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
	const onlyTransformAndOpacity = ( animations: Seen[] ) => {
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
	const faded = ( animations: Seen[] ) => {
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
	const momentsOf = (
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
				() =>
					builder.getByRole( 'radio', { name: 'No risers' } ).check(),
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

	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"The moments are the store's; without it the page changes at once."
		);
	} );

	/**
	 * The builder's start, loaded. Only the tests that begin there load it: the rest open a build of their own, and
	 * a load in the hook before each of them was thrown away (ALL-J2-15).
	 *
	 * @param page The page.
	 */
	const atStart = async ( page: Page ) => {
		await page.goto( fixture().page );
		await page.waitForLoadState( 'load' );
	};

	// The 1.7.0 audit's UX-1 (D-1801): the old panel and the new one slide the same way, toward the page's start edge
	// going on and toward its end going back, in a right-to-left page as in a left-to-right one.
	test( "the old panel and the new one slide the same way, in the page's direction", async ( {
		page,
	} ) => {
		await atStart( page );
		const slides = await page.evaluate( () => {
			const root = document.documentElement;
			const probe = document.createElement( 'div' );
			probe.style.cssText =
				'position: fixed; top: 0; left: 50%; width: 10px; height: 10px';
			document.body.append( probe );
			const at = ( name: string, end: boolean ) => {
				probe.style.animation = 'none';
				const still = probe.getBoundingClientRect().left;
				probe.style.animation = `${ name } 1000ms linear both paused`;
				const [ animation ] = probe.getAnimations();
				animation!.currentTime = end ? 1000 : 0;
				const moved = probe.getBoundingClientRect().left - still;
				probe.style.animation = 'none';
				return moved;
			};
			const way = ( back: boolean ) => {
				root.classList.toggle( 'cbuild-back', back );
				const moves = {
					in: at( 'cbuild-panel-in', false ),
					out: at( 'cbuild-panel-out', true ),
				};
				root.classList.remove( 'cbuild-back' );
				return moves;
			};
			const slid = {
				rtl: 'rtl' === getComputedStyle( root ).direction,
				on: way( false ),
				back: way( true ),
			};
			probe.remove();
			return slid;
		} );
		const start = slides.rtl ? 1 : -1;
		expect(
			slides.on,
			'going on, both slide toward the start edge'
		).toEqual( {
			in: -16 * start,
			out: 16 * start,
		} );
		expect( slides.back, 'going back, toward the end edge' ).toEqual( {
			in: 16 * start,
			out: -16 * start,
		} );
	} );

	test( 'the deck settles onto the stage in 280 ms, the total counts to the server’s, and the step crosses over', async ( {
		page,
	} ) => {
		await atStart( page );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await watch( page );
		await pickAndStep( page );
		const { animations, transitions, amounts, places, said } =
			await seen( page );

		const deck = moment( animations, 'cbuild-deck' );
		expect( deck ).toHaveLength( 1 );
		expect( deck[ 0 ]!.duration ).toBe( 280 );
		expect( deck[ 0 ]!.properties.sort() ).toEqual( [
			'opacity',
			'transform',
		] );
		expect( animations.map( ( animation ) => animation.name ) ).toContain(
			'cbuild-settle'
		);
		if (
			await page.evaluate(
				() => 'function' === typeof document.startViewTransition
			)
		) {
			expect( transitions, 'the step crossed over' ).toBeGreaterThan( 0 );
			expect(
				animations.some(
					( animation ) =>
						'cbuild-panel-in' === animation.name &&
						200 === animation.duration
				),
				'the panel slid in for 200 ms'
			).toBe( true );
		}
		onlyTransformAndOpacity( animations );
		// The total counted up from nothing through amounts between, and ended on the server's own string; the
		// frames are hidden from a screen reader, which hears the total from the status region.
		const bar = page.locator( '.cbuild-bar__amount' );
		await expect( bar ).toHaveAttribute( 'aria-hidden', 'true' );
		const total = await bar
			.locator( ':scope > span:first-child' )
			.textContent();
		expect( amounts.at( -1 ) ).toBe( total );
		expect( amounts.length, amounts.join( ' | ' ) ).toBeGreaterThan( 2 );
		// While it counts, the bar, its total and its controls hold the place and size the last amount gives them: no
		// layout shift, which CLS itself leaves out within 500 ms of the press (ROADMAP: Milestone 11).
		const [ inside0, screen0, scroll0 ] = places.at( -1 )!.split( ' | ' );
		expect(
			places.slice( 1 ).filter( ( place ) => {
				const [ inside, screen, scroll ] = place.split( ' | ' );
				return (
					inside !== inside0 ||
					( scroll === scroll0 && screen !== screen0 )
				);
			} ),
			amounts
				.map( ( amount, at ) => `${ amount }: ${ places[ at ] }` )
				.join( '\n' )
		).toEqual( [] );
		// A screen reader hears the total once, from the status region (spec: The counting total; M11 audit, finding
		// 3): the region took the total's sentence once, and held it while the amounts between were drawn.
		const story = said
			.map( ( one ) => `${ one.amount } | ${ one.status }` )
			.join( '\n' );
		const spoken = said
			.map( ( one ) => one.status )
			.filter( ( status, at, all ) => status !== all[ at - 1 ] );
		const between = said.filter(
			( one ) =>
				'' !== one.amount &&
				one.amount !== amounts[ 0 ] &&
				one.amount !== amounts.at( -1 )
		);
		expect( between.length, story ).toBeGreaterThan( 0 );
		// While it counted, the region held one sentence, with the total in it once (the width pressed before the pick
		// said its own total, before the count).
		const held = new Set( between.map( ( one ) => one.status ) );
		expect( held.size, `the status while it counted\n${ story }` ).toBe(
			1
		);
		const sentence = [ ...held ][ 0 ]!;
		expect( sentence.split( 'Total:' ), story ).toHaveLength( 2 );
		// It was set once, not once a frame: the region spoke it once.
		expect(
			spoken.filter( ( status ) => sentence === status ),
			story
		).toHaveLength( 1 );
	} );

	// "Never on load" (M11 audit, finding 8): a card settles when the shopper picks it, not when a link with a pick
	// is loaded and its card is drawn checked; and it still does on a pick.
	test( 'a card settles at a pick, never as a link with a pick loads', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		// Every CSS animation that starts on the page, from its first paint.
		await page.addInitScript( () => {
			const started: string[] = [];
			( window as unknown as { started: string[] } ).started = started;
			document.addEventListener(
				'animationstart',
				( event ) => started.push( event.animationName ),
				true
			);
		} );
		const started = () =>
			page.evaluate(
				() => ( window as unknown as { started: string[] } ).started
			);
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'deck' } )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeChecked();
		// Two frames for a settle that had started to be seen.
		await page.evaluate(
			() =>
				new Promise( ( done ) =>
					requestAnimationFrame( () => requestAnimationFrame( done ) )
				)
		);
		expect(
			await started(),
			'nothing settles as the page loads'
		).not.toContain( 'cbuild-settle' );
		expect(
			await page.evaluate( () =>
				document
					.getAnimations()
					.map(
						( animation ) =>
							( animation as CSSAnimation ).animationName
					)
			)
		).not.toContain( 'cbuild-settle' );

		await pickDeck( page, '8.25' );
		await expect
			.poll( started, { message: 'the card picked settles' } )
			.toContain( 'cbuild-settle' );
	} );

	test( 'the trucks slide in 60 ms apart, the wheels 40 ms apart and turning, each for its time', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await watch( page );
		await choose( page, 'Builder test trucks 139' );
		let { animations } = await seen( page );
		const trucks = moment( animations, 'cbuild-trucks' );
		expect( trucks.map( ( animation ) => animation.delay ) ).toEqual( [
			0, 60,
		] );
		expect( trucks.map( ( animation ) => animation.duration ) ).toEqual( [
			240, 240,
		] );
		onlyTransformAndOpacity( animations );

		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await watch( page );
		await choose( page, 'Builder test wheels 54' );
		( { animations } = await seen( page ) );
		const wheels = moment( animations, 'cbuild-wheels' );
		expect( wheels.map( ( animation ) => animation.delay ) ).toEqual( [
			0, 40, 80, 120,
		] );
		expect(
			new Set( wheels.map( ( animation ) => animation.duration ) )
		).toEqual( new Set( [ 220 ] ) );
		onlyTransformAndOpacity( animations );
	} );

	/**
	 * The trucks' step, ready, with the deck on the board.
	 *
	 * @param page The page.
	 */
	const atTrucks = async ( page: Page ) => {
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
	};

	// The changed area's highlight (#138, D-413): after a pick, the part's area of the board is outlined.
	test( 'a part picked is outlined on the board for 600 ms, on each of its layers, by transform and opacity alone', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await atTrucks( page );
		await watch( page );
		await choose( page, 'Builder test trucks 139' );
		const { animations } = await seen( page );
		const outlines = moment( animations, 'cbuild-outline' );
		expect( outlines, 'one outline a truck' ).toHaveLength( 2 );
		for ( const outlined of outlines ) {
			expect( outlined.duration ).toBe( 600 );
			expect( outlined.delay ).toBe( 0 );
			expect( outlined.iterations ).toBe( 1 );
			expect( outlined.pseudo ).toBe( '::after' );
			expect( [ ...outlined.properties ].sort() ).toEqual( [
				'opacity',
				'transform',
			] );
		}
		onlyTransformAndOpacity( animations );
		// The build sentence still says what changed: the outline is for the eye alone.
		await expect(
			page.locator( '#cbuild-picture .cbuild-picture__description' )
		).toContainText( 'Builder test trucks 139' );
		await expect(
			page.locator(
				'#cbuild-picture .cbuild-board__layer[data-outlined]'
			)
		).toHaveCount( 0 );
	} );

	for ( const calm of [ 'reduced motion', 'subtle' ] as const ) {
		test( `under ${ calm } the outline shows at once and fades in 150 ms or less, opacity alone`, async ( {
			page,
		} ) => {
			await page.emulateMedia( {
				reducedMotion:
					'reduced motion' === calm ? 'reduce' : 'no-preference',
			} );
			await atTrucks( page );
			if ( 'subtle' === calm ) {
				await page
					.locator( '.cbuild' )
					.evaluate( ( root ) =>
						root.classList.add( 'cbuild--subtle' )
					);
			}
			// The outline is noted as it is set, not polled for: it is marked 450 ms, and on CI's oldest leg (run
			// 47152979296) it fell between two polls of an expectation, as its screencast shows it drawn.
			await page.evaluate( () => {
				const record = window as unknown as {
					outlines: { count: number; opacity: string }[];
				};
				record.outlines = [];
				// Noted as each outline is set: the most marked at once, and the outline's opacity then.
				new MutationObserver( ( changes ) => {
					const layers = document.querySelectorAll(
						'#cbuild-picture .cbuild-board__layer[data-outlined]'
					);
					const set = changes.some( ( change ) =>
						( change.target as Element ).hasAttribute(
							'data-outlined'
						)
					);
					const first = layers[ 0 ];
					if ( set && first ) {
						record.outlines.push( {
							count: layers.length,
							opacity: getComputedStyle( first, '::after' )
								.opacity,
						} );
					}
				} ).observe( document.body, {
					subtree: true,
					attributes: true,
					attributeFilter: [ 'data-outlined' ],
				} );
			} );
			await watch( page );
			await choose( page, 'Builder test trucks 139' );
			const outlined = page.locator(
				'#cbuild-picture .cbuild-board__layer[data-outlined]'
			);
			// Shown without a move: each truck's layer marked, its outline drawn whole.
			await expect
				.poll( () =>
					page.evaluate(
						() =>
							(
								window as unknown as {
									outlines: { count: number }[];
								}
							 ).outlines.at( -1 )?.count ?? 0
					)
				)
				.toBe( 2 );
			expect(
				await page.evaluate(
					() =>
						(
							window as unknown as {
								outlines: { opacity: string }[];
							}
						 ).outlines.at( -1 )?.opacity
				)
			).toBe( '1' );
			const { animations } = await seen( page );
			const outlines = moment( animations, 'cbuild-outline' );
			expect( outlines, 'one fade a truck' ).toHaveLength( 2 );
			for ( const fade of outlines ) {
				expect( fade.properties ).toEqual( [ 'opacity' ] );
				expect( fade.pseudo ).toBe( '::after' );
			}
			faded( animations );
			await expect( outlined ).toHaveCount( 0 );
		} );
	}

	for ( const motion of [ 'no-preference', 'reduce' ] as const ) {
		test( `the outline moves nothing on the page${
			'reduce' === motion ? ' under reduced motion' : ''
		}: no layer of the board changes its place or size, and no layout shift`, async ( {
			page,
		}, info ) => {
			await page.emulateMedia( { reducedMotion: motion } );
			await atTrucks( page );
			// The pick's answer held a second, as the demo's host takes it (D-406).
			await holdAnswers( page );
			const chromium = info.project.name.startsWith( 'chromium' );
			if ( chromium ) {
				await watchShifts( page );
			}
			const from = await pageNow( page );
			await page.evaluate( () => {
				const record = window as unknown as {
					boxes: Set< string >;
					outlined: number;
				};
				record.boxes = new Set();
				record.outlined = 0;
				// At each frame an outline is shown or playing: where each of the board's layers and images is laid out,
				// its offsets, which a transform does not move. Every such frame must be the same.
				const began = performance.now();
				const frame = () => {
					const board = document.querySelector(
						'#cbuild-picture > .cbuild-board:not(.cbuild-board--top)'
					);
					const playing = document
						.getAnimations()
						.some(
							( animation ) => 'cbuild-outline' === animation.id
						);
					if (
						board &&
						( playing || board.querySelector( '[data-outlined]' ) )
					) {
						record.outlined++;
						record.boxes.add(
							[
								board,
								...board.querySelectorAll< HTMLElement >(
									'.cbuild-board__layer, .cbuild-board__image'
								),
							]
								.map( ( element ) => {
									const box = element as HTMLElement;
									return `${ box.offsetLeft },${ box.offsetTop },${ box.offsetWidth }x${ box.offsetHeight }`;
								} )
								.join( ' ' )
						);
					}
					if ( performance.now() < began + 4000 ) {
						window.requestAnimationFrame( frame );
					}
				};
				window.requestAnimationFrame( frame );
			} );
			await choose( page, 'Builder test trucks 139' );
			await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'aria-busy',
				'false',
				{ timeout: 10_000 }
			);
			// The outline seen, then gone, then every move of the builder's over (ALL-K-8, D-3007): a fixed second and a
			// half stood for the three.
			await expect
				.poll( () =>
					page.evaluate(
						() =>
							( window as unknown as { outlined: number } )
								.outlined
					)
				)
				.toBeGreaterThan( 0 );
			await expect(
				page.locator(
					'#cbuild-picture .cbuild-board__layer[data-outlined]'
				)
			).toHaveCount( 0 );
			await painted( page );
			const { boxes, outlined } = await page.evaluate( () => {
				const record = window as unknown as {
					boxes: Set< string >;
					outlined: number;
				};
				return {
					boxes: [ ...record.boxes ],
					outlined: record.outlined,
				};
			} );
			expect( outlined, 'the outline was seen' ).toBeGreaterThan( 0 );
			expect(
				boxes,
				'the board laid out the same at each frame'
			).toHaveLength( 1 );
			if ( chromium ) {
				const { counted, said } = await shiftsSince( page, from );
				expect( counted, `layout shift: ${ said }` ).toBe( 0 );
			}
		} );
	}

	for ( const calm of [ 'reduced motion', 'subtle' ] as const ) {
		test( `under ${ calm } every moment is a fade of 150 ms or less, opacity alone`, async ( {
			page,
		} ) => {
			await atStart( page );
			await page.emulateMedia( {
				reducedMotion:
					'reduced motion' === calm ? 'reduce' : 'no-preference',
			} );
			if ( 'subtle' === calm ) {
				// The kit's Motion on subtle puts the class on the builder's root, as the unit tests show the server
				// does; the store reads it at each moment.
				await page
					.locator( '.cbuild' )
					.evaluate( ( root ) =>
						root.classList.add( 'cbuild--subtle' )
					);
			}
			await watch( page );
			await pickAndStep( page );
			const { animations, transitions, amounts } = await seen( page );
			expect( moment( animations, 'cbuild-deck' ) ).toHaveLength( 1 );
			faded( animations );
			if (
				await page.evaluate(
					() => 'function' === typeof document.startViewTransition
				)
			) {
				expect( transitions, 'the step faded over' ).toBeGreaterThan(
					0
				);
			}
			// The total changes at once: no amount between.
			expect( amounts.length, amounts.join( ' | ' ) ).toBeLessThanOrEqual(
				2
			);
			expect(
				animations.filter(
					( animation ) => 'cbuild-settle' === animation.name
				),
				'the card does not settle'
			).toEqual( [] );
		} );
	}

	// Every moment in the spec's table, not the deck and the step alone, is a fade under both calm modes, and Add to
	// cart plays no move of its own: the Mini-Cart's count changing is the moment (M11 audit, finding 2).
	for ( const calm of [ 'reduced motion', 'subtle' ] as const ) {
		test( `under ${ calm } each moment in the table is a fade of 150 ms or less, and Add to cart sends nothing off`, async ( {
			page,
		} ) => {
			test.setTimeout( 120_000 );
			await page.emulateMedia( {
				reducedMotion:
					'reduced motion' === calm ? 'reduce' : 'no-preference',
			} );
			const builder = page.locator( '.cbuild' );
			for ( const [ name, link, act ] of momentsOf( page ) ) {
				await page.goto(
					null === link ? fixture().page : linkTo( link )
				);
				await expect( builder ).toHaveAttribute( 'data-ready', '' );
				if ( 'subtle' === calm ) {
					// As the server marks a kit whose Motion is subtle (see the test above).
					await builder.evaluate( ( root ) =>
						root.classList.add( 'cbuild--subtle' )
					);
				}
				await watch( page );
				await act();
				await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
				const { animations } = await seen( page );
				await test.step( name, () => faded( animations ) );
				if ( 'cart' === name ) {
					expect(
						moment( animations, 'cbuild-cart' ),
						'the board is not sent off'
					).toEqual( [] );
				}
			}
		} );
	}

	test( 'a step changes at once where the browser has no view transitions', async ( {
		page,
	} ) => {
		await atStart( page );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await page.evaluate( () => {
			Object.defineProperty( document, 'startViewTransition', {
				value: undefined,
				configurable: true,
			} );
		} );
		// Next's answer, asked ahead once the deck's answer lights it (D-355): in hand before the press.
		const ahead = page.waitForResponse(
			( response ) =>
				isRoute( response.url() ) &&
				response.url().includes( 'cbuild%5Bstep%5D=trucks' )
		);
		await pickDeck( page, '8.0' );
		await settled( page );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await ( await ahead ).finished();
		// Watched once the API is gone, so nothing of the watch's own can start a transition; each frame counted, the
		// frame the step's answer came in, and the first frame that shows the new heading (M11 audit, finding 4).
		await watch( page );
		await page.evaluate( () => {
			const record = window as unknown as {
				frame: number;
				answered: number[];
				headed: number;
			};
			record.frame = 0;
			record.answered = [];
			record.headed = -1;
			const was =
				document.querySelector( '.cbuild__heading' )?.textContent;
			const tick = () => {
				record.frame++;
				if (
					record.headed < 0 &&
					document.querySelector( '.cbuild__heading' )
						?.textContent !== was
				) {
					record.headed = record.frame;
				}
				window.requestAnimationFrame( tick );
			};
			window.requestAnimationFrame( tick );
			const own = window.fetch.bind( window );
			window.fetch = async ( ...args: Parameters< typeof fetch > ) => {
				const response = await own( ...args );
				if ( String( args[ 0 ] ).includes( '/cbuild/v1/' ) ) {
					await response.clone().text();
					record.answered.push( record.frame );
				}
				return response;
			};
			// Next's answer is asked ahead once it lights (D-355) and is in hand before the press: the press is the
			// moment the answer is there to show.
			document.addEventListener(
				'click',
				() => record.answered.push( record.frame ),
				{ capture: true }
			);
		} );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.first()
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		const { animations, transitions } = await seen( page );
		expect( transitions, 'no view transition started' ).toBe( 0 );
		expect(
			animations.filter( ( animation ) =>
				[ 'cbuild-panel-in', 'cbuild-panel-out' ].includes(
					animation.name
				)
			),
			'the panel did not slide'
		).toEqual( [] );
		const { answers, headed } = await page.evaluate( () => {
			const record = window as unknown as {
				answered: number[];
				headed: number;
			};
			return { answers: record.answered, headed: record.headed };
		} );
		const answer = answers.filter( ( at ) => at <= headed ).at( -1 );
		expect( answer, `answers at ${ answers.join( ', ' ) }` ).toBeDefined();
		expect(
			headed - answer!,
			'the heading changed in the frame after the answer'
		).toBeLessThanOrEqual( 1 );
		await expect(
			page.evaluate( () =>
				document.documentElement.classList.contains( 'cbuild-crossing' )
			)
		).resolves.toBe( false );
	} );

	test( 'the grip lays down on the top in 300 ms, a part swapped settles in 200 ms, and Add to cart sends the board off in 400 ms', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		const parts = {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			wheels: id( 'builder-test-wheels-54' ),
			bearings: id( 'builder-test-bearings' ),
			hardware: id( 'builder-test-bolts-1' ),
		};
		const ready = () =>
			expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'data-ready',
				''
			);

		await page.goto( linkTo( { ...parts, step: 'grip' } ) );
		await ready();
		await watch( page );
		await choose( page, 'Builder test grip' );
		let { animations } = await seen( page );
		const grip = moment( animations, 'cbuild-grip' );
		expect( grip ).toHaveLength( 1 );
		expect( grip[ 0 ]!.duration ).toBe( 300 );
		expect( grip[ 0 ]!.properties ).toEqual( [ 'transform' ] );

		await page.goto( linkTo( { ...parts, step: 'wheels' } ) );
		await ready();
		await watch( page );
		await choose( page, 'Builder test wheels 52' );
		( { animations } = await seen( page ) );
		const swapped = moment( animations, 'cbuild-swapped' );
		expect( swapped.length ).toBeGreaterThan( 0 );
		expect(
			new Set( swapped.map( ( animation ) => animation.duration ) )
		).toEqual( new Set( [ 200 ] ) );
		expect(
			moment( animations, 'cbuild-wheels' ),
			'a swap, not new wheels'
		).toEqual( [] );
		onlyTransformAndOpacity( animations );

		await page.goto(
			linkTo( {
				...parts,
				grip: id( 'builder-test-grip' ),
				step: 'review',
			} )
		);
		await ready();
		await watch( page );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.first()
			.click();
		( { animations } = await seen( page ) );
		const cart = moment( animations, 'cbuild-cart' );
		expect( cart ).toHaveLength( 1 );
		expect( cart[ 0 ]!.duration ).toBe( 400 );
		onlyTransformAndOpacity( animations );

		// A part removed: the risers left off, the stage's other photos close the gap in 180 ms (M11 audit, finding 2).
		await page.goto(
			linkTo( {
				...parts,
				risers: id( 'builder-test-risers-1-4' ),
				step: 'risers',
			} )
		);
		await ready();
		await watch( page );
		await page
			.locator( '.cbuild' )
			.getByRole( 'radio', { name: 'No risers' } )
			.check();
		( { animations } = await seen( page ) );
		const removed = moment( animations, 'cbuild-removed' );
		expect( removed.length ).toBeGreaterThan( 0 );
		expect(
			new Set( removed.map( ( animation ) => animation.duration ) )
		).toEqual( new Set( [ 180 ] ) );
		onlyTransformAndOpacity( animations );

		// The price changes: the estimate under the total fades in over 300 ms as the first deck brings it.
		await page.goto( fixture().page );
		await ready();
		await watch( page );
		await pickDeck( page, '8.0' );
		await settled( page );
		( { animations } = await seen( page ) );
		const total = moment( animations, 'cbuild-total' );
		expect( total ).toHaveLength( 1 );
		expect( total[ 0 ]!.duration ).toBe( 300 );
		expect( total[ 0 ]!.properties ).toEqual( [ 'opacity' ] );
	} );

	// Issue #46: the board turns over as a card does; under reduced motion it crosses over with a fade.
	for ( const motion of [ 'no-preference', 'reduce' ] as const ) {
		test( `turns the board over ${
			'reduce' === motion
				? 'with a fade under reduced motion'
				: 'in 400 ms by its transform alone'
		}`, async ( { page } ) => {
			await page.emulateMedia( { reducedMotion: motion } );
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			const turn = page
				.locator( '#cbuild-picture' )
				.getByRole( 'button', { name: 'Top', exact: true } );
			await expect( turn ).toBeVisible();
			await watch( page );
			await turn.click();
			await expect( turn ).toHaveAttribute( 'aria-pressed', 'true' );
			const turned = moment(
				( await seen( page ) ).animations,
				'cbuild-turn'
			);
			expect( turned ).toHaveLength( 1 );
			if ( 'reduce' === motion ) {
				faded( turned );
				return;
			}
			expect( turned[ 0 ]!.duration ).toBe( 400 );
			expect( turned[ 0 ]!.properties ).toEqual( [ 'transform' ] );
		} );
	}

	// Milestone 11's speed gates (ROADMAP: Milestone 11), as Chrome's guidance measures motion (D-306): with motion on
	// and the CPU slowed four times, each moment's interaction is under 200 ms from the input to the next paint (INP,
	// from Event Timing entries: no new tool); nothing shifts outside the input's 500 ms (CLS); and every animation the
	// trace shows runs on the compositor, off the main thread, so a slow CPU cannot make it stutter, or else changes
	// nothing that shows (Chromium's kAnimationHasNoVisibleChange, as the browser's own view-transition blend). The
	// trace is kept in tmp/motion-traces, which CI keeps as an artifact. The count's own frames, on the main thread,
	// are held still by the deck's test above.
	test( 'each moment answers within 200 ms on a CPU slowed four times, shifts nothing, runs on the compositor, and leaves a trace', async ( {
		page,
		browser,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium can slow its CPU and keep a trace (DevTools protocol).'
		);
		test.setTimeout( 180_000 );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		const builder = page.locator( '.cbuild' );
		const moments = momentsOf( page );
		const traces = path.join( process.cwd(), 'tmp', 'motion-traces' );
		mkdirSync( traces, { recursive: true } );
		// third_party/blink/renderer/core/animation/compositor_animations.h, FailureReason, as read in the Chromium
		// Playwright brings (159). The enum is Chromium's own, not a promise: a newer major fails here, so the bit is read
		// again before the test trusts it, never silently misread (ALL-J2-16).
		const NO_VISIBLE_CHANGE = 2 ** 17;
		const major = Number( browser.version().split( '.' )[ 0 ] );
		expect(
			major,
			"Chromium's FailureReason bits were read for major 159: check kAnimationHasNoVisibleChange's bit in compositor_animations.h, then move this"
		).toBe( 159 );
		const measured: string[] = [];
		const devtools = await page.context().newCDPSession( page );
		for ( const [ name, link, act ] of moments ) {
			await page.goto( null === link ? fixture().page : linkTo( link ) );
			await expect( builder ).toHaveAttribute( 'data-ready', '' );
			// Each moment is timed, not core's emoji polyfill reading the page as it loads (#49).
			await emojiDone( page );
			await devtools.send( 'Emulation.setCPUThrottlingRate', {
				rate: 4,
			} );
			// The shifts with no recent input, and what moved, from here (support/shifts.ts, D-3434).
			await page.evaluate( recordShifts, [ '.cbuild' ] );
			const since = await pageNow( page );
			await page.evaluate( () => {
				const recorded = window as unknown as {
					interactions: number[];
					frames: number[];
				};
				recorded.interactions = [];
				recorded.frames = [];
				new PerformanceObserver( ( list ) => {
					for ( const entry of list.getEntries() as PerformanceEventTiming[] ) {
						if ( entry.interactionId ) {
							recorded.interactions.push( entry.duration );
						}
					}
				} ).observe( {
					type: 'event',
					durationThreshold: 16,
				} as PerformanceObserverInit );
				// Recorded, not held: the frames over 50 ms, the page's work and WooCommerce's as well as the builder's.
				new PerformanceObserver( ( list ) => {
					for ( const entry of list.getEntries() ) {
						recorded.frames.push( entry.duration );
					}
				} ).observe( { type: 'long-animation-frame' } );
			} );
			const trace = path.join(
				traces,
				`${ info.project.name }-${ name }.json`
			);
			// The moment's answer, drawn, is what the trace must hold: Next's answer is asked ahead, so the press waits for
			// it with the builder not yet busy, and under load it came after the trace had stopped (#278, D-2614). A
			// moment the route answers is waited for until its view is drawn, however long the site takes; the turn
			// and the cart ask it nothing.
			const routed = ! [ 'turn', 'cart' ].includes( name );
			if ( routed ) {
				await page.evaluate( () => {
					( window as unknown as { drawn: Promise< void > } ).drawn =
						new Promise( ( done ) =>
							document.addEventListener(
								'cbuild:rendered',
								() => done(),
								{ once: true }
							)
						);
				} );
			}
			await browser.startTracing( page, { path: trace } );
			await act();
			if ( routed ) {
				await page.evaluate(
					() =>
						( window as unknown as { drawn: Promise< void > } )
							.drawn
				);
			}
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			// Every moment of the builder's over, the cart's 400 ms the longest, then two frames for the observers to
			// report (TEST-3, D-3007).
			await painted( page );
			await browser.stopTracing();
			const { interactions, frames } = await page.evaluate( () => {
				const recorded = window as unknown as {
					interactions: number[];
					frames: number[];
				};
				return {
					interactions: recorded.interactions,
					frames: recorded.frames,
				};
			} );
			const ours = await shiftsOf( page, { since } );
			const shifts = ours.map( ( shift ) => shift.value );
			const moved = ours.flatMap( ( shift ) => shift.moved );
			await devtools.send( 'Emulation.setCPUThrottlingRate', {
				rate: 1,
			} );
			// Each animation in the trace, by its id: what it animated, and every reason it could not be composited.
			type Event = {
				name?: string;
				id?: string;
				id2?: { local?: string };
				args?: {
					data?: {
						displayName?: string;
						nodeName?: string;
						compositeFailed?: number;
					};
				};
			};
			const events = (
				JSON.parse( readFileSync( trace, 'utf8' ) ) as {
					traceEvents: Event[];
				}
			 ).traceEvents.filter( ( event ) => 'Animation' === event.name );
			const animations = new Map<
				string,
				{ what: string; failed: number[] }
			>();
			for ( const event of events ) {
				const key = event.id2?.local ?? event.id ?? '';
				const one = animations.get( key ) ?? { what: '', failed: [] };
				const data = event.args?.data;
				if ( data?.nodeName ) {
					one.what = `${ data.displayName || '(script)' } on ${
						data.nodeName
					}`;
				}
				if ( data?.compositeFailed ) {
					one.failed.push( data.compositeFailed );
				}
				animations.set( key, one );
			}
			const stuck = [ ...animations.values() ]
				.filter( ( one ) =>
					one.failed.some(
						( reason ) =>
							0 === Math.floor( reason / NO_VISIBLE_CHANGE ) % 2
					)
				)
				.map(
					( one ) => `${ one.what }: ${ one.failed.join( ', ' ) }`
				);
			const longest = Math.max( 0, ...interactions );
			const shifted = shifts.reduce( ( sum, value ) => sum + value, 0 );
			measured.push(
				`${ name }: interaction ${ longest } ms, CLS ${ shifted.toFixed(
					4
				) }, ${ animations.size } animations, ${
					stuck.length
				} off the compositor, longest frame ${ Math.round(
					Math.max( 0, ...frames )
				) } ms`
			);
			expect
				.soft( longest, `${ name }'s interaction` )
				.toBeLessThan( 200 );
			expect
				.soft(
					shifted,
					`${ name }'s layout shift: ${ moved.join( '; ' ) || 'none named' }`
				)
				.toBe( 0 );
			expect
				.soft( stuck, `${ name }'s animations off the compositor` )
				.toEqual( [] );
			expect
				.soft( animations.size, `${ name }'s trace has its animations` )
				.toBeGreaterThan( 0 );
		}
		info.annotations.push( {
			type: 'moments at 4×',
			description: measured.join( '; ' ),
		} );
	} );
} );
