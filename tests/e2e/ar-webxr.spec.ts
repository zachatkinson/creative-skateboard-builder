/**
 * See it at real size (milestone 16): the button in the open 3D view, on a device whose own test says it can. Here: WebXR's session, driven by a hand-written navigator.xr (D-914).
 */
import { axe } from './support/axe';
import type { BrowserContextOptions } from '@playwright/test';
import { expect, expectedWarnings, test, Page } from './support/test';
import { fixture } from './support/three-d';
import {
	arAnswered,
	askedAboutAr,
	immersive,
	recorded,
	session,
} from './support/xr';
import { button, open, requested, same, scriptOnly } from './support/ar';

test.describe( 'See it at real size (milestone 16)', () => {
	scriptOnly();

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
		}, info ) => {
			// The suite's net holds the warning to have come (D-3430).
			expectedWarnings( info, /The 3D view stopped \(lost\)\./ );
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
				await askedAboutAr( page );
				await open( page, fixture().three.page );
				// Its requests counted once the device's no is read, not after a second (T-4, D-3590).
				await arAnswered( page );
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
			}`, async ( { page }, info ) => {
				// The suite's net holds the warning to have come (D-3430).
				expectedWarnings(
					info,
					/See it at real size failed \(webxr\)\./
				);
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
			await askedAboutAr( page );
			await open( page, fixture().three.page );
			// Read once the rejection is taken as no, not after a second (T-4, D-3590).
			await arAnswered( page );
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
