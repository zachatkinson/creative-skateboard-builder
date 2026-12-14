import { axe } from './support/axe';
import { wp } from './support/cli';
import { tab } from './support/keys';
import { frames, probe, still } from './support/probe';
import { build, fixture, open, pixels, viewTests } from './support/three-d';
import type { Pixels } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import { expect, test } from './support/test';

/**
 * The 3D view (milestone 14), its camera: turned and zoomed from the keyboard, its own buttons, the wheel and a touch
 * swipe; its places, Side's and the close-up's framing, and the place a kit opens on; with reduced motion and with
 * the kit's controls turned off. The shared ground is tests/e2e/support/three-d.ts.
 */

test.describe( '3D view (milestone 14)', () => {
	viewTests();

	test( 'turns and zooms from the keyboard, with focus shown, and its buttons move the camera', async ( {
		page,
	} ) => {
		await open( page );
		await page.getByRole( 'button', { name: 'View in 3D' } ).focus();
		await page.keyboard.press( 'Tab' );
		const canvas = page.locator( '.cbuild-3d__canvas' );
		await expect( canvas ).toBeFocused();
		expect(
			await canvas.evaluate( ( shown ) =>
				shown.matches( ':focus-visible' )
			)
		).toBe( true );
		expect(
			await canvas.evaluate(
				( shown ) => getComputedStyle( shown ).outlineStyle
			)
		).not.toBe( 'none' );
		// Named with the build's sentence, and told how to move it.
		await expect( canvas ).toHaveAttribute( 'role', 'img' );
		await expect( canvas ).toHaveAccessibleName( /\S/ );
		// The hint's wording for the device: the keys where the pointer is fine, a phone's gestures where it is coarse (F49).
		await expect( canvas ).toHaveAccessibleDescription(
			( await page.evaluate(
				() => matchMedia( '(pointer: coarse)' ).matches
			) )
				? /Swipe sideways to turn the board/
				: /arrow keys to turn the board/
		);
		for ( const key of [ 'ArrowLeft', 'ArrowUp', '+', '-' ] ) {
			const before = await frames( page );
			await page.keyboard.press( key );
			await expect.poll( () => frames( page ) ).toBeGreaterThan( before );
		}
		for ( const name of [
			'Top',
			'Underside',
			'Side',
			'Close up',
			'Reset view',
		] ) {
			const before = await frames( page );
			await page
				.getByRole( 'group', { name: 'Views of the board' } )
				.getByRole( 'button', { name, exact: true } )
				.press( 'Enter' );
			await expect.poll( () => frames( page ) ).toBeGreaterThan( before );
		}
	} );

	test( 'with reduced motion the camera goes at once and nothing moves on its own', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await open( page );
		// How far the camera stands to the side of what it looks at, for each unit it stands above it: near none
		// from the top, and more than one from where the view opens.
		const aside = async () => {
			const [ x, y, z, tx, ty, tz ] = ( await probe( page ) )!.camera;
			return Math.hypot( x! - tx!, z! - tz! ) / Math.abs( y! - ty! );
		};
		expect( await aside(), 'where the view opens' ).toBeGreaterThan( 0.5 );
		const before = await frames( page );
		await page
			.getByRole( 'group', { name: 'Views of the board' } )
			.getByRole( 'button', { name: 'Top', exact: true } )
			.click();
		// The camera is over the board (ALL-K-4): a press that did nothing drew no frame either, and passed the
		// count below.
		await expect
			.poll( aside, { message: 'over the board' } )
			.toBeLessThan( 0.1 );
		await page.waitForTimeout( 1000 );
		// One frame for the new place, where a move would draw some 30 over its 500 ms.
		const drawn = ( await frames( page ) ) - before;
		expect( drawn ).toBeGreaterThanOrEqual( 1 );
		expect( drawn ).toBeLessThanOrEqual( 2 );
		const after = await frames( page );
		await page.waitForTimeout( 3000 );
		expect( await frames( page ) ).toBe( after );
	} );

	// #171: Side puts the camera level with the deck's edge, turned a little toward the nose, so both wheels on the
	// near side show with the truck and the riser between them. With reduced motion it goes there at once.
	test( 'Side sends the camera level with the deck’s edge, turned a little (#171)', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await open( page );
		const places = page.getByRole( 'group', {
			name: 'Views of the board',
		} );
		await expect( places.getByRole( 'button' ) ).toHaveText( [
			'Reset view',
			'Top',
			'Underside',
			'Side',
			'Close up',
		] );
		// The places are in the page's order, one Tab each, and the group's last hands on to what follows it.
		await places.getByRole( 'button', { name: 'Reset view' } ).focus();
		for ( const name of [ 'Top', 'Underside', 'Side', 'Close up' ] ) {
			await tab( page );
			await expect(
				places.getByRole( 'button', { name, exact: true } )
			).toBeFocused();
		}
		await tab( page );
		await expect( places.locator( ':focus' ) ).toHaveCount( 0 );
		await places
			.getByRole( 'button', { name: 'Side', exact: true } )
			.press( 'Enter' );
		await expect
			.poll( async () => {
				const [ x, y, z, tx, ty, tz ] = ( await probe( page ) )!.camera;
				return [
					Math.round( ( y! - ty! ) * 10 ) / 10,
					Math.round( ( ( x! - tx! ) / ( z! - tz! ) ) * 100 ) / 100,
					// From the -z side, with the nose on the left (F43, D-583).
					z! - tz! < 0,
				];
			} )
			.toEqual( [ 0, 0.3, true ] );
		await axe(
			page,
			'the 3D view’s places, side on',
			'.cbuild-3d__places'
		);
	} );

	// Milestone 14's walkthrough, #5 and #6 (D-530): Side was seen with the board at the canvas's foot, and the phone's
	// graphic close-up with the nose cut. Read from the pixels a shopper sees: Side puts the board in the canvas's
	// middle, clear of every edge, and Close up, at the tail's truck since D-2136, holds the tail's wheels, the deck
	// running away past the edges as a close-up's does.
	test( 'Side puts the board in the canvas’s middle, and the close-up holds the tail’s wheels (walkthrough #5, #6)', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await open( page );
		// The board's box in the canvas's picture: every pixel that is not the frame's ground, read at its top right
		// corner, which no place draws on. Without the floor, a neutral grey pixel is not counted: the floor's shadow
		// (D-2134) runs to the canvas's foot when the camera is down at the wheels, and the board's parts that matter
		// there, the cream wheels and the coloured deck, are not grey.
		const drawn = async ( floorless = false ) => {
			const shot = await pixels( page );
			return page.evaluate(
				async ( [ png, bare ] ) => {
					const image = await ( window as Pixels ).cbuildPixels!(
						png
					);
					const { data } = image;
					const at = ( image.width - 1 ) * 4;
					const ground = [
						data[ at ]!,
						data[ at + 1 ]!,
						data[ at + 2 ]!,
					];
					let [ left, top, right, bottom ] = [
						image.width,
						image.height,
						-1,
						-1,
					];
					const grey = ( i: number ) =>
						Math.max( data[ i ]!, data[ i + 1 ]!, data[ i + 2 ]! ) -
							Math.min(
								data[ i ]!,
								data[ i + 1 ]!,
								data[ i + 2 ]!
							) <=
						8;
					for ( let y = 0; y < image.height; y++ ) {
						for ( let x = 0; x < image.width; x++ ) {
							const i = ( y * image.width + x ) * 4;
							if (
								Math.abs( data[ i ]! - ground[ 0 ]! ) +
									Math.abs( data[ i + 1 ]! - ground[ 1 ]! ) +
									Math.abs( data[ i + 2 ]! - ground[ 2 ]! ) >
									24 &&
								! ( bare && grey( i ) )
							) {
								left = Math.min( left, x );
								right = Math.max( right, x );
								top = Math.min( top, y );
								bottom = Math.max( bottom, y );
							}
						}
					}
					return {
						height: image.height,
						above: top,
						below: image.height - 1 - bottom,
						before: left,
						after: image.width - 1 - right,
					};
				},
				[ shot, floorless ] as const
			);
		};
		const places = page.getByRole( 'group', {
			name: 'Views of the board',
		} );

		await places
			.getByRole( 'button', { name: 'Side', exact: true } )
			.click();
		const side = await drawn();
		expect( side.above, 'Side: clear of the top' ).toBeGreaterThan( 0 );
		expect( side.below, 'Side: clear of the foot' ).toBeGreaterThan( 0 );
		expect( side.before, 'Side: the nose inside' ).toBeGreaterThan( 0 );
		expect( side.after, 'Side: the tail inside' ).toBeGreaterThan( 0 );
		expect(
			Math.abs( side.above - side.below ),
			`Side: in the middle, ${ side.above } px above and ${ side.below } px below`
		).toBeLessThanOrEqual( Math.max( 4, side.height * 0.05 ) );

		await places
			.getByRole( 'button', { name: 'Close up', exact: true } )
			.click();
		const close = await drawn( true );
		// The close-up looks at the tail's truck from in front of it at the wheels' height (D-2136): its wheels stand clear
		// of the foot, over the floor's shadow. The deck runs out past the canvas's sides and top, cut on purpose: on a
		// phone the tail's kick too.
		expect(
			close.below,
			'the close-up: the wheels clear of the foot'
		).toBeGreaterThan( 0 );
	} );

	// F49 (#188, Cowork's review of 1.4.0; D-589): a turn by a step and a zoom were a drag, a pinch, the wheel or the
	// canvas's keys, which a screen reader keeps for itself on a canvas that is an image. Four buttons make the keys'
	// own moves, and the hint names a phone's own gestures where the pointer is coarse.
	test( 'turns and zooms from its own buttons, and the hint names the gestures the device has', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await open( page );
		const moves = page.getByRole( 'group', {
			name: 'Turn, zoom and move',
		} );
		await expect( moves.getByRole( 'button' ) ).toHaveText( [
			'Turn left',
			'Turn right',
			'Zoom in',
			'Zoom out',
			'Move left',
			'Move right',
			'Move up',
			'Move down',
		] );
		const camera = async () => {
			await still( page );
			const [ x, y, z, tx, ty, tz ] = ( await probe( page ) )!.camera;
			return {
				distance: Math.hypot( x! - tx!, y! - ty!, z! - tz! ),
				around: Math.atan2( x! - tx!, z! - tz! ),
			};
		};
		const start = await camera();
		await moves.getByRole( 'button', { name: 'Zoom in' } ).click();
		const nearer = await camera();
		expect( nearer.distance, 'Zoom in: nearer' ).toBeLessThan(
			start.distance - 1
		);
		await moves.getByRole( 'button', { name: 'Zoom out' } ).click();
		expect( ( await camera() ).distance, 'Zoom out: back' ).toBeCloseTo(
			start.distance,
			0
		);
		await moves.getByRole( 'button', { name: 'Turn left' } ).click();
		const left = await camera();
		expect(
			Math.abs( left.around - start.around ),
			'Turn left: turned'
		).toBeGreaterThan( 0.1 );
		await moves.getByRole( 'button', { name: 'Turn right' } ).click();
		expect( ( await camera() ).around, 'Turn right: back' ).toBeCloseTo(
			start.around,
			2
		);
		await axe( page, 'the 3D view’s turn and zoom', '.cbuild-3d__moves' );

		// One wording shows: a phone's gestures where the pointer is coarse, the keys where it is fine.
		const coarse = await page.evaluate(
			() => matchMedia( '(pointer: coarse)' ).matches
		);
		const hint = page.locator( '#cbuild-3d-keys' );
		await expect(
			hint.locator( '.cbuild-3d__keys-touch' ),
			'the touch wording'
		).toBeVisible( { visible: coarse } );
		await expect(
			hint.locator( '.cbuild-3d__keys-fine' ),
			'the keys’ wording'
		).toBeVisible( { visible: ! coarse } );
	} );

	// The M18 spec review's minor and the auditor's should-fix (D-2011): with every control the kit can turn off off,
	// the view offers the turns and Reset view alone, the wheel zooms nothing even with the canvas focused, and it
	// meets WCAG 2.2 AA; with pan alone back on, its buttons move the board with no drag and no key (2.5.7), and Reset
	// view brings it back. The kit is the 3D test kit's, saved and put back as it was.
	test( 'with every control off it offers the turns and Reset view alone and zooms nothing, and pan moves the board by its buttons', async ( {
		page,
		isMobile,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		const { kit } = fixture().three;
		// The document is kept as JSON in the meta, which WP-CLI writes as JSON again.
		const stored: unknown = JSON.parse(
			wp( `post meta get ${ kit } _cbuild_settings --format=json` )
		);
		const settings = (
			'string' === typeof stored ? JSON.parse( stored ) : stored
		) as Record< string, unknown >;
		const keep = ( document: Record< string, unknown > ) =>
			wp(
				`eval '$kit = new \\CreativeBranding\\SkateboardBuilder\\Adapter\\KitProduct( ${ kit } ); \\CreativeBranding\\SkateboardBuilder\\Adapter\\KitDocuments::write( $kit, "_cbuild_settings", json_decode( base64_decode( "${ Buffer.from(
					JSON.stringify( document )
				).toString( 'base64' ) }" ), true ) ); $kit->save();'`
			);
		const off = Object.fromEntries(
			[
				'trick_ollie',
				'trick_kickflip',
				'trick_heelflip',
				'trick_shove_it',
				'trick_360_flip',
				'view_zoom',
				'view_pan',
				'view_top',
				'view_under',
				'view_side',
				'view_graphic',
			].map( ( key ) => [ key, false ] )
		);
		const camera = async () => {
			await still( page );
			const [ x, y, z, tx, ty, tz ] = ( await probe( page ) )!.camera;
			return {
				distance: Math.hypot( x! - tx!, y! - ty!, z! - tz! ),
				target: [ tx!, ty!, tz! ],
			};
		};
		try {
			keep( { ...settings, ...off } );
			await open( page );
			await expect(
				page
					.getByRole( 'group', { name: 'Views of the board' } )
					.getByRole( 'button' )
			).toHaveText( [ 'Reset view' ] );
			await expect( page.locator( '.cbuild-3d__tricks' ) ).toHaveCount(
				0
			);
			const moves = page.getByRole( 'group', { name: 'Turn the board' } );
			await expect( moves.getByRole( 'button' ) ).toHaveText( [
				'Turn left',
				'Turn right',
			] );
			await axe( page, 'the 3D view, every control off', '.cbuild' );
			if ( ! isMobile ) {
				const canvas = page.locator( '.cbuild-3d__canvas' );
				await canvas.focus();
				await canvas.evaluate( ( shown ) =>
					shown.scrollIntoView( { block: 'center' } )
				);
				const box = ( await canvas.boundingBox() )!;
				await page.mouse.move(
					box.x + box.width / 2,
					box.y + box.height / 2
				);
				const before = await camera();
				await page.mouse.wheel( 0, 300 );
				await page.keyboard.press( '+' );
				expect(
					( await camera() ).distance,
					'zoom off: neither the wheel nor + zooms, the canvas focused'
				).toBeCloseTo( before.distance, 0 );
			}

			keep( { ...settings, ...off, view_pan: true } );
			await open( page );
			const panned = page.getByRole( 'group', { name: 'Turn and move' } );
			await expect( panned.getByRole( 'button' ) ).toHaveText( [
				'Turn left',
				'Turn right',
				'Move left',
				'Move right',
				'Move up',
				'Move down',
			] );
			const start = await camera();
			for ( const [ name, back ] of [
				[ 'Move left', 'Move right' ],
				[ 'Move up', 'Move down' ],
			] as const ) {
				await panned.getByRole( 'button', { name } ).click();
				const moved = await camera();
				expect(
					Math.hypot(
						...moved.target.map(
							( one, at ) => one - start.target[ at ]!
						)
					),
					`${ name }: the board moved`
				).toBeGreaterThan( 1 );
				expect( moved.distance, `${ name }: no nearer` ).toBeCloseTo(
					start.distance,
					0
				);
				await panned.getByRole( 'button', { name: back } ).click();
				const returned = ( await camera() ).target;
				returned.forEach( ( one, at ) =>
					expect( one, `${ back }: back` ).toBeCloseTo(
						start.target[ at ]!,
						0
					)
				);
			}
			await panned.getByRole( 'button', { name: 'Move left' } ).click();
			await page
				.getByRole( 'group', { name: 'Views of the board' } )
				.getByRole( 'button', { name: 'Reset view' } )
				.click();
			( await camera() ).target.forEach( ( one, at ) =>
				expect( one, 'Reset view: the middle' ).toBeCloseTo(
					start.target[ at ]!,
					0
				)
			);
			await axe( page, 'the 3D view, pan alone on', '.cbuild-3d__moves' );
		} finally {
			keep( settings );
		}
	} );

	// F51 (#190, Cowork's review of 1.4.0; D-589): the wheel over the canvas zoomed the board wherever the pointer
	// passed, so the page couldn't be scrolled there. It zooms once the canvas has focus, or with Ctrl or ⌘ held, as an
	// embedded map does; otherwise the page scrolls.
	test( 'the wheel scrolls the page over the view until the view has focus', async ( {
		page,
		isMobile,
	} ) => {
		test.skip( isMobile, 'A phone has no wheel; a pinch zooms.' );
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await open( page );
		const canvas = page.locator( '.cbuild-3d__canvas' );
		await canvas.evaluate( ( shown ) =>
			shown.scrollIntoView( { block: 'center' } )
		);
		const distance = async () => {
			await still( page );
			const [ x, y, z, tx, ty, tz ] = ( await probe( page ) )!.camera;
			return Math.hypot( x! - tx!, y! - ty!, z! - tz! );
		};
		const box = ( await canvas.boundingBox() )!;
		await page.mouse.move( box.x + box.width / 2, box.y + box.height / 2 );
		const before = await distance();
		const top = await page.evaluate( () => window.scrollY );
		await page.mouse.wheel( 0, 300 );
		await expect
			.poll( () => page.evaluate( () => window.scrollY ), {
				message: 'unfocused: the page scrolls',
			} )
			.toBeGreaterThan( top );
		expect( await distance(), 'unfocused: no zoom' ).toBeCloseTo(
			before,
			0
		);

		await canvas.focus();
		await canvas.evaluate( ( shown ) =>
			shown.scrollIntoView( { block: 'center' } )
		);
		const box2 = ( await canvas.boundingBox() )!;
		await page.mouse.move(
			box2.x + box2.width / 2,
			box2.y + box2.height / 2
		);
		const held = await page.evaluate( () => window.scrollY );
		const focused = await distance();
		await page.mouse.wheel( 0, 300 );
		await expect
			.poll( distance, { message: 'focused: the wheel zooms' } )
			.toBeGreaterThan( focused + 1 );
		expect(
			await page.evaluate( () => window.scrollY ),
			'focused: the page stays'
		).toBe( held );
	} );

	// The options audit's T2 (D-660): the kit's place, at once, where the place's button sends the camera; the build's
	// three-quarters from the underside where the kit names none, as before.
	for ( const [ place, button, page ] of [
		[ 'the build', 'Reset view', 'page' ],
		[ 'the close-up', 'Close up', 'graphic' ],
		[ 'the top', 'Top', 'quiet' ],
	] as const ) {
		test( `opens on ${ place } where the kit says so, as ${ button } sends it`, async ( {
			page: browser,
		} ) => {
			await browser.emulateMedia( { reducedMotion: 'reduce' } );
			await browser.goto( build( fixture().three[ page ] ) );
			test.skip(
				! ( await drawsWebGL( browser ) ),
				'This browser has no WebGL 2 here; the fallback tests cover it.'
			);
			await browser.getByRole( 'button', { name: 'View in 3D' } ).click();
			const places = browser.getByRole( 'group', {
				name: 'Views of the board',
			} );
			await expect( places ).toBeVisible();
			await still( browser );
			const opened = ( await probe( browser ) )!.camera;
			// From the -z side, the nose on the screen's left, at every place (F43, D-583).
			expect( opened[ 2 ]! - opened[ 5 ]! ).toBeLessThan( 0 );
			// The top and the close-up from above the board (D-2136), the build from under it.
			if ( 'Reset view' !== button ) {
				expect( opened[ 1 ]! - opened[ 4 ]! ).toBeGreaterThan( 0 );
			} else {
				expect( opened[ 1 ]! - opened[ 4 ]! ).toBeLessThan( 0 );
			}
			// Elsewhere first, so the button's move is one the probe sees.
			await places
				.getByRole( 'button', {
					name: 'Reset view' === button ? 'Side' : 'Reset view',
					exact: true,
				} )
				.click();
			await still( browser );
			await places
				.getByRole( 'button', { name: button, exact: true } )
				.click();
			await still( browser );
			const sent = ( await probe( browser ) )!.camera;
			expect(
				sent.map( ( one, at ) => Math.round( one - opened[ at ]! ) )
			).toEqual( [ 0, 0, 0, 0, 0, 0 ] );
		} );
	}

	test( 'on a touch screen a vertical swipe scrolls the page', async ( {
		page,
	} ) => {
		await open( page );
		expect(
			await page
				.locator( '.cbuild-3d__canvas' )
				.evaluate( ( shown ) => getComputedStyle( shown ).touchAction )
		).toBe( 'pan-y' );
	} );

	// The spec reviewer's M14 review, S7: a real swipe, where a phone's touch can be synthesised (Chromium's). It found
	// the camera turning by the swipe's first moves, before the browser takes the pan (F14).
	test( 'on a touch screen a vertical swipe over the canvas scrolls the page and leaves the camera', async ( {
		page,
	} ) => {
		await open( page );
		const canvas = page.locator( '.cbuild-3d__canvas' );
		test.skip(
			! test.info().project.use.hasTouch ||
				'chromium' !== page.context().browser()?.browserType().name(),
			'A touch swipe is synthesised through Chromium’s protocol, on a touch screen.'
		);
		// A control first: the same swipe over the page's heading. Linux's headless Chromium, CI's, scrolls no page with a
		// synthesised touch swipe, over the canvas or not, so there the test has nothing to show (#173, D-540).
		const swipes = await page.context().newCDPSession( page );
		await page.evaluate( () => window.scrollTo( 0, 0 ) );
		const heading = ( await page.locator( 'h1' ).first().boundingBox() )!;
		await swipes.send( 'Input.synthesizeScrollGesture', {
			x: Math.round( heading.x + 20 ),
			y: Math.round( heading.y + heading.height / 2 ),
			xDistance: 0,
			yDistance: -120,
			gestureSourceType: 'touch',
			speed: 600,
		} );
		const scrolled = await page
			.waitForFunction( () => window.scrollY >= 40, undefined, {
				timeout: 2000,
			} )
			.then( () => true )
			.catch( () => false );
		test.skip(
			! scrolled,
			'This browser’s synthesised touch swipe scrolls no page, over the canvas or not.'
		);
		await canvas.evaluate( ( shown ) =>
			shown.scrollIntoView( { block: 'center' } )
		);
		await still( page );
		const box = ( await canvas.boundingBox() )!;
		const shown = ( await probe( page ) )!;
		const from = await page.evaluate( () => window.scrollY );
		const session = await page.context().newCDPSession( page );
		await session.send( 'Input.synthesizeScrollGesture', {
			x: Math.round( box.x + box.width / 2 ),
			y: Math.round( box.y + box.height / 2 ),
			xDistance: 0,
			yDistance: -120,
			gestureSourceType: 'touch',
			speed: 600,
		} );
		await expect
			.poll( () => page.evaluate( () => window.scrollY ) )
			.toBeGreaterThan( from + 40 );
		// The camera did not turn: its place and the point it turns about are where they were, to a hundredth of a
		// millimetre, and the board has not moved. Read from the probe, not the pixels, which a late frame changes.
		await still( page );
		const now = ( await probe( page ) )!;
		expect( now.camera ).toHaveLength( 6 );
		now.camera.forEach( ( at, axis ) =>
			expect( at, `the camera's ${ axis }` ).toBeCloseTo(
				shown.camera[ axis ]!,
				2
			)
		);
		expect( now.board ).toEqual( shown.board );
	} );
} );
