import { test, expect, Page, answered } from './support/test';
import { core } from './support/admin-kit/core-words';
import { axe } from './support/axe';
import { login } from './support/login';

/**
 * WooCommerce > Builder, Spec tables (milestone 3; on the admin kit from M15, D-641). With no script, every form is a
 * plain post: a maker's chart added, filled in by keyboard, refused whole when a figure is wrong with the problem in its
 * row, saved, and deleted after the page asks, which says how many parts take figures from it. With a script, the list
 * is a table whose Delete asks once, and a chart's sizes are a table added to in a modal, the deck range one field
 * whose narrowest is never wider and a size twice refused there. axe-clean in each state.
 */

const PAGE = '/wp-admin/admin.php?page=cbuild';
const REGION = '#wpbody-content .wrap';
const NAME = 'Browser test chart';

// A field of one row of the chart: the row is a named group, and each field has its own label.
function field( page: Page, row: number, label: string ) {
	return page
		.getByRole( 'group', { name: new RegExp( `^Row ${ row }\\b` ) } )
		.getByLabel( label, { exact: true } );
}

// A row of the chart's sizes on the kit, by its size.
function size( page: Page, name: string ) {
	return page
		.getByRole( 'group', { name: 'Sizes' } )
		.getByRole( 'row' )
		.filter( { has: page.getByRole( 'cell', { name, exact: true } ) } );
}

// A row's action, from its menu, which is named by the row's first cell (D-801); the actions in it are the plugin's.
async function act(
	page: Page,
	row: ReturnType< Page[ 'locator' ] >,
	first: string,
	action: string
) {
	await row
		.getByRole( 'button', { name: `Actions for ${ first }`, exact: true } )
		.click();
	await page.getByRole( 'menuitem', { name: action } ).click();
}

async function submit( page: Page, button: string ) {
	await answered( page, () =>
		page.getByRole( 'button', { name: button, exact: true } ).click()
	);
}

// Deletes the chart an earlier run left behind, if one did, by the page that asks, which works either way.
async function reset( page: Page ) {
	await page.goto( PAGE );
	const left = page.getByRole( 'link', { name: NAME, exact: true } );
	while ( ( await left.count() ) > 0 ) {
		await left.first().click();
		await page.getByRole( 'link', { name: 'Delete this chart' } ).click();
		await submit( page, 'Delete the chart' );
	}
}

test.describe( 'WooCommerce > Builder, Spec tables', () => {
	test( 'with no script, a chart is added, filled in by keyboard, refused when a figure is wrong, saved and deleted', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			javaScriptEnabled,
			"The server's forms, which the admin kit stands in front of with a script."
		);
		// axe is a script in the page, so it cannot run in the project with scripts off.
		const clean = async ( name: string ) => {
			void name;
		};
		await login( page );
		await reset( page );

		await page.goto( PAGE );
		await expect(
			page.getByRole( 'link', { name: 'Spec tables' } )
		).toHaveAttribute( 'aria-current', 'page' );
		await expect(
			page.getByRole( 'link', { name: 'Independent', exact: true } )
		).toBeVisible();
		await expect(
			page.getByRole( 'columnheader', { name: 'Parts using it' } )
		).toBeVisible();
		await clean( 'the list of charts' );

		// A chart with no name is refused beside its field.
		await submit( page, 'Add chart' );
		const name = page.getByLabel( "Maker's name" );
		await expect( name ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( name ).toHaveAccessibleDescription(
			"Type the maker's name."
		);
		await clean( 'the list of charts, a name refused' );

		// By keyboard alone: the name, and Enter sends the form.
		await name.focus();
		await page.keyboard.type( NAME );
		await Promise.all( [
			page.waitForURL( /table=\d+/ ),
			page.keyboard.press( 'Enter' ),
		] );
		await expect( page.getByText( 'The chart was added.' ) ).toBeVisible();
		await expect(
			page.getByRole( 'heading', { level: 1, name: NAME } )
		).toBeVisible();
		await clean( 'a chart with no sizes' );

		// The size, Tab to the axle width as a fraction, Tab to the narrowest deck, which is not a measurement.
		await field( page, 1, 'Size' ).focus();
		await page.keyboard.type( '149' );
		await page.keyboard.press( 'Tab' );
		await expect( field( page, 1, 'Axle width (in)' ) ).toBeFocused();
		await page.keyboard.type( '8 1/2' );
		await page.keyboard.press( 'Tab' );
		await expect( field( page, 1, 'Narrowest deck (in)' ) ).toBeFocused();
		await page.keyboard.type( 'wide' );
		await submit( page, 'Save chart' );

		await expect(
			page.getByText(
				'1 field needs a change before the form can be saved.'
			)
		).toBeVisible();
		const wrong = field( page, 1, 'Narrowest deck (in)' );
		await expect( wrong ).toHaveValue( 'wide' );
		await expect( wrong ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( wrong ).toHaveAccessibleDescription(
			'Narrowest deck: "wide" is not a measurement. Use a number, or a fraction such as 8 1/4.'
		);
		await expect( field( page, 1, 'Size' ) ).not.toHaveAttribute(
			'aria-invalid',
			'true'
		);
		await clean( 'a chart, refused' );

		await wrong.fill( '8.375' );
		await submit( page, 'Save chart' );
		await expect( page.getByText( 'The chart was saved.' ) ).toBeVisible();
		await expect(
			page.getByRole( 'group', { name: 'Row 1: size 149' } )
		).toBeVisible();
		await expect( field( page, 1, 'Axle width (in)' ) ).toHaveValue(
			'8.5'
		);
		await expect( field( page, 1, 'Narrowest deck (in)' ) ).toHaveValue(
			'8.375'
		);
		await expect( field( page, 4, 'Size' ) ).toHaveValue( '' );
		await clean( 'a chart with a size' );

		// The page asks before it deletes, and "Keep it" goes back to the chart.
		await page.getByRole( 'link', { name: 'Delete this chart' } ).click();
		await expect(
			page.getByRole( 'heading', {
				name: `Delete the chart ${ NAME }?`,
			} )
		).toBeVisible();
		await expect(
			page.getByText( 'No part names this chart.' )
		).toBeVisible();
		await clean( 'the question before a chart is deleted' );
		await page.getByRole( 'link', { name: 'Keep it' } ).click();
		await expect( field( page, 1, 'Size' ) ).toHaveValue( '149' );

		await page.getByRole( 'link', { name: 'Delete this chart' } ).click();
		await submit( page, 'Delete the chart' );
		await expect(
			page.getByText( 'The chart was deleted.' )
		).toBeVisible();
		await expect(
			page.getByRole( 'link', { name: NAME, exact: true } )
		).toHaveCount( 0 );
	} );
	test( "with a script, the list is a table, a chart's sizes are added in a modal that refuses a backwards range and a size twice, and Delete asks once", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'The admin kit, which needs a script; the test above runs the forms without one.'
		);
		await login( page );
		await reset( page );

		await page.goto( PAGE );
		const charts = page.locator(
			'[data-cbuild-table="cbuild-charts"] .cbuild-table__app'
		);
		await expect(
			page.locator(
				'[data-cbuild-table="cbuild-charts"] .cbuild-table__server'
			)
		).toBeHidden();
		await expect(
			charts.getByRole( 'columnheader', { name: 'Parts using it' } )
		).toBeVisible();
		await expect(
			charts.getByRole( 'link', { name: 'Independent', exact: true } )
		).toBeVisible();
		await axe( page, 'the list of charts on the kit', REGION );

		// The maker's name in the header's modal, which sends the form under the list (D-1021).
		await expect(
			page.locator( '[data-cbuild-form="cbuild-chart-add"]' )
		).toBeHidden();
		// The header's action is "Add a chart"; the modal's submit stays "Add chart" (D-2024).
		await page
			.locator( '.cbuild-header' )
			.getByRole( 'button', { name: 'Add a chart', exact: true } )
			.click();
		const adding = page.getByRole( 'dialog', { name: 'Add a chart' } );
		await adding.getByLabel( "Maker's name", { exact: true } ).fill( NAME );
		await Promise.all( [
			page.waitForURL( /table=\d+/ ),
			adding
				.getByRole( 'button', { name: 'Add chart', exact: true } )
				.click(),
		] );
		await expect( page.getByText( 'The chart was added.' ) ).toBeVisible();

		const kit = page.locator(
			'[data-cbuild-form="cbuild-chart"] .cbuild-form__app'
		);
		await expect(
			page.locator(
				'[data-cbuild-form="cbuild-chart"] .cbuild-form__server'
			)
		).toBeHidden();
		await expect(
			kit.getByText( 'This chart has no sizes yet.', { exact: false } )
		).toBeVisible();
		await axe( page, 'a chart with no sizes on the kit', REGION );

		// DataForm marks a required field with core's word for it, in the site's language (D-582).
		const sizeLabel = `Size (${ await core( page, 'Required' ) })`;
		const add = kit.getByRole( 'button', { name: 'Add a size' } );
		const modal = page.getByRole( 'dialog', { name: 'Add a size' } );
		await add.click();
		await modal.getByLabel( sizeLabel ).fill( '149' );
		await modal.getByLabel( 'Axle width (in)' ).fill( '8 1/2' );
		await expect(
			modal.getByRole( 'heading', { name: 'Deck range' } )
		).toBeVisible();
		const narrowest = modal.getByLabel( 'Narrowest deck (in)' );
		await narrowest.fill( '8.6' );
		await modal.getByLabel( 'Widest deck (in)' ).fill( '8.375' );
		await modal
			.getByLabel( 'Baseplate hole pattern' )
			.selectOption( 'both' );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		// The browser holds the narrowest invalid with the range's message, and the modal stays open.
		await expect( modal ).toBeVisible();
		await expect(
			modal
				.getByText(
					'The narrowest deck is wider than the widest deck.'
				)
				.first()
		).toBeVisible();
		await axe(
			page,
			'a backwards deck range, refused in the modal',
			'[role="dialog"]'
		);
		await narrowest.fill( '8 1/4' );
		await modal.getByLabel( 'Widest deck (in)' ).fill( '8.75' );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal ).toHaveCount( 0 );
		// A phone's width shows a size and its axle width alone; Edit shows the rest (D-792).
		const wide = ( page.viewportSize()?.width ?? 1440 ) > 782;
		await expect( size( page, '149' ) ).toContainText(
			wide ? '8 1/4 to 8.75' : '149'
		);

		// The same size again is refused in the modal, which says why and stays open.
		await add.click();
		await modal.getByLabel( sizeLabel ).fill( '149' );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal.getByRole( 'alert' ) ).toHaveText(
			'Another row has this size. Give each size one row.'
		);
		await modal.getByLabel( sizeLabel ).fill( '159' );
		await modal.getByLabel( 'Axle width (in)' ).fill( '8.75' );
		await modal.getByRole( 'button', { name: 'Done' } ).click();
		await expect( modal ).toHaveCount( 0 );
		await act( page, size( page, '159' ), '159', 'Remove' );
		await expect( size( page, '159' ) ).toHaveCount( 0 );
		await page.getByRole( 'button', { name: 'Undo' } ).click();
		await expect( size( page, '159' ) ).toHaveCount( 1 );

		await submit( page, 'Save chart' );
		await expect( page.getByText( 'The chart was saved.' ) ).toBeVisible();
		await expect( size( page, '149' ) ).toContainText(
			wide ? '8.25 to 8.75' : '149'
		);
		await expect( size( page, '159' ) ).toHaveCount( 1 );
		await axe( page, 'a chart with sizes on the kit', REGION );

		// Edit opens the row in the modal.
		await act( page, size( page, '159' ), '159', 'Edit' );
		const edit = page.getByRole( 'dialog', { name: 'Edit the size' } );
		await expect( edit.getByLabel( 'Axle width (in)' ) ).toHaveValue(
			'8.75'
		);
		await edit.getByRole( 'button', { name: 'Cancel' } ).click();

		// Delete asks once, from the list, saying how many parts name the chart.
		// The link loads the list: its page, with core's words, is the one read next (CI, 30 Nov 2026).
		await answered( page, () =>
			page
				.getByRole( 'navigation', { name: 'Breadcrumbs' } )
				.getByRole( 'link', { name: 'Spec tables' } )
				.click()
		);
		const row = charts.getByRole( 'row' ).filter( {
			has: page.getByRole( 'link', { name: NAME, exact: true } ),
		} );
		await act( page, row, NAME, 'Delete…' );
		const ask = page.getByRole( 'dialog', {
			name: `Delete the chart ${ NAME }?`,
		} );
		await expect(
			ask.getByText( 'No part names this chart.' )
		).toBeVisible();
		await axe( page, 'Delete, asking once', '[role="dialog"]' );
		await ask.getByRole( 'button', { name: 'Keep it' } ).click();
		await expect( ask ).toHaveCount( 0 );
		await act( page, row, NAME, 'Delete…' );
		await answered( page, () =>
			ask.getByRole( 'button', { name: 'Delete the chart' } ).click()
		);
		await expect(
			page.getByText( 'The chart was deleted.' )
		).toBeVisible();
		await expect(
			charts.getByRole( 'link', { name: NAME, exact: true } )
		).toHaveCount( 0 );
	} );
} );
