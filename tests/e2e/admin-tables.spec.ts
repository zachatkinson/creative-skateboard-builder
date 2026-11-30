import { test, expect, Page, answered } from './support/test';
import { core } from './support/admin-kit/core-words';
import { wp } from './support/cli';
import { login } from './support/login';

/**
 * The admin kit's tables fit their box (the M15 walkthrough's #3, D-792): at 1,440 pixels and at a phone's 390, no
 * table of the Catalogue check, an import's check, the list of spec tables or a chart's sizes is wider than the box it
 * is drawn in, needs a sideways scroll, or cuts a column's heading. DataViews 22 kept each cell on one line, and the
 * Catalogue check's table was 1,621 pixels wide in a 1,238-pixel box, its Actions out of sight; at 390 the spec
 * tables' list cut Sizes to "SIZ". A chart's Read on is the browser's own date field in a modal of a steady width
 * (#8, D-793).
 */

const CHECK = '/wp-admin/admin.php?page=cbuild&tab=check';
const IMPORT = '/wp-admin/admin.php?page=cbuild&tab=import';
const TABLES = '/wp-admin/admin.php?page=cbuild';
const SKU = 'smoke-test-deck';
const WIDTHS = [
	{ width: 1440, height: 900 },
	{ width: 390, height: 844 },
];

/** What a table drawn on the page has that does not fit, by its heading's words. */
type Misfit = {
	table: string;
	overBox: number;
	scrolls: number;
	cut: string[];
};

/**
 * Every kit table shown on the page, and how each misses its box: by how many pixels it is wider, how many pixels
 * of a sideways scroll it or anything around it inside the box has, and the headings cut or past the box's edge.
 *
 * @param page The page.
 */
function misfits(
	page: Page
): Promise< { tables: number; misfits: Misfit[]; page: number } > {
	return page.evaluate( () => {
		const apps =
			'.cbuild-table__app, .cbuild-charts__app, .cbuild-form__app';
		const shown = Array.from(
			document.querySelectorAll< HTMLElement >( '.dataviews-view-table' )
		).filter(
			( table ) =>
				table.getClientRects().length > 0 &&
				null !== table.closest( apps )
		);
		const found = shown.map( ( table ) => {
			const app = table.closest< HTMLElement >( apps )!;
			const box = app.getBoundingClientRect();
			let scrolls = 0;
			for (
				let at: HTMLElement | null = table;
				null !== at && at !== app.parentElement;
				at = at.parentElement
			) {
				scrolls = Math.max( scrolls, at.scrollWidth - at.clientWidth );
			}
			const cut = Array.from(
				table.querySelectorAll< HTMLElement >( 'thead th' )
			)
				.filter( ( th ) => {
					const edge = th.getBoundingClientRect();
					const inner =
						th.querySelector< HTMLElement >( 'button, span' ) ?? th;
					// An inline box has no client width and cannot clip, so its cell is measured: Firefox gives an
					// inline span its text's scroll width beside a client width of 0, Chromium 0 for both (D-860).
					const words =
						'inline' === getComputedStyle( inner ).display
							? th
							: inner;
					return (
						edge.right > box.right + 1 ||
						edge.left < box.left - 1 ||
						words.scrollWidth > words.clientWidth + 1
					);
				} )
				.map( ( th ) => th.textContent?.trim() ?? '' );
			return {
				table: Array.from( table.querySelectorAll( 'thead th' ) )
					.map( ( th ) => th.textContent?.trim() ?? '' )
					.join( ' | ' ),
				overBox: Math.max(
					0,
					Math.round(
						table.getBoundingClientRect().right - box.right
					)
				),
				scrolls: scrolls > 1 ? scrolls : 0,
				cut,
			};
		} );
		return {
			tables: shown.length,
			misfits: found.filter(
				( one ) =>
					one.overBox > 1 || one.scrolls > 0 || one.cut.length > 0
			),
			page:
				document.documentElement.scrollWidth -
				document.documentElement.clientWidth,
		};
	} );
}

/**
 * Loads a page at each width, and holds each of its kit tables to its box.
 *
 * @param page   The page.
 * @param url    Where.
 * @param tables How many tables the page shows.
 */
async function fitsAtEachWidth( page: Page, url: string, tables: number ) {
	for ( const size of WIDTHS ) {
		await page.setViewportSize( size );
		await page.goto( url );
		await expect( page.locator( '.dataviews-view-table' ) ).toHaveCount(
			tables
		);
		await expect(
			page.locator( '.dataviews-view-table' ).first()
		).toBeVisible();
		const found = await misfits( page );
		expect( found.tables, `${ url } at ${ size.width }` ).toBe( tables );
		expect( found.misfits, `${ url } at ${ size.width }` ).toEqual( [] );
		expect(
			found.page,
			`${ url } at ${ size.width }: the page scrolls sideways`
		).toBeLessThanOrEqual( 0 );
	}
}

test.describe( "The admin kit's tables fit their box", () => {
	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip(
			! javaScriptEnabled,
			"The kit's tables are drawn by the script."
		);
	} );

	test( "the Catalogue check's findings, an import's check and the spec tables, at 1,440 and 390 pixels", async ( {
		page,
	} ) => {
		const deck = wp( `wc product list --sku=${ SKU } --field=id --user=1` );
		wp(
			`post meta update ${ deck } _cbuild_spec_table '{"table":999999,"size":"1"}' --format=json`
		);
		try {
			await login( page );
			await page.goto( CHECK );
			await answered( page, () =>
				page.getByRole( 'button', { name: /^Run the check/ } ).click()
			);
			await expect( page.getByRole( 'status' ) ).toBeVisible();
			// The findings are kept until the next run, so each width draws them (D-790).
			await fitsAtEachWidth( page, CHECK, 1 );

			await page.goto( IMPORT );
			const waiting = page.getByRole( 'button', {
				name: 'Discard the file',
			} );
			if ( ( await waiting.count() ) > 0 ) {
				await answered( page, () => waiting.click() );
			}
			await page.getByLabel( /^CSV file/ ).setInputFiles( {
				name: 'fit.csv',
				mimeType: 'text/csv',
				buffer: Buffer.from(
					`sku,wheelbase,deck_width\n${ SKU },14.375,\nno-such-part,14,wide\n`
				),
			} );
			await page
				.getByRole( 'radio', { name: 'SKU, the sku column' } )
				.check();
			await answered( page, () =>
				page
					.getByRole( 'button', {
						name: 'Check the file',
						exact: true,
					} )
					.click()
			);
			await expect(
				page.getByRole( 'heading', { name: 'Check the import' } )
			).toBeVisible();
			await fitsAtEachWidth( page, IMPORT, 2 );
			await answered( page, () =>
				page.getByRole( 'button', { name: 'Discard the file' } ).click()
			);

			await fitsAtEachWidth( page, TABLES, 1 );
			await page.setViewportSize( WIDTHS[ 0 ]! );
			await page.goto( TABLES );
			const chart = await page
				.locator( '.cbuild-charts__app' )
				.getByRole( 'link', { name: 'Independent', exact: true } )
				.getAttribute( 'href' );
			await fitsAtEachWidth( page, chart!, 1 );
		} finally {
			wp( `eval "delete_post_meta( ${ deck }, '_cbuild_spec_table' );"` );
		}
	} );

	// The M15 walkthrough's #8 (D-793): the modal showed a range's presets over a calendar always open, and widened
	// from 417 to 540 pixels as the calendar loaded.
	test( "a chart's Read on is one date field, in a modal that keeps its width", async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( TABLES );
		await page
			.locator( '.cbuild-charts__app' )
			.getByRole( 'link', { name: 'Independent', exact: true } )
			.click();
		const kit = page.locator(
			'[data-cbuild-form="cbuild-chart"] .cbuild-form__app'
		);
		await kit.getByRole( 'button', { name: 'Add a size' } ).click();
		const modal = page.getByRole( 'dialog', { name: 'Add a size' } );
		const read = modal.getByLabel( 'Read on' );
		await expect( read ).toHaveAttribute( 'type', 'date' );
		// Measured once the modal has finished opening: it grows into place.
		await modal.evaluate( ( frame ) =>
			Promise.all(
				frame
					.getAnimations( { subtree: true } )
					.map( ( one ) => one.finished )
			)
		);
		const before = ( await modal.boundingBox() )!.width;
		await read.fill( '2026-11-30' );
		await expect( read ).toHaveValue( '2026-11-30' );
		await expect(
			modal.getByRole( 'button', { name: await core( page, 'Today' ) } )
		).toHaveCount( 0 );
		await expect( modal.getByRole( 'grid' ) ).toHaveCount( 0 );
		// Long enough for a chunk loaded once drawn to have come and widened it (D-680).
		await page.waitForLoadState( 'networkidle' );
		expect( ( await modal.boundingBox() )!.width ).toBe( before );
		await page.keyboard.press( 'Escape' );
		await expect( modal ).toBeHidden();
	} );
} );
