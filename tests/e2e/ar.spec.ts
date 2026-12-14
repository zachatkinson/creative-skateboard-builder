/**
 * See it at real size (milestone 16): the button in the open 3D view, on a device whose own test says it can.
 *
 * Playwright's engines have no Quick Look and no AR session, so a test that needs the button tells the page its
 * hidden anchor supports `rel="ar"`, as Safari on an iPhone says, before the page's scripts run. The model is then
 * made from the view's board for real; the anchor's own click, which would hand it to Quick Look, is stopped in the
 * test alone (D-1040). WebXR is driven by a hand-written `navigator.xr` (D-914). The device pass on an iPhone and an
 * Android phone covers what no engine here can (D-1031).
 */
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { axe } from './support/axe';
import { addedToCart } from './support/cart';
import { wp } from './support/cli';
import type { Browser, BrowserContextOptions, Route } from '@playwright/test';
import { probing, still } from './support/probe';
import { expect, test, Locator, Page, SITE } from './support/test';
import { drawsWebGL } from './support/webgl';
import { immersive, recorded, session } from './support/xr';

interface Fixture {
	page: string;
	parts: Record< string, number >;
	three: { kit: number; page: string; quiet: string };
}

const fixture = (): Fixture =>
	JSON.parse(
		readFileSync(
			path.join( process.cwd(), 'tmp', 'e2e-builder.json' ),
			'utf8'
		)
	);

/**
 * A 3D kit's page with a deck, trucks and wheels picked, on the wheels' step.
 *
 * @param page The kit's page.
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
 * Tell the page its anchors support `rel="ar"`, as Safari on an iPhone does, and count the models made and the
 * anchor's clicks, each stopped before it leaves the page.
 *
 * @param page The page.
 */
async function quickLooks( page: Page ) {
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
 * Let the test hold the making of a model (#237, D-2009). Three's exporter writes each texture through a canvas's
 * `toBlob()` and waits for it, and the deck always has one, so while held no USDZ can be finished: what a press does
 * meanwhile is what a press while the model is made does, however late the press comes. Released, each held write
 * runs, and every later one at once. `calls` counts the writes held.
 *
 * @param page The page.
 */
async function makings( page: Page ) {
	await page.addInitScript( () => {
		const write = HTMLCanvasElement.prototype.toBlob;
		const waiting: ( () => void )[] = [];
		const hold = {
			on: false,
			calls: 0,
			release: () => {
				hold.on = false;
				waiting.splice( 0 ).forEach( ( run ) => run() );
			},
		};
		( window as Window & { cbuildHold?: typeof hold } ).cbuildHold = hold;
		HTMLCanvasElement.prototype.toBlob = function (
			...args: Parameters< HTMLCanvasElement[ 'toBlob' ] >
		) {
			if ( ! hold.on ) {
				write.apply( this, args );
				return;
			}
			hold.calls++;
			waiting.push( () => write.apply( this, args ) );
		};
	} );
}

/**
 * Hold the making of models, release it, or neither; how many writes it has held.
 *
 * @param page The page.
 * @param on   Whether to hold, or null to leave it as it is.
 */
const hold = ( page: Page, on: boolean | null ): Promise< number > =>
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
 * Wait until the page has made this many models, however long the device takes (#276, D-2612): the button shows once
 * the model is made, and three's exporter on a loaded machine took longer than an expect's 5 s. A make that never
 * comes still fails, at the test's own limit.
 *
 * @param page  The page, with quickLooks()' count.
 * @param count The models made.
 */
const madeModels = ( page: Page, count: number ) =>
	page.waitForFunction(
		( least ) =>
			( ( window as Window & { cbuildAr?: { made: number } } ).cbuildAr
				?.made ?? 0 ) >= least,
		count
	);

/**
 * The button, shown on a device that takes Quick Look: waited for by the model's making, then looked for. Each test
 * that looked for the button alone gave the model an expect's 5 s, which a loaded machine's export ran past (the
 * 1.10.0 audit's TEST-1, D-3002; #276, #310 and #316 were each one of these).
 *
 * @param page The page, with quickLooks()' count.
 */
async function offered( page: Page ) {
	await madeModels( page, 1 );
	await expect( button( page ) ).toBeVisible();
}

const seen = ( page: Page ) =>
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
async function open( page: Page, at: string ) {
	await page.goto( build( at ) );
	test.skip(
		! ( await drawsWebGL( page ) ),
		'This browser has no WebGL 2 here; the 3D fallback tests cover it.'
	);
	await page.getByRole( 'button', { name: 'View in 3D' } ).click();
	await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
}

const button = ( page: Page ) =>
	page.getByRole( 'button', { name: 'See it at real size' } );

/**
 * The requests a page makes, in a context of its own so nothing is cached from another run, from its load to the end
 * of what `act` does and the network's rest.
 *
 * @param browser The browser.
 * @param use     The project's options.
 * @param act     What the page does: its stubs, then the view opened and AR used or not.
 */
async function requested(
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
function same( without: string[], withAr: string[] ): void {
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

test.describe( 'See it at real size (milestone 16)', () => {
	// Without a script the 3D view never opens, and the button is the open view's: 3d.spec covers the page without one.
	test.skip(
		( { javaScriptEnabled } ) => false === javaScriptEnabled,
		'See it at real size is the script’s.'
	);
	test( 'shows once the device says yes and the model is made, and a press opens it at once', async ( {
		page,
	} ) => {
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		// As shown: the desktop's line is there too, unseen, holding the same place. Where no pointer is coarse, as on a
		// Mac, Quick Look opens no camera, so the note says what it does open (the options audit's W6, D-1074).
		const coarse = await page.evaluate(
			() => window.matchMedia( '(any-pointer: coarse)' ).matches
		);
		const camera =
			'Opens your camera to place the board in the room. Nothing leaves your device.';
		const model =
			'Opens the board as a 3D model at its real size. Nothing leaves your device.';
		const [ said, unsaid ] = coarse ? [ camera, model ] : [ model, camera ];
		await expect( page.locator( '.cbuild-3d__ar-note' ) ).toContainText(
			said,
			{ useInnerText: true }
		);
		await expect( page.locator( '.cbuild-3d__ar-note' ) ).not.toContainText(
			unsaid,
			{ useInnerText: true }
		);
		await expect( page.locator( '.cbuild-3d__ar-note' ) ).not.toContainText(
			'Shows a code',
			{ useInnerText: true }
		);
		const before = await seen( page );
		expect( before.made ).toBe( 1 );
		await button( page ).click();
		const after = await seen( page );
		// The press makes nothing: the model was ready before the button showed (D-1038).
		expect( after.made ).toBe( 1 );
		expect( after.clicked ).toBe( 1 );
		expect( after.href ).toMatch(
			/^blob:.+#allowsContentScaling=0&canonicalWebPageURL=/
		);
		await axe( page, 'See it at real size', '.cbuild-3d__ar' );
	} );

	// F2 (#212, D-1852): a pick with the view open made the old model the one a press opened, under the new build's
	// banner. From the pick until the board shown is made, the button is busy and a press opens nothing; then one
	// export, with the pick, is what it opens.
	test( 'opens nothing old from a pick until the board after it is made, in one export', async ( {
		page,
	} ) => {
		await quickLooks( page );
		await makings( page );
		await open( page, fixture().three.page );
		await offered( page );
		await expect( button( page ) ).toHaveAttribute(
			'aria-disabled',
			'false'
		);
		const anchor = page.locator( '.cbuild-3d__ar-anchor' );
		const first = await anchor.getAttribute( 'href' );
		expect( first ).toMatch( /^blob:/ );
		// #237 (D-2009): the next model waits until the press has landed. Unheld, a press slowed by the machine's load
		// came after the model was made, and opened it.
		await hold( page, true );
		await page
			.getByRole( 'radio', { name: 'Choose Builder test wheels 54' } )
			.check();
		await expect( button( page ) ).toHaveAttribute(
			'aria-disabled',
			'true'
		);
		await expect( anchor ).not.toHaveAttribute( 'href', /.+/ );
		await expect
			.poll( () => hold( page, null ), {
				message: 'the next model under way, its making held',
			} )
			.toBeGreaterThan( 0 );
		// Playwright waits for a button that says it is disabled; a shopper's press doesn't.
		await button( page ).click( { force: true } );
		expect( ( await seen( page ) ).clicked ).toBe( 0 );
		expect( ( await seen( page ) ).made, 'no model made while held' ).toBe(
			1
		);
		await hold( page, false );
		await expect( button( page ) ).toHaveAttribute(
			'aria-disabled',
			'false'
		);
		await button( page ).click();
		const after = await seen( page );
		expect( after.clicked ).toBe( 1 );
		expect( after.href ).toMatch( /^blob:/ );
		expect( after.href.split( '#' )[ 0 ] ).not.toBe(
			first!.split( '#' )[ 0 ]
		);
		expect( after.made ).toBe( 2 );
	} );

	// #257 (D-2170), the rest of #212: from the pick until its answer was drawn, the model of the board before it stayed
	// the one a press opened. The state route's answer is held here, so the press lands in that gap however fast the
	// server is; then the answer comes, and the board after it is what a press opens.
	test( 'opens nothing old between a pick and its answer, and opens the board after it once made', async ( {
		page,
	} ) => {
		await quickLooks( page );
		await open( page, fixture().three.page );
		await expect( button( page ) ).toHaveAttribute(
			'aria-disabled',
			'false'
		);
		const anchor = page.locator( '.cbuild-3d__ar-anchor' );
		const first = await anchor.getAttribute( 'href' );
		expect( first ).toMatch( /^blob:/ );
		let held: Route | undefined;
		let holding = true;
		await page.route( /cbuild\/v1\/kits\/\d+\/state/, async ( route ) => {
			if ( holding ) {
				held = route;
				return;
			}
			await route.continue();
		} );
		await page
			.getByRole( 'radio', { name: 'Choose Builder test wheels 54' } )
			.check();
		await expect
			.poll( () => undefined !== held, {
				message: 'the pick asked for its answer',
			} )
			.toBe( true );
		// Playwright waits for a button that says it is disabled; a shopper's press doesn't.
		await button( page ).click( { force: true } );
		expect(
			( await seen( page ) ).clicked,
			'a press before the pick’s answer opened the board from before it'
		).toBe( 0 );
		await expect( button( page ) ).toHaveAttribute(
			'aria-disabled',
			'true'
		);
		await expect( anchor ).not.toHaveAttribute( 'href', /.+/ );
		expect( ( await seen( page ) ).made, 'no model made while held' ).toBe(
			1
		);
		holding = false;
		await held!.continue();
		await expect( button( page ) ).toHaveAttribute(
			'aria-disabled',
			'false'
		);
		await button( page ).click();
		const after = await seen( page );
		expect( after.clicked ).toBe( 1 );
		expect( after.href.split( '#' )[ 0 ] ).not.toBe(
			first!.split( '#' )[ 0 ]
		);
		expect( after.made ).toBe( 2 );
	} );

	// F4 (#214, D-1853): Apple closes Quick Look on the banner's tap and the page adds the build; the banner then went
	// on offering Add to cart, and a second tap added a second. It goes until the build changes.
	test( 'leaves Quick Look’s banner off once its tap has put the build in the cart', async ( {
		page,
	} ) => {
		await quickLooks( page );
		const at = new URL( fixture().three.page );
		const { parts } = fixture();
		for ( const [ slot, sku ] of [
			[ 'deck', 'builder-test-deck-8-0' ],
			[ 'trucks', 'builder-test-trucks-139' ],
			[ 'wheels', 'builder-test-wheels-52' ],
			[ 'bearings', 'builder-test-bearings' ],
			[ 'hardware', 'builder-test-bolts-1' ],
			[ 'grip', 'builder-test-grip' ],
		] as const ) {
			at.searchParams.set( `cbuild[${ slot }]`, String( parts[ sku ] ) );
		}
		at.searchParams.set( 'cbuild[step]', 'review' );
		await page.goto( at.toString() );
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the 3D fallback tests cover it.'
		);
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await offered( page );
		const anchor = page.locator( '.cbuild-3d__ar-anchor' );
		await expect( anchor ).toHaveAttribute(
			'href',
			/callToAction=Add%20to%20cart/
		);
		expect(
			await addedToCart( page, () =>
				anchor.evaluate( ( element ) =>
					element.dispatchEvent(
						new MessageEvent( 'message', {
							data: '_apple_ar_quicklook_button_tapped',
						} )
					)
				)
			)
		).toContain( 'Builder test grip' );
		await expect( page.locator( '.cbuild-review__added' ) ).toBeVisible();
		await expect( anchor ).toHaveAttribute( 'href', /^blob:/ );
		await expect( anchor ).not.toHaveAttribute( 'href', /callToAction/ );
	} );

	// Where the device says no: a phone keeps the button's place unseen; a desktop, where a mouse points, offers the
	// build's link as a QR code (D-1046). Neither loads AR's code.
	test( 'loads no AR code where the device says no, and on a desktop offers the link as a QR code', async ( {
		page,
		context,
		browserName,
	} ) => {
		const asked: string[] = [];
		page.on( 'request', ( request ) => {
			if ( /build\/builder\/ar\.js/.test( request.url() ) ) {
				asked.push( request.url() );
			}
		} );
		await open( page, fixture().three.page );
		await expect( page.locator( '.cbuild-3d__ar' ) ).toHaveCount( 1 );
		const fine = await page.evaluate(
			() => window.matchMedia( '(pointer: fine)' ).matches
		);
		if ( ! fine ) {
			await page.waitForTimeout( 1000 );
			await expect( button( page ) ).toBeHidden();
			expect( asked ).toEqual( [] );
			return;
		}
		await expect( button( page ) ).toBeVisible();
		await expect( page.locator( '.cbuild-3d__ar-note' ) ).toContainText(
			'Shows a code to open this build on your phone.',
			{ useInnerText: true }
		);
		await expect( page.locator( '.cbuild-3d__ar-note' ) ).not.toContainText(
			'Opens your camera',
			{ useInnerText: true }
		);
		await button( page ).click();
		const dialog = page.getByRole( 'dialog', {
			name: 'See it at real size on your phone',
		} );
		await expect( dialog ).toBeVisible();
		await expect(
			dialog.getByRole( 'img', {
				name: "A QR code for this build's link",
			} )
		).toHaveAttribute( 'src', /^data:image\/svg\+xml;base64,/ );
		await expect(
			dialog.getByRole( 'textbox', { name: 'Link to this build' } )
		).toHaveValue( /cbuild/ );
		await axe( page, 'The QR dialog', '.cbuild-3d__qr' );
		// Copy link says so inside the dialog: the modal makes the builder's own status inert (the review's A4).
		if ( 'chromium' === browserName ) {
			await context.grantPermissions( [
				'clipboard-read',
				'clipboard-write',
			] );
		}
		await dialog.getByRole( 'button', { name: 'Copy link' } ).click();
		await expect( dialog.getByRole( 'status' ) ).toHaveText(
			'Link copied.'
		);
		await dialog.getByRole( 'button', { name: 'Close' } ).click();
		await expect( dialog ).toBeHidden();
		await expect( button( page ) ).toBeFocused();
		expect( asked ).toEqual( [] );
	} );

	// F1 (#211, D-1850): before the build is ready the code carries the step shown, so the phone opens the build as it
	// stands, never the review's error ("Fix these before going on").
	test( 'with a deck alone, the QR code opens the build on its trucks, with no error', async ( {
		page,
	} ) => {
		const at = new URL( fixture().three.page );
		at.searchParams.set(
			'cbuild[deck]',
			String( fixture().parts[ 'builder-test-deck-8-0' ] )
		);
		at.searchParams.set( 'cbuild[step]', 'trucks' );
		await page.goto( at.toString() );
		test.skip(
			! ( await drawsWebGL( page ) ) ||
				! ( await page.evaluate(
					() => window.matchMedia( '(pointer: fine)' ).matches
				) ),
			'The QR code is a desktop’s, in the 3D view.'
		);
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await button( page ).click();
		const link = await page
			.getByRole( 'dialog', {
				name: 'See it at real size on your phone',
			} )
			.getByRole( 'textbox', { name: 'Link to this build' } )
			.inputValue();
		expect( new URL( link ).searchParams.get( 'cbuild[step]' ) ).toBe(
			'trucks'
		);
		await page.goto( link );
		await expect(
			page.getByRole( 'heading', { name: /^Step \d+ of \d+:/, level: 2 } )
		).toHaveText( /Trucks|trucks/ );
		await expect( page ).not.toHaveTitle( /^Error/ );
		await expect( page.locator( '.cbuild-errors' ) ).toBeHidden();
	} );

	// F6 (#216, M18.md:94, D-2010): an address reads left to right, so in a right-to-left page the review's link and the
	// QR dialog's are laid out left to right, and each shows its start.
	test( 'in a right-to-left page the review’s link and the QR dialog’s read left to right', async ( {
		page,
	}, info ) => {
		test.skip( 'rtl' !== info.project.name, 'The rtl project alone.' );
		const direction = ( field: Locator ) =>
			field.evaluate(
				( element ) => getComputedStyle( element ).direction
			);
		await page.goto( fixture().page );
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		const review = page
			.locator( '.cbuild-review' )
			.getByLabel( 'Link to this build' );
		await expect( review ).toBeVisible();
		expect(
			await page.evaluate(
				() => getComputedStyle( document.body ).direction
			)
		).toBe( 'rtl' );
		expect( await direction( review ) ).toBe( 'ltr' );

		await open( page, fixture().three.page );
		await button( page ).click();
		const qr = page
			.getByRole( 'dialog', {
				name: 'See it at real size on your phone',
			} )
			.getByRole( 'textbox', { name: 'Link to this build' } );
		await expect( qr ).toBeVisible();
		expect( await direction( qr ) ).toBe( 'ltr' );
	} );

	// S5-6: with Link to this build off, the code sends the builder page's own address. On plain permalinks that is its
	// query, `?page_id=N`, which the browser's origin and path alone lost: the phone opened the shop's front page.
	test( 'on plain permalinks, with no build link, the QR code opens the builder page itself', async ( {
		page,
	} ) => {
		const { kit } = fixture().three;
		const id = wp(
			'post list --post_type=page --name=three-test-page --field=ID'
		).trim();
		const structure = wp( 'option get permalink_structure' ).trim();
		// The document is kept as JSON in the meta, which WP-CLI writes as JSON again.
		const stored: unknown = JSON.parse(
			wp( `post meta get ${ kit } _cbuild_settings --format=json` )
		);
		const settings: Record< string, unknown > =
			'string' === typeof stored ? JSON.parse( stored ) : stored;
		const keep = ( document: Record< string, unknown > ) =>
			wp(
				`eval '$kit = new \\CreativeBranding\\SkateboardBuilder\\Adapter\\KitProduct( ${ kit } ); \\CreativeBranding\\SkateboardBuilder\\Adapter\\KitDocuments::write( $kit, "_cbuild_settings", json_decode( base64_decode( "${ Buffer.from(
					JSON.stringify( document )
				).toString( 'base64' ) }" ), true ) ); $kit->save();'`
			);
		try {
			keep( { ...settings, build_link: false } );
			wp( `rewrite structure ''` );
			const origin = new URL( fixture().three.page ).origin;
			await open( page, `${ origin }/?page_id=${ id }` );
			test.skip(
				! ( await page.evaluate(
					() => window.matchMedia( '(pointer: fine)' ).matches
				) ),
				'The QR code is a desktop’s.'
			);
			await button( page ).click();
			const dialog = page.getByRole( 'dialog', {
				name: 'See it at real size on your phone',
			} );
			// The words say the phone opens the builder, not this build (F3, D-1851).
			await expect(
				dialog.getByRole( 'textbox', { name: 'Link to the builder' } )
			).toHaveValue( `${ origin }/?page_id=${ id }` );
			await expect( dialog ).toContainText(
				'Scan with your phone to open the builder there, then build your board to see it at real size.'
			);
			await expect(
				dialog.getByRole( 'img', {
					name: "A QR code for the builder's link",
				} )
			).toBeVisible();
		} finally {
			wp( `rewrite structure '${ structure }'` );
			keep( settings );
		}
	} );

	test( 'is not on the page where the kit turns it off', async ( {
		page,
	} ) => {
		await quickLooks( page );
		await open( page, fixture().three.quiet );
		await expect( page.locator( '.cbuild-3d__ar' ) ).toHaveCount( 0 );
	} );

	test( 'says so, and shows no button, where its code does not load', async ( {
		page,
	} ) => {
		await quickLooks( page );
		await page.route( '**/build/builder/ar.js*', ( route ) =>
			route.abort()
		);
		await open( page, fixture().three.page );
		await expect( page.locator( '.cbuild-3d__ar-failed' ) ).toHaveText(
			"The board can't be shown at real size on this device."
		);
		await expect( button( page ) ).toBeHidden();
		await expect( page.locator( '.cbuild__status' ) ).toHaveText(
			"The board can't be shown at real size on this device."
		);
	} );

	// The options audit's N2 (D-1045): a canvas a plugin veils would be handed to Quick Look sharp.
	test( 'stays unseen while a plugin veils the canvas', async ( {
		page,
		context,
	} ) => {
		await context.addCookies( [
			{
				name: 'cbuild_e2e_veil',
				value: String( fixture().parts[ 'builder-test-deck-8-0' ] ),
				url: SITE,
			},
		] );
		await quickLooks( page );
		await open( page, fixture().three.page );
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toHaveClass(
			/is-flagged/
		);
		await expect.poll( async () => ( await seen( page ) ).made ).toBe( 1 );
		await expect( button( page ) ).toBeHidden();
	} );

	test( 'hides with the view when it closes', async ( { page } ) => {
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( button( page ) ).toBeHidden();
	} );

	// The plan's tests (M16.md:118-121, 209-215), the milestone 16 review's S14.
	// The plan's layout risk (M16.md:118): the button's place is held unseen until the model is made, so its showing
	// moves nothing. Chromium reports layout shifts; a shift within half a second of the shopper's input is the press's
	// own and left out, as Cumulative Layout Shift leaves it out.
	test( 'moves nothing on the page as it shows', async ( { page } ) => {
		await page.addInitScript( () => {
			const win = window as Window & {
				cbuildShifts?: Array< { at: number; value: number } >;
			};
			win.cbuildShifts = [];
			if (
				PerformanceObserver.supportedEntryTypes?.includes(
					'layout-shift'
				)
			) {
				new PerformanceObserver( ( list ) => {
					for ( const entry of list.getEntries() as Array<
						PerformanceEntry & {
							value: number;
							hadRecentInput: boolean;
						}
					> ) {
						if ( ! entry.hadRecentInput ) {
							win.cbuildShifts!.push( {
								at: entry.startTime,
								value: entry.value,
							} );
						}
					}
				} ).observe( { type: 'layout-shift', buffered: true } );
			}
		} );
		await quickLooks( page );
		await page.goto( build( fixture().three.page ) );
		test.skip(
			! ( await page.evaluate( () =>
				PerformanceObserver.supportedEntryTypes?.includes(
					'layout-shift'
				)
			) ),
			'Only Chromium reports layout shifts.'
		);
		await page.evaluate( () => document.fonts.ready );
		const at = await page.evaluate( () => performance.now() );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		// The button shows once its model is made, on the page's main thread, which a loaded machine slows past an
		// expect's 5 s (#310, D-2784, as D-2612 found for the banner's test): wait for the model, then look.
		await offered( page );
		await page.waitForTimeout( 500 );
		const shifts = await page.evaluate(
			() =>
				(
					window as Window & {
						cbuildShifts?: Array< { at: number; value: number } >;
					}
				 ).cbuildShifts ?? []
		);
		expect( shifts.filter( ( shift ) => shift.at >= at ) ).toEqual( [] );
	} );

	test( 'hides with the view where the view falls back to the board', async ( {
		page,
	} ) => {
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		await page.evaluate( () =>
			document
				.querySelector< HTMLCanvasElement >( '.cbuild-3d__canvas' )
				?.getContext( 'webgl2' )
				?.getExtension( 'WEBGL_lose_context' )
				?.loseContext()
		);
		await expect( page.locator( '.cbuild-3d__failed' ) ).toBeVisible();
		await expect( button( page ) ).toBeHidden();
		await expect( page.locator( '.cbuild-3d__ar-failed' ) ).toBeHidden();
	} );

	test( 'has a target of 44 px or more on a phone', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.endsWith( '-phone' ),
			'The phone projects measure the targets.'
		);
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		const box = await button( page ).boundingBox();
		expect( box?.height ).toBeGreaterThanOrEqual( 44 );
		expect( box?.width ).toBeGreaterThanOrEqual( 44 );
	} );

	// F5 (#215, D-1855): on a phone the button sat after the view's rows of buttons, some 200 px under the phone bar
	// with the whole board in sight. It is just under the canvas, before the rows, so the board in sight above the bar
	// brings the button with it. (The test page's long heading puts the canvas's end at the bar's top as it loads on a
	// 664 px screen, so the board is first brought to the screen's top, as a shopper scrolls to it.)
	test( 'is in sight above the phone bar with the board on a phone, just under the canvas, before the rows', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.endsWith( '-phone' ),
			'The phone projects hold the phone bar.'
		);
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		const canvas = page.locator( '.cbuild-3d__canvas' );
		await canvas.evaluate( ( element ) =>
			window.scrollBy( 0, element.getBoundingClientRect().top )
		);
		const shown = await button( page ).boundingBox();
		const board = await canvas.boundingBox();
		const rows = await page
			.getByRole( 'group', { name: 'Views of the board' } )
			.boundingBox();
		const bar = await page.locator( '.cbuild-bar' ).boundingBox();
		expect( shown!.y ).toBeGreaterThanOrEqual( board!.y + board!.height );
		expect( shown!.y + shown!.height ).toBeLessThanOrEqual( rows!.y );
		expect( shown!.y + shown!.height ).toBeLessThanOrEqual(
			bar ? bar.y : page.viewportSize()!.height
		);
		await expect( button( page ) ).toBeInViewport();
	} );

	// F5 (D-1855, D-2004): with the button under the canvas, a desktop's stage 720 px high ran the canvas's frame over
	// it, and the press went to the canvas; in French, whose longer labels wrap into more rows, it did again under a
	// lower floor. The frame is its row and no more, in any language and at any text size: it ends at or above the
	// first of the camera's rows, and the point at the button's centre is the button's. Asked in the plugin's French
	// (the rtl project keeps its own locale and direction), then again with a theme's text a quarter larger.
	test( 'on a desktop 720 px high, in French or at a larger text size, the canvas runs over nothing under it, and the button takes its press', async ( {
		page,
	}, info ) => {
		test.skip(
			( page.viewportSize()?.width ?? 0 ) < 1024,
			'The desktop widths hold the stage beside the panel.'
		);
		await page.setViewportSize( { width: 1280, height: 720 } );
		await page.setExtraHTTPHeaders(
			'rtl' === info.project.name
				? { 'x-cbuild-e2e-translated': '1' }
				: {
						'x-cbuild-e2e-locale': 'fr_CA',
						'x-cbuild-e2e-translated': '1',
					}
		);
		await page.goto( build( fixture().three.page ) );
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the 3D fallback tests cover it.'
		);
		await page.locator( '.cbuild-3d__open' ).click();
		const ar = page.locator( '.cbuild-3d__ar-button' );
		await expect( ar ).toBeVisible();
		for ( const size of [ '', '125%' ] ) {
			await page.evaluate( ( fontSize ) => {
				document.documentElement.style.fontSize = fontSize;
			}, size );
			await ar.scrollIntoViewIfNeeded();
			const measured = await page.evaluate( () => {
				const box = ( selector: string ) =>
					document.querySelector( selector )!.getBoundingClientRect();
				const pressed = box( '.cbuild-3d__ar-button' );
				const hit = document.elementFromPoint(
					pressed.left + pressed.width / 2,
					pressed.top + pressed.height / 2
				);
				return {
					frame: box( '.cbuild-3d__frame' ).bottom,
					canvas: box( '.cbuild-3d__canvas' ).bottom,
					row: box( '.cbuild-3d__ar' ).top,
					hit: hit?.closest( '.cbuild-3d__ar-button' )
						? 'the button'
						: ( hit?.className ?? 'nothing' ),
				};
			} );
			const at = size || 'the theme’s own size';
			expect(
				measured.frame,
				`the frame over the camera’s first row, text at ${ at }`
			).toBeLessThanOrEqual( measured.row + 0.5 );
			expect(
				measured.canvas,
				`the canvas past its frame, text at ${ at }`
			).toBeLessThanOrEqual( measured.frame + 0.5 );
			expect(
				measured.hit,
				`what the button’s centre is, text at ${ at }`
			).toBe( 'the button' );
			await ar.click( { trial: true, timeout: 5000 } );
		}
	} );

	// The privacy risk's check (M16.md, Privacy): opening AR sends nothing anywhere a page without it doesn't, but its
	// own script, and never the model; the USDZ is a blob: in the page's memory.
	test( 'makes the same requests with Quick Look as without, but its own chunk', async ( {
		browser,
	}, info ) => {
		const use = info.project.use as BrowserContextOptions;
		const without = await requested( browser, use, async ( page ) => {
			await probing( page );
			await open( page, fixture().three.page );
			// Every request the view makes is made once it is still: its textures in, the room lit (TEST-3, D-3201).
			await still( page );
		} );
		const withAr = await requested( browser, use, async ( page ) => {
			await probing( page );
			await quickLooks( page );
			await open( page, fixture().three.page );
			await offered( page );
			await button( page ).click();
			expect( ( await seen( page ) ).clicked ).toBe( 1 );
		} );
		same( without, withAr );
	} );

	test.describe( 'with WebXR', () => {
		// Only Chromium offers an immersive AR session, and only it keeps the page's :xr-overlay rules.
		test.skip(
			( { browserName } ) => 'chromium' !== browserName,
			'WebXR’s immersive AR is Chromium’s alone.'
		);
		/**
		 * Hear `cbuild:ar` on the document, as a shop's analytics would.
		 *
		 * @param page The page.
		 */
		const hear = ( page: Page ) =>
			page.addInitScript( () => {
				const heard: unknown[] = [];
				( window as Window & { cbuildHeard?: unknown[] } ).cbuildHeard =
					heard;
				document.addEventListener( 'cbuild:ar', ( event ) =>
					heard.push( ( event as CustomEvent ).detail )
				);
			} );
		const heard = ( page: Page ) =>
			page.evaluate(
				() =>
					( window as Window & { cbuildHeard?: unknown[] } )
						.cbuildHeard
			);
		const overlay = ( page: Page ) =>
			page.locator( '.cbuild-3d__ar-overlay' );

		test( 'asks for the session inside the press with the overlay, places the board on a tap, turns it, and gives the focus back on Exit (D-906, D-907)', async ( {
			page,
		} ) => {
			await immersive( page );
			await hear( page );
			await open( page, fixture().three.page );
			await expect( button( page ) ).toBeVisible();
			await expect( overlay( page ) ).toBeHidden();
			await button( page ).click();
			await expect( overlay( page ) ).toBeVisible();
			// S9-8: the focus goes into the overlay, on its first line, not left on the hidden 3D view (2.4.3).
			await expect(
				overlay( page ).locator( '.cbuild-3d__ar-tip' )
			).toBeFocused();
			const { asked } = await recorded( page );
			expect( asked ).toHaveLength( 1 );
			expect( asked[ 0 ] ).toMatchObject( {
				mode: 'immersive-ar',
				active: true,
				root: 'cbuild-3d__ar-overlay',
			} );
			expect( JSON.parse( asked[ 0 ]!.init ) ).toEqual( {
				requiredFeatures: [ 'hit-test', 'dom-overlay' ],
				optionalFeatures: [ 'anchors' ],
			} );
			const status = overlay( page ).getByRole( 'status' );
			// The live region's words as shown: the other line is hidden.
			await expect( status ).toHaveText(
				'Point your phone at the floor.',
				{
					useInnerText: true,
				}
			);
			await expect
				.poll( async () => ( await recorded( page ) ).frames )
				.toBeGreaterThan( 2 );
			await session( page, 'select' );
			// The live region's words as shown: the other line is hidden.
			await expect( status ).toHaveText(
				'The board is placed at real size.',
				{
					useInnerText: true,
				}
			);
			await axe( page, 'WebXR’s overlay', '.cbuild-3d__ar-overlay' );
			await overlay( page )
				.getByRole( 'button', { name: 'Turn left' } )
				.click();
			await overlay( page )
				.getByRole( 'button', { name: 'Turn right' } )
				.click();
			await overlay( page )
				.getByRole( 'button', { name: 'Exit' } )
				.click();
			await expect( overlay( page ) ).toBeHidden();
			await expect( button( page ) ).toBeFocused();
			const after = await recorded( page );
			expect( after.ended ).toBe( 1 );
			expect( after.cancelled ).toBe( 1 );
			expect( await heard( page ) ).toEqual( [
				{
					kit: fixture().three.kit,
					mode: 'webxr',
					outcome: 'opened',
				},
			] );
			// The 3D view has its renderer back: it turns, and the next press asks again.
			await page
				.locator( '.cbuild-3d' )
				.getByRole( 'button', { name: 'Turn left' } )
				.first()
				.click();
			await expect( page.locator( '.cbuild-3d__failed' ) ).toBeHidden();
			await button( page ).click();
			await expect( overlay( page ) ).toBeVisible();
			expect( ( await recorded( page ) ).asked ).toHaveLength( 2 );
		} );

		test( 'gives the focus back when the system ends the session', async ( {
			page,
		} ) => {
			await immersive( page );
			await open( page, fixture().three.page );
			await button( page ).click();
			await expect( overlay( page ) ).toBeVisible();
			await session( page, 'show', 'hidden' );
			await session( page, 'end' );
			await expect( overlay( page ) ).toBeHidden();
			await expect( button( page ) ).toBeFocused();
		} );

		test( 'ends the session on a lost context, falls back to the board and gives the focus to View in 3D', async ( {
			page,
		} ) => {
			await immersive( page );
			await open( page, fixture().three.page );
			await button( page ).focus();
			await page.keyboard.press( 'Enter' );
			await expect( overlay( page ) ).toBeVisible();
			await page.evaluate( () =>
				document
					.querySelector< HTMLCanvasElement >( '.cbuild-3d__canvas' )
					?.getContext( 'webgl2' )
					?.getExtension( 'WEBGL_lose_context' )
					?.loseContext()
			);
			await expect( overlay( page ) ).toBeHidden();
			await expect( page.locator( '.cbuild-3d__failed' ) ).toBeVisible();
			await expect(
				page.getByRole( 'button', { name: 'View in 3D' } )
			).toBeFocused();
			await expect( button( page ) ).toBeHidden();
			expect( ( await recorded( page ) ).ended ).toBe( 1 );
		} );

		test( 'gives the overlay’s controls targets of 44 px or more on a phone, and reflows it at 320 px', async ( {
			page,
		}, info ) => {
			test.skip(
				! info.project.name.endsWith( '-phone' ),
				'The phone project measures the targets.'
			);
			await immersive( page );
			await open( page, fixture().three.page );
			await button( page ).click();
			await expect( overlay( page ) ).toBeVisible();
			for ( const name of [ 'Turn left', 'Turn right', 'Exit' ] ) {
				const box = await overlay( page )
					.getByRole( 'button', { name } )
					.boundingBox();
				expect( box?.height, name ).toBeGreaterThanOrEqual( 44 );
				expect( box?.width, name ).toBeGreaterThanOrEqual( 44 );
			}
			// WCAG 1.4.10: at 320 CSS px nothing scrolls sideways, and every control is on the screen whole.
			await page.setViewportSize( { width: 320, height: 640 } );
			const laid = await overlay( page ).evaluate( ( shown ) => ( {
				over: shown.scrollWidth - shown.clientWidth,
				out: Array.from( shown.querySelectorAll( 'button, p' ) ).filter(
					( one ) => {
						const box = one.getBoundingClientRect();
						return box.left < 0 || box.right > window.innerWidth;
					}
				).length,
			} ) );
			expect( laid ).toEqual( { over: 0, out: 0 } );
			await axe(
				page,
				'WebXR’s overlay at 320 px',
				'.cbuild-3d__ar-overlay'
			);
		} );

		// The plan's internationalisation risk: in RTL the row's order follows the page, and Turn left still turns
		// left, through the same action, whose turn Vitest holds (three-ar-webxr, "turns the board by 15° a step").
		test( 'keeps Turn left turning left in a right-to-left page', async ( {
			page,
		}, info ) => {
			test.skip( 'rtl' !== info.project.name, 'The rtl project alone.' );
			await immersive( page );
			await open( page, fixture().three.page );
			await button( page ).click();
			await expect( overlay( page ) ).toBeVisible();
			expect(
				await page.evaluate(
					() => getComputedStyle( document.body ).direction
				)
			).toBe( 'rtl' );
			const left = overlay( page ).getByRole( 'button', {
				name: 'Turn left',
			} );
			await expect( left ).toHaveAttribute(
				'data-wp-on--click',
				'actions.arTurnLeft'
			);
			await expect(
				overlay( page ).getByRole( 'button', { name: 'Turn right' } )
			).toHaveAttribute( 'data-wp-on--click', 'actions.arTurnRight' );
			await left.click();
			await expect( overlay( page ) ).toBeVisible();
			await axe(
				page,
				'WebXR’s overlay, right to left',
				'.cbuild-3d__ar-overlay'
			);
		} );

		test( 'makes the same requests with a session as without, but its own chunk', async ( {
			browser,
		}, info ) => {
			const use = info.project.use as BrowserContextOptions;
			const without = await requested( browser, use, async ( page ) => {
				await immersive( page, { supported: 'no', session: 'grant' } );
				await open( page, fixture().three.page );
				await page.waitForTimeout( 1000 );
			} );
			const withAr = await requested( browser, use, async ( page ) => {
				await immersive( page );
				await open( page, fixture().three.page );
				await button( page ).click();
				await expect( overlay( page ) ).toBeVisible();
				await session( page, 'select' );
				await overlay( page )
					.getByRole( 'button', { name: 'Exit' } )
					.click();
			} );
			same( without, withAr );
		} );

		for ( const refused of [ 'refuse', 'no-overlay' ] as const ) {
			test( `says so, hides the button and tells the page where the session is ${
				'refuse' === refused ? 'refused' : 'granted without its overlay'
			}`, async ( { page } ) => {
				await immersive( page, {
					supported: 'yes',
					session: refused,
				} );
				await hear( page );
				await open( page, fixture().three.page );
				// Pressed from the keyboard, so the focus is on the button that then hides.
				await button( page ).focus();
				await page.keyboard.press( 'Enter' );
				await expect(
					page.locator( '.cbuild-3d__ar-failed' )
				).toHaveText(
					"The board can't be shown at real size on this device."
				);
				await expect( button( page ) ).toBeHidden();
				// Heard once, and the focus on the view the hidden button belonged to (the review's A3).
				await expect( page.locator( '.cbuild__status' ) ).toHaveText(
					"The board can't be shown at real size on this device."
				);
				await expect(
					page.locator( '.cbuild-3d__canvas' )
				).toBeFocused();
				expect( await heard( page ) ).toEqual( [
					{
						kit: fixture().three.kit,
						mode: 'webxr',
						outcome: 'failed',
					},
				] );
			} );
		}

		// The milestone 16 review, A5: a shopper who declines the camera is told how to go on, and keeps the button.
		test( 'says to allow the camera where the shopper declined it, keeps the button and its focus, and tells the page nothing', async ( {
			page,
		} ) => {
			await immersive( page, { supported: 'yes', session: 'deny' } );
			await hear( page );
			await open( page, fixture().three.page );
			await button( page ).focus();
			await page.keyboard.press( 'Enter' );
			const line =
				'Allow this site to use the camera to see the board at real size, then try again.';
			await expect( page.locator( '.cbuild-3d__ar-denied' ) ).toHaveText(
				line
			);
			await expect( page.locator( '.cbuild__status' ) ).toHaveText(
				line
			);
			await expect( button( page ) ).toBeVisible();
			await expect( button( page ) ).toBeFocused();
			await expect(
				page.locator( '.cbuild-3d__ar-failed' )
			).toBeHidden();
			expect( await heard( page ) ).toEqual( [] );
			// Asked again on the next press, the line gone until the answer.
			await page.keyboard.press( 'Enter' );
			await expect
				.poll( async () => ( await recorded( page ) ).asked.length )
				.toBe( 2 );
		} );

		test( 'reads a rejected answer as no', async ( { page } ) => {
			await immersive( page, { supported: 'reject', session: 'grant' } );
			await open( page, fixture().three.page );
			await page.waitForTimeout( 1000 );
			const fine = await page.evaluate(
				() => window.matchMedia( '(pointer: fine)' ).matches
			);
			// A desktop then offers the QR code, and a phone nothing (D-1046).
			if ( fine ) {
				await expect(
					page.locator( '.cbuild-3d__ar-note' )
				).toContainText( 'Shows a code', { useInnerText: true } );
			} else {
				await expect( button( page ) ).toBeHidden();
			}
			expect( ( await recorded( page ) ).asked ).toHaveLength( 0 );
		} );
	} );
} );

// Without a script the 3D view never opens, so See it at real size is never shown (M16.md:202): the server prints its
// block, unseen, with no button a shopper can reach.
test( 'See it at real size is not shown without a script', async ( {
	page,
	javaScriptEnabled,
} ) => {
	test.skip( false !== javaScriptEnabled, 'The no-js project alone.' );
	await page.goto( build( fixture().three.page ) );
	await expect( button( page ) ).toBeHidden();
	await expect( page.locator( '.cbuild-3d__ar-overlay' ) ).toBeHidden();
	await expect( page.locator( '.cbuild-3d__ar-failed' ) ).toBeHidden();
} );
