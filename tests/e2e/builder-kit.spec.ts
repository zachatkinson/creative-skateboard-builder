import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { BUILDER_KIT_PAGE, CART_KIT_PAGE } from './support/fixture';
import { kitSettings, editKitSettings } from './support/kit-settings';
import { withLook } from './support/look';
import { phpValue } from './support/php';
import { test, expect, Page, inLocale } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	next,
	choose,
	ride,
	pickDeck,
	build,
	isRoute,
	mark,
	stayed,
	cardSwitches,
} from './support/builder';

/**
 * A kit's own settings as the builder shows them: the review's switches, who decides assembly, a slot's question, the
 * kit's own page, its parts' pages and builder page, no Product markup, ready builds on the cards, and what another
 * plugin may rely on. Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

/**
 * The kit's Save build and Link to this build (the options audit's S1 and S2, D-650), each set as said, or its key
 * taken out with null, as a kit saved before 1.5.0 has it. The kit's other settings are kept.
 *
 * @param save Whether the review offers Save build.
 * @param link Whether the review offers the build's link.
 */
function reviewSwitches( save: boolean | null, link: boolean | null ): void {
	kitSettings( fixture().kit, { save_build: save, build_link: link } );
}

/**
 * Who decides the kit's assembly (the options audit's B6, D-651), or its key taken out with null, as a kit saved before
 * 1.5.0 has it. The kit's other settings are kept.
 *
 * @param choice `shopper`, `always` or `never`.
 */
function assemblyChoice( choice: string | null ): void {
	kitSettings( fixture().kit, { assembly: choice } );
}

/**
 * Gives the test kit's slots their own questions (C1, D-652), or none.
 *
 * @param questions Each slot's question by its key, or null for none.
 */
function slotQuestions( questions: Record< string, string > | null ): void {
	kitSettings( fixture().kit, { slot_questions: questions } );
}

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

// #136 (D-411): up to three saved builds side by side under My builds, chosen by keyboard, in a real table whose
// columns and rows are headed; on a phone a build a column, the table scrolling sideways in its own region and never
// the page. The rows that differ and the gap between the totals are said in words. With JavaScript and without, at
// each width, in French on the fr-ca project.
/**
 * The options audit's S1 and S2 (D-650): a kit may leave Save build, and with it "Sign in to save this build", and the
 * build's link with Copy link out of the review. Off, they are not shown, on the page the server draws or on the
 * review the store draws from the state route; a build link, shared or not, still opens the build.
 */
test.describe( "The review's Save build and link, each switched off (S1, S2)", () => {
	test.afterAll( () => reviewSwitches( null, null ) );
	const full = () =>
		linkTo( {
			...fullBuild(),
			step: 'review',
		} );
	// The review by a build link, then, with the script, as the store draws it after a press.
	const reviews = async (
		page: Page,
		javaScriptEnabled: boolean,
		check: () => Promise< void >
	): Promise< void > => {
		await page.goto( full() );
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );
		await check();
		if ( javaScriptEnabled ) {
			await page.goto( fixture().page );
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await expect( heading( page ) ).toHaveText( /: Check your build$/ );
			await check();
		}
	};

	test( 'Save build off: neither Save build nor the way to sign in, and the link stays', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		reviewSwitches( false, null );
		const review = page.locator( '.cbuild-review' );
		await reviews( page, javaScriptEnabled, async () => {
			await expect(
				review.getByRole( 'link', {
					name: 'Sign in to save this build',
				} )
			).toBeHidden();
			await expect(
				review.getByRole( 'button', { name: 'Save build' } )
			).toBeHidden();
			await expect(
				review.getByLabel( 'Link to this build' )
			).toBeVisible();
		} );
	} );

	test( 'Link to this build off: no link and no Copy link, the way to sign in stays, and a link still opens', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		reviewSwitches( null, false );
		const review = page.locator( '.cbuild-review' );
		await reviews( page, javaScriptEnabled, async () => {
			await expect(
				review.getByLabel( 'Link to this build' )
			).toBeHidden();
			await expect(
				review.getByRole( 'button', { name: 'Copy link' } )
			).toBeHidden();
			await expect(
				review.getByRole( 'link', {
					name: 'Sign in to save this build',
				} )
			).toBeVisible();
		} );
		// A link shared before the switch went off opens the build, for anyone: a page of this test's own context
		// (ALL-M-11), with the session's cookies gone.
		await page.context().clearCookies();
		const other = await page.context().newPage();
		try {
			await other.goto( full() );
			await expect( other.locator( '.cbuild-review' ) ).toBeVisible();
			await expect(
				other.locator( '.cbuild-review__items > li' )
			).toHaveCount( 6 );
		} finally {
			await other.close();
		}
	} );
} );

/**
 * The options audit's B6 (D-651): who decides assembly. The test kit starts a build assembled, with a fee, a lead time
 * and a returns notice. Always: the review keeps assembly and its fee, with no toggle. Never: it says nothing of
 * assembly, its fee, its lead time or the returns notice. With the script, and as the store draws the review.
 */
test.describe( 'Who decides assembly (B6)', () => {
	test.afterAll( () => assemblyChoice( null ) );
	const full = ( assembly: string ) =>
		linkTo( {
			...fullBuild(),
			assembly,
			step: 'review',
		} );
	const toggle = ( page: Page ) =>
		page
			.locator( '.cbuild-review' )
			.getByRole( 'button', { name: /^(Add|Remove) assembly$/ } );

	test( 'always: assembly and its fee stay, whatever the link asks, and there is no toggle', async ( {
		page,
	} ) => {
		assemblyChoice( 'always' );
		for ( const asked of [ '0', '1' ] ) {
			await page.goto( full( asked ) );
			await expect( heading( page ) ).toHaveText( /: Check your build$/ );
			await expect(
				page.locator( '.cbuild-review__assembly > p' )
			).toHaveText( /^Assembly: \$15[.,]00$/ );
			await expect( toggle( page ) ).toBeHidden();
			await expect( page.locator( '.cbuild-review__lead' ) ).toHaveText(
				'Assembly time: Two business days'
			);
			await expect( page.locator( '.cbuild-review__notice' ) ).toHaveText(
				'An assembled board comes back as parts.'
			);
		}
	} );

	// D-1288: the returns notice is about an assembled build alone. A shopper who leaves assembly off is not told it,
	// and taking assembly off at the review takes the notice with it.
	test( 'the shopper: the returns notice only while the build is assembled', async ( {
		page,
	} ) => {
		assemblyChoice( null );
		const notice = page.locator( '.cbuild-review__notice' );
		await page.goto( full( '0' ) );
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );
		await expect( notice ).toBeHidden();
		await page.goto( full( '1' ) );
		await expect( notice ).toHaveText(
			'An assembled board comes back as parts.'
		);
		await toggle( page ).click();
		await expect(
			page.locator( '.cbuild-review__assembly > p' )
		).toHaveText( 'Assembly: not added' );
		await expect( notice ).toBeHidden();
	} );

	test( 'never: nothing of assembly, its fee, its lead time or the returns notice, whatever the link asks', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		assemblyChoice( 'never' );
		const nothing = async () => {
			await expect( heading( page ) ).toHaveText( /: Check your build$/ );
			await expect(
				page.locator( '.cbuild-review__assembly' )
			).toBeHidden();
			await expect( toggle( page ) ).toBeHidden();
			await expect( page.locator( '.cbuild-review__lead' ) ).toBeHidden();
			await expect(
				page.locator( '.cbuild-review__notice' )
			).toBeHidden();
		};
		for ( const asked of [ '1', '0' ] ) {
			await page.goto( full( asked ) );
			await nothing();
		}
		if ( javaScriptEnabled ) {
			// As the store draws the review from the state route's answer.
			await page.goto( fixture().page );
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await nothing();
		}
	} );
} );

/**
 * The options audit's C1 (D-652): a step's heading is its slot's own question where the kit gives one, as the server
 * draws it and as the store draws the next step, and the builder's words where it gives none.
 */
test.describe( "A slot's question (C1)", () => {
	test.afterAll( () => slotQuestions( null ) );

	test( "the step's heading asks the kit's question, and a slot with none asks in the builder's words", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		slotQuestions( {
			trucks: 'Which trucks do you ride?',
			wheels: 'How big are your wheels?',
		} );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( heading( page ) ).toHaveText(
			/^Step 2 of \d+: Which trucks do you ride\?$/
		);
		await expect( page ).toHaveTitle( /^Step 2 of \d+: Trucks/ );
		await choose( page, 'Builder test trucks 139' );
		if ( javaScriptEnabled ) {
			// As the store draws the next step from the state route's answer.
			// The pick answered first, so Next is pressed where it stays.
			await expect
				.poll( () => build( page ) )
				.toContain( 'cbuild[trucks]' );
			await page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Next: Wheels' } )
				.filter( { visible: true } )
				.click();
		} else {
			await next( page, 'Next: Wheels' );
		}
		await expect( heading( page ) ).toHaveText(
			/^Step 3 of \d+: How big are your wheels\?$/
		);
		await page.goto( linkTo( { step: 'deck' } ) );
		await expect( heading( page ) ).toHaveText(
			/^Step 1 of \d+: Choose your deck$/
		);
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

/**
 * Issue #137 (D-392): a part a ready build picks says so on its card, and a part with reviews shows its stars and,
 * in words a screen reader says with the card, its rating and count. The fixture's 139 trucks are Street's and rated 5
 * and 4; its 52 mm wheels are Street's, unrated; its 54 mm wheels are no ready build's, rated 3. Cruiser holds a sold
 * out wheel, so it is no tile, and no card names it: Street's bearings, Cruiser's too, say Street alone.
 */
test.describe( "Ready builds' picks and ratings on the cards (#137)", () => {
	const wheels = () =>
		linkTo( {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			step: 'wheels',
		} );
	const card = ( page: Page, name: RegExp ) =>
		page
			.locator( '.cbuild-step .cbuild-cards > li' )
			.filter( { has: page.getByRole( 'radio', { name } ) } );

	// The average in the language's decimal separator: a comma in fr-ca's site, French with its words in English (D-435).
	const half = () => ( 'fr-ca' === test.info().project.name ? '4,5' : '4.5' );

	test( 'says which ready build picks a part, and its rating, in words beside the stars', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		const rated = card( page, /^Choose Builder test trucks 139/ );
		await expect( rated.locator( '.cbuild-card__picked' ) ).toHaveText(
			'Picked for Street'
		);
		await expect( rated.locator( '.cbuild-card__rated' ) ).toHaveText(
			`${ half() } out of 5, 2 reviews`
		);
		// One star and the short score are seen, and stand for the sentence, which is said (D-393): the rating beside
		// the price, read after it, and the pick after the fit.
		const star = rated.locator( '.cbuild-card__star' );
		await expect( star ).toBeVisible();
		await expect( star ).toHaveAttribute( 'aria-hidden', 'true' );
		const score = rated.locator( '.cbuild-card__score' );
		await expect( score ).toHaveText( `${ half() } (2)` );
		await expect( score ).toBeVisible();
		await expect( score ).toHaveAttribute( 'aria-hidden', 'true' );
		await expect( rated.getByRole( 'radio' ) ).toHaveAccessibleDescription(
			new RegExp( `${ half() } out of 5, 2 reviews.*Picked for Street` )
		);
		await expect(
			rated.getByRole( 'radio' ),
			'the short score is not said'
		).not.toHaveAccessibleDescription( /\(2\)/ );
		// Measured from the boxes Playwright reads, so the page needs no script of its own.
		const starBox = await star.boundingBox();
		const scoreBox = await score.boundingBox();
		const rtl =
			'rtl' === ( await page.locator( 'html' ).getAttribute( 'dir' ) );
		const shown = {
			width: starBox?.width ?? 0,
			height: starBox?.height ?? 0,
			// Before it in the line's own direction: left of it, or right of it in a right-to-left page.
			before:
				!! starBox &&
				!! scoreBox &&
				( rtl
					? starBox.x >= scoreBox.x + scoreBox.width - 1
					: starBox.x + starBox.width <= scoreBox.x + 1 ),
		};
		expect( shown.width, 'one star' ).toBeCloseTo( shown.height, 0 );
		expect( shown.height, 'drawn' ).toBeGreaterThan( 8 );
		expect( shown.before, 'before the score' ).toBe( true );

		await page.goto( wheels() );
		const picked = card( page, /^Choose Builder test wheels 52/ );
		await expect( picked.locator( '.cbuild-card__picked' ) ).toHaveText(
			'Picked for Street'
		);
		await expect( picked.locator( '.cbuild-card__rating' ) ).toBeHidden();
		const reviewed = card( page, /^Choose Builder test wheels 54/ );
		await expect( reviewed.locator( '.cbuild-card__picked' ) ).toBeHidden();
		await expect( reviewed.locator( '.cbuild-card__rated' ) ).toHaveText(
			'3 out of 5, 1 review'
		);
		await expect( reviewed.locator( '.cbuild-card__score' ) ).toHaveText(
			'3 (1)'
		);
		if ( javaScriptEnabled ) {
			// axe runs its script in the page, which the no-js project cannot.
			await axe(
				page,
				"the wheel step's picks and ratings",
				'.cbuild-step'
			);
			// The store draws them again from the answer, as the server did.
			await choose( page, 'Builder test wheels 54' );
			await expect(
				reviewed.locator( '.cbuild-card__rated' )
			).toHaveText( '3 out of 5, 1 review' );
			await expect( picked.locator( '.cbuild-card__picked' ) ).toHaveText(
				'Picked for Street'
			);
		}

		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				wheels: id( 'builder-test-wheels-52' ),
				step: 'bearings',
			} )
		);
		await expect(
			card( page, /^Choose Builder test bearings/ ).locator(
				'.cbuild-card__picked'
			)
		).toHaveText( 'Picked for Street' );
	} );

	// D-409, the kit's switches: Ready-build picks on cards off, no card says a ready build picks it; Ratings on cards
	// off, no card has a star or a score. Each leaves the other, and the card keeps no room for what it no longer says:
	// it is as tall as the same card with that line hidden by hand.
	test.describe( "with the kit's switches off (D-409)", () => {
		test.afterAll( () => cardSwitches( null, null ) );
		const trucks = () =>
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } );
		// The 139s' card's height, measured in the page, with what is said hidden by hand first.
		const tall = ( page: Page, hide: string ): Promise< number > =>
			card( page, /^Choose Builder test trucks 139/ ).evaluate(
				( item, selector ) => {
					item.querySelectorAll< HTMLElement >( selector ).forEach(
						( shown ) => {
							shown.hidden = true;
						}
					);
					return item.getBoundingClientRect().height;
				},
				hide
			);

		test( 'Ready-build picks on cards off: no card says one, the rating stays, and no line is kept', async ( {
			page,
			javaScriptEnabled,
		} ) => {
			let plain = 0;
			if ( javaScriptEnabled ) {
				cardSwitches( null, null );
				await page.goto( trucks() );
				await expect(
					card( page, /^Choose Builder test trucks 139/ ).locator(
						'.cbuild-card__picked'
					)
				).toHaveText( 'Picked for Street' );
				plain = await tall( page, '.cbuild-card__picked' );
			}
			cardSwitches( false, null );
			for ( const link of [ trucks(), wheels() ] ) {
				await page.goto( link );
				await expect(
					page.locator( '.cbuild-step .cbuild-cards' ).first()
				).toBeVisible();
				await expect(
					page.locator( '.cbuild-card__picked:visible' )
				).toHaveCount( 0 );
				await expect(
					page.locator( '.cbuild-step' )
				).not.toContainText( 'Picked for' );
			}
			await page.goto( trucks() );
			const rated = card( page, /^Choose Builder test trucks 139/ );
			await expect( rated.locator( '.cbuild-card__rated' ) ).toHaveText(
				`${ half() } out of 5, 2 reviews`
			);
			await expect( rated.locator( '.cbuild-card__star' ) ).toBeVisible();
			await expect(
				rated.getByRole( 'radio' )
			).not.toHaveAccessibleDescription( /Picked for/ );
			if ( javaScriptEnabled ) {
				expect(
					await tall( page, '.cbuild-card__nothing' ),
					'no room kept for the line'
				).toBeCloseTo( plain, 0 );
				// The store draws the cards again from the answer, as the server did.
				await choose( page, 'Builder test trucks 139' );
				await expect(
					page.locator( '.cbuild-card__picked:visible' )
				).toHaveCount( 0 );
				await expect(
					rated.locator( '.cbuild-card__rated' )
				).toHaveText( `${ half() } out of 5, 2 reviews` );
			}
		} );

		test( 'Ratings on cards off: no star or score, the pick stays, and no room is kept', async ( {
			page,
			javaScriptEnabled,
		} ) => {
			let plain = 0;
			if ( javaScriptEnabled ) {
				cardSwitches( null, null );
				await page.goto( trucks() );
				await expect(
					card( page, /^Choose Builder test trucks 139/ ).locator(
						'.cbuild-card__score'
					)
				).toHaveText( `${ half() } (2)` );
				plain = await tall( page, '.cbuild-card__rating' );
			}
			cardSwitches( null, false );
			for ( const link of [ trucks(), wheels() ] ) {
				await page.goto( link );
				await expect(
					page.locator( '.cbuild-step .cbuild-cards' ).first()
				).toBeVisible();
				await expect(
					page.locator(
						'.cbuild-card__rating:visible, .cbuild-card__star:visible, .cbuild-card__score:visible'
					)
				).toHaveCount( 0 );
			}
			await page.goto( trucks() );
			const picked = card( page, /^Choose Builder test trucks 139/ );
			await expect( picked.locator( '.cbuild-card__picked' ) ).toHaveText(
				'Picked for Street'
			);
			await expect(
				picked.getByRole( 'radio' )
			).not.toHaveAccessibleDescription( /out of 5/ );
			if ( javaScriptEnabled ) {
				expect(
					await tall( page, '.cbuild-card__nothing' ),
					'no room kept for the rating'
				).toBeCloseTo( plain, 0 );
				await choose( page, 'Builder test trucks 139' );
				await expect(
					page.locator( '.cbuild-card__rating:visible' )
				).toHaveCount( 0 );
				await expect(
					picked.locator( '.cbuild-card__picked' )
				).toHaveText( 'Picked for Street' );
			}
		} );
	} );

	test( "says them in French, its decimal separator the language's", async ( {
		page,
	}, info ) => {
		test.skip( 'fr-ca' !== info.project.name, 'The fr-ca project alone' );
		await page.setExtraHTTPHeaders( {
			'x-cbuild-e2e-locale': 'fr_CA',
			'x-cbuild-e2e-translated': '1',
		} );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		const rated = page
			.locator( '.cbuild-step .cbuild-cards > li' )
			.filter( {
				has: page.getByRole( 'radio', {
					name: /^Choisir Builder test trucks 139/,
				} ),
			} );
		await expect( rated.locator( '.cbuild-card__picked' ) ).toHaveText(
			'Choisi pour Street'
		);
		// The language's decimal separator, a comma in French, as the count is written: a rating is no price, whose
		// separator, a point in the fixture's shop, is the shop's (D-435).
		await expect( rated.locator( '.cbuild-card__rated' ) ).toHaveText(
			'4,5 sur 5, 2 avis'
		);
		await expect( rated.locator( '.cbuild-card__score' ) ).toHaveText(
			'4,5 (2)'
		);
		await axe( page, 'the trucks step in French', '.cbuild-step' );
	} );
} );

/**
 * Issue #143: what a companion plugin (Mature Content) may rely on. The builder sends `cbuild:rendered` once it is
 * hydrated and once after each answer it draws, and an element another plugin puts in the stage or the step's form
 * stays there through a pick, a step change and the change panel, as the Interactivity API redraws around it.
 */
test.describe( 'What another plugin may rely on (#143)', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			'The event and the redraws are the script’s.'
		);
	} );

	/**
	 * Each `cbuild:rendered` the page has heard, its detail and whether it bubbled from the builder.
	 *
	 * @param page The page.
	 */
	const rendered = ( page: Page ) =>
		page.evaluate(
			() =>
				( window as unknown as { cbuildRendered: unknown[] } )
					.cbuildRendered
		);

	/**
	 * Whether each element the test put in the builder is still where it was put: connected, in the same parent, and
	 * still its first or last element child. In the place above the cards it is the place's only child (#151).
	 *
	 * @param page The page.
	 */
	const kept = ( page: Page ) =>
		page.evaluate( () =>
			(
				window as unknown as {
					cbuildOwn: {
						element: Element;
						parent: Element;
						first: boolean;
					}[];
				}
			 ).cbuildOwn.map(
				( { element, parent, first } ) =>
					element.isConnected &&
					element.parentElement === parent &&
					element ===
						( first
							? parent.firstElementChild
							: parent.lastElementChild )
			)
		);

	test( 'sends cbuild:rendered once hydrated and once per answer, and keeps what another plugin adds to the stage and the step', async ( {
		page,
	}, info ) => {
		await page.addInitScript( () => {
			const heard: unknown[] = [];
			(
				window as unknown as { cbuildRendered: unknown[] }
			 ).cbuildRendered = heard;
			document.addEventListener( 'cbuild:rendered', ( event ) => {
				heard.push( {
					...( event as CustomEvent ).detail,
					bubbles: event.bubbles,
					fromBuilder:
						event.target instanceof Element &&
						event.target.matches( '.cbuild' ),
				} );
			} );
		} );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
			} )
		);
		await mark( page );
		const kit = fixture().kit;
		const seen = ( step: string ) => ( {
			kit,
			step,
			bubbles: true,
			fromBuilder: true,
		} );
		const steps: ReturnType< typeof seen >[] = [ seen( 'deck' ) ];
		await expect.poll( () => rendered( page ) ).toEqual( steps );

		// A script that loads after hydration finds `data-ready` already set, and hears no earlier event replayed: it
		// checks the attribute first, then listens for the redraws to come (D-376).
		const late = await page.evaluate( async () => {
			const heard: unknown[] = [];
			const ready =
				null !== document.querySelector( '.cbuild[data-ready]' );
			document.addEventListener( 'cbuild:rendered', ( event ) => {
				heard.push( ( event as CustomEvent ).detail );
			} );
			( window as unknown as { cbuildLate: unknown[] } ).cbuildLate =
				heard;
			await new Promise( ( done ) =>
				window.requestAnimationFrame( () =>
					window.setTimeout( done, 100 )
				)
			);
			return { ready, heard: [ ...heard ] };
		} );
		expect( late ).toEqual( { ready: true, heard: [] } );

		// Another plugin's own elements, put in once the builder is ready, where Mature Content 1.6.0 puts them: its
		// veil the last child of the stage, and its notice the first child of the step's form. From 1.3.0 a third in the
		// place just above the step's cards, where Mature Content asked to put its notice (#151, D-407).
		await page.evaluate( () => {
			const own = ( parent: Element, first: boolean ) => {
				const element = document.createElement( 'div' );
				element.className = 'another-plugin';
				element.textContent = 'Another plugin';
				if ( first ) {
					parent.prepend( element );
				} else {
					parent.append( element );
				}
				return { element, parent, first };
			};
			(
				window as unknown as {
					cbuildOwn: {
						element: Element;
						parent: Element;
						first: boolean;
					}[];
				}
			 ).cbuildOwn = [
				own( document.querySelector( '.cbuild__stage' )!, false ),
				own( document.querySelector( '.cbuild-step' )!, true ),
				own(
					document.querySelector( '.cbuild-step__above-cards' )!,
					true
				),
			];
		} );
		const all = [ true, true, true ];

		// A list narrowed by a width: an answer on the same step.
		await ride( page, inLocale( info.project.name, '8.5″' ) );
		steps.push( seen( 'deck' ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		expect(
			await page.evaluate(
				() =>
					( window as unknown as { cbuildLate: unknown[] } )
						.cbuildLate
			),
			'the late listener hears the redraws after it, each once'
		).toEqual( [ { kit, step: 'deck' } ] );

		// A pick that opens the change panel, which hides the step's form.
		await pickDeck( page, '8.5' );
		await expect( page.locator( '.cbuild-changes' ) ).toBeVisible();
		steps.push( seen( 'deck' ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// Use these: the panel gives way to the deck step it opened over, with the closest trucks.
		await page.locator( '.cbuild-changes__use button' ).click();
		await expect( page.locator( '.cbuild-step' ) ).toBeVisible();
		steps.push( seen( 'deck' ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// A fold opened, the widths behind their line: no answer, so no event.
		await page.locator( '.cbuild-width__chosen' ).click();
		await expect(
			page.locator( 'details.cbuild-width__pick' )
		).toHaveAttribute( 'open', '' );
		// Fixed wait: no event is the case; the fold asks the shop nothing, so a span with none fired is the answer.
		await page.waitForTimeout( 300 );
		expect( await rendered( page ), 'a fold opened' ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// Next twice: the trucks, with the closest picked, then the step after them, which has nothing picked.
		let after = 'deck';
		for ( let move = 0; move < 2; move++ ) {
			const from = after;
			await page.locator( '.cbuild-bar__next:visible' ).click();
			await expect
				.poll( () =>
					new URL( page.url() ).searchParams.get( 'cbuild[step]' )
				)
				.not.toBe( from );
			after = String(
				new URL( page.url() ).searchParams.get( 'cbuild[step]' )
			);
			steps.push( seen( after ) );
			await expect.poll( () => rendered( page ) ).toEqual( steps );
			expect( await kept( page ) ).toEqual( all );
		}

		// A pick on it: nothing is sent until its answer is drawn.
		let release: () => void = () => undefined;
		const held = new Promise< void >( ( done ) => {
			release = done;
		} );
		const state = ( url: URL ) => isRoute( url );
		await page.route( state, async ( route ) => {
			await held;
			// A request the store has given up on, as the one asked ahead for Next once a pick is made, is gone.
			await route.continue().catch( () => undefined );
		} );
		await page
			.locator(
				'.cbuild-step .cbuild-cards:not(.cbuild-cards--sold-out) .cbuild-card__control:not([disabled]):not(:checked)'
			)
			.first()
			.check();
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'true'
		);
		expect( await rendered( page ), 'not before the answer' ).toEqual(
			steps
		);
		release();
		await page.unroute( state );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		steps.push( seen( after ) );
		await expect.poll( () => rendered( page ) ).toEqual( steps );
		expect( await kept( page ) ).toEqual( all );

		// A turn of the board, Underside or Top, whichever is not shown: no answer, so no event.
		const sides = page.locator( '.cbuild-picture__turn .cbuild-button' );
		await expect( sides.first() ).toBeVisible();
		const turn =
			'true' === ( await sides.first().getAttribute( 'aria-pressed' ) )
				? sides.last()
				: sides.first();
		await turn.click();
		await expect( turn ).toHaveAttribute( 'aria-pressed', 'true' );
		// Fixed wait: no event is the case; the turn asks the shop nothing, so a span with none fired is the answer.
		await page.waitForTimeout( 600 );
		expect( await rendered( page ), 'a turn of the board' ).toEqual(
			steps
		);
		expect( await kept( page ) ).toEqual( all );
		await expect( page.locator( '.another-plugin' ) ).toHaveCount( 3 );
		// The place's own element alone, and nothing of the builder's in it, after every redraw.
		expect(
			await page
				.locator( '.cbuild-step__above-cards' )
				.evaluate( ( place ) =>
					[ ...place.childNodes ].map( ( child ) =>
						child instanceof Element
							? child.className
							: ( child.textContent ?? '' ).trim()
					)
				)
		).toEqual( [ 'another-plugin' ] );
		expect( await stayed( page ) ).toBe( true );
	} );
} );
