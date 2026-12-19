/**
 * The builder on the fixture's kit: the thumbnails in the review (#132).
 */
import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { now as pageNow } from './support/held';
import {
	shiftsOf,
	movedSaid,
	recordShifts,
	shiftTotal,
} from './support/shifts';
import { test, expect, Page, type Locator, SITE } from './support/test';
import { id, linkTo } from './support/builder';

/**
 * #132 (D-403): each row of the review shows its part's thumbnail, the picture and rendition its card shows, so a part
 * already seen loads nothing new. The thumbnail is decorative, its name beside it, and its place, a 3rem square, is
 * kept on a row with no picture, so nothing moves. A part another plugin flags, as Mature Content flags one, blurs
 * there too (spec: "A flagged part blurs on its card in a step, in the parts picture and in the review").
 */
test.describe( 'Thumbnails in the review (#132)', () => {
	// The 1 in bolts have no photo and no layer image: their row has no picture.
	const picks = fullBuild( {
		wheels: 'builder-test-wheels-52',
		hardware: 'builder-test-bolts-1',
	} );
	const row = ( page: Page, slot: string ) =>
		page.locator( '.cbuild-review__items > li' ).filter( {
			has: page.locator( '.cbuild-review__slot', { hasText: slot } ),
		} );
	const loaded = ( photo: Locator ) =>
		photo.evaluate(
			( img: HTMLImageElement ) => img.complete && img.naturalWidth > 0
		);
	// What the server gives a picture: its file, its renditions and their sizes. Which rendition shows is the browser's
	// choice, which the HTML standard leaves to it and which can differ under load (#181): the row is held to the
	// card's markup, and to showing one of the card's own files.
	const markup = ( photo: Locator ) =>
		photo.evaluate( ( img: HTMLImageElement ) => ( {
			src: img.getAttribute( 'src' ),
			srcset: img.getAttribute( 'srcset' ),
			sizes: img.getAttribute( 'sizes' ),
		} ) );
	const files = ( srcset: string | null, src: string | null ) =>
		[
			src,
			...( srcset ?? '' )
				.split( ',' )
				.map( ( one ) => one.trim().split( /\s+/ )[ 0 ] ),
		]
			.filter( ( one ): one is string => !! one )
			.map( ( one ) => new URL( one, 'http://localhost' ).pathname );
	// The picture the chosen card shows on a step.
	const chosen = async ( page: Page, step: string ) => {
		await page.goto( linkTo( { ...picks, step } ) );
		const photo = page
			.locator( '.cbuild-card--chosen .cbuild-card__photo' )
			.first();
		await expect( photo ).toBeVisible();
		await expect.poll( () => loaded( photo ) ).toBe( true );
		return markup( photo );
	};

	test( "shows each part's card picture on its row, and keeps the place on a row with none", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Measured by a script in the page; the review is the server’s, the same without one.'
		);
		const deck = await chosen( page, 'deck' );
		const trucks = await chosen( page, 'trucks' );

		await page.goto( linkTo( { ...picks, step: 'review' } ) );
		const rows = page.locator( '.cbuild-review__items > li' );
		await expect( rows.first() ).toBeVisible();
		const thumbs = rows.locator( '.cbuild-review__photo' );
		await expect( thumbs ).toHaveCount( await rows.count() );
		for ( const thumb of await thumbs.all() ) {
			await expect(
				thumb,
				'decorative: the name is beside it'
			).toHaveAttribute( 'alt', '' );
		}

		for ( const [ slot, card ] of [
			[ 'Deck', deck ],
			[ 'Trucks', trucks ],
		] as const ) {
			const photo = row( page, slot ).locator( '.cbuild-review__photo' );
			await expect( photo ).toBeVisible();
			await expect.poll( () => loaded( photo ) ).toBe( true );
			expect(
				await markup( photo ),
				`the ${ slot }' card's picture, its renditions and sizes`
			).toEqual( card );
			const shown = await photo.evaluate(
				( img: HTMLImageElement ) => new URL( img.currentSrc ).pathname
			);
			expect(
				files( card.srcset, card.src ),
				`the ${ slot }' row shows one of its card's files`
			).toContain( shown );
		}
		await expect(
			row( page, 'Hardware' ).locator( '.cbuild-review__photo' ),
			'the bolts have no picture'
		).toBeHidden();

		// Every row's place is the same 3rem square, a picture in it or not.
		const boxes = await rows.evaluateAll( ( items ) => {
			const rem = parseFloat(
				getComputedStyle( document.documentElement ).fontSize
			);
			return items.map( ( item ) => {
				const box = item
					.querySelector( '.cbuild-review__thumb' )
					?.getBoundingClientRect();
				return [
					Math.round( ( ( box?.width ?? 0 ) / rem ) * 100 ) / 100,
					Math.round( ( ( box?.height ?? 0 ) / rem ) * 100 ) / 100,
				];
			} );
		} );
		expect( boxes ).toEqual( boxes.map( () => [ 3, 3 ] ) );
		await axe( page, 'the review with its thumbnails', '.cbuild-review' );
	} );

	// Every file held back until the review is in view, so its rows are laid out before any thumbnail comes, as the
	// cards' pictures are tested (#131): the list keeps its height as each loads, and in Chromium, which reports layout
	// shifts, nothing in the review moves.
	test( 'moves nothing as the thumbnails load', async ( {
		page,
		browserName,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Each picture is waited for by a script in the page; the layout is the stylesheet’s, the same without one.'
		);
		let release = (): void => undefined;
		const gate = new Promise< void >( ( resolve ) => {
			release = resolve;
		} );
		await page.route(
			/\/wp-content\/uploads\/.*\.(png|jpe?g|webp)$/,
			async ( route ) => {
				await gate;
				await route.continue();
			}
		);
		// The review's own shifts (support/shifts.ts, D-3434): a theme's header settling as its font arrives is the
		// theme's.
		await page.addInitScript( recordShifts, [ '.cbuild-review' ] );
		// The page's own pictures are held too, so its load event waits on the gate: the builder's ready mark instead.
		await page.goto( linkTo( { ...picks, step: 'review' } ), {
			waitUntil: 'domcontentloaded',
		} );
		await page.waitForSelector( '.cbuild[data-ready]' );
		const items = page.locator( '.cbuild-review__items' );
		await expect( items ).toBeVisible();
		await items.evaluate( ( list ) =>
			list.scrollIntoView( { block: 'start' } )
		);
		const height = async () =>
			items.evaluate( ( list ) => list.getBoundingClientRect().height );
		// The fonts that are loading, not document.fonts.ready: WebKit holds that until the page's load event, which waits
		// on the gate.
		await page.evaluate( () =>
			Promise.all(
				[ ...document.fonts ]
					.filter( ( font ) => 'loading' === font.status )
					.map( ( font ) => font.loaded )
			)
		);
		const before = await height();
		// From the gate's release on, once the fonts are in: the theme's font arriving reflows the review's own words
		// too, before any thumbnail could load (D-424).
		const from = await pageNow( page );
		release();
		const photos = page.locator( '.cbuild-review__photo:not([hidden])' );
		const count = await photos.count();
		expect( count, 'thumbnails to load' ).toBeGreaterThan( 0 );
		for ( let at = 0; at < count; at++ ) {
			const photo = photos.nth( at );
			await photo.evaluate( ( image ) =>
				image.scrollIntoView( { block: 'center' } )
			);
			await expect
				.poll( () =>
					photo.evaluate(
						( image ) =>
							( image as HTMLImageElement ).complete &&
							( image as HTMLImageElement ).naturalWidth > 0
					)
				)
				.toBe( true );
		}
		// Two frames for the last picture's paint, and its shift if it made one.
		await page.evaluate(
			() =>
				new Promise( ( resolve ) =>
					requestAnimationFrame( () =>
						requestAnimationFrame( resolve )
					)
				)
		);
		expect( await height(), 'the list as tall as before' ).toBeCloseTo(
			before,
			1
		);
		if ( 'chromium' === browserName ) {
			const ours = await shiftsOf( page, {
				since: from,
				within: '.cbuild-review',
			} );
			expect( shiftTotal( ours ), movedSaid( ours ) ).toBe( 0 );
		}
	} );

	// tests/e2e/mu-plugins/cbuild-e2e-flag.php flags the deck by cbuild_part_classes and blurs what it reaches, either
	// way Mature Content does: as a whole (`mcw-mature`), every picture of it; or in its layer image alone
	// (`mcw-mature-layer`), the pictures marked drawn and the board, its photo left sharp (D-398). The 8.0 in deck's
	// row shows its layer image, as its card does; the 8.25 in deck has none, so its row shows its photo.
	for ( const [ flag, cookie ] of [
		[ 'as a whole', 'cbuild_e2e_flag' ],
		[ 'in its layer image alone', 'cbuild_e2e_flag_layer' ],
	] as const ) {
		test( `blurs a flagged part's thumbnail, as Mature Content blurs a deck flagged ${ flag }`, async ( {
			page,
			context,
			baseURL,
		} ) => {
			const layer = 'cbuild_e2e_flag_layer' === cookie;
			const photo = ( slot: string ) =>
				row( page, slot ).locator( '.cbuild-review__photo' );
			const filter = ( slot: string ) =>
				photo( slot ).evaluate(
					( img ) => getComputedStyle( img ).filter
				);
			for ( const [ deck, drawn ] of [
				[ id( 'builder-test-deck-8-0' ), true ],
				[ id( 'builder-test-deck-8-25' ), false ],
			] as const ) {
				await context.clearCookies( { name: cookie } );
				await context.addCookies( [
					{
						name: cookie,
						value: String( deck ),
						url: baseURL || SITE,
					},
				] );
				await page.goto( linkTo( { ...picks, deck, step: 'review' } ) );
				await expect( photo( 'Deck' ) ).toBeVisible();
				await expect( photo( 'Deck' ) ).toHaveClass(
					layer
						? /(^| )cbuild-e2e-flagged-layer( |$)/
						: /(^| )cbuild-e2e-flagged( |$)/
				);
				if ( drawn ) {
					await expect(
						photo( 'Deck' ),
						'its layer image, marked as its card is'
					).toHaveClass( /(^| )cbuild-review__photo--drawn( |$)/ );
				} else {
					await expect(
						photo( 'Deck' ),
						'its photo'
					).not.toHaveClass( /cbuild-review__photo--drawn/ );
				}
				if ( drawn || ! layer ) {
					expect(
						await filter( 'Deck' ),
						drawn
							? 'the flagged layer image'
							: 'the deck flagged whole'
					).toMatch( /^blur\(/ );
				} else {
					expect(
						await filter( 'Deck' ),
						'a photo stays sharp when only the layer image is flagged'
					).toBe( 'none' );
				}
				expect(
					await filter( 'Trucks' ),
					'the trucks, not flagged'
				).toBe( 'none' );
			}
		} );
	}
} );
