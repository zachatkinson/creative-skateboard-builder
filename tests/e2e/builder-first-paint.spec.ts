/**
 * The builder's first paint on a page the browser has only begun to read (#370). A browser paints a page before it has
 * parsed all of it when the parse runs long, as on a busy machine or a slow line, and what it paints then is laid out
 * from the markup it has. The builder's later markup moved what came before it: the turn and View in 3D, read after
 * the board, raised the board 27 px; the bar's Back and Next, read after its parts list, narrowed that list from 760
 * to 531 px. So nothing of the builder may be seen at a place it then leaves.
 */
import { createServer } from 'node:http';
import { type AddressInfo } from 'node:net';
import { without } from './support/html';
import { build, fixture } from './support/three-d';
import { clearUploads, deckStep, upload } from './support/graphic-editor';
import { graphicsRemoved } from './support/uploads';
import {
	movedSaid,
	recordShifts,
	shiftsOf,
	shiftTotal,
} from './support/shifts';
import { builderReady, expect, gotoAsServed, test } from './support/test';

/**
 * In the page: the markup written into a frame the size of the page a cut at a time, through the browser's own parser,
 * which reads it as it reads a page arriving, and after each cut the place of every element of the builder that is
 * seen, by its place in the tree, as "x,y"; the whole page's last. Each write adds to the page laid out before it, so
 * a cut costs what the browser does as the page arrives: a page load a cut ran past a minute on a phone's WebKit in
 * CI (run 50595612585). The styles are read and the fonts loaded before the builder's first cut, so neither arriving
 * is read as the markup moving.
 *
 * @param input      The page and its cuts.
 * @param input.html The page's markup, its scripts taken out.
 * @param input.cuts Where each read stops, the first before the builder.
 */
async function placesAtCuts( {
	html,
	cuts,
}: {
	html: string;
	cuts: number[];
} ): Promise< Record< string, string >[] > {
	const frame = document.createElement( 'iframe' );
	frame.style.cssText =
		'position: fixed; inset: 0; inline-size: 100%; block-size: 100%; border: 0';
	document.body.append( frame );
	const read = frame.contentDocument!;
	const view = frame.contentWindow!;
	const seenPlaces = () => {
		const places: Record< string, string > = {};
		const root = read.querySelector( '.cbuild' );
		if ( ! root ) {
			return places;
		}
		const walk = ( element: Element, path: string ) => {
			const box = element.getBoundingClientRect();
			if (
				box.width > 0 &&
				box.height > 0 &&
				'visible' === view.getComputedStyle( element ).visibility
			) {
				places[
					`${ path } ${ element.tagName.toLowerCase() }.${ [
						...element.classList,
					].join( '.' ) }`
				] = [ box.x, box.y ].map( Math.round ).join( ',' );
			}
			[ ...element.children ].forEach( ( child, at ) =>
				walk( child, `${ path }/${ at }` )
			);
		};
		walk( root, '' );
		return places;
	};
	read.open();
	read.write( html.slice( 0, cuts[ 0 ] ) );
	await Promise.all(
		[
			...read.querySelectorAll< HTMLLinkElement >(
				'link[rel=stylesheet]'
			),
		]
			.filter( ( link ) => ! link.sheet )
			.map(
				( link ) =>
					new Promise( ( done ) => {
						link.addEventListener( 'load', done );
						link.addEventListener( 'error', done );
					} )
			)
	);
	// Every face the styles name, loaded now: Firefox holds fonts.ready until the page is whole.
	await Promise.all(
		[ ...read.fonts ].map( ( face ) => face.load().catch( () => face ) )
	);
	const seen: Record< string, string >[] = [];
	cuts.slice( 1 ).forEach( ( cut, at ) => {
		read.write( html.slice( cuts[ at ], cut ) );
		seen.push( seenPlaces() );
	} );
	read.write( html.slice( cuts[ cuts.length - 1 ] ) );
	read.close();
	return [ ...seen, seenPlaces() ];
}

test.describe( 'The builder on a page read in part (#370)', () => {
	test.skip(
		( { javaScriptEnabled } ) => false === javaScriptEnabled,
		'Without the script the builder is never hidden, so a page without it keeps its autofocus (the case below, D-3786).'
	);

	for ( const [ name, size ] of [
		[ '320 px wide', { width: 320, height: 640 } ],
		[ 'a phone held sideways', { width: 844, height: 390 } ],
		// The stage shows before the panel is read (D-4050), which beside it on a desktop must not move it.
		[ 'a desktop', { width: 1280, height: 800 } ],
	] as const ) {
		for ( const kit of [ 'the builder', 'the 3D view' ] as const ) {
			test( `shows nothing of ${ kit } at ${ name } that the rest of its markup then moves`, async ( {
				page,
			} ) => {
				await page.setViewportSize( size );
				// French, the longer words, as the strip's own tests read it (D-483).
				const target = build(
					'the 3D view' === kit
						? fixture().three.page
						: fixture().page
				);
				const whole = await (
					await page.request.get( target, {
						headers: {
							'x-cbuild-e2e-locale': 'fr_CA',
							'x-cbuild-e2e-translated': '1',
						},
					} )
				).text();
				// The first paint comes before any script runs: the page is laid out as parsed, with no script.
				const unscripted = without( whole, 'script' );
				// A cut every 250 characters from the builder's start to its last element, each at a tag's end.
				const start = unscripted.indexOf( 'class="cbuild ' );
				const last = unscripted.indexOf( 'cbuild__end', start );
				const cuts: number[] = [];
				for ( let at = start; at < last; at += 250 ) {
					cuts.push( unscripted.indexOf( '>', at ) + 1 );
				}
				await page.setContent(
					'<!doctype html><title>Read in part</title>'
				);
				const places = await page.evaluate( placesAtCuts, {
					html: unscripted,
					cuts: [ start, ...cuts ],
				} );
				const end = places.pop() ?? {};
				const moved = places.flatMap( ( seen, at ) =>
					Object.entries( seen )
						.filter(
							( [ which, place ] ) =>
								which in end && end[ which ] !== place
						)
						.map(
							( [ which, place ] ) =>
								`${ which } at ${ place }, then ${ end[ which ] } (cut at ${ cuts[ at ] })`
						)
				);
				expect(
					Object.keys( end ).length,
					'the whole page shows the builder'
				).toBeGreaterThan( 10 );
				expect( moved, 'seen, then moved' ).toEqual( [] );
				if ( 'the builder' === kit ) {
					// D-4050: the board, the page's largest paint, is seen once the stage is read, before the panel is.
					expect(
						places.some( ( seen ) =>
							Object.keys( seen ).some( ( which ) =>
								which.endsWith( 'img.cbuild-board__image' )
							)
						),
						'the board seen before the builder is whole'
					).toBe( true );
				}
			} );
		}
	}
} );

/**
 * In the page: where each element of the builder is seen, in the page's own coordinates, keyed by its tag and classes and
 * which of those it is.
 */
function placesSeen(): Record< string, string > {
	// The page at its top, as served, so what sticks is where it is at the first paint.
	window.scrollTo( 0, 0 );
	const places: Record< string, string > = {};
	const counts: Record< string, number > = {};
	for ( const element of document.querySelectorAll( '.cbuild *' ) ) {
		const box = element.getBoundingClientRect();
		if (
			box.width > 0 &&
			box.height > 0 &&
			'visible' === getComputedStyle( element ).visibility
		) {
			const name = `${ element.tagName.toLowerCase() }.${ [
				...element.classList,
			].join( '.' ) }`;
			counts[ name ] = ( counts[ name ] ?? 0 ) + 1;
			places[ `${ name } #${ counts[ name ] }` ] = [
				box.x + window.scrollX,
				box.y + window.scrollY,
			]
				.map( Math.round )
				.join( ',' );
		}
	}
	return places;
}

/**
 * In the page: the time of the second frame after each face the page loads, into `window.cbuildFontsDrawn`, the
 * last's; a font's words are redrawn by then. Given to `page.addInitScript()`.
 */
function fontsDrawn(): void {
	document.fonts.addEventListener( 'loadingdone', () =>
		requestAnimationFrame( () =>
			requestAnimationFrame( ( at ) => {
				( window as { cbuildFontsDrawn?: number } ).cbuildFontsDrawn =
					at;
			} )
		)
	);
}

test.describe( 'The editor with a graphic placed, from the first paint (#403)', () => {
	test.skip(
		( { javaScriptEnabled } ) => false === javaScriptEnabled,
		'Without the script the page as served is the page as seen.'
	);

	clearUploads();

	test.afterEach( () => graphicsRemoved() );

	for ( const [ name, size ] of [
		[ '390 px wide', { width: 390, height: 844 } ],
		[ '320 px wide', { width: 320, height: 640 } ],
	] as const ) {
		for ( const alone of [ false, true ] ) {
			test( `keeps the editor's room at ${ name } on ${
				alone ? 'the deck bought alone' : 'the deck step'
			}, so the script moves nothing seen`, async ( { page }, info ) => {
				await page.setViewportSize( size );
				const target = new URL( deckStep() );
				if ( alone ) {
					target.searchParams.set( 'cbuild[_alone]', '1' );
				}
				await page.goto( target.toString() );
				await builderReady( page );
				await upload( page );
				// The page as served with the graphic placed, as the browser lays it out before its script runs.
				const served = without(
					await (
						await page.request.get( target.toString() )
					).text(),
					'script'
				);
				// Drawn in a page of its own at the same address, which is loaded once its styles are read; its fonts loaded too.
				const still = await page.context().newPage();
				await still.setViewportSize( size );
				await still.route( target.toString(), ( route ) =>
					route.fulfill( { body: served, contentType: 'text/html' } )
				);
				await still.goto( target.toString() );
				await still.evaluate( () => document.fonts.ready );
				const first = await still.evaluate( placesSeen );
				await still.close();
				// Where the engine reports layout shifts (Chromium), the page's CLS from its load, its script held back as a
				// slow line holds it, so the page is painted before the script runs: 0.243 at 390 px, 0.300 at 320 px and
				// 0.539 bought alone on the demo before (#403).
				await page.addInitScript( recordShifts, [ '.cbuild' ] );
				await page.route(
					/\/build\/builder\/view\.js/,
					async ( route ) => {
						await new Promise( ( done ) => {
							// Fixed wait: the time a slow line takes to bring the builder's script, past the page's first paint.
							setTimeout( done, 1000 );
						} );
						await route.continue();
					}
				);
				// The shifts from once the theme's fonts are drawn, as the first paint above reads them loaded (#370): the page
				// opens at the step's heading, and on CI's Linux runner the theme's font, fetched after the first paint, redrew
				// the words above it from a wider fallback face, moving the editor 70 px a second before the script ran
				// (CI run 51212562845, 0.1103).
				await page.addInitScript( fontsDrawn );
				await page.goto( target.toString() );
				await builderReady( page );
				const shifts = await shiftsOf( page, {
					since: await page.evaluate(
						() =>
							( window as { cbuildFontsDrawn?: number } )
								.cbuildFontsDrawn ?? -Infinity
					),
				} );
				info.annotations.push( {
					type: 'CLS',
					description: shiftTotal( shifts ).toFixed( 3 ),
				} );
				expect(
					shiftTotal( shifts ),
					`the layout shifts: ${ movedSaid( shifts ) }`
				).toBeLessThan( 0.1 );
				await expect(
					page.locator( '.cbuild-graphic__controls' )
				).toBeVisible();
				const live = await page.evaluate( placesSeen );
				expect(
					Object.keys( live ).filter( ( which ) =>
						which.startsWith( 'ul.cbuild-graphic__legend' )
					),
					'the editor drawn whole'
				).toHaveLength( 1 );
				const moved = Object.entries( first )
					.filter(
						( [ which, place ] ) =>
							which in live && live[ which ] !== place
					)
					.map(
						( [ which, place ] ) =>
							`${ which } at ${ place }, then ${ live[ which ] }`
					);
				expect( moved, 'seen as served, then moved' ).toEqual( [] );
			} );
		}
	}

	// ROT-F-705: the room held for the controls and the drop line is blank should the script never come (a blocker, a
	// policy, an error). After the same wait as Upload's, it takes none, as Upload comes back.
	test( 'gives back the room it held if the script never comes', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( deckStep() );
		await builderReady( page );
		await upload( page );
		await page.route( /\/build\/builder\/view\.js/, ( route ) =>
			route.abort()
		);
		await gotoAsServed( page, deckStep(), { waitUntil: 'load' } );
		const held = page.locator(
			':is(.cbuild-graphic__controls, .cbuild-graphic__drop)[hidden]'
		);
		await expect( held.first() ).toBeAttached();
		// What is read is the room itself: the heights, until the wait ($settle, 4 s) is up.
		await expect
			.poll(
				async () => [
					...new Set(
						await held.evaluateAll( ( all ) =>
							all.map(
								( one ) => one.getBoundingClientRect().height
							)
						)
					),
				],
				{ message: 'no room once the wait is up', timeout: 15_000 }
			)
			.toEqual( [ 0 ] );
	} );

	// RR-J-4: a theme's reduced-motion reset (`animation-duration: .01ms !important`) ended the held room's run at
	// once, so the controls' room went at the first paint and #403's shift came back. The room is held by the wait's
	// delay now, as the other no-script rules are, which such a reset leaves alone.
	test( 'holds the room under a theme’s reduced-motion reset, then gives it back', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( deckStep() );
		await builderReady( page );
		await upload( page );
		await page.route( /\/build\/builder\/view\.js/, ( route ) =>
			route.abort()
		);
		// A theme's reset, in the head from its first paint: the document has no element yet as an init script runs.
		await page.addInitScript( () => {
			const reset = document.createElement( 'style' );
			reset.textContent =
				'*,::before,::after{animation-duration:.01ms!important;animation-iteration-count:1!important}';
			new MutationObserver( ( _, watching ) => {
				if ( document.head ) {
					document.head.prepend( reset );
					watching.disconnect();
				}
			} ).observe( document, { childList: true, subtree: true } );
		} );
		await gotoAsServed( page, deckStep(), { waitUntil: 'load' } );
		const held = page.locator(
			':is(.cbuild-graphic__controls, .cbuild-graphic__drop)[hidden]'
		);
		await expect( held.first() ).toBeAttached();
		expect(
			Math.min(
				...( await held.evaluateAll( ( all ) =>
					all.map( ( one ) => one.getBoundingClientRect().height )
				) )
			),
			'the room held while the wait lasts'
		).toBeGreaterThan( 0 );
		await expect
			.poll(
				async () => [
					...new Set(
						await held.evaluateAll( ( all ) =>
							all.map(
								( one ) => one.getBoundingClientRect().height
							)
						)
					),
				],
				{ message: 'no room once the wait is up', timeout: 15_000 }
			)
			.toEqual( [ 0 ] );
	} );
} );

test.describe( 'The builder on a page read slowly, without the script (#370)', () => {
	test.skip(
		( { javaScriptEnabled } ) => false !== javaScriptEnabled,
		'A page that runs the script gives the autofocus back once the builder is whole (store-autofocus.test.ts).'
	);

	test( 'keeps the autofocus the server gave a heading in the builder', async ( {
		page,
	} ) => {
		const whole = await (
			await page.request.get( build( fixture().page ) )
		).text();
		// The heading of a saved build that has changed is the builder's autofocus (changes.php); the step's heading
		// stands in for it, as no saved build is needed to show the browser skip one.
		const marked = whole.replace(
			'id="cbuild-heading" tabindex="-1"',
			'id="cbuild-heading" tabindex="-1" autofocus'
		);
		expect( marked, 'the heading marked autofocus' ).not.toBe( whole );
		const held = marked.indexOf( 'cbuild__end' ) - 2000;
		// The page sent as a slow line sends it: up to the builder's middle, a pause the browser paints in, then the rest.
		const server = createServer( ( _request, response ) => {
			response.writeHead( 200, {
				'content-type': 'text/html; charset=utf-8',
			} );
			response.write( marked.slice( 0, held ) );
			// Fixed wait: the pause a slow line leaves mid-page, which the browser paints in (#370, D-3786).
			setTimeout( () => response.end( marked.slice( held ) ), 800 );
		} );
		await new Promise< void >( ( listening ) =>
			server.listen( 0, '127.0.0.1', listening )
		);
		try {
			const { port } = server.address() as AddressInfo;
			await page.goto( `http://127.0.0.1:${ port }/` );
			await expect(
				page.locator( '#cbuild-heading' ),
				'the heading the server marked autofocus'
			).toBeFocused();
		} finally {
			server.close();
		}
	} );
} );
