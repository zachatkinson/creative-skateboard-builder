/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers a graphic: the graphic drawn on the picture's deck and the 3D deck.
 */

import { drawsWebGL } from './support/webgl';
import { probe, probing, still } from './support/probe';
import { expect, test, Page } from './support/test';
import {
	clearUploads,
	deckStep,
	editorHooks,
	upload,
} from './support/graphic-editor';

clearUploads();

/**
 * Turn the placed graphic right by 90° with the editor's button, and wait for the server to keep the move.
 *
 * @param page The page.
 */
async function turnRight( page: Page ) {
	const kept = page.waitForResponse(
		( answer ) =>
			answer.url().includes( '/placement' ) &&
			( answer.request().postData() ?? '' ).includes( ',90"' )
	);
	await page
		.getByRole( 'button', {
			name: /^(Turn right 90°|Tourner à droite de 90°)$/,
		} )
		.click();
	expect( ( await kept ).status() ).toBe( 200 );
}

test.describe( 'the graphic editor', () => {
	editorHooks();

	test( "draws the graphic over the picture's deck and on the 3D deck's underside, as each placement is kept (D-2162)", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		const layer = page.locator(
			'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--graphic'
		);
		// The layer waits over the deck's, hidden, with no image until one is placed.
		await expect( layer ).toHaveCount( 1 );
		await expect( layer ).toBeHidden();
		await upload( page );
		// Placed, it shows at once: over the deck's layer, cut by the deck's outline.
		await expect( layer ).toBeVisible();
		await expect(
			page.locator(
				'.cbuild-board__layer--deck + .cbuild-board__layer--graphic'
			)
		).toHaveCount( 1 );
		await expect( layer ).toHaveAttribute(
			'style',
			/--cbuild-mask: ?url\(/
		);
		const image = layer.locator( 'img' );
		await expect( image ).toHaveAttribute(
			'src',
			/\/graphics\/[0-9a-f]{32}/
		);
		await expect( image ).toHaveAttribute( 'style', /rotate: ?0deg/ );
		await expect
			.poll( () =>
				image.evaluate(
					( drawn ) => ( drawn as HTMLImageElement ).naturalWidth
				)
			)
			.toBeGreaterThan( 0 );
		// Each placement the server keeps moves it at once, with no new page.
		await turnRight( page );
		await expect( image ).toHaveAttribute( 'style', /rotate: ?90deg/ );
		// And on the next step, where the 3D deck's underside takes it too.
		const trucks = new URL( page.url() );
		trucks.searchParams.set( 'cbuild[step]', 'trucks' );
		await page.goto( trucks.toString() );
		await expect( layer.locator( 'img' ) ).toHaveAttribute(
			'style',
			/rotate: ?90deg/
		);
		const deck = await page.evaluate( () => {
			const data = document.getElementById(
				'wp-script-module-data-@wordpress/interactivity'
			)?.textContent;
			const state = JSON.parse( data ?? '{}' ).state?.[
				'creative-skateboard-builder'
			];
			return state?.view?.scene?.deck;
		} );
		expect( deck.art ).toMatchObject( { turn: 90 } );
		expect( deck.texture.bottom ).toMatch( /\/graphics\/[0-9a-f]{32}/ );
		// Taken off, it goes.
		await page.goto( deckStep() );
		await page
			.getByRole( 'button', {
				name: /^(Remove graphic|Retirer l’image)$/,
			} )
			.click();
		await expect( layer ).toBeHidden();
	} );

	// Cowork's 1.11.0 review, #361 (D-3700): on the deck step the 3D board stayed a bare deck while the graphic was
	// uploaded and moved, and took it only on the next step. The store's watch had read none of the scene on the step
	// the view opened on, so the editor's placement, written into the scene, was never drawn there.
	test( 'draws the graphic on the 3D deck on the deck step, as it is uploaded and as it moves (#361)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The 3D view needs the script.'
		);
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here (D-538, D-2476); the 3D view never shows.'
		);
		await probing( page );
		await page.goto( deckStep() );
		const open = page.getByRole( 'button', {
			name: /^(View in 3D|Voir en 3D)$/,
		} );
		if ( await open.isVisible() ) {
			await open.click();
		}
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		await still( page );
		const deck = async () => ( await probe( page ) )?.groups.deck;
		const bare = await deck();
		expect( bare, 'the 3D deck, drawn' ).toBeTruthy();
		await upload( page );
		// The deck is drawn again with the graphic on its underside, on this step, with no new page or view.
		await expect
			.poll( deck, { message: 'the 3D deck, drawn with the graphic' } )
			.not.toBe( bare );
		await still( page );
		const fitted = await deck();
		await turnRight( page );
		// And again as the server keeps a move.
		await expect
			.poll( deck, { message: 'the 3D deck, drawn with the move' } )
			.not.toBe( fitted );
		// Still on the deck step: no next view drew it.
		expect( new URL( page.url() ).searchParams.get( 'cbuild[step]' ) ).toBe(
			'deck'
		);
	} );
} );
