import { readFileSync } from 'node:fs';
import path from 'node:path';
import { axe } from './support/axe';
import { expect, test, Page } from './support/test';

/**
 * Board view (1.5.0, #156, D-690): the kit's 2D picture, 3D view or both. The 3D view's kit is the 3D test kit's parts
 * with Board view the 3D view; both is the 3D test kit, which a kit of 1.4.0 with the 3D view on reads as; the 2D
 * picture is the builder test kit, which has neither key, as a kit saved before 1.4.0.
 *
 * Where the board opens in 3D the server draws the 2D picture, laid out for the view, and the store opens the view in
 * its place once the page is idle. The tests hold the page's idle callback until the page is measured, then let it
 * run, so what moved as the view opened is read whatever the engine's timing.
 */

interface Fixture {
	page: string;
	parts: Record< string, number >;
	three: { page: string; first: string };
}

const fixture = (): Fixture =>
	JSON.parse(
		readFileSync(
			path.join( process.cwd(), 'tmp', 'e2e-builder.json' ),
			'utf8'
		)
	);

/**
 * A page's address with a build on the wheels step: a deck, trucks and wheels picked, so the scene has each part.
 *
 * @param page The page's address.
 */
const build = ( page: string ): string => {
	const url = new URL( page );
	const { parts } = fixture();
	for ( const [ slot, sku ] of [
		[ 'deck', 'builder-test-deck-8-0' ],
		[ 'trucks', 'builder-test-trucks-139' ],
		[ 'wheels', 'builder-test-wheels-52' ],
	] as const ) {
		url.searchParams.set( `cbuild[${ slot }]`, String( parts[ sku ] ) );
	}
	url.searchParams.set( 'cbuild[step]', 'wheels' );
	return url.toString();
};

/**
 * Hold the page's idle callbacks until `cbuildIdle()` runs them, and count the layout shifts where the engine reports
 * them (Chromium), so a test reads the page before the view opens and what moved as it did.
 *
 * @param page The page.
 */
async function holding( page: Page ) {
	await page.addInitScript( () => {
		const held: Array< () => void > = [];
		const win = window as Window & {
			cbuildIdle?: () => void;
			cbuildShifts?: Array< { at: number; value: number } >;
		};
		win.requestIdleCallback = ( ( go: () => void ) => {
			held.push( go );
			return held.length;
		} ) as typeof window.requestIdleCallback;
		win.cbuildIdle = () => held.splice( 0 ).forEach( ( go ) => go() );
		win.cbuildShifts = [];
		if (
			PerformanceObserver.supportedEntryTypes?.includes( 'layout-shift' )
		) {
			new PerformanceObserver( ( list ) => {
				for ( const entry of list.getEntries() as Array<
					PerformanceEntry & { value: number }
				> ) {
					win.cbuildShifts!.push( {
						at: entry.startTime,
						value: entry.value,
					} );
				}
			} ).observe( { type: 'layout-shift', buffered: true } );
		}
	} );
}

/**
 * Where the stage, the picture's rows and the panel are on the page, rounded to the pixel.
 *
 * @param page The page.
 */
const boxes = ( page: Page ): Promise< Record< string, number[] > > =>
	page.evaluate( () => {
		const found: Record< string, number[] > = {};
		for ( const which of [
			'.cbuild__stage',
			'.cbuild-picture__heading',
			'.cbuild-3d__frame',
			'.cbuild-3d__note',
			'.cbuild-3d__places',
			'.cbuild-3d__moves',
			'.cbuild__panel',
			'.cbuild-bar',
		] ) {
			const box = document
				.querySelector( which )
				?.getBoundingClientRect();
			found[ which ] = box
				? [ box.x, box.y, box.width, box.height ].map( Math.round )
				: [];
		}
		return found;
	} );

/**
 * Whether the engine draws WebGL 2 here.
 *
 * @param page The page.
 */
const drawsWebGL = ( page: Page ): Promise< boolean > =>
	page.evaluate(
		() => null !== document.createElement( 'canvas' ).getContext( 'webgl2' )
	);

test.describe( 'Board view (1.5.0)', () => {
	test.skip(
		( { javaScriptEnabled } ) => false === javaScriptEnabled,
		'The views with the store; the no-JavaScript tests below cover the page without it.'
	);

	test( 'the 3D view: the board opens in 3D once the page is idle, in the picture’s place, and nothing moves', async ( {
		page,
	} ) => {
		await holding( page );
		await page.goto( build( fixture().three.first ) );
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback test covers it.'
		);
		await expect(
			page.getByRole( 'button', { name: 'View in 3D' } )
		).toHaveCount( 0 );
		// Before it opens: the 2D picture, drawn by the server, in the frame's place, and the view's rows unseen.
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeVisible();
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeHidden();
		await expect(
			page.getByRole( 'button', { name: 'Reset view' } )
		).toBeHidden();
		await page.evaluate( () => document.fonts.ready );
		const before = await boxes( page );
		const at = await page.evaluate( () => performance.now() );
		await page.evaluate( () =>
			( window as Window & { cbuildIdle?: () => void } ).cbuildIdle?.()
		);
		await expect( page.locator( '#cbuild-picture' ) ).toHaveClass(
			/cbuild-picture--3d/
		);
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeHidden();
		await expect(
			page.getByRole( 'button', { name: 'Reset view' } )
		).toBeVisible();
		await expect(
			page.getByRole( 'button', { name: 'Kickflip' } )
		).toBeVisible();
		// No View in 2D, and no board turn beside the view's own Top and Underside.
		await expect( page.locator( '.cbuild-picture__sides' ) ).toBeHidden();
		await page.waitForTimeout( 500 );
		expect( await boxes( page ) ).toEqual( before );
		const shifts = await page.evaluate(
			() =>
				(
					window as Window & {
						cbuildShifts?: Array< { at: number; value: number } >;
					}
				 ).cbuildShifts ?? []
		);
		expect( shifts.filter( ( shift ) => shift.at >= at ) ).toEqual( [] );
		// Nothing scrolled as it opened.
		expect( await page.evaluate( () => window.scrollY ) ).toBe( 0 );
		// As 3d.spec's open view is checked: on a phone the open view is taller than the screen, so its controls are
		// measured where a shopper sees them, the last row, the turn and zoom, brought clear of the bar fixed to the foot
		// of the screen by the page's scroll padding (D-288, D-380), not under it at the top of the page (D-724).
		await page
			.locator( '.cbuild-3d__moves' )
			.evaluate( ( shown ) =>
				shown.scrollIntoView( { block: 'nearest' } )
			);
		await axe( page, 'the board opened in 3D', '.cbuild' );
	} );

	test( 'the 3D view: one that stopped on a lost context opens again once the browser gives it back, and going back to a part keeps it (#269)', async ( {
		page,
	} ) => {
		const stopped: string[] = [];
		page.on( 'console', ( message ) => {
			if ( message.text().startsWith( 'The 3D view stopped' ) ) {
				stopped.push( message.text() );
			}
		} );
		await page.goto( build( fixture().three.first ) );
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback test covers it.'
		);
		const canvas = page.locator( '.cbuild-3d__canvas' );
		const failed = page.locator( '.cbuild-3d__failed' );
		await expect( canvas ).toBeVisible();
		// The view stops, as it did on the demo (#269): its context lost. The browser gives a lost context back, as the
		// stage asks it to, and the view opens again by itself where the board opens in 3D (D-2178).
		const lost = await canvas.evaluate( ( shown ) => {
			const gl = ( shown as HTMLCanvasElement ).getContext( 'webgl2' );
			const lose = gl?.getExtension( 'WEBGL_lose_context' ) ?? null;
			( window as Window & { cbuildLose?: unknown } ).cbuildLose = lose;
			lose?.loseContext();
			return null !== lose;
		} );
		test.skip( ! lost, 'This browser cannot lose a context on purpose.' );
		await expect( failed ).toBeVisible();
		await expect( canvas ).toBeHidden();
		await page.evaluate( () =>
			(
				window as Window & {
					cbuildLose?: { restoreContext: () => void };
				}
			 ).cbuildLose?.restoreContext()
		);
		await expect(
			canvas,
			'open again once the context is back'
		).toBeVisible();
		await expect( failed ).toBeHidden();
		// Then a part, and back to one the view has drawn (#269).
		for ( const name of [
			'Builder test wheels 54',
			'Builder test wheels 52',
			'Builder test wheels 54',
		] ) {
			await page
				.getByRole( 'radio', { name: `Choose ${ name }` } )
				.check();
			await expect(
				page.getByRole( 'radio', { name: `Choose ${ name }` } )
			).toBeChecked();
			await expect( canvas, `3D after ${ name }` ).toBeVisible();
			await expect( failed ).toBeHidden();
		}
		expect( stopped ).toHaveLength( 1 );
		expect( stopped[ 0 ] ).toContain( '(lost)' );
	} );

	test( 'the 3D view without WebGL: the 2D picture stays with the message and its turn, and the build goes on', async ( {
		page,
	} ) => {
		await page.addInitScript( () => {
			const made = HTMLCanvasElement.prototype.getContext;
			HTMLCanvasElement.prototype.getContext = function (
				this: HTMLCanvasElement,
				kind: string,
				...rest: unknown[]
			) {
				return kind.startsWith( 'webgl' )
					? null
					: ( made as ( ...a: unknown[] ) => unknown ).call(
							this,
							kind,
							...rest
						);
			} as typeof made;
		} );
		await page.goto( build( fixture().three.first ) );
		await expect( page.locator( '.cbuild-3d__failed' ) ).toHaveText(
			"The 3D view can't be shown here, so the board is drawn flat."
		);
		await expect( page.locator( '.cbuild-3d__failed' ) ).toBeVisible();
		await expect( page.locator( '#cbuild-picture' ) ).toHaveClass(
			/cbuild-picture--flat/
		);
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeVisible();
		await expect(
			page.locator( '.cbuild-picture__sides' ).getByRole( 'button' )
		).toHaveCount( 2 );
		await expect( page.locator( '.cbuild-picture__sides' ) ).toBeVisible();
		await expect(
			page.getByRole( 'button', { name: 'View in 3D' } )
		).toHaveCount( 0 );
		// The 2D picture's layout, as a kit with the 2D picture has it: the stage's box the same.
		const flat = await boxes( page );
		await page.goto( build( fixture().page ) );
		expect( ( await boxes( page ) )[ '.cbuild__stage' ]![ 3 ] ).toBe(
			flat[ '.cbuild__stage' ]![ 3 ]
		);
		await page.goto( build( fixture().three.first ) );
		await page.getByRole( 'button', { name: /^Next/ } ).click();
		await expect( page.locator( '#cbuild-heading' ) ).toHaveText(
			/bearings/i
		);
	} );

	test( 'both: the 2D picture with View in 3D, which opens nothing by itself', async ( {
		page,
	} ) => {
		await holding( page );
		await page.goto( build( fixture().three.page ) );
		await page.evaluate( () =>
			( window as Window & { cbuildIdle?: () => void } ).cbuildIdle?.()
		);
		await page.waitForTimeout( 500 );
		await expect(
			page.getByRole( 'button', { name: 'View in 3D' } )
		).toBeVisible();
		await expect( page.locator( '#cbuild-picture' ) ).not.toHaveClass(
			/cbuild-picture--(3d|first)/
		);
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeVisible();
	} );

	test( 'the 2D picture: no 3D view at all', async ( { page } ) => {
		await page.goto( build( fixture().page ) );
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeVisible();
		await expect( page.locator( '.cbuild-3d' ) ).toHaveCount( 0 );
		await expect(
			page.getByRole( 'button', { name: 'View in 3D' } )
		).toHaveCount( 0 );
	} );
} );

test.describe( 'Board view without JavaScript (1.5.0)', () => {
	test.skip(
		( { javaScriptEnabled } ) => false !== javaScriptEnabled,
		'Only without JavaScript.'
	);

	for ( const [ name, which ] of [
		[ 'the 3D view', 'first' ],
		[ 'both', 'page' ],
	] as const ) {
		test( `${ name }: the 2D picture alone, with no camera and no room for one`, async ( {
			page,
		} ) => {
			await page.goto( build( fixture().three[ which ] ) );
			await expect(
				page.locator( '.cbuild__stage .cbuild-board' ).first()
			).toBeVisible();
			await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
			await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeHidden();
			await expect(
				page.getByRole( 'button', { name: 'View in 3D' } )
			).toBeHidden();
			await expect(
				page.getByRole( 'button', { name: 'Reset view' } )
			).toBeHidden();
			// The stage as high as the 2D picture's.
			const high = await page
				.locator( '.cbuild__stage' )
				.evaluate( ( stage ) => stage.getBoundingClientRect().height );
			await page.goto( build( fixture().page ) );
			expect(
				await page
					.locator( '.cbuild__stage' )
					.evaluate(
						( stage ) => stage.getBoundingClientRect().height
					)
			).toBe( high );
		} );
	}

	test( 'the 2D picture: no 3D view at all', async ( { page } ) => {
		await page.goto( build( fixture().page ) );
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeVisible();
		await expect( page.locator( '.cbuild-3d' ) ).toHaveCount( 0 );
	} );
} );
