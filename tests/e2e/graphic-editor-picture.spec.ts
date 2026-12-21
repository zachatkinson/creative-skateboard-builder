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
		// Placed, it is drawn at once: over the deck's layer, cut by the deck's outline. The picture is off the stage while
		// the editor holds it (#375, D-3880), and shows it on the next step, below.
		await expect( layer ).not.toHaveAttribute( 'hidden' );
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
		await expect( layer ).toBeVisible();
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

	// #376 (D-3825), amending #361 (D-3700): while the shopper edits, the 3D deck is not drawn again, no texture going
	// to the GPU as the graphic is dragged; Preview in 3D draws it once with the kept placement, the last change winning;
	// Back to your artwork returns to the editor; and a step left and returned to draws the server's placement.
	test( 'draws the graphic on the 3D deck once, on Preview in 3D, and not while it is moved (#376)', async ( {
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
		// From 1.13.0 the editor holds the stage in the deck step's artwork state, and the 3D view is on it only while
		// Preview in 3D shows it (#375, D-3880): first drawn there, once a graphic is placed.
		await page.goto( deckStep() );
		const drawn = async () => {
			const seen = await probe( page );
			return { deck: seen?.groups.deck, textures: seen?.textures };
		};
		await upload( page );
		const preview = page.getByRole( 'button', {
			name: /^(Preview in 3D|Aperçu en 3D)$/,
		} );
		await preview.click();
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		await still( page );
		const bare = await drawn();
		expect( bare.deck, 'the 3D deck, drawn' ).toBeTruthy();
		const away = page.getByRole( 'button', {
			name: /^(Back to your artwork|Retour à votre image)$/,
		} );
		await away.click();
		await expect( preview ).toBeFocused();
		await turnRight( page );
		// Dragged by a real pointer, and its answer in: the 3D deck is as it was, no texture sent, or the view is shut.
		const graphic = page.locator( '#cbuild-graphic .cbuild-graphic__deck' );
		const box = await graphic.boundingBox();
		if ( null === box ) {
			throw new Error( 'No deck drawn in the editor.' );
		}
		const dragged = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method()
		);
		await page.mouse.move( box.x + box.width / 2, box.y + box.height / 2 );
		await page.mouse.down();
		await page.mouse.move(
			box.x + box.width / 2,
			box.y + box.height / 2 + 30,
			{ steps: 10 }
		);
		await page.mouse.up();
		await dragged;
		const during = await probe( page );
		expect(
			null === during || ( await drawn() ),
			'nothing drawn while the shopper edits'
		).toEqual( null === during ? true : bare );
		// Preview in 3D: drawn once with the kept placement, and the way back offered.
		await preview.click();
		await expect
			.poll( async () => ( await drawn() ).deck, {
				message: 'the 3D deck, drawn with the graphic as kept',
			} )
			.not.toBe( bare.deck );
		await still( page );
		const previewed = await drawn();
		const back = page.getByRole( 'button', {
			name: /^(Back to your artwork|Retour à votre image)$/,
		} );
		await expect( back ).toBeVisible();
		await back.click();
		await expect( back ).toBeHidden();
		await expect( preview ).toBeFocused();
		// Fast changes, the last winning: two turns and a move, then Preview at once.
		const right = page.getByRole( 'button', {
			name: /^(Turn right 90°|Tourner à droite de 90°)$/,
		} );
		await right.click();
		await right.click();
		await page.keyboard.press( 'ArrowUp' );
		const last = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				( answer.request().postData() ?? '' ).includes( ',270"' )
		);
		await preview.click();
		await last;
		await expect
			.poll( async () => ( await drawn() ).deck, {
				message: 'the 3D deck, drawn with the last change',
			} )
			.not.toBe( previewed.deck );
		// Left and returned to: the 3D view draws the server's placement, the one the last preview drew.
		const trucks = new URL( page.url() );
		trucks.searchParams.set( 'cbuild[step]', 'trucks' );
		await page.goto( trucks.toString() );
		await page.goto( deckStep() );
		const scene = await page.evaluate( () => {
			const data = document.getElementById(
				'wp-script-module-data-@wordpress/interactivity'
			)?.textContent;
			return JSON.parse( data ?? '{}' ).state?.[
				'creative-skateboard-builder'
			]?.view?.scene?.deck?.art;
		} );
		expect( scene ).toMatchObject( { turn: 270 } );
		await preview.click();
		await still( page );
		expect( ( await drawn() ).deck, 'drawn again' ).toBeTruthy();
	} );
} );
