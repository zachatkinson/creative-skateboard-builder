import { fullBuild } from './support/builds';
import { addedToCart } from './support/cart';
import {
	type Answer,
	holdAnswers,
	now as pageNow,
	painted,
	shiftsSince,
	themeHeader,
	watchShifts,
} from './support/held';
import { withLook } from './support/look';
import { shiftsOf, recordShifts } from './support/shifts';
import { answerDrawn, stateAnswered } from './support/state';
import { test, expect, emojiDone, Page } from './support/test';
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
 * The builder's motion and timing: its moments, the deck swap, the deck drawn at its press, and the largest paint.
 * Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

test.describe( 'The largest paint', () => {
	// Roadmap, milestone 7, Tests that must pass: "Speed: the deck layer as the largest paint, within 2.5 s in the
	// lab". Lighthouse holds the time (lighthouserc.cjs); this names the element, from the browser's own entry.
	test( "is the deck's layer on a build link's review", async ( {
		page,
		browserName,
	} ) => {
		test.skip(
			browserName === 'webkit',
			'WebKit reports no largest-contentful-paint entries.'
		);
		test.skip(
			test.info().project.name === 'no-js',
			'The browser runs no script, so it reports nothing to read.'
		);
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				wheels: id( 'builder-test-wheels-54' ),
				step: 'review',
			} )
		);
		// The last entry once the deck's layer has loaded and been painted: the largest paint so far.
		const deck = page.locator( '.cbuild-board__layer--deck img' ).first();
		await expect
			.poll( () =>
				deck.evaluate(
					( img: HTMLImageElement ) =>
						img.complete && img.naturalWidth > 0
				)
			)
			.toBe( true );
		// After the layer has painted, a buffered observer's first batch holds every entry so far; the last is the
		// largest paint.
		const largest = await page.evaluate(
			() =>
				new Promise< string >( ( resolve ) => {
					requestAnimationFrame( () =>
						requestAnimationFrame( () =>
							new PerformanceObserver( ( list, observer ) => {
								observer.disconnect();
								const entries = list.getEntries() as Array<
									PerformanceEntry & {
										element?: Element | null;
									}
								>;
								const last = entries[ entries.length - 1 ];
								resolve(
									last?.element?.closest(
										'.cbuild-board__layer'
									)?.className ??
										String( last?.element?.tagName )
								);
							} ).observe( {
								type: 'largest-contentful-paint',
								buffered: true,
							} )
						)
					);
				} )
		);
		// D-204: on a phone, as in Lighthouse's lab, the deck's layer is the largest paint. On a desktop the theme's
		// heading can be larger than the strip of board above the fold, but no other image may take the paint.
		if ( ( page.viewportSize()?.width ?? 0 ) < 782 ) {
			expect( largest ).toContain( 'cbuild-board__layer--deck' );
		} else if ( ! largest.includes( 'cbuild-board__layer--deck' ) ) {
			expect( [
				'IMG',
				'PICTURE',
				'VIDEO',
				'svg',
				'image',
			] ).not.toContain( largest );
		}
	} );
} );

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

	// Cowork's review of 1.1.0, F20 (#118): on a real host the state route answers 700 to 1,100 ms after a press, past the
	// 500 ms after an input that CLS leaves out, so whatever the answer moves counts. CI's local route answers within
	// 500 ms, so the gate above never saw it. Here every answer is held back a second, the demo's (D-406), under a theme's
	// 129 px header as on the demo, and each press is read for the builder's shifts CLS counts (no recent input): a width
	// under 0.1, as web.dev counts good; the deck, Next and a truck, D-306's moments, none at all.
	test( 'what an answer a second late moves is no layout shift: a width, a deck, Next and a truck', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		test.setTimeout( 120_000 );
		const builder = page.locator( '.cbuild' );
		await page.goto( fixture().page );
		await expect( builder ).toHaveAttribute( 'data-ready', '' );
		await emojiDone( page );
		await themeHeader( page, 129 );
		await holdAnswers( page );
		await watchShifts( page );
		// Each press, the most it may shift, and what its answer puts in the page's address once it is shown. The deck is
		// picked scrolled to its card. Next is pressed a second after the deck's answer is drawn, as a shopper looks at
		// the board first.
		const presses: [ string, number, () => Promise< void >, string ][] = [
			[
				'a width',
				0.1,
				() =>
					page
						.locator( '.cbuild-width__option', {
							has: page.locator( '.cbuild-chip__text', {
								hasText: /^8″$/,
							} ),
						} )
						.click(),
				'cbuild%5B_width%5D=8in',
			],
			[
				'a deck',
				0,
				// Picked with its card in the middle of the screen, the stage scrolled away, as a phone's shopper picks.
				async () => {
					await page
						.getByRole( 'radio', {
							name: 'Choose Builder test deck 8.0',
						} )
						.evaluate( ( radio ) =>
							radio
								.closest( 'li' )
								?.scrollIntoView( { block: 'center' } )
						);
					await choose( page, 'Builder test deck 8.0' );
				},
				`cbuild%5Bdeck%5D=${ id( 'builder-test-deck-8-0' ) }`,
			],
			[
				'Next',
				0,
				() =>
					builder
						.getByRole( 'button', { name: 'Next: Trucks' } )
						.first()
						.click(),
				'cbuild%5Bstep%5D=trucks',
			],
			[
				'a truck',
				0,
				() => choose( page, 'Builder test trucks 139' ),
				`cbuild%5Btrucks%5D=${ id( 'builder-test-trucks-139' ) }`,
			],
		];
		const measured: string[] = [];
		for ( const [ name, most, press, shown ] of presses ) {
			const from = await pageNow( page );
			await press();
			await expect
				.poll( () => page.url(), { timeout: 10_000 } )
				.toContain( shown );
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			// The answer drawn, its pictures painted and its moves over, past the 500 ms after a press that CLS leaves
			// out (TEST-3, D-3007): a fixed second ended before a slow picture, whose shift went unread.
			await painted( page, from, 600 );
			const { counted, said } = await shiftsSince( page, from );
			measured.push( `${ name }: ${ said }` );
			if ( 0 === most ) {
				expect
					.soft( counted, `${ name }'s layout shift: ${ said }` )
					.toBe( 0 );
			} else {
				expect
					.soft( counted, `${ name }'s layout shift: ${ said }` )
					.toBeLessThan( most );
			}
		}
		info.annotations.push( {
			type: 'layout shift, answers a second late',
			description: measured.join( '\n' ),
		} );
	} );

	// #228: the Motion moments' "cart" measured a shift of 0.013 on a phone under load. The add's answer came past the
	// 500 ms CLS leaves out, and the line that says the build is in the cart came into the review and pushed the
	// theme's footer down. Here the add's answer is held a second, as a real host's takes, and every shift on the page
	// counts, the page's own too: what the builder pushes is the builder's.
	test( 'the cart’s answer a second late shifts nothing on the page', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		const builder = page.locator( '.cbuild' );
		await page.goto(
			linkTo( {
				...fullBuild( { hardware: 'builder-test-bolts-1' } ),
				step: 'review',
			} )
		);
		await expect( builder ).toHaveAttribute( 'data-ready', '' );
		await emojiDone( page );
		// The page's end in view, as a phone's shopper sees the review's last lines and the theme's footer.
		await page.evaluate( () =>
			window.scrollTo( 0, document.documentElement.scrollHeight )
		);
		await page.route(
			/wc(%2F|\/)store(%2F|\/)v1(%2F|\/)cart(%2F|\/)add-item/,
			async ( route ) => {
				const answer = await route.fetch();
				await new Promise( ( done ) => setTimeout( done, 1000 ) );
				await route.fulfill( { response: answer } );
			}
		);
		await watchShifts( page );
		const from = await pageNow( page );
		await addedToCart( page, () =>
			builder
				.getByRole( 'button', { name: 'Add to cart' } )
				.first()
				.click()
		);
		await expect( page.locator( '.cbuild-review__added' ) ).toBeVisible();
		const { counted, outside, said } = await shiftsSince( page, from );
		const all =
			counted + outside.reduce( ( sum, shift ) => sum + shift.value, 0 );
		expect( all, `the cart's layout shift: ${ said }` ).toBe( 0 );
	} );

	// #228 (D-2213): with the state route's answers held a second, as a real host's take, a pick's answer moved the page
	// past the 500 ms CLS leaves out after the press: the wheels and a swap by the picked card's smart swaps' line (0.017
	// and 0.015 on a phone), and No risers, whose answer moves the builder on, by the step's height (0.133). Every shift
	// on the page counts, the page's own too: what the builder pushes is the builder's. On a phone the wheels and a swap
	// move nothing now. Left on #228, each its most here: on a desktop, whose cards keep their words in a column 109 px
	// wide, a swaps line or a price change the answer brings in two lines where the press kept one (0.001); and No
	// risers' next step, whose own lines and the bar's under it are the new step's (0.054 on a phone, 0.006 on a
	// desktop), under the 0.1 web.dev counts good.
	test( 'a pick’s answer a second late moves nothing on the page: the wheels, a swap and No risers', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		test.setTimeout( 120_000 );
		const builder = page.locator( '.cbuild' );
		const parts = {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			wheels: id( 'builder-test-wheels-54' ),
			bearings: id( 'builder-test-bearings' ),
			hardware: id( 'builder-test-bolts-1' ),
		};
		const phone = info.project.name.endsWith( '-phone' );
		// The lane audit of D-2616 (D-2781): a card offered a swap down and one up wraps them to two rows, where the line
		// kept one cell for both. The fixture offers no card both, so the answer here gives the picked card a second.
		const both = ( answer: Answer ): void => {
			const step = ( answer.view as { step?: { options?: Answer[] } } )
				.step;
			const card = step?.options?.find( ( option ) => option.hasSwaps );
			const swaps = card?.swaps as Answer[] | undefined;
			if ( swaps?.[ 0 ] ) {
				swaps.push( {
					...swaps[ 0 ],
					id: `${ String( swaps[ 0 ].id ) }-up`,
					text: 'Step up: Builder test wheels 52, $2.00 more',
				} );
			}
		};
		const picks: [
			string,
			Record< string, string | number >,
			string,
			number,
			( ( ( answer: Answer ) => void ) | undefined )?,
			string?,
		][] = [
			// COH-T-2 (D-2814): on a kit that offers the shopper's graphic, the deck's answer gives the picked card
			// the line of its link to the upload (#295), 44 px on a phone, which moved every card under it: 0.137 on
			// a phone. The builder's own cards now move by nothing. #320 (D-3100): the editor comes in under the list
			// with the same answer, and where the list is short enough for the theme's footer to be in view, as this
			// kit's one 8.0 in deck is on a phone or a tablet, it pushed the footer down (0.063 on a phone, 0.131 on a
			// tablet); the press now keeps the editor's room too.
			[
				'a deck that takes a graphic',
				{ _width: '8in', step: 'deck' },
				'Choose Builder test deck 8.0',
				phone ? 0 : 0.005,
				undefined,
				fixture().graphic.page,
			],
			[
				'the wheels',
				{ deck: parts.deck, trucks: parts.trucks, step: 'wheels' },
				'Choose Builder test wheels 54',
				phone ? 0 : 0.005,
			],
			[
				'the wheels, offered both swaps',
				{ deck: parts.deck, trucks: parts.trucks, step: 'wheels' },
				'Choose Builder test wheels 54',
				phone ? 0 : 0.005,
				both,
			],
			[
				'a swap',
				{ ...parts, step: 'wheels' },
				'Choose Builder test wheels 52',
				phone ? 0 : 0.005,
			],
			[
				'No risers',
				{
					...parts,
					risers: id( 'builder-test-risers-1-4' ),
					step: 'risers',
				},
				'No risers',
				0.1,
			],
		];
		const measured: string[] = [];
		for ( const [ name, link, radio, most, edit, kit ] of picks ) {
			await page.goto( linkTo( link, kit ) );
			await expect( builder ).toHaveAttribute( 'data-ready', '' );
			await emojiDone( page );
			await holdAnswers( page, edit ? { edit } : {} );
			// Picked with its card in the middle of the screen, as a phone's shopper picks.
			const picked = builder.getByRole( 'radio', { name: radio } );
			await picked.evaluate( ( input ) =>
				( input.closest( 'li' ) ?? input ).scrollIntoView( {
					block: 'center',
				} )
			);
			await watchShifts( page );
			const from = await pageNow( page );
			await stateAnswered( page, () => picked.check() );
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			// The answer drawn, its pictures painted and its moves over, past the 500 ms after a press that CLS leaves
			// out (TEST-3, D-3007): a fixed second ended before a slow picture, whose shift went unread.
			await painted( page, from, 600 );
			if ( kit ) {
				await expect(
					builder.locator( '.cbuild-card__upload:visible' ),
					'the link to the upload shown'
				).toHaveCount( 1 );
			}
			if ( edit ) {
				await expect(
					builder.locator(
						'.cbuild-card__swaps:not([hidden]) .cbuild-swap'
					),
					'both swaps shown'
				).toHaveCount( 2 );
				// Each in its own row, the second under the first, not over it.
				const [ down, up ] = await builder
					.locator( '.cbuild-card__swaps:not([hidden]) .cbuild-swap' )
					.evaluateAll( ( links ) =>
						links.map( ( swap ) => swap.getBoundingClientRect() )
					);
				expect(
					up!.top,
					'the swap up under the swap down'
				).toBeGreaterThanOrEqual( down!.bottom );
			}
			const { counted, outside, said } = await shiftsSince( page, from );
			const all =
				counted +
				outside.reduce( ( sum, shift ) => sum + shift.value, 0 );
			measured.push( `${ name }: ${ said }` );
			if ( kit ) {
				// The builder's own, held to the case's most; the page's, with the editor's push, to web.dev's good.
				expect
					.soft( counted, `${ name }'s layout shift: ${ said }` )
					.toBeLessThanOrEqual( most );
				expect
					.soft( all, `${ name }'s layout shift: ${ said }` )
					.toBeLessThan( 0.1 );
			} else if ( 0 === most ) {
				expect
					.soft( all, `${ name }'s layout shift: ${ said }` )
					.toBe( 0 );
			} else {
				expect
					.soft( all, `${ name }'s layout shift: ${ said }` )
					.toBeLessThan( most );
			}
			await page.unrouteAll( { behavior: 'ignoreErrors' } );
		}
		info.annotations.push( {
			type: 'layout shift, a pick’s answer a second late',
			description: measured.join( '\n' ),
		} );
	} );

	// N5, the 1.10.0 walkthrough (D-3150): on a tablet, where the stage is a strip on top, a bare stage scrolls with the
	// page at the height of its outline (#82, D-303), and the first pick's answer made it the sticky strip, about 200 px
	// taller. A late answer pushed the panel and the theme's footer down: 0.134 on Kadence, 0.100 on Storefront and
	// 0.129 on Twenty Twenty-Five, on the kit with no graphic and on the one that offers it, wherever the stage was in
	// view. The test above had the stage above the screen on Twenty Twenty-Five, whose scroll anchoring took the growth
	// up. Each theme here, with the stage in view as a tablet's shopper sees it over a short deck list.
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `a first deck’s answer a second late moves nothing on ${ theme }, the stage in view`, async ( {
			page,
			context,
		}, info ) => {
			// Only Chromium reports layout shift (the Layout Instability API). The footer's place is read on every
			// engine (the 1.10.0 audit's TEST-12, D-3282).
			const shifts = info.project.name.startsWith( 'chromium' );
			await withLook( context, { theme } );
			const builder = page.locator( '.cbuild' );
			const kits: [ string, string ][] = [
				[ 'the kit with no graphic', fixture().page ],
				[ 'the kit that offers a graphic', fixture().graphic.page ],
			];
			const measured: string[] = [];
			for ( const [ name, kit ] of kits ) {
				await page.goto(
					linkTo( { _width: '8in', step: 'deck' }, kit )
				);
				await expect( builder ).toHaveAttribute( 'data-ready', '' );
				await emojiDone( page );
				await holdAnswers( page );
				const picked = builder.getByRole( 'radio', {
					name: 'Choose Builder test deck 8.0',
				} );
				// The card in the middle of the screen, then, where the stage is above it, the stage's top a little
				// under the screen's, so the stage is in view.
				await picked.evaluate( ( input ) =>
					( input.closest( 'li' ) ?? input ).scrollIntoView( {
						block: 'center',
					} )
				);
				await page.evaluate( () => {
					const stage = document.querySelector( '.cbuild__stage' );
					const top = stage?.getBoundingClientRect().top ?? 0;
					window.scrollBy( 0, Math.min( 0, top - 12 ) );
				} );
				if ( shifts ) {
					await watchShifts( page );
				}
				const from = await pageNow( page );
				// #335 (D-3275): walk3 saw Storefront's footer rise 14 px under the screen as the graphic kit's answer
				// landed, which no layout shift counts. Its place in the page is held from the press to the answer.
				const footer = () =>
					page.evaluate( () => {
						// The theme's own footer, the last outside the builder.
						const found = [
							...document.querySelectorAll( 'footer' ),
						]
							.filter( ( one ) => ! one.closest( '.cbuild' ) )
							.pop();
						return Math.round(
							( found?.getBoundingClientRect().top ?? 0 ) +
								window.scrollY
						);
					} );
				let pressed = 0;
				await answerDrawn( page, () =>
					stateAnswered( page, async () => {
						await picked.check();
						// A frame after the press, its answer still held.
						await page.evaluate(
							() =>
								new Promise( ( done ) =>
									requestAnimationFrame( () =>
										requestAnimationFrame( done )
									)
								)
						);
						pressed = await footer();
					} )
				);
				await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
				// The answer drawn, then on Chromium its pictures painted and its moves over, past the 500 ms CLS leaves
				// out. Firefox on Kadence never settled `painted()`'s wait for a picture, and the footer needs only the
				// answer drawn and a frame.
				if ( shifts ) {
					await painted( page, from, 600 );
				} else {
					await page.evaluate(
						() =>
							new Promise( ( done ) =>
								requestAnimationFrame( () =>
									requestAnimationFrame( done )
								)
							)
					);
				}
				expect
					.soft(
						await footer(),
						`${ name }'s footer on ${ theme }, from the press to the answer`
					)
					.toBe( pressed );
				if ( shifts ) {
					const { counted, outside, said } = await shiftsSince(
						page,
						from
					);
					const all =
						counted +
						outside.reduce(
							( sum, shift ) => sum + shift.value,
							0
						);
					measured.push( `${ name }: ${ said }` );
					expect
						.soft(
							all,
							`${ name }'s layout shift on ${ theme }: ${ said }`
						)
						.toBeLessThanOrEqual( 0.005 );
				}
				await page.unrouteAll( { behavior: 'ignoreErrors' } );
			}
			info.annotations.push( {
				type: `layout shift, a first deck’s answer a second late on ${ theme }`,
				description: measured.join( '\n' ),
			} );
		} );
	}

	// D-406 found the step's moment shifting with the answers held: Next pressed and its answer a second late, whether
	// the press asked for it or took the answer asked ahead (D-355) still on its way, as a shopper who knows what they
	// want presses Next at once. The deck step's width line, which no later step has, stayed until the answer took it,
	// and the cards moved up under the step's heading: 0.021 on a desktop and 0.040 on a phone (D-408). The bar's Back,
	// which comes in beside Next on the second step, moved Next and the total too, 0.001 and 0.004: its place is now
	// kept on the first step once the build has a part (#152, D-512).
	test( 'Next pressed with its answer a second late moves nothing of the step or the bar when the answer comes, asked at the press or ahead', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		test.setTimeout( 60_000 );
		const builder = page.locator( '.cbuild' );
		const deck = id( 'builder-test-deck-8-0' );
		// A request for the trucks' step: the trucks' answer asks ahead for the wheels in its turn.
		const trucks = ( request: { url: () => string } ) => {
			const url = new URL( request.url() );
			return (
				isRoute( url ) &&
				'trucks' === url.searchParams.get( 'cbuild[step]' )
			);
		};
		// The page opened on the deck step with a deck, Next asking at its press; and a deck picked, Next pressed as
		// soon as the deck's answer is drawn, while the answer asked ahead for it is held.
		const ways: [
			string,
			Record< string, string | number >,
			() => Promise< void >,
			number,
		][] = [
			[ 'at the press', { deck, step: 'deck' }, async () => {}, 1 ],
			[
				'asked ahead',
				{ _width: '8in', step: 'deck' },
				// Next pressed as soon as the deck's answer has asked ahead for it.
				async () => {
					const ahead = page.waitForRequest( trucks );
					await choose( page, 'Builder test deck 8.0' );
					await ahead;
				},
				0,
			],
		];
		const measured: string[] = [];
		for ( const [ way, link, before, asks ] of ways ) {
			await page.unrouteAll( { behavior: 'ignoreErrors' } );
			const held = await holdAnswers( page );
			await page.goto( linkTo( link ) );
			await expect( builder ).toHaveAttribute( 'data-ready', '' );
			await emojiDone( page );
			await themeHeader( page, 129 );
			await watchShifts( page );
			// The trucks asked for, at the press or ahead of it, and when each answer came.
			const asked: number[] = [];
			const came: number[] = [];
			const ask = ( request: { url: () => string } ) => {
				if ( trucks( request ) ) {
					asked.push( Date.now() );
				}
			};
			const answer = ( request: { url: () => string } ) => {
				if ( trucks( request ) ) {
					came.push( Date.now() );
				}
			};
			page.on( 'request', ask );
			page.on( 'requestfinished', answer );
			await before();
			const from = await pageNow( page );
			const pressed = Date.now();
			await builder
				.getByRole( 'button', { name: 'Next: Trucks' } )
				.first()
				.click();
			await expect
				.poll( () => page.url(), { timeout: 10_000 } )
				.toContain( 'cbuild%5Bstep%5D=trucks' );
			await held.drained();
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			// The answer drawn, its pictures painted and its moves over, past the 500 ms after a press that CLS leaves
			// out (TEST-3, D-3007): a fixed second ended before a slow picture, whose shift went unread.
			await painted( page, from, 600 );
			page.off( 'request', ask );
			page.off( 'requestfinished', answer );
			expect(
				asked.filter( ( at ) => at >= pressed ).length,
				`${ way }: asked at the press`
			).toBe( asks );
			expect( asked.length, `${ way }: the trucks asked once` ).toBe( 1 );
			// Past the 500 ms after the press that CLS leaves out, or the press measures nothing.
			expect(
				( came[ 0 ] ?? 0 ) - pressed,
				`${ way }: the answer came late`
			).toBeGreaterThan( 500 );
			const { shifts, said } = await shiftsSince( page, from );
			measured.push( `${ way }: ${ said }` );
			// Every shift that moves a node of the builder's, the bar's included: Back's place is kept on the first step
			// (#152, D-512). A theme's footer the taller step moves down in the same frame is the page's own (D-406): a
			// builder node in that frame that kept its place moved nothing.
			const step = shifts
				.filter( ( shift ) =>
					shift.sources.some( ( source ) => {
						const [ name, move ] = source.split( ' ' );
						const [ was, now ] = ( move ?? '' ).split( '→' );
						return (
							( name ?? '' ).startsWith( 'cbuild' ) && was !== now
						);
					} )
				)
				.reduce( ( sum, shift ) => sum + shift.value, 0 );
			expect
				.soft( step, `${ way }: the builder's layout shift: ${ said }` )
				.toBe( 0 );
		}
		info.annotations.push( {
			type: 'layout shift, Next a second late',
			description: measured.join( '\n' ),
		} );
	} );
} );

// Issue #46, settled on 17 November 2026: the board has a top, drawn from the deck's own layer image, with the grip
// filled into it and a bolt head at each hole; the grip step shows it, and a button by the board turns it over.
// Spec: The layout. The stage holds the whole board at every width: beside the panel on a desktop, and in the short
// strip on top when the layout is stacked, a tablet's as a phone's, where the board is turned a quarter turn (D-280).
// The slow deck swap (M11, D-308; NN/g's response limits, Baymard's loading feedback, web.dev's intent preloading): the
// board's image is fetched while the pointer rests on a deck's card, a press asks at once, and on a slow network the
// old board stays whole, dimmed with a running line from 300 ms, until the new one can be drawn whole.
test.describe( 'The deck swap', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ) ||
				info.project.name.includes( 'phone' ),
			'a pointer to rest, and the network slowed through Chromium'
		);
	} );

	const start = ( page: Page ) =>
		page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				step: 'deck',
				_width: '8.5in',
			} )
		);
	const card = ( page: Page ) =>
		page.locator( '.cbuild-cards > li' ).filter( {
			has: page.getByRole( 'radio', {
				name: 'Choose Builder test deck 8.5',
			} ),
		} );

	test( "fetches a deck's board image while the pointer rests on its card, and asks for a pressed pick at once", async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await start( page );
		await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount( 1 );
		const layers = () =>
			page.evaluate( () =>
				performance
					.getEntriesByType( 'resource' )
					.filter( ( entry ) =>
						/\/creative-skateboard-builder\/layers\/|-layer[^/]*\.png/.test(
							entry.name
						)
					)
					.map( ( entry ) => entry.name )
			);
		const before = await layers();
		await card( page ).hover();
		await expect
			.poll( async () => ( await layers() ).length, {
				message: "the 8.5 deck's board image, before any pick",
			} )
			.toBeGreaterThan( before.length );
		await expect( page, 'pointing picks nothing' ).toHaveURL(
			new RegExp( `deck%5D=${ id( 'builder-test-deck-8-0' ) }(&|$)` )
		);

		await page.evaluate( () => {
			const w = window as unknown as { asked?: number; pressed?: number };
			document.addEventListener(
				'pointerdown',
				() => {
					w.pressed = performance.now();
				},
				true
			);
			new PerformanceObserver( ( list ) => {
				for ( const entry of list.getEntries() ) {
					if (
						/cbuild(\/|%2F)v1/i.test( entry.name ) &&
						undefined === w.asked
					) {
						w.asked = entry.startTime;
					}
				}
			} ).observe( { type: 'resource' } );
		} );
		// The card's radio covers it, as the shopper's press lands.
		await card( page ).getByRole( 'radio' ).click();
		await expect
			.poll( () =>
				page.evaluate( () => {
					const w = window as unknown as {
						asked?: number;
						pressed?: number;
					};
					return undefined === w.asked || undefined === w.pressed
						? null
						: w.asked - w.pressed;
				} )
			)
			.not.toBeNull();
		const waited = await page.evaluate( () => {
			const w = window as unknown as { asked: number; pressed: number };
			return w.asked - w.pressed;
		} );
		expect( waited, 'asked at once, not 150 ms after' ).toBeLessThan( 100 );
	} );

	// The interim audit of M11: nothing loops (SPEC-CONFIGURATOR: Motion; WCAG 2.2.2). The line that says a picture is on
	// its way runs four times at most, under five seconds, and the dimmed board goes on saying it after.
	// Where motion is calm the wait is said by the dim alone, a fade of 150 ms or less like every moment there (D-256):
	// the dim's 200 ms transition was caught under subtle on Firefox, whenever an answer took more than 300 ms.
	for ( const calm of [ 'reduced motion', 'subtle' ] as const ) {
		test( `under ${ calm } dims the board for a slow answer by a fade of 150 ms or less, with no running line`, async ( {
			page,
		} ) => {
			await page.emulateMedia( {
				reducedMotion:
					'reduced motion' === calm ? 'reduce' : 'no-preference',
			} );
			await start( page );
			const builder = page.locator( '.cbuild[data-ready]' );
			await expect( builder ).toHaveCount( 1 );
			if ( 'subtle' === calm ) {
				await builder.evaluate( ( root ) =>
					root.classList.add( 'cbuild--subtle' )
				);
			}
			let release: () => void = () => undefined;
			const held = new Promise< void >( ( done ) => ( release = done ) );
			await page.route(
				( url ) => isRoute( url ),
				async ( route ) => {
					const answer = await route.fetch();
					await held;
					await route
						.fulfill( { response: answer } )
						.catch( () => null );
				}
			);
			await page
				.getByRole( 'radio', { name: 'Choose Builder test deck 8.5' } )
				.focus();
			await page.keyboard.press( 'Space' );
			const picture = page.locator( '#cbuild-picture' );
			await expect( picture ).toHaveAttribute( 'aria-busy', 'true', {
				timeout: 10_000,
			} );
			await expect( picture ).toHaveClass( /cbuild-picture--drawing/ );
			const moving = await page.evaluate( () =>
				document
					.getAnimations()
					.filter( ( one ) =>
						(
							one.effect as KeyframeEffect | null
						 )?.target?.closest?.( '#cbuild-picture' )
					)
					.map( ( one ) => ( {
						name:
							( one as CSSAnimation ).animationName ??
							( one as CSSTransition ).transitionProperty ??
							'',
						duration: Number(
							one.effect?.getComputedTiming().duration ?? 0
						),
					} ) )
					.filter( ( one ) => one.duration > 150 )
			);
			// The dim's own transition, read as set: it may have ended by the time the animations above are read.
			const dim = await picture
				.locator( '.cbuild-board' )
				.first()
				.evaluate( ( board ) =>
					Math.max(
						...getComputedStyle( board )
							.transitionDuration.split( ',' )
							.map( ( one ) => parseFloat( one ) * 1000 )
					)
				);
			release();
			expect(
				moving,
				'nothing in the picture runs past a 150 ms fade'
			).toEqual( [] );
			expect( dim, 'the dim itself' ).toBeLessThanOrEqual( 150 );
		} );
	}

	test( 'stops the line that says the board is drawing within five seconds, and keeps the board dimmed', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await start( page );
		await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount( 1 );
		let release: () => void = () => undefined;
		const held = new Promise< void >( ( done ) => ( release = done ) );
		await page.route(
			( url ) => isRoute( url ),
			async ( route ) => {
				const answer = await route.fetch();
				await held;
				await route.fulfill( { response: answer } ).catch( () => null );
			}
		);
		await page
			.getByRole( 'radio', { name: 'Choose Builder test deck 8.5' } )
			.focus();
		await page.keyboard.press( 'Space' );
		const picture = page.locator( '#cbuild-picture' );
		await expect( picture ).toHaveAttribute( 'aria-busy', 'true', {
			timeout: 10_000,
		} );
		const running = () =>
			page.evaluate(
				() =>
					document
						.getAnimations()
						.filter(
							( one ) =>
								'cbuild-drawing' ===
									( one as CSSAnimation ).animationName &&
								'running' === one.playState
						).length
			);
		// Polled (ALL-J2-7): the animation starts a frame after aria-busy turns true, so a read straight after it can
		// come too soon.
		await expect
			.poll( running, { message: 'the line runs at first' } )
			.toBe( 1 );
		await page.waitForTimeout( 5000 );
		expect( await running(), 'the line has stopped' ).toBe( 0 );
		await expect( picture ).toHaveAttribute( 'aria-busy', 'true' );
		release();
	} );

	test( 'on Slow 4G keeps the old board whole, says it is drawing from 300 ms, and draws the new one whole', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await start( page );
		await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount( 1 );
		const cdp = await page.context().newCDPSession( page );
		// Chrome DevTools' Slow 4G.
		await cdp.send( 'Network.emulateNetworkConditions', {
			offline: false,
			latency: 562.5,
			downloadThroughput: ( 1.4 * 1024 * 1024 ) / 8,
			uploadThroughput: ( 675 * 1024 ) / 8,
		} );
		await page.evaluate( () => {
			const w = window as unknown as {
				seen: Array< {
					at: number;
					drawing: boolean;
					complete: boolean;
					src: string;
				} >;
				t0: number;
			};
			w.seen = [];
			const picture = document.querySelector( '#cbuild-picture' )!;
			const note = () => {
				const image = picture.querySelector< HTMLImageElement >(
					'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--deck img'
				);
				w.seen.push( {
					at: performance.now() - w.t0,
					drawing: 'true' === picture.getAttribute( 'aria-busy' ),
					complete:
						!! image && image.complete && image.naturalWidth > 0,
					src: image?.getAttribute( 'src' ) ?? '',
				} );
			};
			new MutationObserver( note ).observe( picture, {
				attributes: true,
				subtree: true,
				attributeFilter: [ 'aria-busy', 'src', 'srcset', 'class' ],
			} );
			document.addEventListener(
				'pointerdown',
				() => {
					w.t0 = performance.now();
				},
				true
			);
		} );
		const was = await page
			.locator(
				'#cbuild-picture .cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--deck img'
			)
			.evaluate(
				( image: HTMLImageElement ) => image.getAttribute( 'src' ) ?? ''
			);
		// The keyboard's way in, so no resting pointer fetched the image first.
		await page
			.getByRole( 'radio', { name: 'Choose Builder test deck 8.5' } )
			.focus();
		await page.evaluate( () => {
			( window as unknown as { t0: number } ).t0 = performance.now();
		} );
		await page.keyboard.press( 'Space' );
		await expect(
			page.locator( '#cbuild-picture' ),
			'says it is drawing'
		).toHaveAttribute( 'aria-busy', 'true', { timeout: 10_000 } );
		await expect(
			page.locator( '#cbuild-picture' ),
			'until the board is drawn'
		).toHaveAttribute( 'aria-busy', 'false', { timeout: 20_000 } );
		const seen = await page.evaluate(
			() =>
				(
					window as unknown as {
						seen: Array< {
							at: number;
							drawing: boolean;
							complete: boolean;
							src: string;
						} >;
					}
				 ).seen
		);
		const first = seen.find( ( entry ) => entry.drawing );
		expect(
			first?.at,
			'not before 300 ms: a quick answer never flickers'
		).toBeGreaterThanOrEqual( 290 );
		const swapped = seen.find(
			( entry ) => '' !== entry.src && entry.src !== was
		);
		expect( swapped, 'the new deck drawn' ).toBeDefined();
		expect(
			swapped?.complete,
			"whole when it takes the old one's place"
		).toBe( true );
		await cdp.send( 'Network.emulateNetworkConditions', {
			offline: false,
			latency: 0,
			downloadThroughput: -1,
			uploadThroughput: -1,
		} );
	} );
} );

// Cowork's review of 1.1.0, F23 (#121; D-357): the board a deck's card carries, which pointing at the card fetched
// (D-308), is drawn at the press, once decoded, while the route is still asked; the rest of the picture keeps the cue
// until the answer, which confirms the deck, or refuses it and puts the board back with the reason. Every engine, as a
// press is every shopper's; the route is held back with `page.route`, which each of them has.
test.describe( 'The deck drawn at its press', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			'no-js' === info.project.name,
			'The store draws the board; without it the page is the server’s.'
		);
	} );

	const deckImage =
		'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--deck img';

	/**
	 * The deck's image on the board as drawn: its layer's file, and whether what the browser draws of it is whole.
	 *
	 * @param page The page.
	 */
	const drawn = ( page: Page ) =>
		page
			.locator( `#cbuild-picture ${ deckImage }` )
			.evaluate( ( image: HTMLImageElement ) => ( {
				// The layer's own file, which names the part; the browser draws one of its renditions.
				file:
					( image.getAttribute( 'src' ) ?? '' ).split( '/' ).pop() ??
					'',
				whole: image.complete && image.naturalWidth > 0,
			} ) );

	/**
	 * The board at 8.5 in with the 8.0 deck and the 139 trucks on it, the route held until the test lets it answer,
	 * asked as the test would have it asked, and the 8.5 deck pressed.
	 *
	 * @param page   The page.
	 * @param ask    The address the route is asked.
	 * @param motion Whether motion is reduced.
	 */
	async function pressed(
		page: Page,
		ask: ( url: URL ) => URL,
		motion: 'reduce' | 'no-preference'
	): Promise< { was: string; release: () => void } > {
		await page.emulateMedia( { reducedMotion: motion } );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
				_width: '8.5in',
			} )
		);
		await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount( 1 );
		const { file: was } = await drawn( page );
		let release: () => void = () => undefined;
		const held = new Promise< void >( ( done ) => ( release = done ) );
		await page.route(
			( url ) => isRoute( url ),
			async ( route ) => {
				const answer = await route
					.fetch( {
						url: ask( new URL( route.request().url() ) ).toString(),
					} )
					.catch( () => null );
				await held;
				if ( answer ) {
					await route
						.fulfill( { response: answer } )
						.catch( () => null );
				}
			}
		);
		await page
			.getByRole( 'radio', { name: 'Choose Builder test deck 8.5' } )
			.click();
		return { was, release };
	}

	test( "draws the pressed deck's board, whole, before its late answer, with the cue on the rest", async ( {
		page,
	} ) => {
		const { was, release } = await pressed(
			page,
			( url ) => url,
			'no-preference'
		);
		await expect
			.poll( async () => ( await drawn( page ) ).file, {
				message: 'the 8.5 deck, the answer still held',
				timeout: 5_000,
			} )
			.toContain( 'deck-8-5' );
		expect( was ).toContain( 'deck-8-0' );
		expect( ( await drawn( page ) ).whole, 'whole when drawn' ).toBe(
			true
		);
		// The cue stays on the rest of the picture, from 300 ms on, until the answer: the trucks dimmed, the deck not.
		const picture = page.locator( '#cbuild-picture' );
		await expect( picture ).toHaveAttribute( 'aria-busy', 'true' );
		const opacity = ( selector: string ) =>
			picture
				.locator(
					`.cbuild-board:not(.cbuild-board--top) > ${ selector }`
				)
				.first()
				// As drawn: the layer's own opacity times the board's and the picture's around it.
				.evaluate( ( layer ) => {
					let seen = 1;
					for (
						let at: Element | null = layer;
						at && 'cbuild-picture' !== at.id;
						at = at.parentElement
					) {
						seen *= Number( getComputedStyle( at ).opacity );
					}
					return seen;
				} );
		await expect
			.poll( () => opacity( '.cbuild-board__layer--trucks' ) )
			.toBeLessThan( 1 );
		await expect
			.poll( () => opacity( '.cbuild-board__layer--deck' ) )
			.toBe( 1 );
		release();
		await expect( picture ).toHaveAttribute( 'aria-busy', 'false' );
		expect( ( await drawn( page ) ).file ).toContain( 'deck-8-5' );
		await expect( page ).toHaveURL(
			new RegExp( `deck%5D=${ id( 'builder-test-deck-8-5' ) }(&|$)` )
		);
	} );

	// The route refuses a deck as it refuses any part it does not offer: asked for a truck as the deck, it answers with
	// the error summary and no deck, as for one sold out since the page was drawn.
	test( 'puts the board back when the answer refuses the deck, and says why', async ( {
		page,
	} ) => {
		const { release } = await pressed(
			page,
			( url ) => {
				url.searchParams.set(
					'cbuild[deck]',
					String( id( 'builder-test-trucks-139' ) )
				);
				return url;
			},
			'no-preference'
		);
		await expect
			.poll( async () => ( await drawn( page ) ).file, {
				timeout: 5_000,
			} )
			.toContain( 'deck-8-5' );
		release();
		await expect( page.locator( '.cbuild-errors' ) ).toContainText(
			'Deck: the part chosen is not one this kit offers here. Choose another part.'
		);
		await expect(
			page.locator( `#cbuild-picture ${ deckImage }` ),
			'the pressed deck is no longer drawn'
		).toHaveCount( 0 );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
	} );

	test( "under reduced motion draws the pressed deck's board at the press by a fade of 150 ms or less", async ( {
		page,
	} ) => {
		await page.addInitScript( () => {
			const w = window as unknown as {
				swaps: { duration: number; properties: string[] }[];
			};
			w.swaps = [];
			const animate = Element.prototype.animate;
			Element.prototype.animate = function ( frames, options ) {
				const animation = animate.call( this, frames, options );
				queueMicrotask( () => {
					if ( 'cbuild-swapped' !== animation.id ) {
						return;
					}
					const keyframes = (
						animation.effect as KeyframeEffect
					 ).getKeyframes() as Keyframe[];
					w.swaps.push( {
						duration: Number(
							animation.effect?.getComputedTiming().duration ?? 0
						),
						properties: [
							...new Set(
								keyframes.flatMap( ( frame ) =>
									Object.keys( frame ).filter(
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
					} );
				} );
				return animation;
			};
		} );
		const { release } = await pressed( page, ( url ) => url, 'reduce' );
		await expect
			.poll( async () => ( await drawn( page ) ).file, {
				timeout: 5_000,
			} )
			.toContain( 'deck-8-5' );
		await expect
			.poll( () =>
				page.evaluate(
					() =>
						( window as unknown as { swaps: unknown[] } ).swaps
							.length
				)
			)
			.toBeGreaterThan( 0 );
		const swaps = await page.evaluate(
			() =>
				(
					window as unknown as {
						swaps: { duration: number; properties: string[] }[];
					}
				 ).swaps
		);
		release();
		for ( const swap of swaps ) {
			expect( swap.duration ).toBeLessThanOrEqual( 150 );
			expect( swap.properties ).toEqual( [ 'opacity' ] );
		}
	} );
} );
