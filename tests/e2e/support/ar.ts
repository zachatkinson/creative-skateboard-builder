import type { Browser, BrowserContextOptions } from '@playwright/test';
import { expect, test, Page, SITE, WAIT_POLLING } from './test';
import { build } from './three-d';
import { drawsWebGL } from './webgl';

/**
 * Tell the page its anchors support `rel="ar"`, as Safari on an iPhone does, and count the models made and the
 * anchor's clicks, each stopped before it leaves the page.
 *
 * @param page The page.
 */
export async function quickLooks( page: Page ) {
	await page.addInitScript( () => {
		const supports = DOMTokenList.prototype.supports;
		DOMTokenList.prototype.supports = function ( token: string ) {
			return 'ar' === token || supports.call( this, token );
		};
		const seen = { made: 0, clicked: 0, href: '' };
		( window as Window & { cbuildAr?: typeof seen } ).cbuildAr = seen;
		const make = URL.createObjectURL;
		URL.createObjectURL = ( blob: Blob | MediaSource ) => {
			if ( blob instanceof Blob && blob.type === 'model/vnd.usdz+zip' ) {
				seen.made++;
			}
			return make( blob );
		};
		document.addEventListener(
			'click',
			( event ) => {
				const anchor = ( event.target as Element | null )?.closest(
					'a[rel~="ar"]'
				);
				if ( anchor ) {
					seen.clicked++;
					seen.href = anchor.getAttribute( 'href' ) ?? '';
					event.preventDefault();
				}
			},
			true
		);
	} );
}

/**
 * Hold the making of models, release it, or neither; how many writes it has held.
 *
 * @param page The page.
 * @param on   Whether to hold, or null to leave it as it is.
 */
export const hold = ( page: Page, on: boolean | null ): Promise< number > =>
	page.evaluate( ( held ) => {
		const made = (
			window as Window & {
				cbuildHold?: {
					on: boolean;
					calls: number;
					release: () => void;
				};
			}
		 ).cbuildHold!;
		if ( true === held ) {
			made.on = true;
		} else if ( false === held ) {
			made.release();
		}
		return made.calls;
	}, on );

/**
 * Wait until a held model's making has begun, however long the device takes, as madeModels() waits for a model made: a
 * pick's answer and the scene's redraw come first, and on WebKit beside another worker's admin screens that ran past an
 * expect's 5 s (CI run 50580899464, D-3788). A making that never begins still fails, at the test's own limit.
 *
 * @param page The page, with its making held by hold().
 */
export const heldMaking = ( page: Page ) =>
	page.waitForFunction(
		() =>
			( (
				window as Window & {
					cbuildHold?: { calls: number };
				}
			 ).cbuildHold?.calls ?? 0 ) > 0,
		undefined,
		{ polling: WAIT_POLLING }
	);

/**
 * Wait until the page has made this many models, however long the device takes (#276, D-2612): the button shows once
 * the model is made, and three's exporter on a loaded machine took longer than an expect's 5 s. A make that never
 * comes still fails, at the test's own limit.
 *
 * @param page  The page, with quickLooks()' count.
 * @param count The models made.
 */
export const madeModels = ( page: Page, count: number ) =>
	page.waitForFunction(
		( least ) =>
			( ( window as Window & { cbuildAr?: { made: number } } ).cbuildAr
				?.made ?? 0 ) >= least,
		count,
		{ polling: WAIT_POLLING }
	);

/**
 * The button, shown on a device that takes Quick Look: waited for by the model's making, then looked for. Each test
 * that looked for the button alone gave the model an expect's 5 s, which a loaded machine's export ran past (the
 * 1.10.0 audit's TEST-1, D-3002; #276, #310 and #316 were each one of these).
 *
 * @param page The page, with quickLooks()' count.
 */
export async function offered( page: Page ) {
	await madeModels( page, 1 );
	await expect( button( page ) ).toBeVisible();
}

export const seen = ( page: Page ) =>
	page.evaluate(
		() =>
			(
				window as Window & {
					cbuildAr?: { made: number; clicked: number; href: string };
				}
			 ).cbuildAr ?? { made: -1, clicked: -1, href: '' }
	);

/**
 * Open the 3D view on a kit's page, skipping where the engine draws no WebGL 2.
 *
 * @param page The page.
 * @param at   The kit's page.
 */
export async function open( page: Page, at: string ) {
	// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
	// skips without loading it (D-3775).
	test.skip(
		! ( await drawsWebGL( page ) ),
		'This browser has no WebGL 2 here; the 3D fallback tests cover it.'
	);
	await page.goto( build( at ) );
	await page.getByRole( 'button', { name: 'View in 3D' } ).click();
	await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
}

export const button = ( page: Page ) =>
	page.getByRole( 'button', { name: 'See it at real size' } );

/**
 * The requests a page makes, in a context of its own so nothing is cached from another run, from its load to the end
 * of what `act` does and the network's rest.
 *
 * @param browser The browser.
 * @param use     The project's options.
 * @param act     What the page does: its stubs, then the view opened and AR used or not.
 */
export async function requested(
	browser: Browser,
	use: BrowserContextOptions,
	act: ( page: Page ) => Promise< void >
): Promise< string[] > {
	const context = await browser.newContext( use );
	const page = await context.newPage();
	const sent: string[] = [];
	page.on( 'request', ( request ) =>
		sent.push( `${ request.method() } ${ request.url() }` )
	);
	await act( page );
	await page.waitForLoadState( 'networkidle' );
	await context.close();
	return sent;
}

/**
 * Hold that every request with AR is a read of the site's own, and that none goes where the page without AR went
 * nowhere, but AR's own chunk: the privacy risk's check (M16.md, Privacy). Addresses in the page's memory are left
 * out.
 *
 * @param without The requests without AR.
 * @param withAr  The requests with it.
 */
export function same( without: string[], withAr: string[] ): void {
	// A blob: or data: address is read from the page's own memory, never the network: the USDZ, and the deck's
	// picture as the scene's texture.
	const sent = ( list: string[] ) =>
		list.filter( ( request ) => /^\S+ https?:/.test( request ) );
	withAr = sent( withAr );
	without = sent( without );
	const origin = new URL( SITE ).origin;
	const pathOf = ( request: string ) =>
		new URL( request.split( ' ' )[ 1 ]! ).pathname;
	for ( const request of withAr ) {
		const [ method, url ] = request.split( ' ' ) as [ string, string ];
		expect( [ 'GET', 'HEAD' ] ).toContain( method );
		expect( new URL( url ).origin ).toBe( origin );
	}
	const before = new Set( without.map( pathOf ) );
	expect(
		withAr
			.map( pathOf )
			.filter(
				( one ) =>
					! before.has( one ) &&
					! /\/build\/builder\/ar\.js$/.test( one )
			)
	).toEqual( [] );
}

export function scriptOnly(): void {
	// Without a script the 3D view never opens, and the button is the open view's: 3d.spec covers the page without one.
	test.skip(
		( { javaScriptEnabled } ) => false === javaScriptEnabled,
		'See it at real size is the script’s.'
	);
}
