import { test, expect } from './support/test';
import { axe } from './support/axe';
import { wp } from './support/cli';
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
} );
