/**
 * See it at real size (milestone 16): the button in the open 3D view, on a device whose own test says it can. Here: Quick Look's model, made once and opened by the press.
 */
import { STATE } from './support/state';
import { axe } from './support/axe';
import { addedToCart } from './support/cart';
import type { Route } from '@playwright/test';
import { expect, test, Page } from './support/test';
import { fixture } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import {
	button,
	hold,
	heldMaking,
	madeModels,
	offered,
	open,
	quickLooks,
	scriptOnly,
	seen,
} from './support/ar';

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
		const holding = {
			on: false,
			calls: 0,
			release: () => {
				holding.on = false;
				waiting.splice( 0 ).forEach( ( run ) => run() );
			},
		};
		( window as Window & { cbuildHold?: typeof holding } ).cbuildHold =
			holding;
		HTMLCanvasElement.prototype.toBlob = function (
			...args: Parameters< HTMLCanvasElement[ 'toBlob' ] >
		) {
			if ( ! holding.on ) {
				write.apply( this, args );
				return;
			}
			holding.calls++;
			waiting.push( () => write.apply( this, args ) );
		};
	} );
}

/**
 * Open the 3D kit's page, wait for AR to be offered and its button free, and give the first model's address.
 *
 * @param page The page.
 */
async function firstModel( page: Page ): Promise< string | null > {
	await open( page, fixture().three.page );
	await offered( page );
	await expect( button( page ) ).toHaveAttribute( 'aria-disabled', 'false' );
	const first = await page
		.locator( '.cbuild-3d__ar-anchor' )
		.getAttribute( 'href' );
	expect( first ).toMatch( /^blob:/ );
	return first;
}

test.describe( 'See it at real size (milestone 16)', () => {
	scriptOnly();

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
		const anchor = page.locator( '.cbuild-3d__ar-anchor' );
		const first = await firstModel( page );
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
		// The next model under way, its making held, waited for however long the device takes (D-3788).
		await heldMaking( page );
		expect(
			await hold( page, null ),
			'the next model under way, its making held'
		).toBeGreaterThan( 0 );
		// Playwright waits for a button that says it is disabled; a shopper's press doesn't.
		await button( page ).click( { force: true } );
		expect( ( await seen( page ) ).clicked ).toBe( 0 );
		expect( ( await seen( page ) ).made, 'no model made while held' ).toBe(
			1
		);
		await hold( page, false );
		// The second model's export, waited for however long it takes, not an expect's 5 s (TEST-1, D-3002, D-3433).
		await madeModels( page, 2 );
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
		const anchor = page.locator( '.cbuild-3d__ar-anchor' );
		const first = await firstModel( page );
		let held: Route | undefined;
		let holding = true;
		await page.route( STATE, async ( route ) => {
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
		await madeModels( page, 2 );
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
		// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
		// skips without loading it (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the 3D fallback tests cover it.'
		);
		await page.goto( at.toString() );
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
} );
