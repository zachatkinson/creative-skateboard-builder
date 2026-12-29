import { test, expect } from './support/test';
import { axe } from './support/axe';
import { wp } from './support/cli';
import { php, phpValue } from './support/php';
import { login } from './support/login';

/**
 * WooCommerce > Builder > Overview (#391, D-4065): the page's first tab and its own address. "Set up the builder",
 * ticked from the shop's state, which the shop hides for the site and shows again with a form that needs no script;
 * four tiles, each a heading, a figure, a line and a link; the graphics waiting; the plugin's Site Health results.
 * Server markup alone, axe-clean, and whole at 320 px.
 */

const OVERVIEW = '/wp-admin/admin.php?page=cbuild';
const REGION = '#wpbody-content .wrap';

test.describe( 'WooCommerce > Builder > Overview', () => {
	test.beforeEach( () => {
		wp( `eval "delete_option( 'cbuild_setup_hidden' );"` );
	} );

	test.afterAll( () => {
		wp( `eval "delete_option( 'cbuild_setup_hidden' );"` );
	} );

	test( 'the page opens on the Overview, its first tab, with the setup list, four tiles and the two lists', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await login( page );
		await page.goto( OVERVIEW );
		const nav = page.getByRole( 'navigation', { name: 'Builder' } );
		await expect( nav.getByRole( 'link' ).first() ).toHaveText(
			'Overview'
		);
		await expect( nav.locator( '[aria-current="page"]' ) ).toHaveText(
			'Overview'
		);

		const setup = page.locator( '.cbuild-overview__setup' );
		await expect(
			setup.getByRole( 'heading', {
				level: 2,
				name: 'Set up the builder',
			} )
		).toBeVisible();
		await expect( setup.getByRole( 'listitem' ) ).toHaveCount( 6 );
		await expect(
			setup.getByText( /^\d of 6 steps? done$/ )
		).toBeVisible();

		const tiles = page.locator( '.cbuild-overview__tiles > li' );
		await expect( tiles.getByRole( 'heading', { level: 2 } ) ).toHaveText( [
			'Graphics to approve',
			'Catalogue check',
			'Kits',
			'Decks that take a graphic',
		] );
		for ( const tile of await tiles.all() ) {
			await expect( tile.getByRole( 'link' ) ).toHaveCount( 1 );
			const box = ( await tile.getByRole( 'link' ).boundingBox() )!;
			expect( box.height ).toBeGreaterThanOrEqual( 24 );
		}
		await expect(
			page.getByRole( 'heading', {
				level: 2,
				name: 'Graphics waiting for your review',
			} )
		).toBeVisible();
		await expect(
			page.getByRole( 'link', {
				name: 'Open Site Health for every test',
			} )
		).toBeVisible();
		// No script of the screen's own: the Overview is the server's markup.
		await expect(
			page.locator(
				'script[src*="cbuild-admin"], script[id^="cbuild-admin"]'
			)
		).toHaveCount( 0 );
		if ( javaScriptEnabled ) {
			await axe( page, 'the Overview', REGION );
		}
	} );

	test( 'the shop hides the setup list for the site and shows it again, with or without a script', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await login( page );
		await page.goto( OVERVIEW );
		await page.getByRole( 'button', { name: 'Hide this list' } ).click();
		await expect( page ).toHaveURL( /page=cbuild$/ );
		await expect(
			page.getByRole( 'heading', { name: 'Set up the builder' } )
		).toHaveCount( 0 );
		const show = page.getByRole( 'button', {
			name: 'Show the setup list',
		} );
		await expect( show ).toBeVisible();
		if ( javaScriptEnabled ) {
			await axe( page, 'the Overview with the list hidden', REGION );
		}
		await show.click();
		await expect(
			page.getByRole( 'heading', { name: 'Set up the builder' } )
		).toBeVisible();
	} );

	test( 'at 320 px the Overview fits the screen, its tiles one under another', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 800 } );
		await login( page );
		await page.goto( OVERVIEW );
		const tiles = page.locator( '.cbuild-overview__tiles > li' );
		const lefts = await tiles.evaluateAll( ( all ) =>
			all.map( ( one ) => Math.round( one.getBoundingClientRect().left ) )
		);
		expect( new Set( lefts ).size ).toBe( 1 );
		expect(
			await page.evaluate(
				() =>
					document.documentElement.scrollWidth <=
					document.documentElement.clientWidth
			)
		).toBe( true );
	} );

	test( "a tile leads to the Orders list's graphics to approve", async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( OVERVIEW );
		await page
			.locator( '[data-tile="graphics"]' )
			.getByRole( 'link', { name: 'Review them' } )
			.click();
		await expect( page ).toHaveURL( /cbuild_to_approve=1/ );
		await expect(
			page.locator( '#wpbody-content h1' ).first()
		).toBeVisible();
	} );

	test( 'the Products list at the decks that take a graphic names its view, current in place of All', async ( {
		page,
	} ) => {
		await login( page );
		await page.goto(
			'/wp-admin/edit.php?post_type=product&cbuild_takes_graphic=1'
		);
		// Each view's item has its key as its class, as WordPress writes them: found so in every language.
		const views = page.locator( '.subsubsub' );
		const decks = views.locator( '.cbuild_takes_graphic a' );
		await expect( views.locator( '.current' ) ).toHaveCount( 1 );
		await expect( decks ).toHaveClass( 'current' );
		await expect( decks ).toHaveAttribute( 'aria-current', 'page' );
		await expect( decks ).toHaveText( /\S \(\d+\)$/ );
		await views.locator( '.all a' ).click();
		await expect( page ).not.toHaveURL( /cbuild_takes_graphic/ );
		await expect( views.locator( '.all a' ) ).toHaveClass( 'current' );
		await expect( views.locator( '.current' ) ).toHaveCount( 1 );
	} );
} );

/**
 * WooCommerce Home's "Things to do next" gains "Set up the skateboard builder" (#391, D-4066). Home reads its lists
 * over REST, where the builder's admin hooks are built after `init` (D-4111). WooCommerce's own setup wizard and its
 * setup list are put out of the way for the test, through WooCommerce's options, and put back after.
 */
test.describe( "WooCommerce Home's task", () => {
	const OPTIONS = [
		'woocommerce_onboarding_profile',
		'woocommerce_task_list_hidden_lists',
	];
	const kept = new Map< string, string | null >();

	test.beforeAll( () => {
		for ( const option of OPTIONS ) {
			try {
				kept.set(
					option,
					wp( `option get ${ option } --format=json` )
				);
			} catch {
				kept.set( option, null );
			}
		}
		wp(
			`option update woocommerce_onboarding_profile '{"skipped":true}' --format=json`
		);
		wp(
			`option update woocommerce_task_list_hidden_lists '["setup"]' --format=json`
		);
	} );

	test.afterAll( () => {
		// Put back through PHP, as a value, so a stored profile with an apostrophe in it can't break a shell's quoting
		// and leave WooCommerce's options changed (TJS-20).
		for ( const [ option, value ] of kept ) {
			php(
				null === value
					? `delete_option( ${ phpValue( option ) } );`
					: `update_option( ${ phpValue( option ) }, ${ phpValue(
							JSON.parse( value ) as unknown
						) } );`
			);
		}
	} );

	test( 'Things to do next lists Set up the skateboard builder, which opens the Overview', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'WooCommerce Home is drawn by its script'
		);
		await login( page );
		await page.goto( '/wp-admin/admin.php?page=wc-admin' );
		const task = page.getByRole( 'button', {
			name: /Set up the skateboard builder/,
		} );
		await expect( task ).toBeVisible();
		await task.click();
		await expect( page ).toHaveURL( /page=cbuild/ );
	} );
} );
