/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers a graphic: the editor under a theme's rules, on a phone and a desktop.
 */
import { withLook } from './support/look';
import path from 'node:path';
import { expect, expectedFailures, test, Page } from './support/test';
import {
	IMAGE,
	Placed,
	REFUSED,
	adjust,
	axeInView,
	choose,
	clearUploads,
	deckStep,
	editorHooks,
	fixture,
	upload,
} from './support/graphic-editor';

clearUploads();

/** A file that is no image, which the server refuses. */
const DOCUMENT = path.join( path.dirname( IMAGE ), 'document.pdf' );

/**
 * The deck step on a theme, the fixture's image uploaded if none is, and filled to the edges (#321, D-2946; the
 * walkthrough's N3, D-3130). Kadence and Storefront size every image, `img{height:auto;max-width:100%}`.
 *
 * @param page  The page.
 * @param theme The theme, by the `cbuild_e2e_theme` cookie.
 */
async function filledOn( page: Page, theme: string ) {
	await withLook( page.context(), { theme } );
	await page.goto( deckStep() );
	if (
		! ( await page
			.locator( '.cbuild-graphic .cbuild-graphic__deck' )
			.isVisible() )
	) {
		await upload( page );
	}
	await adjust( page );
	await page
		.getByRole( 'button', {
			name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
		} )
		.click();
}

/**
 * Each image the selector finds, as laid out, against the box its percentages are of, its parent's, in the used sizes
 * the browser lays out, which are fractional: a rounded box's width times a share past 1 would be off by more than a
 * pixel.
 *
 * @param page     The page.
 * @param selector The images.
 */
const drawnBoxes = ( page: Page, selector: string ): Promise< Placed[] > =>
	page.evaluate(
		( images ) =>
			[ ...document.querySelectorAll< HTMLElement >( images ) ].map(
				( image ) => {
					const used = getComputedStyle( image );
					const box = getComputedStyle( image.parentElement! );
					const share = ( name: string ) =>
						parseFloat( image.style.getPropertyValue( name ) ) /
						100;
					const wide = parseFloat( box.width );
					const tall = parseFloat( box.height );
					return {
						name: image.className,
						width: parseFloat( used.width ),
						height: parseFloat( used.height ),
						left: parseFloat( used.left ),
						top: parseFloat( used.top ),
						given: {
							width: wide * share( '--cbuild-layer-width' ),
							height: tall * share( '--cbuild-layer-height' ),
							left: wide * share( '--cbuild-layer-x' ),
							top: tall * share( '--cbuild-layer-y' ),
						},
					};
				}
			),
		selector
	);

/**
 * Each image drawn at the size and place it is given, within 1.5 px.
 *
 * @param drawn The images, as `drawnBoxes()` read them.
 */
function drawnAsGiven( drawn: Placed[] ) {
	for ( const image of drawn ) {
		for ( const side of [ 'width', 'height', 'left', 'top' ] as const ) {
			expect(
				Math.abs( image[ side ] - image.given[ side ] ),
				`${ image.name }'s ${ side }: ${ image[ side ] } drawn, ${ image.given[ side ] } given`
			).toBeLessThanOrEqual( 1.5 );
		}
	}
}

test.describe( 'the graphic editor', () => {
	editorHooks();

	// The 1.9.0 audit's COH-D-4: a theme's rules for a bare heading's margins and a bare list, after every stylesheet,
	// at a class and an element (the hostile theme fixture, D-416), leave the editor's heading and legend unspaced.
	test( "keeps its heading's margins and its legend against a theme's rules for a bare heading and list", async ( {
		page,
		context,
	} ) => {
		await withLook( context, { hostile: '1' } );
		await page.goto( deckStep() );
		await expect( page.locator( 'body.cbuild-e2e-hostile' ) ).toHaveCount(
			1
		);
		const heading = await page
			.locator( '.cbuild-graphic__heading' )
			.evaluate( ( shown ) => {
				const own = getComputedStyle( shown );
				return [ own.marginTop, own.marginBottom ];
			} );
		expect( heading ).toEqual( [ '0px', '0px' ] );
		const legend = await page
			.locator( '.cbuild-graphic__legend' )
			.evaluate( ( shown ) => {
				const own = getComputedStyle( shown );
				return [
					own.marginTop,
					own.marginBottom,
					own.paddingInlineStart,
					own.marginInlineStart,
					own.listStyleType,
				];
			} );
		expect( legend ).toEqual( [ '0px', '0px', '0px', '0px', 'none' ] );
	} );

	// The walkthrough's D-13 (the 1.9.0 audit, D-2266): on a dark theme the file field's words are the builder's, and
	// its button and Upload are drawn as the editor's controls are, the step's chips.
	test( "draws the file field and Upload as the editor's controls, readable on a dark theme", async ( {
		page,
		context,
	}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"The styles are the stylesheet's, the same without the script."
		);
		await withLook( context, { theme: 'kadence', scheme: 'demo-dark' } );
		await page.goto( deckStep() );
		const look = ( shown: Element, part: string | null = null ) => {
			const own = getComputedStyle( shown, part );
			return [
				own.color,
				own.backgroundColor,
				own.borderTopLeftRadius,
				own.minHeight,
				own.fontWeight,
			];
		};
		const chip = await page
			.locator( '.cbuild-chip:not([aria-pressed="true"])' )
			.first()
			.evaluate( look );
		const editor = page.locator( '#cbuild-graphic' );
		expect(
			await editor.locator( '.cbuild-graphic__send' ).evaluate( look )
		).toEqual( chip );
		const file = editor.locator( 'input[type=file]' );
		expect(
			await file.evaluate( ( shown, part ) => {
				const own = getComputedStyle( shown, part );
				return [
					own.color,
					own.backgroundColor,
					own.borderTopLeftRadius,
					own.fontWeight,
				];
			}, '::file-selector-button' )
		).toEqual( [ chip[ 0 ], chip[ 1 ], chip[ 2 ], chip[ 4 ] ] );
		expect(
			await file.evaluate( ( shown ) => getComputedStyle( shown ).color ),
			"the field's own words, as the builder's text"
		).toBe( chip[ 0 ] );
		await axeInView(
			page,
			'the upload form on a dark theme',
			'.cbuild-graphic__upload'
		);
	} );

	// The walkthrough's D-15 (the 1.9.0 audit, D-2266): on Kadence at a phone's width the file field's own width,
	// wider than the screen's column, pushed the editor past the sticky stage's edge, so its words showed beside it.
	// The 1.14.0 rotation's ROT-F-701: the deck sat beside its side, whose least width was 10rem or the whole editor:
	// at 320 px with the text at 200 %, 10rem is 320 px, so the side took the whole width and the deck's column none.
	// Where the two don't fit side by side, the side goes under the deck, which keeps its width (WCAG 1.4.4, 1.4.10).
	test( 'keeps the deck drawn, with the side under it, at 320 px with the text at 200 %', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'The text is doubled by a script; the styles are the same without one.'
		);
		await page.setViewportSize( { width: 320, height: 640 } );
		await page.goto( deckStep() );
		if (
			! ( await page
				.locator( '.cbuild-graphic .cbuild-graphic__deck' )
				.isVisible() )
		) {
			await upload( page );
		}
		const laid = await page.evaluate( async () => {
			const root = document.documentElement;
			const style = document.createElement( 'style' );
			style.textContent = `html { font-size: ${
				2 * parseFloat( getComputedStyle( root ).fontSize )
			}px !important; }`;
			document.head.append( style );
			await new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			);
			const editor = document.querySelector< HTMLElement >(
				'.cbuild-graphic__editor'
			)!;
			const deck = editor
				.querySelector( '.cbuild-graphic__deck' )!
				.getBoundingClientRect();
			const side = editor
				.querySelector( '.cbuild-graphic__side' )!
				.getBoundingClientRect();
			return {
				deck: deck.width,
				under: side.top >= deck.bottom - 1,
				wide: editor.scrollWidth - editor.clientWidth,
			};
		} );
		expect( laid.deck, 'the deck drawn' ).toBeGreaterThan( 40 );
		expect( laid.under, 'the side under the deck' ).toBe( true );
		expect( laid.wide, 'nothing past the editor' ).toBeLessThanOrEqual( 0 );
	} );

	test( "keeps the editor inside the stage's edges on a narrow phone under Kadence", async ( {
		page,
		context,
		javaScriptEnabled,
	} ) => {
		await withLook( context, { theme: 'kadence' } );
		for ( const width of [ 320, 360 ] ) {
			await page.setViewportSize( { width, height: 800 } );
			await page.goto( deckStep() );
			if (
				! ( await page
					.locator( '.cbuild-graphic .cbuild-graphic__deck' )
					.isVisible() )
			) {
				await upload( page, javaScriptEnabled );
			}
			// From 1.13.0 the editor is on the stage itself, in the picture's place (#375, D-3880).
			const past = await page.evaluate( () => {
				const stage = document
					.querySelector( '.cbuild__stage' )
					?.getBoundingClientRect();
				return [ ...document.querySelectorAll( '#cbuild-graphic *' ) ]
					.filter(
						( shown ) =>
							shown.getClientRects().length > 0 &&
							! shown.classList.contains(
								'screen-reader-text'
							) &&
							stage !== undefined &&
							( shown.getBoundingClientRect().right >
								stage.right + 0.5 ||
								shown.getBoundingClientRect().left <
									stage.left - 0.5 )
					)
					.map( ( shown ) => shown.className );
			} );
			expect( past, `at ${ width } px` ).toEqual( [] );
		}
	} );

	// The owner's screenshot of the demo, 12 Dec 2026 (D-2946): Kadence sizes every image, `img{display:block;
	// height:auto;max-width:100%}`, and the sheet's rule for the graphic, in `:where()`, lost to it. A graphic filled
	// to the edges, wider than its box, was drawn as wide as the box and no wider, at the offset of the wider one:
	// small, in the editor's top left corner, while the board beside it showed it whole. The box drawn must be the box
	// the server gave, on a theme that sizes images and on one that doesn't, in the editor and in the proof.
	for ( const theme of [ 'kadence', 'storefront' ] ) {
		test( `draws the graphic at the size and place it is given on ${ theme }, filled to the edges`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				false === javaScriptEnabled,
				'The controls need the script; the no-js test covers the form.'
			);
			await filledOn( page, theme );
			const art = page.locator( '.cbuild-graphic .cbuild-graphic__art' );
			await expect( art ).toHaveAttribute(
				'style',
				/--cbuild-layer-width: ?[1-9]\d{2,}(\.\d+)?%/
			);
			const drawn = await drawnBoxes(
				page,
				'#cbuild-graphic .cbuild-graphic__art, #cbuild-graphic .cbuild-graphic__outside'
			);
			expect( drawn ).toHaveLength( 2 );
			drawnAsGiven( drawn );
		} );

		// The 1.10.0 walkthrough's N3 (D-3130): the board picture beside the editor lost to the same rule. Its graphic
		// layer's image, a share of the deck's box, was drawn no wider than the box and its height dropped, so after Fill
		// to edges it lay outside the box and the deck showed bare wood: on Kadence at 1280 px 161 by 108 at -399 in a
		// box 161 wide. The layer's image must be drawn at the size and place its percentages give against its box.
		test( `draws the board picture's graphic at the size and place it is given on ${ theme }, filled to the edges`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				false === javaScriptEnabled,
				'The controls need the script; the no-js test covers the form.'
			);
			await filledOn( page, theme );
			// The picture holds the stage once the artwork state ends: Next, which waits for the fill to be kept (#375,
			// D-3880, D-3881).
			await page.locator( '.cbuild-bar__next:visible' ).click();
			await expect( page.locator( '.cbuild__stage' ) ).not.toHaveClass(
				/cbuild__stage--artwork/
			);
			const selector =
				'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--graphic > img';
			const layer = page.locator( selector );
			// Filled, the graphic is wider than the deck's box: Fit gave it the box's width, 100%, which no rule clamps.
			await expect
				.poll( () =>
					layer.evaluate( ( image: HTMLElement ) =>
						parseFloat(
							image.style.getPropertyValue(
								'--cbuild-layer-width'
							)
						)
					)
				)
				.toBeGreaterThan( 101 );
			await expect( layer ).toBeVisible();
			const drawn = await drawnBoxes( page, selector );
			expect( drawn ).toHaveLength( 1 );
			drawnAsGiven( drawn );
		} );
	}

	// #287: at 390 px, on a deck with no layer image, whose photo takes the board's place, View in 3D's lower edge sat
	// about 7 px over the photo once the panel was scrolled down to the editor under the stage stuck at the top. The
	// button's box and the picture's place, the photo's at its widest or the drawn board's, must not meet, on either
	// deck, before the scroll or after it.
	test( "keeps View in 3D clear of the deck's photo and of the drawn board on a phone, scrolled or not (#287)", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			( page.viewportSize()?.width ?? 1280 ) >= 640,
			"A phone's stacked stage."
		);
		test.skip(
			false === javaScriptEnabled,
			'View in 3D shows once the store runs.'
		);
		const boxes = () =>
			page.evaluate( () =>
				[
					'.cbuild-3d__open',
					'.cbuild__stage :is(.cbuild-picture--hero .cbuild-picture__item:first-child, .cbuild-picture:not(.cbuild-picture--hero) .cbuild-board)',
				].map( ( selector ) => {
					const r = document
						.querySelector( selector )!
						.getBoundingClientRect();
					return [ r.left, r.top, r.right, r.bottom ];
				} )
			);
		const meet = ( [ a, b ]: number[][] ) =>
			a![ 0 ]! < b![ 2 ]! - 0.5 &&
			b![ 0 ]! < a![ 2 ]! - 0.5 &&
			a![ 1 ]! < b![ 3 ]! - 0.5 &&
			b![ 1 ]! < a![ 3 ]! - 0.5;
		const { graphic, parts } = fixture();
		// The 8.25 in deck has no layer image, so its photo is the picture; the 8.0 in deck is drawn.
		for ( const deck of [
			'builder-test-deck-8-25',
			'builder-test-deck-8-0',
		] ) {
			const url = new URL( graphic.page );
			url.searchParams.set( 'cbuild[deck]', String( parts[ deck ] ) );
			// The trucks step: on the deck step the 8.0 in deck's editor holds the stage, the picture off it (#375,
			// D-3880). The stage sticks at the top here as it did over the editor.
			url.searchParams.set( 'cbuild[step]', 'trucks' );
			for ( const width of [ 320, 390 ] ) {
				await page.setViewportSize( { width, height: 844 } );
				await page.goto( url.toString() );
				await expect(
					page.locator( '.cbuild[data-ready]' )
				).toBeVisible();
				await expect(
					page.locator( '.cbuild-3d__open' )
				).toBeVisible();
				const before = await boxes();
				expect(
					meet( before ),
					`${ deck } at ${ width } px, unscrolled: ${ JSON.stringify( before ) }`
				).toBe( false );
				await page.locator( '.cbuild-bar' ).scrollIntoViewIfNeeded();
				await page.evaluate(
					() =>
						new Promise( ( done ) =>
							requestAnimationFrame( () =>
								requestAnimationFrame( done )
							)
						)
				);
				const after = await boxes();
				expect(
					meet( after ),
					`${ deck } at ${ width } px, scrolled down: ${ JSON.stringify( after ) }`
				).toBe( false );
			}
		}
	} );

	// ALL-G-3 (D-2412): the refusal and the low resolution's words were in the colour of what is wrong, about 3.3:1 on a
	// dark theme. They are the text's colour, with a stripe in that colour at their start.
	for ( const theme of [ 'storefront', 'kadence' ] ) {
		test( `passes axe on ${ theme }, dark, with a resolution too low to print and with a refusal`, async ( {
			page,
			context,
			javaScriptEnabled,
		}, info ) => {
			test.skip(
				false === javaScriptEnabled,
				"axe runs as a script in the page; the colours are the stylesheet's."
			);
			expectedFailures( info, REFUSED );
			await withLook( context, { theme, scheme: 'dark' } );
			await page.goto( deckStep() );
			await upload( page );
			const editor = page.locator( '#cbuild-graphic' );
			await expect(
				editor.locator( '.cbuild-graphic__resolution' )
			).toHaveAttribute( 'data-band', 'low' );
			await editor.evaluate( ( element ) =>
				element.scrollIntoView( { block: 'start' } )
			);
			await axeInView(
				page,
				`the editor's low resolution on ${ theme }, dark`,
				'#cbuild-graphic'
			);
			await choose( page, DOCUMENT, true );
			await expect(
				editor.locator( '.cbuild-graphic__refused' )
			).toBeVisible();
			await axeInView(
				page,
				`the editor's refusal on ${ theme }, dark`,
				'#cbuild-graphic'
			);
		} );
	}

	// #408 (D-4100): the deck the graphic leaves bare was the page's own surface, near black on a dark theme beside "The
	// rest of the deck stays bare maple". It is the proof's maple, whatever the theme, and that is the board picture's
	// usual maple, #dcbf8f (FRT-506, D-4225).
	for ( const look of [
		{ theme: 'twentytwentyfive' },
		{ theme: 'kadence', scheme: 'demo-dark' },
	] ) {
		test( `draws the bare deck in the proof's maple on ${ look.theme }${
			look.scheme ? `, ${ look.scheme }` : ''
		}`, async ( { page, context, javaScriptEnabled } ) => {
			await withLook( context, look );
			await page.goto( deckStep() );
			await upload( page, false !== javaScriptEnabled );
			await expect(
				page.locator( '#cbuild-graphic .cbuild-graphic__bleed' )
			).toHaveCSS( 'background-color', 'rgb(220, 191, 143)' );
		} );
	}
} );
