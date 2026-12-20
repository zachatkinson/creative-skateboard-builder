import { axe } from './support/axe';
import { wp } from './support/cli';
import { still } from './support/probe';
import { build, fixture, open, scene, viewTests } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import {
	recordShifts,
	recordWidths,
	shiftsOf,
	shiftTotal,
	widthsSaid,
} from './support/shifts';
import { expect, test } from './support/test';
import type { Route } from '@playwright/test';

/**
 * The 3D view (milestone 14) in the builder's page: View in 3D's focus, the caption, the side line and the board's
 * own turn while it is open, WCAG 2.2 AA, and the page's layout on a phone, upright and sideways, in English and in
 * French, before and after the store runs and the press. The shared ground is tests/e2e/support/three-d.ts.
 */

test.describe( '3D view (milestone 14)', () => {
	viewTests();

	// The walkthrough of M15, finding 17: a mouse press that leaves focus where it was, as Safari's does on a button,
	// and once Chromium's, left focus on the page's body as the view opened below. Focus stays on View in 3D, opened
	// and closed (D-774).
	test( 'keeps focus on View in 3D after a press that gave it none, opened and closed', async ( {
		page,
	} ) => {
		// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
		// skips without loading it (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback tests cover it.'
		);
		await page.goto( build( fixture().three.page ) );
		const button = page.getByRole( 'button', { name: 'View in 3D' } );
		await expect( button ).toBeVisible();
		await button.dispatchEvent( 'click' );
		await expect( button ).toHaveAttribute( 'aria-pressed', 'true' );
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		await expect( button ).toBeFocused();
		await button.blur();
		await button.dispatchEvent( 'click' );
		await expect( button ).toHaveAttribute( 'aria-pressed', 'false' );
		await expect( button ).toBeFocused();
	} );

	// F50 (#189, Cowork's review of 1.4.0; D-587): open, the view's camera shows any side, so the caption says none,
	// as the side line above the board says none (D-484); a screen reader read "Seen from underneath." at Top.
	test( 'the caption leaves out the side it is seen from while the view is open', async ( {
		page,
	} ) => {
		// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
		// skips without loading it (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback tests cover it.'
		);
		await page.goto( build( fixture().three.page ) );
		const caption = page.locator( '.cbuild-picture__description' );
		// The side sentence the caption shows, whichever side the step shows.
		const side = async () =>
			caption
				.locator(
					'[data-wp-text^="state.view.picture.seen."]:not([hidden])'
				)
				.first()
				.textContent();
		const said = ( await side() )?.trim() ?? '';
		expect( said, 'the step names a side' ).not.toBe( '' );
		const shown = () =>
			caption.evaluate( ( text ) => ( text as HTMLElement ).innerText );
		expect( await shown(), 'closed: the side is said' ).toContain( said );

		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		// Read once the view is still, as open() waits: its first draw holds the page's thread, and on a runner shared by
		// two workers' browsers the caption's reads waited out the poll behind it (CI runs 50540816848, 50540827881,
		// 50542663003; D-3766).
		await still( page );
		await expect
			.poll( shown, { message: 'open: no side' } )
			.not.toContain( said );

		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect
			.poll( shown, { message: 'closed again: the side is back' } )
			.toContain( said );
	} );

	test( 'meets WCAG 2.2 AA open', async ( { page } ) => {
		await open( page );
		// On a phone the open view is taller than the screen: its controls are measured where a shopper sees them,
		// not where the bar fixed to the foot of the screen lies over them at the scroll the press left. The last row,
		// the turn and zoom (F49), is brought clear of the bar by the page's scroll padding (D-288, D-380).
		await page
			.locator( '.cbuild-3d__moves' )
			.evaluate( ( shown ) =>
				shown.scrollIntoView( { block: 'nearest' } )
			);
		await axe( page, 'the 3D view, open', '.cbuild' );
	} );

	// The auditor's M14 review, F13: the side line names a side the 3D view's camera does not keep.
	test( 'hides the side line while the view is open, and shows it again once it closes', async ( {
		page,
	} ) => {
		await open( page );
		await expect( page.locator( '.cbuild-picture__side' ) ).toBeHidden();
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( page.locator( '.cbuild-picture__side' ) ).toBeVisible();
	} );

	// M14's walkthrough, finding 3: the flat board's Underside and Top stayed beside the view's own Top and Underside,
	// two buttons of each name, and "Top" stayed pressed whatever the camera showed (D-522).
	test( 'while open, one Top and one Underside show, the view’s, and the board’s come back on close as they were', async ( {
		page,
	} ) => {
		const named = ( name: string ) =>
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name, exact: true } );
		const turn = page.locator( '.cbuild-picture__sides' );
		const pressed = () =>
			turn
				.getByRole( 'button' )
				.evaluateAll( ( buttons ) =>
					buttons.map( ( button ) =>
						button.getAttribute( 'aria-pressed' )
					)
				);
		await page.goto( build( fixture().three.page ) );
		const before = await pressed();
		expect( before ).toHaveLength( 2 );
		await open( page );
		for ( const name of [ 'Top', 'Underside' ] ) {
			await expect( named( name ), name ).toHaveCount( 1 );
			await expect(
				page
					.getByRole( 'group', { name: 'Views of the board' } )
					.getByRole( 'button', { name, exact: true } )
			).toBeVisible();
		}
		await expect( turn ).toHaveAttribute( 'hidden', '' );
		const toggle = page.getByRole( 'button', { name: 'View in 3D' } );
		await expect( toggle ).toHaveAttribute( 'aria-pressed', 'true' );
		await toggle.click();
		await expect( toggle ).toHaveAttribute( 'aria-pressed', 'false' );
		await expect( turn ).toBeVisible();
		for ( const name of [ 'Top', 'Underside' ] ) {
			await expect( named( name ), name ).toHaveCount( 1 );
		}
		expect( await pressed() ).toEqual( before );
	} );

	// M14's walkthrough, finding 1: on a phone a tap on View in 3D left the page about 404 px further down, the canvas
	// above the top of the screen. The stage stops sticking as the view opens and grows by the view's height, and the
	// browser's scroll anchoring kept the cards under it in place (D-523). From the top of the page, from where the
	// stage starts to stick and from where it has stuck, the canvas is on the screen after the tap, its top on it.
	for ( const from of [ 0, 150, 500 ] ) {
		test( `on a phone a tap on View in 3D, ${ from } px down the page, leaves the canvas on the screen`, async ( {
			page,
		} ) => {
			test.skip(
				! test.info().project.use.hasTouch,
				'A tap needs a touch screen: chromium-phone and webkit-phone.'
			);
			await page.setViewportSize( { width: 390, height: 844 } );
			// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
			// skips without loading it (D-3775).
			test.skip(
				! ( await drawsWebGL( page ) ),
				'This browser has no WebGL 2 here; the fallback tests cover it.'
			);
			await page.goto( build( fixture().three.page ) );
			await page.evaluate( ( down ) => window.scrollTo( 0, down ), from );
			await expect
				.poll( () => page.evaluate( () => window.scrollY ) )
				.toBe( from );
			const toggle = page.locator( '.cbuild-3d__open' );
			await toggle.tap();
			await expect( toggle ).toHaveAttribute( 'aria-pressed', 'true' );
			await still( page );
			const [ top, bottom, height ] = await page
				.locator( '.cbuild-3d__canvas' )
				.evaluate( ( canvas ) => {
					const box = canvas.getBoundingClientRect();
					return [ box.top, box.bottom, window.innerHeight ];
				} );
			expect( top, 'the canvas’s top' ).toBeGreaterThanOrEqual( -0.5 );
			expect( top, 'the canvas’s top' ).toBeLessThan( height! );
			expect( bottom, 'the canvas’s foot' ).toBeGreaterThan( 0 );
		} );
	}

	// The measured CSS coverage's unused rules (D-1301): a kit whose board opens in 3D, on a phone held sideways. From
	// the first paint the board, and then the open view's frame, sits beside the picture's heading, in the column the
	// open view gives it, and the camera's rows go under it.
	test( 'on a phone held sideways, a board that opens in 3D is beside the heading before and after it opens', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 844, height: 390 } );
		// The view opens once the page is idle: held until the board is measured.
		await page.addInitScript( () => {
			const held: Array< () => void > = [];
			const win = window as Window & { cbuildIdle?: () => void };
			win.requestIdleCallback = ( ( go: () => void ) => {
				held.push( go );
				return held.length;
			} ) as typeof window.requestIdleCallback;
			win.cbuildIdle = () => held.splice( 0 ).forEach( ( go ) => go() );
		} );
		// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
		// skips without loading it (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback tests cover it.'
		);
		await page.goto( build( fixture().three.first ) );
		const boxes = ( shown: string ) =>
			page.evaluate( ( selector ) => {
				const box = ( element: Element | null ) => {
					const r = element?.getBoundingClientRect();
					return r && r.width > 0
						? {
								left: r.left,
								top: r.top,
								right: r.right,
								bottom: r.bottom,
							}
						: null;
				};
				return {
					heading: box(
						document.querySelector( '#cbuild-picture-heading' )
					),
					shown: box( document.querySelector( selector ) ),
					moves: box( document.querySelector( '.cbuild-3d__moves' ) ),
					rtl:
						'rtl' ===
						getComputedStyle( document.documentElement ).direction,
				};
			}, shown );
		// Beside the heading at its inline end: to its right, or in right-to-left to its left.
		const past = ( seen: Awaited< ReturnType< typeof boxes > > ) =>
			seen.rtl
				? seen.heading!.left - seen.shown!.right
				: seen.shown!.left - seen.heading!.right;
		const board = '.cbuild__stage .cbuild-board:not(.cbuild-board--top)';
		await expect( page.locator( board ) ).toBeVisible();
		const before = await boxes( board );
		expect( before.shown, 'the board' ).not.toBeNull();
		expect(
			past( before ),
			'the board beside the heading, at its inline end'
		).toBeGreaterThanOrEqual( 0 );
		await page.evaluate( () =>
			( window as Window & { cbuildIdle?: () => void } ).cbuildIdle?.()
		);
		await expect( page.locator( '#cbuild-picture' ) ).toHaveClass(
			/cbuild-picture--3d/
		);
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		const after = await boxes( '.cbuild-3d__frame' );
		expect(
			past( after ),
			'the frame beside the heading, at its inline end'
		).toBeGreaterThanOrEqual( 0 );
		expect(
			after.moves!.top,
			'the turn and zoom under the frame'
		).toBeGreaterThanOrEqual( after.shown!.bottom - 0.5 );
	} );

	// M14's walkthrough, finding 2: on a phone held sideways the open view's 609 px frame lay over the words' column,
	// View in 3D, which closes it, and the turn's buttons with it (D-524).
	for ( const language of [ 'English', 'French' ] as const ) {
		test( `on a phone held sideways in ${ language }, the open view covers none of the controls, and View in 3D closes it`, async ( {
			page,
		} ) => {
			await page.setViewportSize( { width: 844, height: 390 } );
			if ( 'French' === language ) {
				await page.setExtraHTTPHeaders( {
					'x-cbuild-e2e-locale': 'fr_CA',
					'x-cbuild-e2e-translated': '1',
				} );
			}
			// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
			// skips without loading it (D-3775).
			test.skip(
				! ( await drawsWebGL( page ) ),
				'This browser has no WebGL 2 here; the fallback tests cover it.'
			);
			await page.goto( build( fixture().three.page ) );
			const toggle = page.locator( '.cbuild-3d__open' );
			await toggle.click();
			await expect( toggle ).toHaveAttribute( 'aria-pressed', 'true' );
			await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
			await still( page );
			await toggle.evaluate( ( shown ) =>
				shown.scrollIntoView( { block: 'center' } )
			);
			const found = await toggle.evaluate( ( shown ) => {
				const box = ( element: Element ) => {
					const r = element.getBoundingClientRect();
					return [ r.left, r.top, r.right, r.bottom ];
				};
				const [ left, top, right, bottom ] = box( shown );
				const others = [
					...shown
						.closest( '.cbuild__stage' )!
						.querySelectorAll(
							'button, a, canvas, .cbuild-3d__frame'
						),
				]
					.filter(
						( other ) =>
							other !== shown &&
							0 !== other.getClientRects().length &&
							'hidden' !== getComputedStyle( other ).visibility
					)
					.filter( ( other ) => {
						const [ l, t, r, b ] = box( other );
						return (
							l! < right! &&
							r! > left! &&
							t! < bottom! &&
							b! > top!
						);
					} )
					.map(
						( other ) =>
							`${ other.tagName } ${ String( other.className ) } ${ other.textContent?.trim() }`
					);
				const hit = document.elementFromPoint(
					( left! + right! ) / 2,
					( top! + bottom! ) / 2
				);
				return { others, hit: hit === shown || shown.contains( hit ) };
			} );
			expect( found.others, 'controls under View in 3D' ).toEqual( [] );
			expect( found.hit, 'View in 3D at its own centre' ).toBe( true );
			await toggle.click( { timeout: 5000 } );
			await expect( toggle ).toHaveAttribute( 'aria-pressed', 'false' );
			await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
		} );
	}

	// The auditor's M14 review, F7: View in 3D shared the turn's cell, and covered its buttons at 320 px in French; on
	// a phone held sideways it took a row of its own, so the board was smaller before the press. Upright it now goes
	// beside the heading, the board's box as with no 3D view; sideways the strip grows to hold it, the board its size
	// kept, from the first paint (D-483).
	for ( const [ name, size ] of [
		[ '320 px wide', { width: 320, height: 640 } ],
		[ 'a phone held sideways', { width: 844, height: 390 } ],
	] as const ) {
		test( `in French at ${ name }, View in 3D covers nothing, the board keeps its size and the strip holds it all`, async ( {
			page,
		} ) => {
			test.skip(
				'chromium' !== page.context().browser()?.browserType().name(),
				'Layout shift entries are Chromium’s; the other engines lay the strip out as their own projects show.'
			);
			await page.setViewportSize( size );
			// The widths that hold the builder, frame by frame to ready, for the failure's message (#370).
			await page.addInitScript( recordWidths );
			await page.setExtraHTTPHeaders( {
				'x-cbuild-e2e-locale': 'fr_CA',
				'x-cbuild-e2e-translated': '1',
			} );
			// The theme's fonts preloaded, so its words are in their own font from the first paint: font-display fallback
			// shows them in the system's font when the file comes later, and Manrope's wider words then wrap the steps
			// at 320 px and move the strip. The file is asked for only once the styles are laid out, and on a busy runner
			// with the scripts minified it came after the first paint (run 50549650328, D-3769). The shifts counted are
			// the builder's alone, as the test says.
			const preloaded = async ( route: Route ) => {
				const response = await route.fetch();
				const html = await response.text();
				const links = [
					...html.matchAll( /src:url\('([^']+\.woff2)'\)/g ),
				]
					.map(
						( [ , url ] ) =>
							`<link rel="preload" href="${ url }" as="font" type="font/woff2" crossorigin>`
					)
					.join( '' );
				await route.fulfill( {
					response,
					body: html.replace(
						/<head[^>]*>/,
						( head ) => head + links
					),
				} );
			};
			const measured = async ( address: string ) => {
				const target = build( address );
				await page.route( ( url ) => url.href === target, preloaded );
				await page.goto( target );
				await expect(
					page.locator( '.cbuild[data-ready]' )
				).toBeVisible();
				const read = await page.evaluate(
					() =>
						new Promise< {
							boxes: Record< string, number[] >;
							turns: number[][];
							inside: string[];
						} >( ( done ) => {
							const box = ( element: Element | null ) => {
								const r = element?.getBoundingClientRect();
								return r ? [ r.x, r.y, r.width, r.height ] : [];
							};
							// Text kept for screen readers alone, clipped to a pixel, as the stage's caption is.
							const forReaders = ( element: Element ) => {
								for (
									let at: Element | null = element;
									at;
									at = at.parentElement
								) {
									if (
										'none' !==
										getComputedStyle( at ).clipPath
									) {
										return true;
									}
								}
								return false;
							};
							const stage =
								document.querySelector( '.cbuild__stage' )!;
							const edge = stage.getBoundingClientRect();
							// Every child the stage shows, each whole inside it.
							const inside = [ ...stage.querySelectorAll( '*' ) ]
								.filter( ( element ) => {
									const r = element.getBoundingClientRect();
									return (
										r.width > 0 &&
										r.height > 0 &&
										'hidden' !==
											getComputedStyle( element )
												.visibility &&
										null ===
											element.closest(
												'[hidden], .cbuild-3d__stage'
											) &&
										! forReaders( element )
									);
								} )
								.filter( ( element ) => {
									const r = element.getBoundingClientRect();
									return (
										r.top < edge.top - 0.5 ||
										r.bottom > edge.bottom + 0.5 ||
										r.left < edge.left - 0.5 ||
										r.right > edge.right + 0.5
									);
								} )
								.map( ( element ) =>
									String( element.className )
								);
							// Read once the fonts are in and two frames have drawn, not after a span of time.
							const settled = document.fonts.ready.then(
								() =>
									new Promise< void >( ( frame ) =>
										requestAnimationFrame( () =>
											requestAnimationFrame( () =>
												frame()
											)
										)
									)
							);
							void settled.then( () =>
								done( {
									boxes: {
										board: box(
											document.querySelector(
												'.cbuild__stage .cbuild-board'
											)
										),
										open: box(
											document.querySelector(
												'.cbuild-3d__open'
											)
										),
									},
									turns: [
										...document.querySelectorAll(
											'.cbuild-picture__sides .cbuild-button'
										),
									].map( box ),
									inside,
								} )
							);
						} )
				);
				// The builder's own layout shifts from the first paint to ready, and what moved in each, for the
				// failure's message (#253; support/shifts.ts, D-3434).
				await page.evaluate( recordShifts, [ '.cbuild' ] );
				const ours = await shiftsOf( page, { within: '.cbuild' } );
				return {
					...read,
					shifts: shiftTotal( ours ),
					moved: ours.flatMap( ( shift ) => shift.moved ),
					widths: await widthsSaid( page ),
				};
			};
			const off = await measured( fixture().page );
			const on = await measured( fixture().three.page );
			const [ , , width, height ] = off.boxes.board!;
			if ( size.width < 700 ) {
				// Upright, the board's box is the one with no 3D view.
				expect( on.boxes.board ).toEqual( off.boxes.board );
			} else {
				expect( on.boxes.board!.slice( 2 ) ).toEqual( [
					width,
					height,
				] );
			}
			const apart = ( one: number[], other: number[] ) =>
				one[ 0 ]! >= other[ 0 ]! + other[ 2 ]! ||
				other[ 0 ]! >= one[ 0 ]! + one[ 2 ]! ||
				one[ 1 ]! >= other[ 1 ]! + other[ 3 ]! ||
				other[ 1 ]! >= one[ 1 ]! + one[ 3 ]!;
			expect( on.turns ).toHaveLength( 2 );
			for ( const turn of on.turns ) {
				expect(
					apart( on.boxes.open!, turn ),
					'View in 3D and a turn button'
				).toBe( true );
				expect(
					apart( on.boxes.board!, turn ),
					'the board and a turn button'
				).toBe( true );
			}
			expect(
				apart( on.boxes.open!, on.boxes.board! ),
				'View in 3D and the board'
			).toBe( true );
			expect( on.boxes.open![ 3 ] ).toBeGreaterThanOrEqual( 44 );
			expect( on.inside, 'outside the stage' ).toEqual( [] );
			// No shift from the first paint to ready past the page's with no 3D view, as the CLS check below measures.
			expect(
				on.shifts,
				`what moved with the 3D view: ${
					on.moved.join( '; ' ) || 'nothing'
				}; with none: ${
					off.moved.join( '; ' ) || 'nothing'
				}; the widths with the 3D view: ${ on.widths }; with none: ${
					off.widths
				}`
			).toBeLessThanOrEqual( off.shifts + 0.001 );
		} );
	}

	// On a phone held sideways the board grew from 122.6 to 130.0 px as the store took over (D-521): the turn's two
	// buttons, which only the store shows, came into the strip and resized the board's row. The page a shopper sees
	// first is the page with scripting on and the store not yet run, which the store's own file held back gives.
	for ( const language of [ 'English', 'French' ] as const ) {
		test( `on a phone held sideways in ${ language }, the board is the size before the store runs that it is after, with 3D off and on`, async ( {
			page,
		} ) => {
			await page.setViewportSize( { width: 844, height: 390 } );
			if ( 'French' === language ) {
				await page.setExtraHTTPHeaders( {
					'x-cbuild-e2e-locale': 'fr_CA',
					'x-cbuild-e2e-translated': '1',
				} );
			}
			const board = () =>
				// The side shown: the other board is in the page, and not drawn.
				page
					.locator( '.cbuild__stage .cbuild-board' )
					.evaluateAll( ( boards ) =>
						boards
							.map( ( element ) =>
								element.getBoundingClientRect()
							)
							.filter( ( r ) => r.width > 0 )
							.map( ( r ) => [ r.x, r.y, r.width, r.height ] )
					);
			for ( const address of [ fixture().page, fixture().three.page ] ) {
				const store = /\/build\/builder\/view\.js/;
				await page.route( store, ( route ) => route.abort() );
				// Not page.goto(), which waits for the ready mark the held-back store never sets.
				const url = build( address );
				await page.evaluate(
					( to ) => window.location.assign( to ),
					url
				);
				await page.waitForURL( url, { waitUntil: 'load' } );
				const before = await board();
				await expect( page.locator( '.cbuild' ) ).not.toHaveAttribute(
					'data-ready'
				);
				await page.unroute( store );
				await page.goto( build( address ) );
				await expect(
					page.locator( '.cbuild[data-ready]' )
				).toBeVisible();
				const after = await board();
				expect( after ).toHaveLength( 1 );
				expect( before ).toHaveLength( 1 );
				for ( const [ at, value ] of after[ 0 ]!.entries() ) {
					expect(
						Math.abs( value - before[ 0 ]![ at ]! ),
						`${ address }: ${ JSON.stringify( before ) } before, ${ JSON.stringify( after ) } after`
					).toBeLessThanOrEqual( 0.5 );
				}
			}
		} );
	}

	test( 'with 3D on, the page before the press is the page with it off', async ( {
		page,
		context,
	} ) => {
		test.skip(
			'chromium' !== page.context().browser()?.browserType().name(),
			'Layout shift and LCP entries are Chromium’s.'
		);
		/**
		 * Load a page and say what it fetched, its LCP's element and its layout shift.
		 *
		 * @param address The page.
		 */
		const measure = async ( address: string ) => {
			const fetched: { url: string; size: Promise< number > }[] = [];
			const heard = ( response: import( '@playwright/test' ).Response ) =>
				fetched.push( {
					url: response.url(),
					size: response
						.request()
						.sizes()
						.then( ( sizes ) => sizes.responseBodySize )
						.catch( () => 0 ),
				} );
			page.on( 'response', heard );
			await page.goto( address );
			await page.waitForLoadState( 'networkidle' );
			await page.evaluate( recordShifts, [ '.cbuild' ] );
			const seen = await page.evaluate(
				() =>
					new Promise< { lcp: string } >( ( done ) => {
						let lcp = '';
						new PerformanceObserver( ( list ) => {
							for ( const entry of list.getEntries() as ( PerformanceEntry & {
								element?: Element | null;
							} )[] ) {
								const element = entry.element;
								lcp = element
									? `${ element.tagName } ${ element.className }`
									: '';
							}
						} ).observe( {
							type: 'largest-contentful-paint',
							buffered: true,
						} );
						// The buffered entries are delivered to the observer; the fonts are in and two frames have drawn.
						void window.document.fonts.ready.then( () =>
							requestAnimationFrame( () =>
								requestAnimationFrame( () => done( { lcp } ) )
							)
						);
					} )
			);
			page.off( 'response', heard );
			const sizes = await Promise.all(
				fetched.map( async ( { url, size } ) => ( {
					url: new URL( url ).pathname,
					size: await size,
				} ) )
			);
			// The page's CLS, every shift with no recent input (support/shifts.ts, D-3434).
			return {
				...seen,
				cls: shiftTotal( await shiftsOf( page ) ),
				sizes,
			};
		};
		// #196: a part's layer copies are made in the background, and one made between the two loads changes the
		// board's sources, not the 3D view. Every missing copy is made first, so both pages are read with the same.
		wp(
			"eval '$copies = CreativeBranding\\SkateboardBuilder\\Plugin::container()->get( CreativeBranding\\SkateboardBuilder\\Service\\PartRenditions::class ); $copies->make( ...$copies->unrenderedParts() );'"
		);
		const off = await measure( build( fixture().page ) );
		await scene( context );
		const on = await measure( build( fixture().three.page ) );
		const page_ = ( address: string ) => new URL( address ).pathname;
		const others = ( measured: typeof on, address: string ) =>
			measured.sizes
				.filter(
					( { url } ) =>
						url !== page_( address ) &&
						! url.includes( '/wp-json/' )
				)
				.sort( ( a, b ) => a.url.localeCompare( b.url ) );
		// The same files at the same sizes, three.js not among them; the page itself larger by its scene and the
		// view's few elements alone.
		expect( others( on, fixture().three.page ) ).toEqual(
			others( off, fixture().page )
		);
		const document = ( measured: typeof on, address: string ) =>
			measured.sizes.find( ( { url } ) => url === page_( address ) )
				?.size ?? 0;
		const [ withView, without ] = [
			document( on, fixture().three.page ),
			document( off, fixture().page ),
		];
		// Each page's own size found (ALL-J2-5): a size not found read 0, and the difference passed whatever it was.
		expect( withView, "the 3D page's own size" ).toBeGreaterThan( 0 );
		expect( without, "the page's own size" ).toBeGreaterThan( 0 );
		const grew = withView - without;
		expect( grew ).toBeLessThan( 6 * 1024 );
		// A largest paint named (ALL-J2-5): '' on both sides was equal too.
		expect( off.lcp, 'the largest paint' ).not.toBe( '' );
		expect( on.lcp ).toBe( off.lcp );
		expect( on.cls ).toBeLessThanOrEqual( off.cls + 0.001 );
	} );
} );
