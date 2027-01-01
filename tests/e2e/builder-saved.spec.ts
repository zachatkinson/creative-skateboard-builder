import { axe } from './support/axe';
import {
	type VariableDeck,
	deleteVariableDeck,
	fullBuild,
	idOf,
	makeVariableDeck,
} from './support/builds';
import { login } from './support/login';
import { withLook } from './support/look';
import { clearBuilds, clearCode, saveCode } from './support/saved-builds';
import {
	test,
	expect,
	answered,
	Page,
	inLocale,
	WAIT_POLLING,
} from './support/test';
import { type TestInfo } from '@playwright/test';
import { randomUUID } from 'node:crypto';
import {
	fixture,
	id,
	linkTo,
	heading,
	moveTo,
	runPhp,
	saver,
	customer,
} from './support/builder';

/**
 * Saved builds: saving, comparing, and a saved build that has changed. Split from builder.spec.ts by job (the 1.11.0
 * audit's ALL-J-12, D-3439).
 */

/** A variable deck of two widths, for its page's button (the spec reviewer's M10 minor M3). */
const VARIABLE_DECK: VariableDeck = {
	sku: 'builder-test-deck-variable',
	name: 'Builder test variable deck',
	widths: {
		'8.0': { deck_width: '8.0000' },
		'8.5': { deck_width: '8.5000' },
	},
};

// Roadmap, milestone 8 (D-217): a signed-in customer saves the review, finds it under My builds, opens it as a way
// into the builder, saves it again over itself, and deletes it; a visitor is asked to sign in. With the script and
// without it: every form is a plain post.
test.describe( 'Saved builds', () => {
	const full = () =>
		linkTo( {
			...fullBuild(),
			step: 'review',
		} );

	test( 'a visitor is asked to sign in, and comes back to the same build', async ( {
		page,
	} ) => {
		await page.goto( full() );
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );
		await expect(
			page.getByRole( 'button', { name: 'Save build' } )
		).toBeHidden();
		const signIn = page.getByRole( 'link', {
			name: 'Sign in to save this build',
		} );
		await expect( signIn ).toBeVisible();
		// The shop's My account page, where WooCommerce signs its customers in (D-1702, D-1825), by its ID, which
		// WordPress sends on to the page's own address (D-1664).
		const to = new URL( ( await signIn.getAttribute( 'href' ) ) || '' );
		expect( to.searchParams.get( 'page_id' ) ).toMatch( /^[1-9]\d*$/ );
		const back = to.searchParams.get( 'redirect_to' ) || '';
		expect( back ).toContain( 'cbuild' );
		expect( back ).toContain( String( id( 'builder-test-deck-8-0' ) ) );
		// Signing in on WooCommerce's form comes back to the same build, with Save build offered. A customer of this
		// test's own, so no other test's cart is theirs (#145).
		const user = 'e2e-signin';
		const pass = randomUUID();
		runPhp(
			`$u = get_user_by( 'login', '${ user }' ); if ( ! $u ) { wp_insert_user( array( 'user_login' => '${ user }', 'user_email' => 'shopper+41@example.com', 'user_pass' => '${ pass }', 'role' => 'customer' ) ); } else { wp_set_password( '${ pass }', $u->ID ); }`
		);
		await signIn.click();
		await expect( page ).toHaveURL( /\/my-account\// );
		await page.locator( '#username' ).fill( user );
		await page.locator( '#password' ).fill( pass );
		await page.getByRole( 'button', { name: 'Log in' } ).click();
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );
		expect( new URL( page.url() ).searchParams.toString() ).toContain(
			'cbuild'
		);
		await expect(
			page.getByRole( 'button', { name: 'Save build' } )
		).toBeVisible();
	} );

	// The real-theme runs (Zach, 26 November; D-466): in 1.3.0 the compare's lost rules (D-450) and F32 and F33 all
	// passed on Twenty Twenty-Five and broke on a real theme, so this runs on Kadence and Storefront too.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `a customer saves, opens, saves over and deletes a build under My builds, on ${ theme }`, async ( {
			page,
			context,
			javaScriptEnabled,
		}, info ) => {
			await withLook( context, { theme } );
			// A customer of this test's own, with a cart nothing else writes. The administrator's session is also saved
			// whole by requests the test doesn't make, each with the cart it read as it started: WordPress's heartbeat on
			// an admin screen, and Action Scheduler's queue runner, sent with the administrator's cookies. Under load one
			// ended seconds after the test that sent it, and the cart read 2 before the saves and 0 after (#145).
			await customer( page );
			// Saving is no add: the cart's lines are as they were after both saves (CI run 44119225891).
			const lines = async () =>
				(
					await (
						await page.request.get( '/wp-json/wc/store/v1/cart' )
					).json()
				).items_count as number;
			const before = await lines();
			const name = `E2E ${ info.project.name } ${ Date.now() }`;
			// Its build is deleted however the test ends, by its name: one left by a failed run counts toward My builds'
			// cap of 100 for the customer (TJS-24), as the test below found on a lane's site.
			try {
				await page.goto( full() );
				await expect( heading( page ) ).toHaveText(
					/: Check your build$/
				);
				await page.getByLabel( 'Name it (optional)' ).fill( name );
				await answered( page, () =>
					page.getByRole( 'button', { name: 'Save build' } ).click()
				);
				await expect( page ).toHaveURL( /my-builds/ );
				await expect(
					page.getByText( 'The build is saved. It is listed below.' )
				).toBeVisible();
				const row = page
					.locator( '.cbuild-my-builds__build' )
					.filter( { hasText: name } );
				await expect( row ).toHaveCount( 1 );
				if ( javaScriptEnabled ) {
					// axe runs in the page, so not where scripts are off.
					await axe(
						page,
						'My builds',
						'.woocommerce-MyAccount-content'
					);
				}

				// Open: the builder at the review, checked again, and Save build there updates it.
				await row.getByRole( 'link', { name: 'Open' } ).click();
				await expect( heading( page ) ).toHaveText(
					/: Check your build$/
				);
				expect( page.url() ).toContain( 'cbuild_saved=' );
				await expect(
					page.getByLabel( 'Link to this build' ),
					'the saved build is no part of a shared link'
				).not.toHaveValue( /cbuild_saved/ );
				// answered() waits for the next page's load, so the page it acts on must have had its own: WebKit, pressed
				// before then, sent no form and the wait took the opened page's load for the answer (CI run 44119225891, #50).
				await page.waitForLoadState( 'load' );
				await answered( page, () =>
					page.getByRole( 'button', { name: 'Save build' } ).click()
				);
				await expect(
					page.getByText( 'Your saved build is updated.' )
				).toBeVisible();
				await expect(
					page
						.locator( '.cbuild-my-builds__build' )
						.filter( { hasText: name } ),
					'kept its name, and is one build still'
				).toHaveCount( 1 );
				expect( await lines(), 'nothing was added to the cart' ).toBe(
					before
				);

				await answered( page, () =>
					page
						.locator( '.cbuild-my-builds__build' )
						.filter( { hasText: name } )
						.getByRole( 'button', { name: 'Delete' } )
						.click()
				);
				await expect(
					page.getByText( 'The build is deleted.' )
				).toBeVisible();
				await expect(
					page
						.locator( '.cbuild-my-builds__build' )
						.filter( { hasText: name } )
				).toHaveCount( 0 );

				// Undo (Cowork's 0.8.0 review, F3; D-231): named for the build, reached and pressed by keyboard, and the build
				// is back, with and without JavaScript.
				const undo = page.getByRole( 'button', {
					name: `Undo deleting ${ name }`,
				} );
				await expect( undo ).toBeVisible();
				if ( javaScriptEnabled ) {
					await axe(
						page,
						`${ info.project.name }: My builds, Undo offered`,
						'.woocommerce-MyAccount-content'
					);
					// WooCommerce puts focus on its notice as the page loads and again 500 ms later; answered() waited for the
					// second (CI runs 44289674928, 44307517356, 51035513845; D-4059), so the shopper reaches Undo after both.
					await expect(
						page
							.locator( '[role="alert"]' )
							.filter( { hasText: 'The build is deleted.' } )
					).toBeFocused();
				}
				await undo.focus();
				await expect( undo ).toBeFocused();
				await answered( page, () => page.keyboard.press( 'Enter' ) );
				await expect(
					page.getByText( 'The build is back in My builds.' )
				).toBeVisible();
				const back = page
					.locator( '.cbuild-my-builds__build' )
					.filter( { hasText: name } );
				await expect( back ).toHaveCount( 1 );
				if ( javaScriptEnabled ) {
					// Focus goes where WooCommerce puts it after any action in My account: on its notice, which says the
					// build is back (woocommerce.js, focus_populate_live_region; D-231).
					await expect(
						page.locator( '[role="alert"]' ).filter( {
							hasText: 'The build is back in My builds.',
						} ),
						'focus on the notice that says so'
					).toBeFocused();
				}
				await expect(
					page.locator( '.cbuild-my-builds__undo' ),
					'offered once'
				).toHaveCount( 0 );
				await answered( page, () =>
					back.getByRole( 'button', { name: 'Delete' } ).click()
				);
			} finally {
				runPhp(
					`global $wpdb; $wpdb->delete( \\CreativeBranding\\SkateboardBuilder\\Support\\Tables::builds(), array( 'name' => '${ name }' ) );`
				);
			}
		} );
	}

	// Milestone 14's full set (D-528): on Storefront at an iPad mini's 768 px, the theme's sidebar sits beside the
	// narrowest account column, and with its fresh-install widgets (D-519) it covered My builds' Open, which had run
	// out of the column under it. Each build's controls stay in the column, and each takes its own press.
	const columnNames = [ 'Column setup', 'Column setup two' ];
	const clearColumn = ( index?: number ) =>
		clearBuilds( saver( index ), columnNames );
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		for ( const width of [ 768, 1024 ] ) {
			test( `My builds stays in its column beside the theme's sidebar at ${ width } px, on ${ theme }`, async ( {
				page,
				context,
			} ) => {
				await withLook( context, { theme } );
				await page.setViewportSize( { width, height: 1024 } );
				const picks = {
					...fullBuild(),
				};
				// Two builds, so each row has its Compare box too: the row at its widest. Cleared and saved in the call that
				// makes the customer (D-3762).
				await customer(
					page,
					clearCode( saver(), columnNames ) +
						' ' +
						saveCode(
							saver(),
							fixture().kit,
							columnNames.map( ( name ) => ( { name, picks } ) )
						)
				);
				try {
					await page.goto( '/my-account/my-builds/' );
					const row = page
						.locator( '.cbuild-my-builds__build' )
						.filter( { hasText: columnNames[ 1 ]! } );
					await expect( row ).toHaveCount( 1 );
					const placed = await row.evaluate( ( shown ) => {
						const column = shown
							.closest( '.woocommerce-MyAccount-content' )!
							.getBoundingClientRect();
						return Array.from(
							shown.querySelectorAll< HTMLElement >(
								'a, button, input:not([type=hidden])'
							)
						).map( ( control ) => {
							control.scrollIntoView( { block: 'center' } );
							const box = control.getBoundingClientRect();
							const hit = document.elementFromPoint(
								box.left + box.width / 2,
								box.top + box.height / 2
							);
							return {
								control:
									control.getAttribute( 'aria-label' ) ??
									control.textContent?.trim(),
								inColumn:
									box.left >= Math.floor( column.left ) &&
									box.right <= Math.ceil( column.right ),
								pressed:
									null !== hit && control.contains( hit ),
							};
						} );
					} );
					// Nothing runs out of the frame, a longer French word included (D-528's 32rem was measured in English).
					const frame = page.locator( '.cbuild-my-builds__frame' );
					const spill = await frame.evaluate( ( shown ) => ( {
						wide: shown.scrollWidth,
						room: shown.clientWidth,
						cells: Array.from(
							shown.querySelectorAll< HTMLElement >( 'th, td' )
						)
							.filter(
								( cell ) =>
									cell.scrollWidth > cell.clientWidth + 1
							)
							.map( ( cell ) =>
								cell.textContent?.trim().slice( 0, 40 )
							),
					} ) );
					expect(
						spill.wide,
						'the table in its frame'
					).toBeLessThanOrEqual( spill.room + 1 );
					expect(
						spill.cells,
						'no cell’s words past its edge'
					).toEqual( [] );
					expect( placed.length ).toBeGreaterThanOrEqual( 5 );
					for ( const { control, inColumn, pressed } of placed ) {
						expect(
							{ control, inColumn, pressed },
							'in the column, and its own press'
						).toEqual( { control, inColumn: true, pressed: true } );
					}
				} finally {
					clearColumn();
				}
			} );
		}
	}
} );

test.describe( 'Compare saved builds (#136)', () => {
	const names = [ 'Street setup', 'Park setup', 'Bowl setup' ];

	/**
	 * The test's own builds of the saved builds customer, taken away.
	 *
	 * @param index The worker's place, where no test runs: the running test's by default.
	 */
	const clear = ( index?: number ) => clearBuilds( saver( index ), names );

	// This worker's customer's: a hook runs outside a test, where test.info() has none.
	test.afterAll( ( {}, worker ) => clear( worker.parallelIndex ) );

	/**
	 * Sign in as this worker's customer and save the three builds compared, street, park and bowl, in the shopper's
	 * language: two tests began the same (D-3437).
	 *
	 * @param page The page.
	 * @param info The test's info, for its project.
	 * @return The words to read, by their English and French.
	 */
	const threeSaved = async (
		page: Page,
		info: TestInfo
	): Promise< ( english: string, inFrench: string ) => string > => {
		const street = fullBuild();
		// Park: wheels $2 cheaper. Bowl: a wider deck and its trucks, dearer.
		const builds = [
			street,
			{ ...street, wheels: id( 'builder-test-wheels-52' ) },
			{
				...street,
				deck: id( 'builder-test-deck-8-5' ),
				trucks: id( 'builder-test-trucks-149' ),
			},
		];
		// The customer made, their builds of these names cleared and the three saved, in one call (D-3762).
		await customer(
			page,
			clearCode( saver(), names ) +
				' ' +
				saveCode(
					saver(),
					fixture().kit,
					builds.map( ( picks, at ) => ( {
						name: names[ at ]!,
						picks,
					} ) )
				)
		);
		const french = 'fr-ca' === info.project.name;
		if ( french ) {
			await page.setExtraHTTPHeaders( {
				'x-cbuild-e2e-locale': 'fr_CA',
				'x-cbuild-e2e-translated': '1',
			} );
		}
		return ( english: string, inFrench: string ) =>
			french ? inFrench : english;
	};

	// The real-theme runs (Zach, 26 November; D-466): in 1.3.0 the compare's lost rules (D-450) and F32 and F33 all
	// passed on Twenty Twenty-Five and broke on a real theme, so this runs on Kadence and Storefront too. And on each
	// dark, where the row headers that stay put had the theme's light words on a white ground (ALL-G-5, D-2414).
	for ( const [ theme, scheme ] of [
		[ 'twentytwentyfive', 'light' ],
		[ 'storefront', 'light' ],
		[ 'kadence', 'light' ],
		[ 'storefront', 'dark' ],
		[ 'kadence', 'dark' ],
	] as const ) {
		test( `three builds compared by keyboard in a table that says what differs in words, on ${ theme }${
			'dark' === scheme ? ', dark' : ''
		}`, async ( { page, context, javaScriptEnabled }, info ) => {
			await withLook( context, { theme, scheme } );
			const say = await threeSaved( page, info );
			await page.goto( '/my-account/my-builds/' );

			// Each row names its build on a phone too, where WooCommerce's small-screen styles hide a responsive table's
			// row headers, so a box is never ticked for a build the shopper can't see (D-412).
			for ( const name of names ) {
				await expect(
					page.locator( '.cbuild-my-builds__name' ).filter( {
						hasText: name,
					} ),
					'the row says which build it is'
				).toBeVisible();
			}

			// Chosen by keyboard: each build's box, then the one button.
			for ( const name of names ) {
				const box = page.getByRole( 'checkbox', {
					name: say( `Compare ${ name }`, `Comparer ${ name }` ),
				} );
				await box.focus();
				await page.keyboard.press( 'Space' );
				await expect( box ).toBeChecked();
			}
			await page
				.getByRole( 'button', {
					name: say(
						'Compare the ticked builds',
						'Comparer les montages cochés'
					),
				} )
				.focus();
			await answered( page, () => page.keyboard.press( 'Enter' ) );
			expect( decodeURIComponent( page.url() ) ).toContain(
				'cbuild_compare[]='
			);

			const caption = say(
				"Your builds side by side, at today's prices",
				'Vos montages côte à côte, aux prix d’aujourd’hui'
			);
			const table = page.getByRole( 'table', { name: caption } );
			await expect( table ).toBeVisible();
			await expect( table.getByRole( 'columnheader' ) ).toHaveText( [
				say( 'Part', 'Pièce' ),
				// In the order chosen: My builds lists the last saved first.
				/^\s*Bowl setup/,
				/^\s*Park setup/,
				/^\s*Street setup/,
			] );
			const differs = say( 'Differs', 'Diffère' );
			await expect(
				// The kinds in French too, where the kit keeps the plugin's own labels (#448, D-4293).
				table.getByRole( 'rowheader', {
					name: `${ say( 'Wheels', 'Roues' ) } ${ differs }`,
				} ),
				'a row that differs says so in words'
			).toBeVisible();
			await expect(
				table.getByRole( 'rowheader', {
					name: say( 'Bearings', 'Roulements' ),
					exact: true,
				} ),
				'a row the same in each is not marked'
			).toBeVisible();
			const gaps = table
				.getByRole( 'row' )
				.filter( {
					has: page.getByRole( 'rowheader', {
						name: say( 'Price difference', 'Écart de prix' ),
					} ),
				} )
				.getByRole( 'cell' );
			await expect( gaps ).toHaveText( [
				/ more than the lowest$| de plus que le plus bas$/,
				say( 'Lowest total', 'Total le plus bas' ),
				/ more than the lowest$| de plus que le plus bas$/,
			] );
			await expect(
				table.getByRole( 'link', {
					name: say( 'Open Park setup', 'Ouvrir Park setup' ),
				} )
			).toBeVisible();

			// The region takes focus, to scroll by keyboard; the page itself never scrolls sideways.
			const region = page.getByRole( 'region', { name: caption } );
			// Reached by Tab from the link before it: in the tab order, not only focusable by a script.
			await page
				.getByRole( 'link', {
					name: say( 'Back to My builds', 'Retour à Mes montages' ),
				} )
				.focus();
			await page.keyboard.press( 'Tab' );
			await expect( region ).toBeFocused();
			const sizes = () =>
				page.evaluate( () => {
					const box = document.querySelector( '.cbuild-compare' )!;
					return {
						scroll: box.scrollWidth,
						client: box.clientWidth,
						left: Math.abs( box.scrollLeft ),
						page: document.documentElement.scrollWidth,
						view: document.documentElement.clientWidth,
						columns: [
							...document.querySelectorAll(
								'.cbuild-compare__build'
							),
						].map( ( th ) => th.getBoundingClientRect().width ),
					};
				} );
			const measured = await sizes();
			expect(
				measured.page,
				'no sideways scroll of the page'
			).toBeLessThanOrEqual( measured.view );
			for ( const width of measured.columns ) {
				expect(
					width,
					'a build a column, at least 14rem'
				).toBeGreaterThanOrEqual( 14 * 16 - 1 );
			}
			if ( info.project.name.includes( 'phone' ) ) {
				expect(
					measured.columns[ 0 ],
					'about one build in view at a time'
				).toBeGreaterThan( measured.client / 2 );
				expect( measured.scroll, 'the region scrolls' ).toBeGreaterThan(
					measured.client
				);
				// The arrow keys scroll the focused region in Chromium and Firefox. Playwright's WebKit scrolled nothing for
				// them here, so there the region's focus and its overflow, which are the page's part, are what is held.
				if ( ! info.project.name.startsWith( 'webkit' ) ) {
					await page.keyboard.press( 'ArrowRight' );
					await expect
						.poll( async () => ( await sizes() ).left )
						.toBeGreaterThan( 0 );
				}
			}
			if ( javaScriptEnabled ) {
				await axe(
					page,
					`${ info.project.name }: compare`,
					'.woocommerce-MyAccount-content'
				);
			}

			await page
				.getByRole( 'link', {
					name: say( 'Back to My builds', 'Retour à Mes montages' ),
				} )
				.click();
			await expect( page.locator( '.cbuild-my-builds' ) ).toBeVisible();
		} );
	}

	// Milestone 13's walkthrough (D-450): Kadence and Storefront dequeue WooCommerce's `woocommerce-general`, which
	// held the compare's rules, so on a phone the table lost its scroll region and the third build was cut off where
	// no one could reach it, and the row tints and the Differs mark were plain text. On the plugin's own handle, every
	// build's column is reached by scrolling the region, on either theme.
	for ( const theme of [ 'kadence', 'storefront' ] ) {
		test( `every build's column is reached in the compare's region on a phone, on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			const say = await threeSaved( page, info );
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 390, height: 844 } );
			await page.goto( '/my-account/my-builds/' );
			for ( const name of names ) {
				await page
					.getByRole( 'checkbox', {
						name: say( `Compare ${ name }`, `Comparer ${ name }` ),
					} )
					.check();
			}
			await answered( page, () =>
				page
					.getByRole( 'button', {
						name: say(
							'Compare the ticked builds',
							'Comparer les montages cochés'
						),
					} )
					.click()
			);
			const region = page.locator( '.cbuild-compare' );
			await expect( region ).toBeVisible();
			const columns = page.locator( '.cbuild-compare__build' );
			await expect( columns ).toHaveCount( 3 );
			expect(
				await region.evaluate(
					( box ) => getComputedStyle( box ).overflowX
				),
				'the region scrolls sideways'
			).toBe( 'auto' );
			// Each column, scrolled into view inside the region (in either direction, for rtl), lies inside it.
			for ( let at = 0; at < 3; at++ ) {
				const inside = await page.evaluate( ( index ) => {
					const box = document.querySelector( '.cbuild-compare' )!;
					const th = document.querySelectorAll(
						'.cbuild-compare__build'
					)[ index ]!;
					th.scrollIntoView( {
						block: 'nearest',
						inline: 'nearest',
					} );
					const outer = box.getBoundingClientRect();
					const cell = th.getBoundingClientRect();
					return {
						left: cell.left >= outer.left - 1,
						right: cell.right <= outer.right + 1,
						page:
							document.documentElement.scrollWidth <=
							document.documentElement.clientWidth,
					};
				}, at );
				expect(
					inside,
					`build ${ at + 1 }'s column reached in the region, and never by scrolling the page`
				).toEqual( { left: true, right: true, page: true } );
			}
			// Scrolled to the last build, every row still says what it is: the row headers stay at the region's start,
			// on a ground of their own, and the build's words are beside them, not under them (F37, #160).
			const rows = await page.evaluate( () => {
				const box = document.querySelector( '.cbuild-compare' )!;
				const outer = box.getBoundingClientRect();
				const column = [
					...document.querySelectorAll( '.cbuild-compare__build' ),
				].at( -1 )!;
				const last = column.getBoundingClientRect();
				// The column's words start inside its padding: a header over the padding alone covers none of them.
				const padding = parseFloat(
					getComputedStyle( column ).paddingInlineStart
				);
				return [
					...box.querySelectorAll( 'tbody th[scope="row"]' ),
				].map( ( th ) => {
					const cell = th.getBoundingClientRect();
					const ground = getComputedStyle( th ).backgroundColor;
					return {
						name: ( th.textContent ?? '' ).trim().slice( 0, 24 ),
						inView:
							cell.left >= outer.left - 1 &&
							cell.right <= outer.right + 1,
						clear:
							Math.min( cell.right, last.right ) -
								Math.max( cell.left, last.left ) <=
							padding + 1,
						ground:
							'transparent' !== ground &&
							! /, 0\)$/.test( ground ),
					};
				} );
			} );
			expect(
				rows.length,
				'the compare has row headers'
			).toBeGreaterThan( 3 );
			for ( const row of rows ) {
				expect(
					row,
					`"${ row.name }" with the last build in view`
				).toEqual( {
					...row,
					inView: true,
					clear: true,
					ground: true,
				} );
			}
			const differs = page
				.locator( '.cbuild-compare__mark' )
				.filter( { hasText: say( 'Differs', 'Diffère' ) } )
				.first();
			await differs.scrollIntoViewIfNeeded();
			await expect( differs, 'the Differs mark' ).toBeVisible();
			expect(
				await differs.evaluate(
					( el ) => getComputedStyle( el ).borderTopStyle
				),
				'drawn as a mark, not plain words'
			).toBe( 'solid' );
		} );
	}
} );

// Spec: A saved build that has changed (D-254), and "Build a complete with this deck". The spec reviewer's M10
// finding B3.
test.describe( 'A saved build that has changed, and the deck page', () => {
	test.afterAll( () => {
		runPhp(
			`$p = wc_get_product( ${ id( 'builder-test-wheels-54' ) } ); $p->set_stock_status( 'instock' ); $cbuild_index( $p ); $p = wc_get_product( ${ id( 'builder-test-bearings' ) } ); $p->set_regular_price( '15' ); $cbuild_index( $p );`
		);
	} );

	test( 'opens with what changed, its heading in focus, and Use these or Choose myself', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		await login( page );
		const name = `Changed ${ info.project.name } ${ Date.now() }`;
		// Its build is deleted however the test ends: one left a run reached My builds' cap of 100 on a lane's site, and
		// every save after it was refused (M12's combined /verify).
		try {
			await page.goto(
				linkTo( {
					...fullBuild(),
					step: 'review',
				} )
			);
			await page.getByLabel( 'Name it (optional)' ).fill( name );
			await answered( page, () =>
				page.getByRole( 'button', { name: 'Save build' } ).click()
			);
			await expect( page ).toHaveURL( /my-builds/ );

			runPhp(
				`$p = wc_get_product( ${ id( 'builder-test-wheels-54' ) } ); $p->set_stock_status( 'outofstock' ); $cbuild_index( $p ); $p = wc_get_product( ${ id( 'builder-test-bearings' ) } ); $p->set_regular_price( '16' ); $cbuild_index( $p );`
			);
			const open = async () => {
				await page.goto( '/my-account/my-builds/' );
				await page
					.locator( '.cbuild-my-builds__build' )
					.filter( { hasText: name } )
					.getByRole( 'link', { name: 'Open' } )
					.click();
				const changed = page.getByRole( 'heading', {
					name: 'Your build has changed',
				} );
				await expect( changed ).toBeVisible();
				if ( javaScriptEnabled ) {
					await expect( changed ).toBeFocused();
				}
				return changed;
			};

			await open();
			await expect(
				page.getByText( 'Wheels: Builder test wheels 54 is sold out.' )
			).toBeVisible();
			await expect(
				page.getByText( /^Closest fit: Builder test wheels / )
			).toBeVisible();
			await expect(
				page.getByText(
					/^Builder test bearings: .*15\.00 when you saved, .*16\.00 now$/
				)
			).toBeVisible();
			if ( javaScriptEnabled ) {
				await axe( page, 'a saved build that has changed', '.cbuild' );
			}
			await moveTo( page, 'Use these', /: Check your build$/ );
			// The review's heading is on the page under the panel already, so the panel's going away is the move's end.
			await expect(
				page.getByRole( 'heading', { name: 'Your build has changed' } )
			).toHaveCount( 0 );
			await page.waitForLoadState( 'load' );
			await expect(
				page
					.locator( '.cbuild-review' )
					.getByText( 'Builder test wheels 54' )
			).toHaveCount( 0 );

			await open();
			await moveTo( page, 'Choose myself', /: Choose your wheels$/ );
		} finally {
			runPhp(
				`global $wpdb; $wpdb->delete( \\CreativeBranding\\SkateboardBuilder\\Support\\Tables::builds(), array( 'name' => '${ name }' ) );`
			);
		}
	} );

	// The spec reviewer's M10 minor M3: "with that deck picked, its width with it". On a variable deck's page the
	// button follows the variation chosen in WooCommerce's form, and goes back to its own link when it is cleared.
	test( "a variable deck's button opens the variation chosen in its form", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			"WooCommerce's variation form needs a script; without one the button opens the first in stock."
		);
		makeVariableDeck( VARIABLE_DECK );
		try {
			const wide = idOf( 'builder-test-deck-variable-8.5' );
			await page.goto( `/?p=${ idOf( 'builder-test-deck-variable' ) }` );
			const start = page.getByRole( 'link', {
				name: 'Build a complete with this deck',
			} );
			const own = await start.getAttribute( 'href' );
			await page
				.locator( 'select[name="attribute_width"]' )
				.selectOption( '8.5' );
			await expect( start ).toHaveAttribute(
				'href',
				new RegExp( `cbuild%5Bdeck%5D=${ wide }$` )
			);
			await page
				.locator( 'select[name="attribute_width"]' )
				.selectOption( '' );
			await expect( start ).toHaveAttribute( 'href', own ?? '' );
			await page
				.locator( 'select[name="attribute_width"]' )
				.selectOption( '8.5' );
			// WooCommerce slides the variation's details open, which moves the button under a press: in WebKit one
			// press in eight landed where it had been and went nowhere. The press waits for the page to be still.
			await page.waitForFunction(
				() =>
					0 ===
					(
						window as unknown as {
							jQuery: ( selector: string ) => { length: number };
						}
					 ).jQuery( ':animated' ).length,
				undefined,
				{ polling: WAIT_POLLING }
			);
			await start.click();
			await expect( heading( page ) ).toHaveText(
				/: Choose your trucks$/
			);
			expect( page.url() ).toContain( `cbuild%5Bdeck%5D=${ wide }` );
		} finally {
			deleteVariableDeck( VARIABLE_DECK );
		}
	} );

	test( "a deck's page starts a build with that deck, past the width question", async ( {
		page,
	}, info ) => {
		await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
		const start = page.getByRole( 'link', {
			name: 'Build a complete with this deck',
		} );
		await expect( start ).toHaveAttribute( 'rel', /nofollow/ );
		await start.click();
		await expect( heading( page ) ).toHaveText( /: Choose your trucks$/ );
		expect( page.url() ).toContain(
			`cbuild%5Bdeck%5D=${ id( 'builder-test-deck-8-25' ) }`
		);
		await expect( page.locator( '.cbuild-width' ) ).toBeHidden();
		// The deck's width came with it (the spec reviewer's M10 m3): back on the deck step, 8.25″ is the width shown.
		await page
			.locator( '.cbuild-progress__step' )
			.first()
			.getByRole( 'link' )
			.click();
		await expect( heading( page ) ).toHaveText( /: Choose your deck$/ );
		await expect(
			page.locator( '.cbuild-width__option[aria-pressed="true"]' )
		).toContainText( inLocale( info.project.name, '8.25' ) );
	} );
} );
