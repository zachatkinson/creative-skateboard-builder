import { answerDrawn } from './support/state';
import { still } from './support/probe';
import {
	build,
	failures,
	fixture,
	flat,
	hearFailures,
	next,
	onward,
	open,
	scene,
	viewTests,
	withoutWebGL,
} from './support/three-d';
import { drawsWebGL } from './support/webgl';
import { expect, expectedWarnings, test } from './support/test';

/**
 * The 3D view (milestone 14) when it can't be shown: without WebGL, a lost context or an error, the board drawn flat
 * with the message in a place of its own and the build going on; a build that stays in 3D to the grip; and the page
 * without JavaScript. The shared ground is tests/e2e/support/three-d.ts.
 */

test.describe( '3D view (milestone 14)', () => {
	viewTests();

	test( 'without WebGL the board stays, with the message, and the build goes on', async ( {
		page,
	}, info ) => {
		// The suite's net holds the warning to have come (D-3430).
		expectedWarnings( info, /The 3D view stopped \(webgl\)\./ );
		await withoutWebGL( page );
		await page.goto( build( fixture().three.page ) );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await flat( page );
	} );

	test( 'a lost context goes back to the board', async ( { page }, info ) => {
		// The suite's net holds the warning to have come (D-3430).
		expectedWarnings( info, /The 3D view stopped \(lost\)\./ );
		await hearFailures( page );
		await open( page );
		// The auditor's M14 review, F2: focus in the view, which hides, goes to View in 3D, not to the page.
		await page.locator( '.cbuild-3d__canvas' ).focus();
		await page.evaluate( () =>
			document
				.querySelector< HTMLCanvasElement >( '.cbuild-3d__canvas' )
				?.getContext( 'webgl2' )
				?.getExtension( 'WEBGL_lose_context' )
				?.loseContext()
		);
		await expect(
			page.getByRole( 'button', { name: 'View in 3D' } )
		).toBeFocused();
		// F8: the reason is told, for a shop's analytics.
		expect( await failures( page ) ).toEqual( [
			{ kit: fixture().three.kit, reason: 'lost' },
		] );
		await flat( page );
	} );

	test( 'an error thrown in the view goes back to the board', async ( {
		page,
	}, info ) => {
		await page.route( '**/build/builder/three.js*', ( route ) =>
			route.fulfill( {
				contentType: 'text/javascript',
				body: 'throw new Error( "A test’s error." );',
			} )
		);
		await hearFailures( page );
		// The suite's net holds the warning to have come (D-3430).
		expectedWarnings( info, /The 3D view stopped \(load\)\./ );
		await page.goto( build( fixture().three.page ) );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect
			.poll( () => failures( page ) )
			.toEqual( [ { kit: fixture().three.kit, reason: 'load' } ] );
		await flat( page );
	} );

	// M14's walkthrough, finding 4: on a phone the fallback's message shared the parts' labels' row, squeezed into a
	// column beside them that ended where "Bearings" began (D-525). Upright on a phone and on a desktop, it has a row of
	// its own: no label, part or button shares its lines, or lies over it.
	for ( const [ name, size ] of [
		[ 'a phone', { width: 390, height: 844 } ],
		[ 'a desktop', { width: 1440, height: 900 } ],
	] as const ) {
		test( `on ${ name } the fallback’s message has a place of its own`, async ( {
			page,
		}, info ) => {
			// The suite's net holds the warning to have come (D-3430).
			expectedWarnings( info, /The 3D view stopped \(webgl\)\./ );
			await page.setViewportSize( size );
			await page.addInitScript( () => {
				HTMLCanvasElement.prototype.getContext = ( () =>
					null ) as typeof HTMLCanvasElement.prototype.getContext;
			} );
			// The whole build, on the grip step, as the walkthrough had it: bearings and hardware have no layer image, so
			// their labels are under the board.
			const url = new URL( build( fixture().three.page ) );
			for ( const [ slot, sku ] of [
				[ 'bearings', 'builder-test-bearings' ],
				[ 'hardware', 'builder-test-bolts-1' ],
				[ 'grip', 'builder-test-grip' ],
			] as const ) {
				url.searchParams.set(
					`cbuild[${ slot }]`,
					String( fixture().parts[ sku ] )
				);
			}
			url.searchParams.set( 'cbuild[step]', 'grip' );
			await page.goto( url.toString() );
			await page.locator( '.cbuild-3d__open' ).click();
			const message = page.locator( '.cbuild-3d__failed' );
			await expect( message ).toBeVisible();
			const over = await message.evaluate( ( shown ) => {
				const a = shown.getBoundingClientRect();
				return [
					...shown
						.closest( '.cbuild__stage' )!
						.querySelectorAll(
							'.cbuild-picture__item, .cbuild-picture__label, button, .cbuild-board'
						),
				]
					.filter(
						( other ) =>
							0 !== other.getClientRects().length &&
							'hidden' !== getComputedStyle( other ).visibility
					)
					.filter( ( other ) => {
						const b = other.getBoundingClientRect();
						return (
							b.width > 0 && a.top < b.bottom && a.bottom > b.top
						);
					} )
					.map(
						( other ) =>
							`${ String( other.className ) } ${ other.textContent?.trim() }`
					);
			} );
			expect( over, 'what shares the message’s lines' ).toEqual( [] );
		} );
	}

	// D-2364 (D-2178's cause, the demo falling to 2D at the grip step): a kit whose board opens in 3D, its deck with its
	// art underneath, built to the grip, and a grip with its own texture picked. The view stays open and drawn.
	test( 'stays in 3D through the build to a grip with its own texture', async ( {
		page,
	} ) => {
		// The suite's net fails the test on any warning the view gives, "The 3D view stopped" among them (D-3430).
		// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
		// skips without loading it (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback tests cover it.'
		);
		await page.goto( build( fixture().three.first ) );
		await next( page, /bearings/i );
		await onward( page, 'Builder test bearings', /hardware/i );
		await onward( page, 'Builder test bolts 1', /grip/i );
		const grip = page.getByRole( 'radio', {
			name: 'Choose Builder test grip',
			exact: true,
		} );
		await answerDrawn( page, () => grip.check() );
		// D-2364's fall came once the grip's texture arrived, after the answer is drawn: the view still first (TJS-6).
		await still( page );
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-picture--flat' ) ).toHaveCount(
			0
		);
		await expect( page.locator( '.cbuild-3d__failed' ) ).toBeHidden();
	} );
} );

test.describe( '3D view without JavaScript (milestone 14)', () => {
	test.skip(
		( { javaScriptEnabled } ) => false !== javaScriptEnabled,
		'Only without JavaScript.'
	);

	test( 'the board is drawn and View in 3D is not offered', async ( {
		page,
		context,
	} ) => {
		await scene( context );
		await page.goto( build( fixture().three.page ) );
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeVisible();
		await expect(
			page.getByRole( 'button', { name: 'View in 3D' } )
		).toBeHidden();
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
	} );
} );
