import { test, expect, Page } from './support/test';
import { axe } from './support/axe';
import { wp } from './support/cli';
import { login } from './support/login';

/**
 * WooCommerce > Builder's header (docs/research/admin-styling-2026.md, Must 2 and 3; D-1020): one band in core 7.x's
 * style, with the page's one h1, the tab's sentence under it, and the tab's main action at its right; the tabs under
 * it as a `nav` of links, the current one `aria-current="page"`, drawn by the server, so they work with no script, and
 * on a phone on one line that scrolls sideways, as WooCommerce's do. No h2 repeats the tab. Spec tables' Add chart
 * opens a modal with the maker's name, Add and Cancel, which sends the server's own form, and with no script is a link
 * to that form. A chart's page has breadcrumbs. axe-clean in each state.
 */

// From 1.14.0 the page's own address is the Overview's, and Spec tables has its tab (#391, D-4073).
const OVERVIEW = '/wp-admin/admin.php?page=cbuild';
const PAGE = `${ OVERVIEW }&tab=tables`;
const REGION = '#wpbody-content .wrap';
const NAME = 'Header test chart';

const TABS: Array< {
	name: string;
	url: string;
	sentence: RegExp;
	action: string | null;
} > = [
	{
		name: 'Overview',
		url: OVERVIEW,
		sentence: /^What needs you, and how the builder stands/,
		action: 'Add a kit',
	},
	{
		name: 'Spec tables',
		url: PAGE,
		sentence: /^A truck maker's size chart/,
		action: 'Add a chart',
	},
	{
		name: 'Import and export',
		url: `${ OVERVIEW }&tab=import`,
		sentence: /^Set the specs of many parts at once/,
		action: null,
	},
	{
		name: 'Catalogue check',
		url: `${ OVERVIEW }&tab=check`,
		sentence: /^Finds what keeps a part out of the builder/,
		action: 'Run the check',
	},
];

// The header's main action: Add a chart a link to the form with no script and a button with one; the Overview's Add a
// kit a link to the product screen either way.
function action( page: Page, name: string, javaScriptEnabled: boolean ) {
	const link =
		'Add a kit' === name ||
		( ! javaScriptEnabled && 'Add a chart' === name );
	return page
		.locator( '.cbuild-header' )
		.getByRole( link ? 'link' : 'button', { name, exact: true } );
}

// Deletes the chart an earlier run left behind, if one did.
function reset() {
	const ids = wp(
		`post list --post_type=cbuild_spec_table --title="${ NAME }" --post_status=any --format=ids`
	).trim();
	if ( '' !== ids ) {
		wp( `post delete ${ ids } --force` );
	}
}

test.describe( "WooCommerce > Builder's header", () => {
	// The last run of the check is kept until the next (D-790): each test starts from a check never run.
	test.beforeEach( () => {
		wp(
			`eval "delete_option( 'cbuild_check_run' ); delete_option( 'cbuild_check_fresh' );"`
		);
	} );

	for ( const tab of TABS ) {
		test( `${ tab.name }: one h1, the sentence under it, the main action at its right, and the tabs as links`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await login( page );
			await page.goto( tab.url );
			const header = page.locator( '.cbuild-header' );

			// One h1, the page's, in the header; no h2 repeats the tab's name.
			await expect( page.locator( '#wpbody-content h1' ) ).toHaveCount(
				1
			);
			await expect(
				header.getByRole( 'heading', { level: 1, name: 'Builder' } )
			).toBeVisible();
			await expect(
				page.getByRole( 'heading', { name: tab.name, exact: true } )
			).toHaveCount( 0 );
			await expect(
				header.locator( '.cbuild-header__subtitle' )
			).toHaveText( tab.sentence );

			// The tabs: a nav of links, the current one marked, drawn by the server.
			const nav = header.getByRole( 'navigation', { name: 'Builder' } );
			const links = nav.getByRole( 'link' );
			await expect( links ).toHaveText( TABS.map( ( one ) => one.name ) );
			await expect( nav.locator( '[aria-current="page"]' ) ).toHaveText(
				tab.name
			);
			await expect( nav.locator( '[aria-current]' ) ).toHaveCount( 1 );
			// Underlined, as core's and WooCommerce's are: no box, and a line under the current one alone.
			const current = nav.getByRole( 'link', { name: tab.name } );
			await expect( current ).toHaveCSS(
				'background-color',
				'rgba(0, 0, 0, 0)'
			);
			await expect( current ).toHaveCSS( 'border-bottom-style', 'solid' );
			await expect( current ).toHaveCSS( 'border-bottom-width', '2px' );
			await expect( current ).toHaveCSS( 'border-top-style', 'none' );

			// The main action, at the header's end; none on a tab with none.
			const buttons = header.locator(
				'.cbuild-header__actions :is(a, button, input[type="submit"])'
			);
			if ( null === tab.action ) {
				await expect( buttons ).toHaveCount( 0 );
			} else {
				await expect( buttons ).toHaveCount( 1 );
				const main = action( page, tab.action, javaScriptEnabled );
				await expect( main ).toBeVisible();
				await expect( main ).toHaveClass(
					/\bbutton-primary\b|is-primary/
				);
				const box = ( await main.boundingBox() )!;
				const band = ( await header
					.locator( '.cbuild-header__bar' )
					.boundingBox() )!;
				const viewport = page.viewportSize()!;
				// Inside the screen, on a phone as on a desktop.
				expect( box.x ).toBeGreaterThanOrEqual( 0 );
				expect( box.x + box.width ).toBeLessThanOrEqual(
					viewport.width
				);
				// At the band's end: right in a left-to-right page, left in a right-to-left one.
				const rtl =
					'rtl' ===
					( await page.locator( 'html' ).getAttribute( 'dir' ) );
				if ( viewport.width > 782 ) {
					if ( rtl ) {
						expect( box.x - band.x ).toBeLessThan( 40 );
					} else {
						expect(
							band.x + band.width - ( box.x + box.width )
						).toBeLessThan( 40 );
					}
				}
			}

			// On every width the tabs stay on one line: a narrow screen scrolls them sideways.
			const tops = await links.evaluateAll( ( all ) =>
				all.map( ( one ) =>
					Math.round( one.getBoundingClientRect().top )
				)
			);
			expect( new Set( tops ).size ).toBe( 1 );
			expect(
				await nav.evaluate(
					( one ) => getComputedStyle( one ).overflowX
				)
			).toBe( 'auto' );
			// And the page itself never scrolls sideways for them.
			expect(
				await page.evaluate(
					() =>
						document.documentElement.scrollWidth <=
						document.documentElement.clientWidth
				)
			).toBe( true );

			if ( javaScriptEnabled ) {
				await axe( page, `${ tab.name }'s header`, REGION );
			}
		} );
	}

	test( 'with no script, Add chart is a link to the form that adds a chart', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( javaScriptEnabled, 'The page with no script.' );
		await login( page );
		await page.goto( PAGE );
		await action( page, 'Add a chart', false ).click();
		await expect( page ).toHaveURL( /#cbuild-add$/ );
		await expect( page.getByLabel( "Maker's name" ) ).toBeInViewport();
		await expect(
			page.getByRole( 'heading', { name: 'Add a chart', level: 2 } )
		).toBeVisible();
	} );

	test( 'with a script, Add chart opens a modal that takes focus, closes on Escape, gives focus back, and adds a chart', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The modal, which needs a script.' );
		reset();
		await login( page );
		await page.goto( PAGE );
		const add = action( page, 'Add a chart', true );
		// The form under the table is the page with no script: with one, the modal is.
		await expect(
			page.getByRole( 'heading', { name: 'Add a chart', level: 2 } )
		).toBeHidden();

		await add.click();
		const modal = page.getByRole( 'dialog', { name: 'Add a chart' } );
		await expect( modal ).toBeVisible();
		// The one field, required, so the browser holds an empty name: DataForm marks the optional where most are
		// required, so its label is the field's alone.
		const name = modal.getByLabel( "Maker's name", { exact: true } );
		await expect( name ).toHaveAttribute( 'required', '' );
		await expect( name ).toBeFocused();
		await axe( page, 'Add a chart, in its modal', '[role="dialog"]' );
		await page.keyboard.press( 'Escape' );
		await expect( modal ).toBeHidden();
		await expect( add ).toBeFocused();

		// Cancel closes it as well, and gives focus back.
		await add.click();
		await modal.getByRole( 'button', { name: 'Cancel' } ).click();
		await expect( modal ).toBeHidden();
		await expect( add ).toBeFocused();

		// Add sends the server's own form, with its nonce, and opens the new chart.
		await add.click();
		await name.fill( NAME );
		await Promise.all( [
			page.waitForURL( /table=\d+/ ),
			modal
				.getByRole( 'button', { name: 'Add chart', exact: true } )
				.click(),
		] );
		await expect( page.getByText( 'The chart was added.' ) ).toBeVisible();
		await expect(
			page.getByRole( 'heading', { level: 1, name: NAME } )
		).toBeVisible();
		reset();
	} );

	test( "a chart's page has breadcrumbs to Spec tables, and the maker as its h1", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await login( page );
		await page.goto( PAGE );
		await page
			.locator( '#wpbody-content' )
			.getByRole( 'link', { name: 'Independent', exact: true } )
			.first()
			.click();
		await expect( page ).toHaveURL( /table=\d+/ );
		const header = page.locator( '.cbuild-header' );
		const crumbs = header.getByRole( 'navigation', {
			name: 'Breadcrumbs',
		} );
		await expect( crumbs.getByRole( 'link' ) ).toHaveText( [
			'Spec tables',
		] );
		await expect( page.locator( '#wpbody-content h1' ) ).toHaveCount( 1 );
		await expect(
			header.getByRole( 'heading', { level: 1, name: 'Independent' } )
		).toBeVisible();
		if ( javaScriptEnabled ) {
			await axe( page, "a chart's header", REGION );
		}
		await crumbs.getByRole( 'link', { name: 'Spec tables' } ).click();
		await expect( page ).toHaveURL( /page=cbuild&tab=tables$/ );
	} );
} );
