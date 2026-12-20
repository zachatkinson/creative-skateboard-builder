import { frames, onScreen, probe } from './support/probe';
import { stateAnswered } from './support/state';
import { build, fixture, open, viewTests } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import { expect, test } from './support/test';

/**
 * The 3D view (milestone 14), what it draws and when: its script loaded on the press alone, no frame drawn while
 * nothing changes, off the screen or in a hidden tab, a changed part's group alone swapped, and every geometry and
 * texture given back on close. The shared ground is tests/e2e/support/three-d.ts.
 */

test.describe( '3D view (milestone 14)', () => {
	viewTests();

	test( 'opens only on the press: its script and nothing else of it loads before', async ( {
		page,
	} ) => {
		const asked: string[] = [];
		page.on( 'request', ( request ) => asked.push( request.url() ) );
		// Without WebGL 2 the chunk still loads on the press, then the view goes back to the board, so the stage never
		// shows: CI's Linux Firefox has none (#173, D-538). The fallback tests cover that path. Asked before the page
		// opens, as the engine's WebGL 2 is the same on a blank page (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback tests cover it.'
		);
		await page.goto( build( fixture().three.page ) );
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
		expect(
			asked.filter( ( url ) => url.includes( '/build/builder/three' ) )
		).toEqual( [] );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeVisible();
		expect(
			asked.filter( ( url ) => url.includes( '/build/builder/three.js' ) )
		).toHaveLength( 1 );
	} );

	test( 'draws nothing over 5 s left alone', async ( { page } ) => {
		await open( page );
		const before = await frames( page );
		// Fixed wait: the five seconds with no frame are the case.
		await page.waitForTimeout( 5000 );
		expect( await frames( page ) ).toBe( before );
	} );

	test( 'draws nothing while off the screen, and the change once it is back', async ( {
		page,
	} ) => {
		await open( page );
		// The builder pushed far down the page, the page at its top: the canvas is off the screen, its size the same.
		await page.evaluate( () => {
			const spacer = document.createElement( 'div' );
			spacer.style.blockSize = '4000px';
			document.body.prepend( spacer );
			window.scrollTo( 0, 0 );
		} );
		// The browser says the canvas left at its next look, not at the scroll: a key pressed before then was drawn
		// (TEST-3, D-3201).
		await onScreen( page, false );
		const before = await frames( page );
		await page.evaluate( () =>
			document.querySelector( '.cbuild-3d__canvas' )?.dispatchEvent(
				new KeyboardEvent( 'keydown', {
					key: 'ArrowLeft',
					bubbles: true,
				} )
			)
		);
		// Fixed wait: a key's turn draws within a frame or two; a second with none drawn is the answer off the screen.
		await page.waitForTimeout( 1000 );
		expect( await frames( page ) ).toBe( before );
		await page.locator( '.cbuild-3d__canvas' ).scrollIntoViewIfNeeded();
		await expect.poll( () => frames( page ) ).toBeGreaterThan( before );
	} );

	test( 'draws nothing while the tab is hidden, and the change once it shows', async ( {
		page,
	} ) => {
		await open( page );
		const hide = ( hidden: boolean ) =>
			page.evaluate( ( on ) => {
				Object.defineProperty( document, 'hidden', {
					configurable: true,
					get: () => on,
				} );
				Object.defineProperty( document, 'visibilityState', {
					configurable: true,
					get: () => ( on ? 'hidden' : 'visible' ),
				} );
				document.dispatchEvent( new Event( 'visibilitychange' ) );
			}, hidden );
		await hide( true );
		const before = await frames( page );
		await page.locator( '.cbuild-3d__canvas' ).focus();
		await page.keyboard.press( 'ArrowLeft' );
		// Fixed wait: a key's turn draws within a frame or two; a second with none drawn is the answer while hidden.
		await page.waitForTimeout( 1000 );
		expect( await frames( page ) ).toBe( before );
		await hide( false );
		await expect.poll( () => frames( page ) ).toBeGreaterThan( before );
	} );

	test( 'a part changed swaps that part’s group alone', async ( {
		page,
	} ) => {
		await open( page );
		const was = ( await probe( page ) )?.groups ?? {};
		// The server's own scene of the build at its step (lane 1): the deck, trucks and wheels picked, no hardware yet.
		expect( Object.keys( was ).sort() ).toEqual(
			[ 'deck', 'trucks', 'wheels' ].sort()
		);
		// Other wheels picked: the next answer's scene has their sizes, and the same deck and trucks. The answer is waited
		// for however long the site takes to give it, then the scene it brings (#273, D-2614).
		await stateAnswered( page, () =>
			page
				.getByRole( 'radio', { name: 'Choose Builder test wheels 54' } )
				.check()
		);
		await expect
			.poll( async () => ( await probe( page ) )?.groups.wheels )
			.not.toBe( was.wheels );
		const now = ( await probe( page ) )?.groups ?? {};
		expect( now.deck ).toBe( was.deck );
		expect( now.trucks ).toBe( was.trucks );
	} );

	test( 'closing gives back every geometry and texture', async ( {
		page,
	} ) => {
		await open( page );
		const shown = await probe( page );
		expect( shown?.geometries ).toBeGreaterThan( 0 );
		expect( shown?.textures ).toBeGreaterThan( 0 );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
		const closed = await probe( page );
		expect( closed?.closed ).toBe( true );
		expect( closed?.geometries ).toBe( 0 );
		expect( closed?.textures ).toBe( 0 );
		await expect(
			page.locator( '.cbuild__stage .cbuild-board' ).first()
		).toBeVisible();
	} );
} );
