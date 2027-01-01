/**
 * The board on the builder's stage: a deck with no layer image on the stage (#82).
 */
import { BUILDER_KIT_PAGE } from './support/fixture';
import { withLook } from './support/look';
import { test, expect, SITE } from './support/test';
import { fixture, id, linkTo, heading, pickDeck } from './support/builder';
import { description, picture, top, under } from './support/builder-board';

test.describe( 'A deck with no layer image on the stage (#82)', () => {
	test( "shows the deck's photo at the board's size, and the stage sticks only once there is a part to show", async ( {
		page,
	}, info ) => {
		// A radio sends nothing without the script: the build link's case, without it, is the test of the top above.
		test.skip( info.project.name === 'no-js', 'a pick needs the script' );
		// Stacked, as on a tablet or a phone: the stage's container narrower than 64rem.
		const narrow = ( page.viewportSize()?.width ?? 0 ) < 1024;
		await page.goto( fixture().page );
		const stage = page.locator( '.cbuild__stage' );
		const position = () =>
			stage.evaluate(
				( element ) => getComputedStyle( element ).position
			);
		// Before a pick, on a tablet or a phone, the stage leaves the screen to the step: from 1.16.0 it takes no room at
		// all, where the outline had scrolled with the page (#444, D-4291). On a desktop it is its column.
		if ( narrow ) {
			expect(
				await stage.evaluate(
					( element ) => element.getBoundingClientRect().height
				),
				'the stage takes no room'
			).toBe( 0 );
		} else {
			expect( await position() ).toBe( 'relative' );
		}

		// The 8.25 in deck has no layer image: its photo takes the board's place.
		await pickDeck( page, '8.25' );
		const figure = page.locator( '#cbuild-picture' );
		await expect( figure ).toHaveClass( /cbuild-picture--hero/ );
		const photo = figure.locator(
			'.cbuild-picture__item:first-child .cbuild-picture__photo'
		);
		await expect( photo ).toBeVisible();
		await expect
			.poll( async () => {
				const [ shown, room ] = await Promise.all( [
					photo.boundingBox(),
					stage.boundingBox(),
				] );
				return ( shown?.height ?? 0 ) / ( room?.height ?? 1 );
			}, "the deck's photo fills the stage's height as the board would" )
			.toBeGreaterThan( narrow ? 0.4 : 0.6 );
		expect( await position() ).toBe( narrow ? 'sticky' : 'relative' );

		// With a layer image the board is drawn, as before.
		await pickDeck( page, '8.0' );
		await expect( figure ).not.toHaveClass( /cbuild-picture--hero/ );
		await expect(
			figure.locator(
				'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--deck'
			)
		).toHaveCount( 1 );
	} );

	// Milestone 11's walkthrough: on a kit's own page the photo was drawn at its file's height, since a theme's or
	// WooCommerce's rule for every image (`img`, `.woocommerce img`: height auto) outweighed the size the stage gives it
	// at no weight. Taller than its item, it lay under the deck's own caption and the other parts' tiles.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		for ( const [ width, height ] of [
			[ 1280, 900 ],
			[ 390, 844 ],
		] as const ) {
			test( `keeps the deck's photo inside its own place on ${ theme } at ${ width } by ${ height }, clear of its caption and the other tiles`, async ( {
				page,
				context,
				baseURL,
			}, info ) => {
				test.skip(
					info.project.name === 'no-js',
					"Without the script the photo stands in for no board: the picture lists each part as a tile of its own, the deck's caption under it."
				);
				await withLook( context, { theme } );
				await page.setViewportSize( { width, height } );
				const kit = new URL( BUILDER_KIT_PAGE, baseURL || SITE );
				kit.searchParams.set(
					'cbuild[deck]',
					String( id( 'builder-test-deck-8-25' ) )
				);
				kit.searchParams.set(
					'cbuild[trucks]',
					String( id( 'builder-test-trucks-139' ) )
				);
				kit.searchParams.set( 'cbuild[step]', 'wheels' );
				await page.goto( kit.toString() );
				const hero = page.locator( '.cbuild__stage #cbuild-picture' );
				await expect( hero ).toHaveClass( /cbuild-picture--hero/ );
				const photo = hero.locator(
					'.cbuild-picture__item:first-child .cbuild-picture__photo'
				);
				await expect( photo ).toBeVisible();
				await expect
					.poll( () =>
						photo.evaluate(
							( image ) =>
								( image as HTMLImageElement ).complete &&
								( image as HTMLImageElement ).naturalHeight > 0
						)
					)
					.toBe( true );
				const wrong = () =>
					hero.evaluate( ( figure ) => {
						const items = [
							...figure.querySelectorAll< HTMLElement >(
								'.cbuild-picture__item'
							),
						].filter(
							( item ) => item.getClientRects().length > 0
						);
						const first = items[ 0 ];
						const image = first
							?.querySelector( '.cbuild-picture__photo' )
							?.getBoundingClientRect();
						const label = first
							?.querySelector( '.cbuild-picture__label' )
							?.getBoundingClientRect();
						if ( ! first || ! image || ! label ) {
							return [ 'no photo' ];
						}
						const own = first.getBoundingClientRect();
						const meets = ( box: DOMRect ) =>
							Math.min( box.right, image.right ) -
								Math.max( box.left, image.left ) >
								0.5 &&
							Math.min( box.bottom, image.bottom ) -
								Math.max( box.top, image.top ) >
								0.5;
						const found: string[] = [];
						const past = {
							top: own.top - image.top,
							foot: image.bottom - own.bottom,
							start: own.left - image.left,
							end: image.right - own.right,
						};
						for ( const [ edge, by ] of Object.entries( past ) ) {
							if ( by > 1 ) {
								found.push(
									`past its item's ${ edge } by ${ Math.round(
										by
									) }`
								);
							}
						}
						if ( meets( label ) ) {
							found.push( 'under its caption' );
						}
						items.slice( 1 ).forEach( ( item, at ) => {
							if ( meets( item.getBoundingClientRect() ) ) {
								found.push( `under tile ${ at + 2 }` );
							}
						} );
						return found;
					} );
				await expect
					.poll( wrong, "the deck's photo, where it lies" )
					.toEqual( [] );
			} );
		}
	}
} );

test.describe( 'The board turned over', () => {
	test( 'has no button without the script, and a deck with no layer image has no top', async ( {
		page,
	}, info ) => {
		// Every slot before the grip picked: nothing is picked for the shopper (D-213), so a link stops at the first
		// empty one.
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-25' ),
				trucks: id( 'builder-test-trucks-149' ),
				wheels: id( 'builder-test-wheels-54' ),
				bearings: id( 'builder-test-bearings' ),
				hardware: id( 'builder-test-bolts-1-25' ),
				step: 'grip',
			} )
		);
		await expect( heading( page ) ).toHaveText(
			/: Choose your grip tape$/
		);
		await expect(
			picture( page ).getByRole( 'button', { name: 'Top', exact: true } )
		).toHaveCount( 0 );
		await expect( top( page ) ).toBeHidden();
		// The deck's photo takes the board's place (#82): nothing is drawn, so neither side is named, and each part
		// shows its labelled photo.
		await expect( picture( page ) ).toHaveClass( /cbuild-picture--hero/ );
		await expect( description( page ) ).not.toContainText( 'Seen from', {
			useInnerText: true,
		} );
		await expect( under( page ) ).toBeHidden();
		if ( info.project.name === 'no-js' ) {
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			await expect(
				picture( page ).getByRole( 'button', {
					name: 'Top',
					exact: true,
				} )
			).toHaveCount( 0 );
			await expect( under( page ) ).toBeVisible();
		}
	} );
} );
