import { frames, probe, still } from './support/probe';
import { answerDrawn } from './support/state';
import {
	build,
	fixture,
	midpoint,
	open,
	painted,
	pixels,
	place,
	scene,
	viewTests,
} from './support/three-d';
import type { Pixels } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import { expect, test, SITE } from './support/test';

/**
 * The 3D view (milestone 14), how the board looks in it: the parts' textures, from another host, transparent or
 * missing; the graphic and the grip the right way round; the ground, the maple and the corners a theme sets; and a
 * plugin's class and veil on the canvas. The shared ground is tests/e2e/support/three-d.ts.
 */

test.describe( '3D view (milestone 14)', () => {
	viewTests();

	// F1: a texture whose image fails leaves its part in the part's colour, never black.
	// F54 (#193, Cowork's review of 1.4.0; D-592): an image CDN puts the uploads on its own host. The view loads a
	// texture there as an anonymous cross-origin image: drawn where the host allows it (CORS), and the part's colour,
	// with no error, where it does not. Allowed, a route answers it; refused, the lane's integration site, another
	// origin, serves the fixture with no CORS header, since Playwright adds one to any CORS request a route fulfils.
	for ( const allowed of [ true, false ] ) {
		test( `a texture on another host is drawn ${
			allowed
				? 'where the host allows it'
				: 'in its colour where the host refuses it'
		}`, async ( { page, context } ) => {
			await scene( context, 'cdn' );
			const elsewhere = `http://localhost:${
				process.env.CBUILD_TESTS_PORT ?? '8899'
			}/wp-content/plugins/creative-skateboard-builder/tests/e2e/fixtures/layers/grip-sheet-printed.png`;
			if ( ! allowed ) {
				await context.addCookies( [
					{ name: 'cbuild_e2e_cdn', value: elsewhere, url: SITE },
				] );
			}
			// A graphic of one blue, so the underside reads blue where it is drawn and maple where it is not.
			await page.goto( SITE );
			const blue = await painted( page, 40, 160, [
				[ '#1040e0', 0, 0, 40, 160 ],
			] );
			const asked: ( string | null )[] = [];
			page.on( 'request', ( request ) => {
				if ( request.url() === elsewhere ) {
					asked.push( request.headers().origin ?? null );
				}
			} );
			await page.route( 'https://cdn.cbuild.test/**', ( route ) => {
				asked.push( route.request().headers().origin ?? null );
				return route.fulfill( {
					status: 200,
					contentType: 'image/png',
					headers: allowed
						? { 'Access-Control-Allow-Origin': '*' }
						: {},
					body: Buffer.from( blue, 'base64' ),
				} );
			} );
			const failed: string[] = [];
			page.on( 'pageerror', ( error ) => failed.push( error.message ) );
			await open( page );
			await place( page, 'Underside' );
			await expect
				.poll( () => asked.length, {
					message: 'the texture is asked for',
				} )
				.toBeGreaterThan( 0 );
			// Asked for as a CORS request, which sends the page's origin.
			expect( asked[ 0 ], 'a CORS request' ).toBe(
				new URL( SITE ).origin
			);
			const [ r, , b ] = await midpoint( page );
			if ( allowed ) {
				// The graphic's blue, between the trucks.
				expect( b!, 'the graphic, drawn' ).toBeGreaterThan( r! + 60 );
			} else {
				// The maple (#dcbf8f), as with no texture.
				expect( r!, 'the maple' ).toBeGreaterThan( b! );
			}
			expect( failed, 'no error' ).toEqual( [] );
			await expect(
				page.locator( '.cbuild-3d__failed' ),
				'the view stays open'
			).toBeHidden();
		} );
	}

	// F46 (#185, Cowork's review of 1.4.0; D-588): a layer image's transparent ground drew in the colour its pixels
	// store, near black, as slivers inside the deck's edge. Each image is drawn over its part's colour, so a wholly
	// transparent graphic shows the maple.
	test( 'a texture’s transparent pixels show the part’s colour beneath them', async ( {
		page,
		context,
	} ) => {
		await scene( context, 'pinned' );
		// Nothing drawn: every pixel transparent, each storing black.
		const clear = await painted( page, 40, 160, [] );
		await page.route(
			( url ) => /\/fixtures\/layers\/deck-/.test( url.pathname ),
			( route ) =>
				route.fulfill( {
					contentType: 'image/png',
					body: Buffer.from( clear, 'base64' ),
				} )
		);
		await open( page );
		await place( page, 'Underside' );
		// The middle of the underside, between the trucks: the maple (#dcbf8f), lit, as with no texture at all.
		const [ r, g, b ] = await midpoint( page );
		expect( r! + g! + b!, 'not the stored black' ).toBeGreaterThan(
			3 * 110
		);
		expect( r!, 'the maple’s warmth' ).toBeGreaterThan( b! );
	} );

	test( 'a texture that fails to load leaves the part in its colour', async ( {
		page,
		context,
	} ) => {
		// The visual tests' board, whose textures are the fixture's own files, and each of them not found.
		await scene( context, 'pinned' );
		await page.route( '**/tests/e2e/fixtures/layers/**', ( route ) =>
			route.fulfill( { status: 404, body: '' } )
		);
		await open( page );
		await place( page, 'Underside' );
		// The middle of the underside, between the trucks: the deck's bottom, in maple (#dcbf8f), lit.
		const [ r, g, b ] = await midpoint( page );
		expect( r! + g! + b! ).toBeGreaterThan( 3 * 110 );
		expect( r! ).toBeGreaterThan( b! );
	} );

	// F43 (#182, Cowork's review of 1.4.0; D-568, D-583): the graphic and the grip drew mirrored, and every gate held the
	// mirror, since the shape test checked one face against the other and the baselines were made from it. Read from
	// the pixels, with a texture no turn can confuse with its mirror: a red bar down the image's left edge and a blue band
	// across its top, the nose. The flat board on a phone is the image turned a quarter to the left (`rotate: -90deg`):
	// its nose on the left and its left edge at the foot. Top and Underside show it the same way.
	test( 'shows the graphic and the grip the right way round, with the nose where the flat board has it (F43)', async ( {
		page,
		context,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await scene( context, 'pinned' );
		const art = await painted( page, 200, 800, [
			[ '#ffffff', 0, 0, 200, 800 ],
			[ '#ff0000', 0, 0, 50, 800 ],
			[ '#0000ff', 50, 0, 150, 160 ],
		] );
		await page.route(
			( url ) =>
				/\/fixtures\/layers\/(deck-|grip-sheet-)/.test( url.pathname ),
			( route ) =>
				route.fulfill( {
					contentType: 'image/png',
					body: Buffer.from( art, 'base64' ),
				} )
		);
		await open( page );
		// Where the bar and the band fall, against the board's middle: the band's left of it is the nose on the left,
		// and the bar below it is the image's left edge at the foot, as a quarter turn left puts it and a mirror can't.
		const read = async () => {
			const shot = await pixels( page );
			return page.evaluate( async ( png ) => {
				const image = await ( window as Pixels ).cbuildPixels!( png );
				const { data } = image;
				const corner = ( image.width - 1 ) * 4;
				const ground = [ 0, 1, 2 ].map( ( c ) => data[ corner + c ]! );
				const box = [ image.width, image.height, -1, -1 ];
				const sums = { red: [ 0, 0, 0 ], blue: [ 0, 0, 0 ] };
				for ( let y = 0; y < image.height; y++ ) {
					for ( let x = 0; x < image.width; x++ ) {
						const i = ( y * image.width + x ) * 4;
						const [ r, g, b ] = [
							data[ i ]!,
							data[ i + 1 ]!,
							data[ i + 2 ]!,
						];
						if (
							Math.abs( r - ground[ 0 ]! ) +
								Math.abs( g - ground[ 1 ]! ) +
								Math.abs( b - ground[ 2 ]! ) >
							24
						) {
							box[ 0 ] = Math.min( box[ 0 ]!, x );
							box[ 1 ] = Math.min( box[ 1 ]!, y );
							box[ 2 ] = Math.max( box[ 2 ]!, x );
							box[ 3 ] = Math.max( box[ 3 ]!, y );
						}
						let colour: number[] | null = null;
						if ( r > 100 && r > 2 * g && r > 2 * b ) {
							colour = sums.red;
						} else if ( b > 100 && b > 2 * r && b > 1.5 * g ) {
							colour = sums.blue;
						}
						if ( colour ) {
							colour[ 0 ]! += x;
							colour[ 1 ]! += y;
							colour[ 2 ]! += 1;
						}
					}
				}
				const middle = [
					( box[ 0 ]! + box[ 2 ]! ) / 2,
					( box[ 1 ]! + box[ 3 ]! ) / 2,
				];
				const from = ( [ x, y, n ]: number[] ) =>
					n! > 0
						? [ x! / n! - middle[ 0 ]!, y! / n! - middle[ 1 ]! ]
						: null;
				return { bar: from( sums.red ), band: from( sums.blue ) };
			}, shot );
		};
		const places = page.getByRole( 'group', {
			name: 'Views of the board',
		} );
		for ( const [ name, what ] of [
			[ 'Top', 'the grip' ],
			[ 'Underside', 'the graphic' ],
		] as const ) {
			await places.getByRole( 'button', { name, exact: true } ).click();
			const { bar, band } = await read();
			expect(
				band,
				`${ name }: ${ what }'s band is drawn`
			).not.toBeNull();
			expect( bar, `${ name }: ${ what }'s bar is drawn` ).not.toBeNull();
			expect(
				band![ 0 ],
				`${ name }: the nose on the left, as on the flat board`
			).toBeLessThan( 0 );
			expect(
				bar![ 1 ],
				`${ name }: ${ what }'s left edge at the foot, not mirrored to the top`
			).toBeGreaterThan( 0 );
		}
	} );

	test( 'its ground is the builder’s, and a theme’s own where it sets one', async ( {
		page,
	} ) => {
		await open( page );
		const read = () =>
			page.evaluate( () => {
				const frame = document.querySelector( '.cbuild-3d__frame' )!;
				const canvas =
					document.querySelector< HTMLCanvasElement >(
						'.cbuild-3d__canvas'
					)!;
				const sample = document.createElement( 'span' );
				sample.style.background = 'var(--cbuild-ground)';
				frame.append( sample );
				const ground = getComputedStyle( sample ).backgroundColor;
				sample.remove();
				return {
					frame: getComputedStyle( frame ).backgroundColor,
					ground,
					canvas: getComputedStyle( canvas ).backgroundColor,
					// The renderer's own context: a canvas gives back the context it already has.
					alpha: (
						canvas.getContext( 'webgl2' ) as WebGL2RenderingContext
					 ).getContextAttributes()?.alpha,
				};
			} );
		const shown = await read();
		expect( shown.ground ).not.toBe( 'rgba(0, 0, 0, 0)' );
		expect( shown.frame ).toBe( shown.ground );
		expect( shown.canvas ).toBe( 'rgba(0, 0, 0, 0)' );
		expect( shown.alpha ).toBe( true );
		await page
			.locator( '.cbuild' )
			.evaluate( ( root: HTMLElement ) =>
				root.style.setProperty(
					'--cbuild-3d-ground',
					'rgb(10, 20, 30)'
				)
			);
		expect( ( await read() ).frame ).toBe( 'rgb(10, 20, 30)' );
	} );

	// The options audit's L3 (D-601): a shop's `--cbuild-maple` is the flat board's top and the 3D deck's, so the two
	// pictures agree for a stained or black-ply deck.
	test( 'a shop’s maple colours the flat board’s top and the 3D deck alike', async ( {
		page,
	} ) => {
		await page.goto( build( fixture().three.page ) );
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the fallback tests cover it.'
		);
		await page.addStyleTag( {
			content: '.cbuild { --cbuild-maple: rgb(10, 20, 30); }',
		} );
		expect(
			await page.evaluate( () => {
				const top = document.createElement( 'div' );
				top.className = 'cbuild-board cbuild-board--top';
				const layer = document.createElement( 'div' );
				layer.className = 'cbuild-board__layer--deck';
				top.append( layer );
				document.querySelector( '.cbuild' )!.append( top );
				const colour = getComputedStyle( layer ).backgroundColor;
				top.remove();
				return colour;
			} ),
			'the flat board’s top'
		).toBe( 'rgb(10, 20, 30)' );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		await still( page );
		expect( ( await probe( page ) )?.maple, 'the 3D deck' ).toBe(
			'#0a141e'
		);
	} );

	// The options audit's L6 (D-603): the frame's corner follows the builder's radius, at half of it, which is the
	// 0.25rem it had at the default.
	test( 'the frame and canvas round their corners at half the builder’s radius', async ( {
		page,
	} ) => {
		await open( page );
		const corners = () =>
			page.evaluate( () =>
				[ '.cbuild-3d__frame', '.cbuild-3d__canvas' ].map(
					( at ) =>
						getComputedStyle( document.querySelector( at )! )
							.borderTopLeftRadius
				)
			);
		expect( await corners(), 'at the default' ).toEqual( [ '4px', '4px' ] );
		await page.addStyleTag( {
			content: '.cbuild { --cbuild-radius: 2rem; }',
		} );
		expect( await corners(), 'a theme’s radius' ).toEqual( [
			'16px',
			'16px',
		] );
	} );

	// F45 (#184, Cowork's review of 1.4.0; D-584): the view draws the grip's layer image on the deck's top and the
	// wheels', so a plugin's class for either reaches the canvas, as the deck's does; before, only the deck's did, and a
	// flagged grip drew sharp in the view while the flat board blurred it.
	test( 'a plugin’s class for the grip or the wheels reaches the canvas, as the deck’s does', async ( {
		page,
		context,
	} ) => {
		const { parts } = fixture();
		for ( const [ slot, sku ] of [
			[ 'grip', 'builder-test-grip' ],
			[ 'wheels', 'builder-test-wheels-52' ],
		] as const ) {
			await context.clearCookies( { name: 'cbuild_e2e_veil' } );
			await context.addCookies( [
				{
					name: 'cbuild_e2e_veil',
					value: String( parts[ sku ] ),
					url: SITE,
				},
			] );
			const url = new URL( build( fixture().three.page ) );
			url.searchParams.set(
				'cbuild[grip]',
				String( parts[ 'builder-test-grip' ] )
			);
			await page.goto( url.toString() );
			await expect(
				page.locator( '.cbuild-3d__canvas' ),
				`the ${ slot }'s class on the canvas`
			).toHaveClass( /(^| )is-flagged( |$)/ );
		}
	} );

	// D-468: a plugin blurs the view by class, the deck's from cbuild_part_classes, and puts its veil in the frame,
	// which the view never replaces: the veil stays through a part's change, a step's and a close and reopen.
	test( 'a plugin’s class stays on the canvas and its veil in the frame through every change', async ( {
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
		await open( page );
		const canvas = page.locator( '.cbuild-3d__canvas' );
		const veil = page.locator( '.cbuild-3d__frame > .cbuild-e2e-veil' );
		const marked = () =>
			page
				.locator( '.cbuild-3d__frame' )
				.evaluate( ( frame ) =>
					frame.setAttribute( 'data-e2e-frame', 'kept' )
				);
		await marked();
		const kept = async ( when: string ) => {
			await expect( canvas, when ).toHaveClass( /(^| )is-flagged( |$)/ );
			await expect( canvas, when ).toHaveClass( /cbuild-3d__canvas/ );
			await expect( veil, when ).toHaveCount( 1 );
			await expect(
				page.locator( '.cbuild-3d__frame[data-e2e-frame="kept"]' ),
				when
			).toHaveCount( 1 );
			expect(
				await page
					.locator( '.cbuild-3d__frame' )
					.evaluate(
						( frame ) => getComputedStyle( frame ).position
					),
				when
			).toBe( 'relative' );
		};
		await kept( 'open' );
		// A redraw: the camera moved, from a button the veil must not cover.
		const before = await frames( page );
		await page
			.getByRole( 'group', { name: 'Views of the board' } )
			.getByRole( 'button', { name: 'Top', exact: true } )
			.click();
		await expect.poll( () => frames( page ) ).toBeGreaterThan( before );
		await kept( 'after a redraw' );
		await answerDrawn( page, () =>
			page
				.getByRole( 'radio', { name: 'Choose Builder test wheels 54' } )
				.check()
		);
		await kept( 'after a part change' );
		await page.getByRole( 'button', { name: /^Next/ } ).click();
		await expect( page.locator( '#cbuild-heading' ) ).toHaveText(
			/bearings/i
		);
		await kept( 'after a step change' );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeHidden();
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( page.locator( '.cbuild-3d__stage' ) ).toBeVisible();
		await kept( 'closed and opened again' );
		// The plugin's reveal lifts its blur, by its own class on the page's root.
		expect(
			await canvas.evaluate(
				( shown ) => getComputedStyle( shown ).filter
			)
		).toContain( 'blur' );
		await page.getByRole( 'button', { name: 'Show', exact: true } ).click();
		expect(
			await canvas.evaluate(
				( shown ) => getComputedStyle( shown ).filter
			)
		).toBe( 'none' );
	} );
} );
