import { builderFixture } from './fixture';
import { atWheels } from './builds';
import { withLook } from './look';
import type { BrowserContext } from '@playwright/test';
import { addedToCart } from './cart';
import { probing, still } from './probe';
import { answerDrawn } from './state';
import { drawsWebGL } from './webgl';
import { expect, test, Page } from './test';

/**
 * The 3D view's specs' shared ground (milestone 14, the 3D view; spec: Ready for 3D; #139): the test kits' fixture, a
 * build on the wheels step, the e2e scene, the view opened and still, the steps walked on, the fallback's checks and
 * the canvas's pixels read. The 3D test kit is the builder kit with View in 3D on, and its page the builder page's
 * words, so the two differ by the switch alone. The e2e scene mu-plugin gives the view the scene contract's fixture,
 * by cookie (tests/e2e/mu-plugins/cbuild-e2e-scene.php).
 *
 * The view's frames and memory are read through its probe, which the page turns on only with `data-cbuild-probe` on
 * its root: `frames` is three.js's own count of renders, so a test reads what was drawn, not what was asked.
 */

/** The fixture, read from tmp/e2e-builder.json. */
export const fixture = builderFixture;

/**
 * A page's address with a build on the wheels step: a deck, trucks and wheels picked, so the scene has each part.
 *
 * @param page The page's address.
 */
export const build = atWheels;

/**
 * Give the page's requests the e2e scene.
 *
 * @param context The browser's context.
 * @param value   `fixture`, or `wheels` for the fixture with other wheels.
 */
export async function scene( context: BrowserContext, value = 'fixture' ) {
	await withLook( context, { scene: value } );
}

/**
 * What every spec of the open view's describe block shares: skipped without the script, which the no-JavaScript test
 * covers, and each test given the e2e scene and the probe. Called first inside the block.
 */
export function viewTests(): void {
	test.skip(
		( { javaScriptEnabled } ) => false === javaScriptEnabled,
		'The 3D view needs the store; the no-JavaScript test below covers the page without it.'
	);

	test.beforeEach( async ( { context, page } ) => {
		await scene( context );
		await probing( page );
	} );
}

/**
 * Open the 3D view on the 3D kit's page and wait until it is still.
 *
 * @param page The page.
 */
export async function open( page: Page ) {
	// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
	// skips without loading it (D-3775).
	test.skip(
		! ( await drawsWebGL( page ) ),
		'This browser has no WebGL 2 here; the fallback tests cover it.'
	);
	await page.goto( build( fixture().three.page ) );
	await page.getByRole( 'button', { name: 'View in 3D' } ).click();
	await expect(
		page.getByRole( 'button', { name: 'View in 3D' } )
	).toHaveAttribute( 'aria-pressed', 'true' );
	await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
	await still( page );
}

/**
 * Press Next and wait for what the press promises: the step after it and its answer drawn (D-529), by the builder's
 * own word, not by `aria-busy`, which a watch sets a frame late (TEST-2, D-3200). Pressed sooner, a pick or a Next
 * could land on a step the answer was about to redraw.
 *
 * @param page The page.
 * @param step The next step's heading.
 */
export async function next( page: Page, step: RegExp ) {
	await answerDrawn( page, () =>
		page.getByRole( 'button', { name: /^Next/ } ).click()
	);
	await expect( page.locator( '#cbuild-heading' ) ).toHaveText( step );
}

/**
 * Pick a part on the step shown, and send the step with Next, waiting for the step after. The pick waits for what it
 * promises before Next is pressed: the radio checked, Next lit, and the route's answer to it drawn (D-529).
 *
 * @param page The page.
 * @param name The part's product name.
 * @param step The next step's heading.
 */
export async function onward( page: Page, name: string, step: RegExp ) {
	const radio = page.getByRole( 'radio', {
		name: `Choose ${ name }`,
		exact: true,
	} );
	await answerDrawn( page, () => radio.check() );
	await expect( radio ).toBeChecked();
	await expect(
		page.getByRole( 'button', { name: /^Next/ } )
	).not.toHaveAttribute( 'aria-disabled', 'true' );
	await next( page, step );
}

/**
 * The 2D board is back, the message under it, and the build goes on: Next takes the shopper to the review, and Add to
 * cart puts the build in the cart (the spec reviewer's M14 review, S6).
 *
 * @param page The page.
 */
export async function flat( page: Page ) {
	await expect( page.locator( '.cbuild-3d__failed' ) ).toBeVisible();
	await expect( page.locator( '.cbuild-3d__failed' ) ).toHaveText(
		"The 3D view can't be shown here, so the board is drawn flat."
	);
	await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
	await expect(
		page.getByRole( 'button', { name: 'View in 3D' } )
	).toHaveAttribute( 'aria-pressed', 'false' );
	await expect(
		page.locator( '.cbuild__stage .cbuild-board' ).first()
	).toBeVisible();
	await next( page, /bearings/i );
	await onward( page, 'Builder test bearings', /hardware/i );
	await onward( page, 'Builder test bolts 1', /grip/i );
	await onward( page, 'Builder test grip', /check your build/i );
	// The add's own answer, then the cart read once: a fixed wait for the cart failed under load (#224).
	expect(
		await addedToCart( page, () =>
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Add to cart' } )
				.click()
		)
	).toEqual(
		expect.arrayContaining( [
			'Builder test deck 8.0',
			'Builder test bearings',
			'Builder test grip',
		] )
	);
}

/**
 * Hear the builder's `cbuild:3d-failed` events, from before the page's scripts run.
 *
 * @param page The page.
 */
export async function hearFailures( page: Page ) {
	await page.addInitScript( () => {
		const heard: unknown[] = [];
		( window as Window & { cbuildFailed?: unknown[] } ).cbuildFailed =
			heard;
		document.addEventListener( 'cbuild:3d-failed', ( event ) =>
			heard.push( ( event as CustomEvent ).detail )
		);
	} );
}

/**
 * The `cbuild:3d-failed` events heard so far.
 *
 * @param page The page.
 */
export const failures = ( page: Page ): Promise< unknown[] > =>
	page.evaluate(
		() =>
			( window as Window & { cbuildFailed?: unknown[] } ).cbuildFailed ??
			[]
	);

/**
 * Take WebGL from the page before its scripts run: every `webgl` and `webgl2` context asked for is none, the others as
 * the engine gives them.
 *
 * @param page The page.
 */
export async function withoutWebGL( page: Page ) {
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
}
