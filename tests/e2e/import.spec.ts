import { readFileSync } from 'node:fs';
import { test, expect, Page, inLocale } from './support/test';
import { submit } from './support/admin-kit/rows';
import { axe } from './support/axe';
import { wp } from './support/cli';
import { login } from './support/login';

/**
 * WooCommerce > Builder, Import and export (milestone 3): the sheet downloaded, a file refused whole, a file shown
 * before anything is written, then confirmed and written in the background. Every form is a plain post, so this runs
 * with scripts off as well. axe-clean in each state. From 1.5.0 the screen is three named steps on the admin kit: the
 * file's form a card, the changes and the rows that cannot be read DataViews' tables, searched, filtered and paged,
 * with the shop's specs a download away before an import (D-631).
 */

const TAB = '/wp-admin/admin.php?page=cbuild&tab=import';
const REGION = '#wpbody-content .wrap';
const SKU = 'smoke-test-deck';

// A file chosen and sent to be checked, matched by SKU: a choice of two in the kit's card where scripts run, the server's
// select with none.
async function check( page: Page, name: string, text: string ) {
	await page.getByLabel( /^CSV file/ ).setInputFiles( {
		name,
		mimeType: 'text/csv',
		buffer: Buffer.from( text ),
	} );
	if ( scripted ) {
		await page
			.getByRole( 'radio', { name: 'SKU, the sku column' } )
			.check();
	} else {
		await page.getByLabel( 'Match parts by' ).selectOption( 'sku' );
	}
	await submit( page, 'Check the file' );
}

// Whether the project runs scripts, set by each test.
let scripted = false;

// Runs the import's job and waits until the tab says it is done. The shop's own requests start the queue's runner
// too, so the job may be running in another process already; then this asks again until that one has finished.
async function finish( page: Page ) {
	await expect( async () => {
		// Quiet: Action Scheduler's own command warns under PHP 8.5, and a job that did not run fails the wait below.
		wp( 'action-scheduler run --hooks=cbuild_import --quiet' );
		await page.goto( TAB );
		await expect(
			page.getByRole( 'heading', { name: 'The last import' } )
		).toBeVisible( { timeout: 1000 } );
	} ).toPass( { timeout: 60_000 } );
}

// Sets the deck's wheelbase, confirming the import, and puts away whatever an earlier run left waiting.
async function reset( page: Page, wheelbase: string ) {
	await page.goto( TAB );
	const waiting = page.getByRole( 'button', { name: 'Discard the file' } );
	if ( ( await waiting.count() ) > 0 ) {
		await submit( page, 'Discard the file' );
		await expect(
			page.getByText( 'The file was discarded.' )
		).toBeVisible();
	}
	await check(
		page,
		'reset.csv',
		`sku,wheelbase\n${ SKU },${ wheelbase }\n`
	);
	// The page that answers is waited for by its heading: a count of buttons does not wait.
	await expect(
		page.getByRole( 'heading', { name: 'Check the import' } )
	).toBeVisible();
	const confirm = page.getByRole( 'button', {
		name: 'Import these changes',
	} );
	if ( ( await confirm.count() ) > 0 ) {
		await submit( page, 'Import these changes' );
		await expect(
			page.getByText( 'The import has started.' )
		).toBeVisible();
		await finish( page );
	} else {
		await submit( page, 'Discard the file' );
		await expect(
			page.getByText( 'The file was discarded.' )
		).toBeVisible();
	}
}

test.describe( 'WooCommerce > Builder, Import and export', () => {
	test( 'the sheet is downloaded, and a file is refused, shown, confirmed and written', async ( {
		page,
		javaScriptEnabled,
	}, testInfo ) => {
		// axe is a script in the page, so it cannot run in the project with scripts off; the others run it.
		const clean = async ( name: string ) => {
			if ( javaScriptEnabled ) {
				await axe( page, name, REGION );
			}
		};
		// Three imports from end to end, each with its job run through wp-env: 14 seconds here and over a minute on
		// CI's runner in Firefox, where the usual limit cut it off (10 November 2026).
		test.slow();
		scripted = javaScriptEnabled;
		await login( page );
		await reset( page, '' );

		// The tab is reached from the charts, and says which tab it is.
		await page.goto( '/wp-admin/admin.php?page=cbuild' );
		await page
			.getByRole( 'navigation', { name: 'Builder' } )
			.getByRole( 'link', { name: 'Import and export' } )
			.click();
		await expect(
			page.getByRole( 'link', { name: 'Import and export' } )
		).toHaveAttribute( 'aria-current', 'page' );
		await expect(
			page.getByRole( 'heading', { name: 'Export', exact: true } )
		).toBeVisible();
		// Three named steps, the first the one the import is at.
		const steps = page.getByRole( 'list', { name: 'Steps of an import' } );
		await expect( steps.getByRole( 'listitem' ) ).toHaveText( [
			'Choose the file',
			'Check what changes',
			'Import',
		] );
		await expect( steps.locator( '[aria-current="step"]' ) ).toHaveText(
			'Choose the file'
		);
		// The admin styling research's Should 4 (M16's review, S12): a stepper whose current step's number is in the
		// admin's theme colour, and the file control's button drawn as a secondary button in it.
		const theme = await page.evaluate( () =>
			getComputedStyle( document.body )
				.getPropertyValue( '--wp-admin-theme-color' )
				.trim()
		);
		const colour = ( hex: string ) =>
			`rgb(${ [ 1, 3, 5 ]
				.map( ( at ) => parseInt( hex.slice( at, at + 2 ), 16 ) )
				.join( ', ' ) })`;
		expect(
			await steps
				.locator( '[aria-current="step"]' )
				.evaluate(
					( step ) =>
						getComputedStyle( step, '::before' ).backgroundColor
				),
			"the current step's number, in the theme colour"
		).toBe( colour( theme ) );
		expect(
			await page.locator( '#cbuild-file' ).evaluate( ( input ) => {
				const button = getComputedStyle(
					input,
					'::file-selector-button'
				);
				return [ button.borderTopColor, button.color ];
			} ),
			"the file control's button, a secondary button"
		).toEqual( [ colour( theme ), colour( theme ) ] );
		if ( javaScriptEnabled ) {
			// The kit's card holds the file as the server drew it, and the two ways to match parts.
			await expect(
				page.getByRole( 'radio', { name: 'Product ID, the id column' } )
			).toBeChecked();
			await expect( page.locator( '#cbuild-key' ) ).toBeHidden();
		}
		await clean( 'the import tab' );

		// The export is a file, with a row for the deck.
		const [ download ] = await Promise.all( [
			page.waitForEvent( 'download' ),
			page
				.getByRole( 'button', { name: 'Download the CSV file' } )
				.click(),
		] );
		expect( download.suggestedFilename() ).toBe( 'part-specs.csv' );
		const sheet = readFileSync( await download.path(), 'utf8' );
		expect( sheet ).toContain( 'id,sku,name,spec_table,spec_size,' );
		expect( sheet ).toMatch(
			new RegExp( `\\d+,${ SKU },Smoke test deck,` )
		);

		// No file chosen: refused beside the field, and named in the kit's summary, which takes focus as the page
		// loads; what parts are matched by is kept (#202).
		await page.goto( TAB );
		if ( scripted ) {
			await page
				.getByRole( 'radio', { name: 'SKU, the sku column' } )
				.check();
		} else {
			await page.getByLabel( 'Match parts by' ).selectOption( 'sku' );
		}
		await submit( page, 'Check the file' );
		const file = page.getByLabel( /^CSV file/ );
		await expect( file ).toHaveAttribute( 'aria-invalid', 'true' );
		await expect( file ).toHaveAccessibleDescription(
			'Choose a CSV file first.'
		);
		const summary = page.locator( '.cbuild-form__summary' );
		// The limits as the site's language writes them, its words in English: fr-ca's French site writes WordPress's
		// "Mo" and a space between thousands (D-435).
		await expect( summary ).toContainText(
			'fr-ca' === testInfo.project.name
				? /CSV file, 2 Mo and 5\s000 rows at most: Choose a CSV file first\./
				: 'CSV file, 2 MB and 5,000 rows at most: Choose a CSV file first.'
		);
		if ( scripted ) {
			await expect( summary ).toBeFocused();
			await expect(
				page.getByRole( 'radio', { name: 'SKU, the sku column' } )
			).toBeChecked();
			// The summary's link moves focus to the file's own control.
			await summary.getByRole( 'link' ).click();
			await expect( file ).toBeFocused();
		} else {
			await expect( page.getByLabel( 'Match parts by' ) ).toHaveValue(
				'sku'
			);
		}
		await clean( 'the import tab, no file' );

		// A file that is not a CSV, and one with nothing to import.
		await check( page, 'specs.txt', 'sku,wheelbase\nA,1\n' );
		await expect(
			page.getByLabel( /^CSV file/ )
		).toHaveAccessibleDescription(
			'That is not a .csv file. Save the sheet as CSV and choose it again.'
		);
		await check( page, 'specs.csv', 'sku,name\nA,B\n' );
		await expect(
			page.getByText( 'The file was not read. Nothing was changed.' )
		).toBeVisible();
		// Said beside the file, and in the summary.
		await expect(
			page.getByLabel( /^CSV file/ )
		).toHaveAccessibleDescription( /The file has no spec columns/ );

		// A file with a row to write and a row it cannot read: shown first, with nothing written.
		await check(
			page,
			'specs.csv',
			`sku,wheelbase\n${ SKU },14 1/4\nno-such-part,14\n`
		);
		await expect(
			page.getByRole( 'heading', { name: 'Check the import' } )
		).toBeVisible();
		await expect( page.getByText( '1 part would change.' ) ).toBeVisible();
		await expect(
			page.getByText( '1 row cannot be read, and would be left out.' )
		).toBeVisible();
		const changes = page.getByRole( 'region', {
			name: 'What would change',
		} );
		// A phone's width shows the part, what changes or is wrong under it, and the rest beside (D-792); the
		// row's number and a part with none are left out there. The script draws the part first at every width, as
		// core's tables draw a row's title (D-1000); the server's table keeps the file's order.
		const phone =
			javaScriptEnabled && ( page.viewportSize()?.width ?? 1440 ) <= 782;
		let change = '2 Smoke test deck Wheelbase Nothing 14.25 in';
		if ( phone ) {
			change = 'Smoke test deck Wheelbase Nothing 14.25 in';
		} else if ( javaScriptEnabled ) {
			change = 'Smoke test deck 2 Wheelbase Nothing 14.25 in';
		}
		await expect(
			changes.getByRole( 'row', {
				name: inLocale( testInfo.project.name, change ),
			} )
		).toBeVisible();
		await expect(
			page
				.getByRole( 'region', { name: 'Rows that cannot be read' } )
				.getByRole( 'row', {
					name: phone
						? 'No product is "no-such-part". Check the id or sku in the row. SKU'
						: '3 SKU No product is "no-such-part". Check the id or sku in the row.',
				} )
		).toBeVisible();
		await expect( steps.locator( '[aria-current="step"]' ) ).toHaveText(
			'Check what changes'
		);
		if ( javaScriptEnabled ) {
			// The changes are searched by part and filtered by spec, in the browser.
			await changes
				.getByRole( 'searchbox', { name: 'Search by part' } )
				.fill( 'no such deck' );
			await expect(
				changes.getByText( 'No change matches.' )
			).toBeVisible();
			await changes
				.getByRole( 'searchbox', { name: 'Search by part' } )
				.fill( 'Smoke' );
			await expect(
				changes.getByRole( 'row', { name: /Smoke test deck/ } )
			).toHaveCount( 1 );
		}
		await clean( 'an import, waiting' );

		// An import has no undo: the shop's specs as they are now are a download away, and the import still waits.
		const [ backup ] = await Promise.all( [
			page.waitForEvent( 'download' ),
			page
				.getByRole( 'button', {
					name: 'Download the specs as they are now',
				} )
				.click(),
		] );
		expect( backup.suggestedFilename() ).toBe( 'part-specs.csv' );
		expect( readFileSync( await backup.path(), 'utf8' ) ).toMatch(
			new RegExp( `\\d+,${ SKU },Smoke test deck,` )
		);
		await expect(
			page.getByRole( 'button', { name: 'Import these changes' } )
		).toBeVisible();

		// Confirmed by keyboard: it runs in the background. The shop's own requests start the queue, so the job is
		// held until its running state is checked, which sat behind an `if` the job's speed decided (the 1.10.0 audit's
		// ALL-M-7, D-3280); `finish()` runs it from WP-CLI, which the hold leaves alone.
		wp( 'option update e2e_hold_queue_for_cbuild 1' );
		try {
			await page
				.getByRole( 'button', { name: 'Import these changes' } )
				.focus();
			await Promise.all( [
				page.waitForURL( /notice=started/ ),
				page.keyboard.press( 'Enter' ),
			] );
			await expect(
				page.getByText( 'The import has started.' )
			).toBeVisible();
			await expect(
				page.getByRole( 'link', { name: 'Check again' } )
			).toBeVisible();
			await expect( page.getByLabel( /^CSV file/ ) ).toHaveCount( 0 );
			// A bar, named by the sentence that says how far it is.
			await expect(
				page.getByRole( 'progressbar', { name: /rows? done\./ } )
			).toBeVisible();
			await clean( 'an import, running' );
		} finally {
			wp( 'option delete e2e_hold_queue_for_cbuild' );
		}

		await finish( page );
		await expect(
			page.getByRole( 'heading', { name: 'The last import' } )
		).toBeVisible();
		await expect( page.getByText( '1 part was changed.' ) ).toBeVisible();
		await expect(
			page.getByText( '1 row could not be read, and was left out.' )
		).toBeVisible();
		await clean( 'an import, done' );

		// The same file again changes nothing, so there is nothing to confirm.
		await check( page, 'specs.csv', `sku,wheelbase\n${ SKU },14.25\n` );
		await expect( page.getByText( '0 parts would change.' ) ).toBeVisible();
		await expect(
			page.getByRole( 'button', { name: 'Import these changes' } )
		).toHaveCount( 0 );
		await submit( page, 'Discard the file' );
		await expect(
			page.getByText( 'The file was discarded.' )
		).toBeVisible();

		await reset( page, '' );
	} );
} );
