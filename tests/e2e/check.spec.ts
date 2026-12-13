import { test, expect, Page } from './support/test';
import { core } from './support/admin-kit/core-words';
import { axe } from './support/axe';
import { openProductBoxes, wp } from './support/cli';
import { login } from './support/login';
import { forgetView } from './support/admin-kit/views';

/**
 * WooCommerce > Builder, Catalogue check (milestone 3): the check runs when asked, lists a part that names a chart
 * the shop no longer has, and links to the part's own fields. The form is a plain post, so this runs with scripts
 * off as well. axe-clean before the check and with its findings.
 */

const TAB = '/wp-admin/admin.php?page=cbuild&tab=check';
const REGION = '#wpbody-content .wrap';
const SKU = 'smoke-test-deck';
const FOUND = "It names a maker's chart that is no longer there.";

// Takes the chart's name off the part. WP-CLI's own delete fails when there is nothing to delete; this does not.
function forget( part: string ) {
	wp( `eval "delete_post_meta( ${ part }, '_cbuild_spec_table' );"` );
}

async function run( page: Page, button: string ) {
	await page.getByRole( 'button', { name: button, exact: true } ).click();
	await expect( page.getByRole( 'status' ) ).toBeVisible();
}

// Every box of the product editor open, whatever a test before left (#282, D-2454).
test.beforeEach( () => {
	openProductBoxes();
} );

test.describe( 'WooCommerce > Builder, Catalogue check', () => {
	let deck = '';

	test.beforeAll( () => {
		deck = wp( `wc product list --sku=${ SKU } --field=id --user=1` );
	} );

	test.afterAll( () => {
		forget( deck );
	} );

	// The last run is kept until the next (D-790): each test starts from a check never run.
	test.beforeEach( () => {
		wp(
			`eval "delete_option( 'cbuild_check_run' ); delete_option( 'cbuild_check_fresh' );"`
		);
	} );

	test( 'the check lists a part that names a missing chart, with a link to its fields', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		wp(
			`post meta update ${ deck } _cbuild_spec_table '{"table":999999,"size":"1"}' --format=json`
		);
		await login( page );
		await page.goto( TAB );
		await expect(
			page.getByRole( 'heading', { name: 'Builder', level: 1 } )
		).toBeVisible();
		await expect(
			page.getByRole( 'link', { name: 'Catalogue check' } )
		).toHaveAttribute( 'aria-current', 'page' );
		// Nothing is read until the check is asked for.
		await expect( page.getByRole( 'status' ) ).toHaveCount( 0 );
		if ( javaScriptEnabled ) {
			await axe( page, 'the Catalogue check, before it runs', REGION );
		}

		// By keyboard: the button is the form's only control.
		await page.getByRole( 'button', { name: 'Run the check' } ).focus();
		await page.keyboard.press( 'Enter' );
		await expect( page.getByRole( 'status' ) ).toContainText(
			/The check found \d+ things? to fix\./
		);
		const row = page.getByRole( 'row' ).filter( { hasText: FOUND } );
		await expect( row ).toHaveCount( 1 );
		await expect( row.getByRole( 'link' ) ).toHaveAttribute(
			'href',
			// The chart's own field, where the finding is fixed (D-791).
			new RegExp( `post=${ deck }&action=edit#cbuild-spec-chart$` )
		);
		await expect(
			page.getByRole( 'region', { name: 'What it found' } )
		).toBeVisible();
		if ( javaScriptEnabled ) {
			await axe( page, 'the Catalogue check, with findings', REGION );
		}

		// The link lands on the part's own screen, with its Part specs open where scripts run.
		await row.getByRole( 'link' ).click();
		await expect( page ).toHaveURL( /post\.php\?post=\d+&action=edit/ );
		if ( javaScriptEnabled ) {
			await expect( page.locator( '#cbuild_part_specs' ) ).toBeVisible();
			// Focus follows: a keyboard lands in the panel, not at the top of the page.
			await expect(
				page.locator( '#cbuild_part_specs :focus' )
			).toHaveCount( 1 );
			await expect(
				page.locator( '#general_product_data' )
			).toBeHidden();
		}

		// Fixed, the part is no longer listed.
		forget( deck );
		await page.goto( TAB );
		await run( page, 'Run the check again' );
		await expect(
			page.getByRole( 'row' ).filter( { hasText: FOUND } )
		).toHaveCount( 0 );
		await expect(
			page.getByRole( 'button', { name: 'Run the check again' } )
		).toBeVisible();
	} );
	test( 'every finding is one table, filtered by kind, and parts kept out are offered again', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		wp(
			`post meta update ${ deck } _cbuild_spec_table '{"table":999999,"size":"1"}' --format=json`
		);
		// A SKU the shop's fixture knows as a test's own, so one left by a stopped run is gone by the next (D-3003).
		const kept = wp(
			`wc product create --name="Kept for the check" --sku=check-test-kept --regular_price=40 --status=publish --meta_data='[{"key":"_cbuild_not_offered","value":"yes"}]' --porcelain --user=1`
		);
		try {
			await login( page );
			await page.goto( TAB );
			if ( javaScriptEnabled ) {
				await forgetView( page, 'check' );
			}
			await run( page, 'Run the check' );
			await expect( page.getByText( /^Last run on / ) ).toBeVisible();
			const found = page.getByRole( 'region', { name: 'What it found' } );
			if ( javaScriptEnabled ) {
				// The kit's table opens on the things to fix; the part kept out is a kind of its own.
				await expect( found.getByText( FOUND ) ).toBeVisible();
				await expect(
					found.getByText( 'Kept for the check' )
				).toHaveCount( 0 );
				await found
					.getByRole( 'searchbox', { name: 'Search by name or SKU' } )
					.fill( 'no such part' );
				await expect(
					found.getByText( 'No finding matches.', { exact: false } )
				).toBeVisible();
				await found
					.getByRole( 'searchbox', { name: 'Search by name or SKU' } )
					.fill( '' );
				// Every kind: the filter that opens on the things to fix is on show, not a count on a button, and Reset
				// clears it (the M15 walkthrough's #19, D-792). DataViews' own words are core's, in the site's language
				// (D-582).
				await expect(
					found.getByRole( 'button', {
						name: await core(
							page,
							'<Name>%1$s includes: </Name><Value>%2$s</Value>',
							{
								fill: [
									'Kind',
									'Keeps a part out, Sources disagree, Offered with a usual value assumed',
								],
							}
						),
					} )
				).toBeVisible();
				// The filter's own Reset, before the bar's, which clears the search and every filter.
				await found
					.getByRole( 'button', {
						name: await core( page, 'Reset' ),
						exact: true,
					} )
					.first()
					.click();
				await found
					.getByRole( 'searchbox', { name: 'Search by name or SKU' } )
					.fill( 'kept for the' );
				const row = found
					.getByRole( 'row' )
					.filter( { hasText: 'Kept for the check' } );
				await expect( row ).toHaveCount( 1 );
				await axe( page, 'the Catalogue check’s table', REGION );
				await row.getByRole( 'checkbox' ).check();
				await expect(
					found.getByText(
						await core( page, '%s item selected', {
							plural: '%s items selected',
							count: 1,
							fill: [ '1' ],
						} )
					)
				).toBeVisible();
				// At a phone's width DataViews keeps the action in its Actions menu; wider, it is a button of its own.
				// The bulk bar's menu, by its words: each row's own menu is "Actions for" its part (D-801), and has no words.
				const actions = await core( page, 'Actions' );
				const menu = found
					.getByRole( 'button', {
						name: actions,
					} )
					.filter( { hasText: actions } );
				if ( await menu.isVisible() ) {
					await menu.click();
					await page
						.getByRole( 'menuitem', {
							name: 'Offer in the builder again',
						} )
						.click();
				} else {
					await found
						.getByRole( 'button', {
							name: 'Offer in the builder again',
						} )
						.filter( { visible: true } )
						.click();
				}
				const ask = page.getByRole( 'dialog' );
				await expect( ask ).toContainText( 'Parts picked: 1' );
				await ask
					.getByRole( 'button', { name: 'Offer them again' } )
					.click();
			} else {
				await page
					.getByRole( 'checkbox', { name: 'Kept for the check' } )
					.check();
				await page
					.getByRole( 'button', {
						name: 'Offer in the builder again',
					} )
					.click();
			}
			await expect( page.getByRole( 'status' ).first() ).toContainText(
				'1 part is offered in the builder again.'
			);
			expect(
				wp(
					`post meta list ${ kept } --keys=_cbuild_not_offered --format=count`
				)
			).toBe( '0' );
		} finally {
			wp( `post delete ${ kept } --force` );
			forget( deck );
			if ( javaScriptEnabled && ! page.isClosed() ) {
				await forgetView( page, 'check' );
			}
		}
	} );
} );
