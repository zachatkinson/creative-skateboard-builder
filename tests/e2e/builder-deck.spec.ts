import { test, expect, Page } from './support/test';
import { id, linkTo, isRoute } from './support/builder';
import { fullBuild } from './support/builds';
import { fetchHeld } from './support/held';

/**
 * The deck drawn: the deck swap, the deck drawn at its press, and the deck's layer as the largest paint. Split from
 * builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

/**
 * The 8.5 deck chosen from the keyboard while the state route's answers are held until `release()` is called: the
 * picture says it is busy when it returns.
 *
 * @param page The page.
 * @return What lets the answers through.
 */
async function deckPressedHeld( page: Page ): Promise< () => void > {
	let release: () => void = () => undefined;
	const held = new Promise< void >( ( done ) => ( release = done ) );
	await page.route(
		( url ) => isRoute( url ),
		async ( route ) => {
			const answer = await fetchHeld( route );
			await held;
			if ( answer ) {
				await route.fulfill( { response: answer } ).catch( () => null );
			}
		}
	);
	await page
		.getByRole( 'radio', { name: 'Choose Builder test deck 8.5' } )
		.focus();
	await page.keyboard.press( 'Space' );
	await expect( page.locator( '#cbuild-picture' ) ).toHaveAttribute(
		'aria-busy',
		'true',
		{ timeout: 10_000 }
	);
	return release;
}

test.describe( 'The largest paint', () => {
	// Roadmap, milestone 7, Tests that must pass: "Speed: the deck layer as the largest paint, within 2.5 s in the
	// lab". Lighthouse holds the time (lighthouserc.cjs); this names the element, from the browser's own entry. Two
	// links: a whole build's, which opens at its review, and the first one this test had, with no bearings, which
	// stops at the Bearings step with its error summary. Since 1.14.0 that summary takes focus as the page is drawn
	// (ROT-F-402, D-4132), and its autofocus scrolls the page at the first paint. Firefox ends its largest-paint
	// entries at that scroll before the deck's layer is painted, so it reports none to read there (D-4132).
	for ( const [ shown, picks ] of [
		[ 'review', () => fullBuild() ],
		[
			'stop short of its review',
			() => ( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				wheels: id( 'builder-test-wheels-54' ),
			} ),
		],
	] as const ) {
		test( `is the deck's layer on a build link's ${ shown }`, async ( {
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
			test.skip(
				browserName === 'firefox' && 'review' !== shown,
				"Firefox ends its largest-paint entries at the error summary's autofocus scroll (D-4132)."
			);
			await page.goto( linkTo( { ...picks(), step: 'review' } ) );
			await expect(
				page,
				'the link lands where it is named for'
			).toHaveTitle( 'review' === shown ? /^(?!Error)/ : /^Error/ );
			// The last entry once the deck's layer has loaded and been painted: the largest paint so far.
			const deck = page
				.locator( '.cbuild-board__layer--deck img' )
				.first();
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
	}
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
			const release = await deckPressedHeld( page );
			const picture = page.locator( '#cbuild-picture' );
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
		const release = await deckPressedHeld( page );
		const picture = page.locator( '#cbuild-picture' );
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
		// Fixed wait: the five seconds are the limit under test; the line must have stopped by then.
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
