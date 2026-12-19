/**
 * The kit's own settings on the builder: the kit's own page, where it shows on its parts' pages, its Builder page and its lack of Product markup.
 */
import { BUILDER_KIT_PAGE, CART_KIT_PAGE } from './support/fixture';
import { kitSettings, editKitSettings } from './support/kit-settings';
import { withLook } from './support/look';
import { phpValue } from './support/php';
import { test, expect, Page } from './support/test';
import { fixture, id, heading } from './support/builder';

// Cowork's review, should-fix 2, 3 and 9, minor 23 (D-174): on a classic theme's product template the builder had
// the summary column beside the gallery's placeholder, the assembly fee stood under the kit's title as its price, and
// under Kadence the filters' drawer heading showed on a desktop and the filters took its primary button colour.
test.describe( "A kit's own page", () => {
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `gives the builder the content's width on ${ theme }, with no gallery and no price under the title, and one h1`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 1280, height: 900 } );
			await page.goto( CART_KIT_PAGE );
			const builder = page.locator( '.cbuild' ).first();
			await expect( builder ).toBeVisible();
			// One h1, the builder's, where it takes the place of the theme's title, and a way back to the shop (spec:
			// Where it renders). A classic theme's summary keeps no title or form of its own, and the builder is
			// before it, not in it.
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( builder.locator( 'h1.cbuild__title' ) ).toHaveText(
				'Cart test kit'
			);
			await expect(
				builder.getByRole( 'link', { name: 'Back to the shop' } )
			).toHaveAttribute( 'href', /\/shop\/$/ );
			await expect( page.locator( '.summary .cbuild' ) ).toHaveCount( 0 );
			await expect( page.locator( '.summary form.cart' ) ).toHaveCount(
				0
			);
			const width = ( await builder.boundingBox() )?.width ?? 0;
			// The theme's main column, which on Storefront sits beside its sidebar.
			const main =
				( await page.locator( 'main' ).first().boundingBox() )?.width ??
				0;
			expect(
				width,
				'the builder has the content, not a column of it'
			).toBeGreaterThan( main * 0.85 );
			await expect(
				page
					.locator(
						'.woocommerce-product-gallery, .wp-block-woocommerce-product-image-gallery'
					)
					.filter( { visible: true } )
			).toHaveCount( 0 );
			await expect(
				page
					.locator(
						'.summary > .price, .wp-block-column:has(.cbuild) .wp-block-woocommerce-product-price'
					)
					.filter( { hasText: '$' } )
			).toHaveCount( 0 );
			// From 64rem the stage and the panel side by side: the panel after the stage, to its right, or to its left
			// in a right-to-left language. Narrower, as Storefront's content column is on a desktop, the panel is under
			// the stage, as on a tablet (D-268, D-271).
			const steps = await page
				.locator( '.cbuild__stage' )
				.first()
				.boundingBox();
			const summary = await page
				.locator( '.cbuild__panel' )
				.first()
				.boundingBox();
			const wide =
				width >=
				64 *
					parseFloat(
						await page.evaluate(
							() =>
								getComputedStyle( document.documentElement )
									.fontSize
						)
					);
			const centre = ( box: typeof steps ) =>
				( box?.x ?? 0 ) + ( box?.width ?? 0 ) / 2;
			const rtl = await page.evaluate(
				() =>
					getComputedStyle( document.documentElement ).direction ===
					'rtl'
			);
			if ( wide ) {
				expect(
					( centre( summary ) - centre( steps ) ) * ( rtl ? -1 : 1 ),
					'the panel beside the stage, after it'
				).toBeGreaterThan( ( steps?.width ?? 0 ) / 2 );
			} else {
				expect(
					summary?.y ?? 0,
					'the panel under the stage'
				).toBeGreaterThanOrEqual(
					( steps?.y ?? 0 ) + ( steps?.height ?? 0 ) - 1
				);
			}
		} );
	}

	// Claude in Cowork's recheck, finding 2: under Kadence Shop Kit's product template the gallery's placeholder was
	// still drawn and the builder had the row's second column. As Zach answered it, the plugin hides the column that
	// holds Shop Kit's gallery block and lets the one that holds the builder span the row, by Shop Kit's block classes
	// and never the row's own ID (tests/e2e/fixtures/shop-kit-product.php has the markup the report quotes).
	for ( const size of [
		{ name: 'desktop', width: 1440, height: 900 },
		{ name: 'phone', width: 412, height: 900 },
	] ) {
		test( `gives the builder the row under Shop Kit's product template, with no gallery, on a ${ size.name }`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, {
				theme: 'kadence',
				template: 'shop-kit',
			} );
			await page.setViewportSize( size );
			await page.goto( CART_KIT_PAGE );
			const row = page.locator( '.kt-row-column-wrap' );
			await expect( row ).toHaveCount( 1 );
			await expect(
				page.locator( '.wp-block-kadence-wootemplate-blocks-gallery' )
			).toBeHidden();
			const builder = page.locator( '.cbuild' ).first();
			await expect( builder ).toBeVisible();
			const width = ( await builder.boundingBox() )?.width ?? 0;
			const across = ( await row.boundingBox() )?.width ?? 0;
			expect( width, 'the builder has the row' ).toBeGreaterThan(
				across * 0.95
			);
			// The template's own title is the page's one h1: the builder adds none, and still has its way back.
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( builder.locator( 'h1' ) ).toHaveCount( 0 );
			await expect(
				builder.getByRole( 'link', { name: 'Back to the shop' } )
			).toBeVisible();
			// The title, then the builder: nothing of the gallery's above them.
			const title = await page.locator( '#buy-box h1' ).boundingBox();
			expect( title?.y ?? 9999 ).toBeLessThan(
				( ( await row.boundingBox() )?.y ?? 0 ) + 10
			);
			if ( size.name === 'desktop' ) {
				const steps = await page
					.locator( '.cbuild__stage' )
					.first()
					.boundingBox();
				const summary = await page
					.locator( '.cbuild__panel' )
					.first()
					.boundingBox();
				// Beside it on either side, as a right-to-left page has it on the left: it starts above its foot.
				expect(
					summary?.y ?? 99999,
					'the panel beside the stage, not under it'
				).toBeLessThan( ( steps?.y ?? 0 ) + ( steps?.height ?? 0 ) );
			}
		} );
	}

	test( 'draws the widths second to Next, under Kadence', async ( {
		page,
		context,
	} ) => {
		await withLook( context, { theme: 'kadence' } );
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( fixture().page );
		const width = page.locator( '.cbuild-width__option' ).first();
		await expect( width ).toBeVisible();
		// The Next a shopper sees: the footer's (D-271).
		const action = page.locator( '.cbuild-bar__next:not([hidden])' );
		const ground = ( locator: typeof width ) =>
			locator.evaluate(
				( element ) => getComputedStyle( element ).backgroundColor
			);
		expect( await ground( width ) ).toBe( 'rgba(0, 0, 0, 0)' );
		expect( await ground( action ) ).not.toBe( 'rgba(0, 0, 0, 0)' );
	} );
} );

// #115 (D-349): a kit's Show on its parts' pages. Off on every kit that offers the deck, its page has no "Build a
// complete with this deck"; on again, the button is back where it was.
test.describe( "A kit's Show on its parts' pages", () => {
	/**
	 * Every kit's Show on its parts' pages set, or taken off the kit's settings as a kit saved before 1.2.0 has it.
	 *
	 * @param on True or false, or null to take the setting off.
	 */
	const startButton = ( on: boolean | null ): void =>
		kitSettings( 'every', { start_button: on } );

	test.afterAll( () => startButton( null ) );

	test( "off, a deck's page has no button; on, it is back", async ( {
		page,
	} ) => {
		const deck = `/?p=${ id( 'builder-test-deck-8-25' ) }`;
		const start = page.getByRole( 'link', {
			name: 'Build a complete with this deck',
		} );
		await page.goto( deck );
		await expect( start ).toBeVisible();
		const before = await start.getAttribute( 'href' );

		startButton( false );
		await page.goto( deck );
		await expect(
			page.locator( 'form.cart' ).first(),
			'the page is drawn'
		).toBeVisible();
		await expect( start ).toHaveCount( 0 );

		startButton( true );
		await page.goto( deck );
		await expect( start ).toHaveAttribute( 'href', before ?? '' );
	} );
} );

// #113 (D-348): a kit's Builder page. Chosen in the Build tab, the kit's own page sends a shopper there with the build
// they came with, and "Build a complete with this deck" opens it; a page that has lost the kit's block is not used.
test.describe( "A kit's Builder page", () => {
	/**
	 * The test kit's Builder page, by the address of a page on the site, or taken off its settings with null.
	 *
	 * @param url The page's address, or null.
	 */
	const builderPage = ( url: string | null ): void =>
		editKitSettings(
			fixture().kit,
			`$u = ${ phpValue(
				url
			) }; if ( null === $u ) { unset( $d['builder_page'] ); } else { $d['builder_page'] = url_to_postid( $u ); }`
		);

	test.afterAll( () => builderPage( null ) );

	test( "the kit's page and a deck's page send a shopper to it, and not to a page without the kit's block", async ( {
		page,
	} ) => {
		const there = fixture().page;
		const kitPage = `/?p=${ fixture().kit }`;
		const deck = `/?p=${ id( 'builder-test-deck-8-25' ) }`;
		const start = page.getByRole( 'link', {
			name: 'Build a complete with this deck',
		} );

		builderPage( there );
		await page.goto( `${ kitPage }&cbuild[step]=trucks` );
		expect( page.url().startsWith( there ), page.url() ).toBe( true );
		expect( decodeURIComponent( page.url() ) ).toContain(
			'cbuild[step]=trucks'
		);
		await expect( heading( page ) ).toBeVisible();
		await page.goto( deck );
		expect( await start.getAttribute( 'href' ) ).toMatch(
			new RegExp( `^${ there.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) }` )
		);

		// The shelf's page holds another kit's builder: the kit's own page is used.
		builderPage( fixture().shelf.page );
		await page.goto( kitPage );
		expect( page.url().startsWith( there ) ).toBe( false );
		await expect( heading( page ) ).toBeVisible();
		await page.goto( deck );
		expect( ( await start.getAttribute( 'href' ) ) ?? '' ).not.toContain(
			new URL( there ).search || new URL( there ).pathname
		);
	} );
} );

// #141 (D-410): a kit is bought through its builder, never alone, so neither its page nor the Builder block's page
// prints a Product in its JSON-LD, which would offer the kit at its assembly fee. A part's page keeps WooCommerce's. On
// each theme, since a classic theme and a block theme make WooCommerce's markup from different templates. Yoast SEO's
// graph is held by BuilderYoastTest, in the integration site where Yoast is.
test.describe( 'No Product markup for a kit (#141)', () => {
	/**
	 * Every `@type` in the page's JSON-LD.
	 *
	 * @param page The page.
	 */
	const types = async ( page: Page ): Promise< string[] > =>
		page
			.locator( 'script[type="application/ld+json"]' )
			.evaluateAll( ( scripts ) => {
				const found: string[] = [];
				const walk = ( node: unknown ): void => {
					if ( Array.isArray( node ) ) {
						node.forEach( walk );
					} else if ( node && 'object' === typeof node ) {
						for ( const [ key, value ] of Object.entries( node ) ) {
							if ( '@type' === key ) {
								found.push( ...[ value ].flat().map( String ) );
							}
							walk( value );
						}
					}
				};
				scripts.forEach( ( script ) =>
					walk( JSON.parse( script.textContent ?? 'null' ) )
				);
				return found;
			} );

	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `on ${ theme } a kit's page and the Builder page print no Product, and a part's page keeps it`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, { theme } );
			await page.goto( BUILDER_KIT_PAGE );
			await expect( page.locator( '.cbuild' ).first() ).toBeAttached();
			expect( await types( page ), "the kit's page" ).not.toContain(
				'Product'
			);
			await page.goto( fixture().page );
			await expect( page.locator( '.cbuild' ).first() ).toBeAttached();
			expect( await types( page ), 'the Builder page' ).not.toContain(
				'Product'
			);
			await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
			expect( await types( page ), "a part's page" ).toContain(
				'Product'
			);
		} );
	}
} );
