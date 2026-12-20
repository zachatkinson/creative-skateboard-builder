import { axe } from './support/axe';
import { frames, probe, still } from './support/probe';
import { build, fixture, open, viewTests } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import { expect, test } from './support/test';

/**
 * The 3D view (milestone 14), its tricks: offered where the kit and the shopper's motion allow, played on a press or a
 * key alone and landed where they took off, in view, and in forced colours. The shared ground is
 * tests/e2e/support/three-d.ts.
 */

test.describe( '3D view (milestone 14)', () => {
	viewTests();

	test( 'offers no trick where the kit’s Trick buttons is off', async ( {
		page,
	} ) => {
		// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
		// skips without loading it (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback tests cover it.'
		);
		await page.goto( build( fixture().three.quiet ) );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect(
			page.getByRole( 'group', { name: 'Views of the board' } )
		).toBeVisible();
		await still( page );
		await expect( page.locator( '.cbuild-3d__tricks' ) ).toHaveCount( 0 );
		await expect(
			page.getByRole( 'group', { name: 'Tricks' } )
		).toHaveCount( 0 );
	} );

	test( 'a trick plays on its press alone, its buttons disabled, and lands where it took off', async ( {
		page,
	} ) => {
		await open( page );
		const tricks = page.getByRole( 'group', { name: 'Tricks' } );
		await expect( tricks.getByRole( 'button' ) ).toHaveText( [
			'Ollie',
			'Kickflip',
			'Heelflip',
			'Pop shove-it',
			'360 flip',
		] );
		// None plays on its own.
		const rest = await probe( page );
		expect( rest!.board ).toEqual( [ 0, 0, 0, 0, 0, 0 ] );
		expect( rest!.playing ).toBe( false );
		// Fixed wait: longer than the longest trick, with no frame drawn: none plays on its own.
		await page.waitForTimeout( 1500 );
		expect( await frames( page ) ).toBe( rest!.frames );
		for ( const one of await tricks.getByRole( 'button' ).all() ) {
			await expect( one ).toHaveAttribute( 'aria-disabled', 'false' );
		}
		// The press, the take-off and the landing, timed in the page by the clock the stage poses a trick by
		// (`performance.now()`): from the click to the first frame with the board in the air, to the first with it at
		// rest again, and to the buttons free again. Frames are not counted: a loaded machine draws few (#222).
		const timed = page.evaluate(
			() =>
				new Promise< {
					took: number;
					high: number;
					up: number;
					down: number;
				} >( ( done ) => {
					const button = document.querySelector< HTMLButtonElement >(
						'.cbuild-3d__tricks [value="kickflip"]'
					)!;
					const probed = (
						window as Window & {
							cbuildProbe?: {
								probe: () => { board: number[] };
							};
						}
					 ).cbuildProbe!;
					let high = 0;
					let up = -1;
					let down = -1;
					const start = performance.now();
					const watch = () => {
						const board = probed.probe().board;
						const at = performance.now() - start;
						const flying = board.some( ( value ) => 0 !== value );
						high = Math.max( high, board[ 2 ]! );
						if ( flying && up < 0 ) {
							up = at;
						}
						if ( ! flying && up >= 0 && down < 0 ) {
							down = at;
						}
						if (
							'false' === button.getAttribute( 'aria-disabled' )
						) {
							done( { took: at, high, up, down } );
							return;
						}
						requestAnimationFrame( watch );
					};
					button.click();
					requestAnimationFrame( watch );
				} )
		);
		await expect(
			tricks.getByRole( 'button', { name: 'Ollie' } )
		).toHaveAttribute( 'aria-disabled', 'true' );
		const { took, high, up, down } = await timed;
		// A kickflip is 1,200 ms; a frame either side, and a slow machine's late frames, are allowed for.
		expect( took ).toBeGreaterThanOrEqual( 1150 );
		expect( took ).toBeLessThan( 3000 );
		expect( high ).toBeGreaterThan( 100 );
		// It played over its duration: the board took off, and was not back at rest until the trick's 1,200 ms had
		// passed by the stage's clock, landing no later than the buttons came free. How many frames that took is the
		// machine's: a loaded one draws a handful (#222).
		expect( up ).toBeGreaterThanOrEqual( 0 );
		expect( down ).toBeGreaterThan( up );
		expect( down ).toBeGreaterThanOrEqual( 1150 );
		expect( down ).toBeLessThanOrEqual( took );
		const landed = await probe( page );
		expect( landed!.board ).toEqual( [ 0, 0, 0, 0, 0, 0 ] );
		expect( landed!.playing ).toBe( false );
		for ( const one of await tricks.getByRole( 'button' ).all() ) {
			await expect( one ).toHaveAttribute( 'aria-disabled', 'false' );
		}
		await still( page );
		// Landed, it draws nothing more.
		const after = await frames( page );
		// Fixed wait: longer than the longest trick, with no frame drawn after the landing.
		await page.waitForTimeout( 1500 );
		expect( await frames( page ) ).toBe( after );
	} );

	// The 1.7.0 audit's UX-6 (D-1802): in forced colours the system's palette takes the accent fill and the muted text,
	// so View in 3D pressed says so by a border in Highlight, as the board's sides do, and a trick button that is
	// disabled while a trick plays is in GrayText, as Next is.
	test( 'in forced colours View in 3D pressed has a Highlight border and a disabled trick is in GrayText', async ( {
		page,
		browserName,
	} ) => {
		test.skip(
			'chromium' !== browserName,
			'Only Chromium lets a test turn forced colours on.'
		);
		await page.emulateMedia( { forcedColors: 'active' } );
		await open( page );
		const seen = await page.evaluate( () => {
			const system = ( colour: string ) => {
				const swatch = document.createElement( 'span' );
				swatch.style.color = colour;
				document.body.append( swatch );
				const value = getComputedStyle( swatch ).color;
				swatch.remove();
				return value;
			};
			const button = getComputedStyle(
				document.querySelector( '.cbuild-3d__open' )!
			);
			const trick = document.querySelector< HTMLElement >(
				'.cbuild-3d__tricks .cbuild-button'
			)!;
			trick.setAttribute( 'aria-disabled', 'true' );
			const disabled = getComputedStyle( trick );
			const said = {
				border: parseFloat( button.borderTopWidth ),
				highlight: button.borderTopColor === system( 'Highlight' ),
				grey:
					disabled.color === system( 'GrayText' ) &&
					disabled.borderTopColor === system( 'GrayText' ),
			};
			trick.setAttribute( 'aria-disabled', 'false' );
			return said;
		} );
		expect( seen ).toEqual( { border: 3, highlight: true, grey: true } );
	} );

	test( 'a trick is played from the keyboard, and keeps focus on its button', async ( {
		page,
	} ) => {
		await open( page );
		const ollie = page
			.getByRole( 'group', { name: 'Tricks' } )
			.getByRole( 'button', { name: 'Ollie' } );
		// Measured where a shopper sees the buttons, not under the phone's bar at the scroll the press left.
		await ollie.evaluate( ( shown ) =>
			shown.scrollIntoView( { block: 'center' } )
		);
		await ollie.focus();
		// The page's time held for its frames from before the press, so the trick is read as it plays: an ollie lands
		// at the first frame 930 ms after its start, and on a loaded runner the press's round trip alone took that long,
		// so it landed before the first read (CI's oldest chromium-desktop, two workers a shard, D-3766). Each frame is
		// still drawn, so a trick asked out of sight starts once the canvas shows (D-602), but at the time held, so it
		// stays at its start until the time goes on. The page's timers, which the accessibility check runs on, go on.
		await page.evaluate( () => {
			const view = window as Window & { timeGoesOn?: () => void };
			const ask = view.requestAnimationFrame;
			const held = view.performance.now();
			view.performance.now = () => held;
			view.requestAnimationFrame = ( callback ) =>
				ask.call( view, () => callback( held ) );
			view.timeGoesOn = () => {
				Reflect.deleteProperty( view.performance, 'now' );
				view.requestAnimationFrame = ask;
			};
		} );
		await page.keyboard.press( 'Enter' );
		await expect( ollie ).toHaveAttribute( 'aria-disabled', 'true' );
		await expect( ollie ).toBeFocused();
		// CI's webkit-phone (D-602): on a phone the press left the canvas out of sight, and the trick landed unseen.
		await expect(
			page.locator( '.cbuild-3d__canvas' ),
			'the board in view as it plays'
		).toBeInViewport();
		await expect( ollie, 'the button pressed too' ).toBeInViewport();
		// While it plays, the meets-WCAG check reads the buttons disabled.
		await axe( page, 'the 3D view, a trick playing', '.cbuild-3d' );
		await expect(
			ollie,
			'still playing as the checks end'
		).toHaveAttribute( 'aria-disabled', 'true' );
		await page.evaluate( () =>
			( window as Window & { timeGoesOn?: () => void } ).timeGoesOn?.()
		);
		await expect( ollie ).toHaveAttribute( 'aria-disabled', 'false', {
			timeout: 5000,
		} );
		await expect( ollie ).toBeFocused();
		expect( ( await probe( page ) )!.board ).toEqual( [
			0, 0, 0, 0, 0, 0,
		] );
	} );

	// #238 (D-2009): the browser tells the view the canvas left the screen only at its next frame. A trick pressed
	// before then started where it could not be seen, and landed unplayed once the browser said so, the canvas
	// left off the screen. Here the page scrolls the canvas away and the trick is pressed in the same task, so the
	// press always comes first.
	test( 'a trick pressed as the canvas leaves the screen brings it into view and plays there', async ( {
		page,
	} ) => {
		await open( page );
		const ollie = page
			.getByRole( 'group', { name: 'Tricks' } )
			.getByRole( 'button', { name: 'Ollie' } );
		const watched = page.evaluate(
			() =>
				new Promise< { high: number; pressed: boolean } >( ( done ) => {
					const canvas =
						document.querySelector< HTMLElement >(
							'.cbuild-3d__canvas'
						)!;
					const button = document.querySelector< HTMLElement >(
						'.cbuild-3d__tricks .cbuild-button[value="ollie"]'
					)!;
					const view = window as Window & {
						cbuildProbe?: { probe: () => { board: number[] } };
					};
					let high = 0;
					let pressed = false;
					const started = performance.now();
					const watch = () => {
						const box = canvas.getBoundingClientRect();
						const seen =
							box.bottom > 0 && box.top < window.innerHeight;
						const rise = view.cbuildProbe!.probe().board[ 2 ]!;
						if ( seen ) {
							high = Math.max( high, rise );
						}
						const disabled =
							'true' === button.getAttribute( 'aria-disabled' );
						pressed ||= disabled;
						if (
							( pressed && ! disabled ) ||
							performance.now() - started > 8000
						) {
							done( { high, pressed } );
							return;
						}
						requestAnimationFrame( watch );
					};
					window.scrollBy(
						0,
						canvas.getBoundingClientRect().bottom + 1
					);
					button.click();
					requestAnimationFrame( watch );
				} )
		);
		await expect(
			page.locator( '.cbuild-3d__canvas' ),
			'the board brought back into view'
		).toBeInViewport();
		const { high, pressed } = await watched;
		expect( pressed, 'the buttons said a trick played' ).toBe( true );
		expect( high, 'the board rose where it could be seen' ).toBeGreaterThan(
			100
		);
		await expect( ollie ).toHaveAttribute( 'aria-disabled', 'false' );
		expect( ( await probe( page ) )!.board ).toEqual( [
			0, 0, 0, 0, 0, 0,
		] );
	} );

	test( 'with reduced motion, or Motion subtle, no trick is offered and none plays', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await open( page );
		await expect( page.locator( '.cbuild-3d__tricks' ) ).toBeHidden();
		await expect(
			page.getByRole( 'group', { name: 'Tricks' } )
		).toHaveCount( 0 );
		const before = await frames( page );
		const played = await page.evaluate( () => {
			const probed = (
				window as Window & {
					cbuildProbe?: {
						play: ( trick: unknown ) => Promise< boolean >;
						tricks: Record< string, unknown >;
					};
				}
			 ).cbuildProbe!;
			return probed.play( probed.tricks.ollie );
		} );
		expect( played ).toBe( false );
		// Fixed wait: a trick refused draws nothing over a span a trick would draw through.
		await page.waitForTimeout( 1000 );
		expect( await frames( page ) ).toBe( before );
		// As the open view's own check: its controls measured where a shopper sees them on a phone, the last row, the
		// turn and zoom (F49), brought clear of the bar by the page's scroll padding (D-288, D-380).
		await page
			.locator( '.cbuild-3d__moves' )
			.evaluate( ( shown ) =>
				shown.scrollIntoView( { block: 'nearest' } )
			);
		await axe( page, 'the 3D view, reduced motion', '.cbuild' );
		// The kit's Motion subtle hides them too.
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await expect( page.locator( '.cbuild-3d__tricks' ) ).toBeVisible();
		await page
			.locator( '.cbuild' )
			.evaluate( ( root ) => root.classList.add( 'cbuild--subtle' ) );
		await expect( page.locator( '.cbuild-3d__tricks' ) ).toBeHidden();
	} );
} );
