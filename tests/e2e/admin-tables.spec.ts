import { test, expect, Page, answered } from './support/test';
import { core } from './support/admin-kit/core-words';
import { openProductBoxes, wp } from './support/cli';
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
		const apps = '.cbuild-table__app, .cbuild-form__app';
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

// Every box of the product editor open, whatever a test before left (#282, D-2454).
test.beforeEach( () => {
	openProductBoxes();
} );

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
				.locator(
					'[data-cbuild-table="cbuild-charts"] .cbuild-table__app'
				)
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
		// The admin kit's chunks loaded once drawn (D-680), each kept until it has come.
		const chunks: Promise< unknown >[] = [];
		page.on( 'request', ( asked ) => {
			if ( /\/build\/admin\/kit-[a-z]+\.js/.test( asked.url() ) ) {
				chunks.push( asked.response() );
			}
		} );
		await page.goto( TABLES );
		await page
			.locator( '[data-cbuild-table="cbuild-charts"] .cbuild-table__app' )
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
		// Any chunk asked for has come, and been drawn, before the width is read again. Since D-793 the field asks
		// for none; this holds the width if one comes back. A wait on the network going quiet never ended in
		// wp-admin on firefox-phone (D-1086).
		await Promise.all( chunks );
		await page.evaluate(
			() =>
				new Promise( ( framed ) =>
					requestAnimationFrame( () =>
						requestAnimationFrame( framed )
					)
				)
		);
		expect( ( await modal.boundingBox() )!.width ).toBe( before );
		await page.keyboard.press( 'Escape' );
		await expect( modal ).toBeHidden();
	} );
} );

/** A table as it is drawn: each heading's words and lines, and its rows' cells. */
type Drawn = {
	headings: Array< { words: string; lines: number } >;
	/** The title column's width, and the widest of the other columns of words, or 0 where the table has no title. */
	title: number;
	widest: { words: string; width: number };
	/** The most lines a row's title takes. */
	titleLines: number;
	/**
	 * Each column named as one of figures: how far its cells' words stop from their cell's end, and where its heading's
	 * words and its cells' end, from the inline start.
	 */
	figures: Array< { words: string; off: number[]; ends: number[] } >;
};

/**
 * Every kit table on the page as it is drawn. Lines are counted by the text's own boxes, one a line, which Chromium,
 * Firefox and WebKit agree on (D-860); words a screen reader alone hears, in a box a pixel wide, are not drawn.
 *
 * @param page    The page.
 * @param figures The headings of the columns of figures, as shown.
 */
function drawn( page: Page, figures: string[] ): Promise< Drawn[] > {
	return page.evaluate( ( numbers ) => {
		const apps = '.cbuild-table__app, .cbuild-form__app';
		const shown = ( node: Node ) => {
			const parent = node.parentElement;
			return null !== parent && parent.getBoundingClientRect().width > 1;
		};
		const texts = ( within: Element ) => {
			const found: Text[] = [];
			const walk = document.createTreeWalker(
				within,
				NodeFilter.SHOW_TEXT
			);
			for (
				let at = walk.nextNode();
				null !== at;
				at = walk.nextNode()
			) {
				if ( '' !== at.textContent?.trim() && shown( at ) ) {
					found.push( at as Text );
				}
			}
			return found;
		};
		const boxes = ( within: Element ) =>
			texts( within ).flatMap( ( text ) => {
				const range = document.createRange();
				range.selectNodeContents( text );
				return Array.from( range.getClientRects() ).filter(
					( box ) => box.width > 0 && box.height > 0
				);
			} );
		const lines = ( within: Element ) => {
			const tops: number[] = [];
			for ( const box of boxes( within ) ) {
				if ( ! tops.some( ( top ) => Math.abs( top - box.top ) < 4 ) ) {
					tops.push( box.top );
				}
			}
			return tops.length;
		};
		const words = ( within: Element ) =>
			texts( within )
				.map( ( text ) => text.textContent?.trim() ?? '' )
				.join( ' ' );
		const rtl = 'rtl' === getComputedStyle( document.body ).direction;
		const across = document.documentElement.clientWidth;
		// Where the words end, from the inline start: their right edge, or in a language written from the right, how far
		// their left edge is from the page's right.
		const end = ( within: Element ) => {
			const all = boxes( within );
			if ( 0 === all.length ) {
				return null;
			}
			return rtl
				? across - Math.min( ...all.map( ( box ) => box.left ) )
				: Math.max( ...all.map( ( box ) => box.right ) );
		};
		// How far the words stop from the cell's end, on the side its writing ends.
		const off = ( cell: Element ) => {
			const stops = end( cell );
			if ( null === stops ) {
				return null;
			}
			const style = getComputedStyle( cell );
			const edge = cell.getBoundingClientRect();
			return rtl
				? across - edge.left - parseFloat( style.paddingLeft ) - stops
				: edge.right - parseFloat( style.paddingRight ) - stops;
		};
		return Array.from(
			document.querySelectorAll< HTMLElement >( '.dataviews-view-table' )
		)
			.filter(
				( table ) =>
					table.getClientRects().length > 0 &&
					null !== table.closest( apps )
			)
			.map( ( table ) => {
				const heads = Array.from(
					table.querySelectorAll( 'thead th' )
				);
				const rows = Array.from( table.querySelectorAll( 'tbody tr' ) );
				const first = rows[ 0 ];
				const cells = first ? Array.from( first.children ) : [];
				const primary = cells.findIndex(
					( cell ) =>
						null !==
						cell.querySelector(
							'.dataviews-view-table__primary-column-content'
						)
				);
				const others = cells
					.map( ( cell, at ) => ( { cell, at } ) )
					.filter(
						( { cell, at } ) =>
							at !== primary &&
							! cell.matches(
								'.dataviews-view-table__checkbox-column, .dataviews-view-table__actions-column'
							)
					)
					.map( ( { cell, at } ) => ( {
						words: words( heads[ at ] ?? cell ),
						width: cell.getBoundingClientRect().width,
					} ) )
					.sort( ( a, b ) => b.width - a.width );
				return {
					headings: heads
						.map( ( th ) => ( {
							words: words( th ),
							lines: lines( th ),
						} ) )
						.filter( ( heading ) => '' !== heading.words ),
					title:
						primary < 0
							? 0
							: cells[ primary ]!.getBoundingClientRect().width,
					widest: others[ 0 ] ?? { words: '', width: 0 },
					titleLines: Math.max(
						0,
						...Array.from(
							table.querySelectorAll(
								'tbody .dataviews-title-field'
							)
						).map( lines )
					),
					figures: heads
						.map( ( th, at ) => ( { th, at } ) )
						.filter( ( { th } ) => numbers.includes( words( th ) ) )
						.map( ( { th, at } ) => {
							const column = rows
								.map( ( row ) => row.children[ at ] )
								.filter(
									( cell ): cell is Element =>
										undefined !== cell
								);
							return {
								words: words( th ),
								off: column
									.map( off )
									.filter(
										( one ): one is number => null !== one
									)
									.map( ( one ) => Math.round( one ) ),
								ends: [ th, ...column ]
									.map( end )
									.filter(
										( one ): one is number => null !== one
									)
									.map( ( one ) => Math.round( one ) ),
							};
						} ),
				};
			} );
	}, figures );
}

/** The headings of the columns of figures, as each table shows them in English. */
const FIGURES = [
	'Row',
	'Sizes',
	'Parts',
	'Axle (in)',
	'Height (mm)',
	'Wheel (mm)',
];

/**
 * Holds a page's tables to core's (docs/research/admin-styling-2026.md, Must 1, 3 and 4): no heading wraps; the title
 * column is the widest, a part's name on two lines at most; and columns of figures end at their cell's end.
 *
 * @param page    The page.
 * @param url     Where.
 * @param tables  How many tables the page shows.
 * @param figures Whether to measure the columns of figures, by their English headings.
 */
async function looksAsCore(
	page: Page,
	url: string,
	tables: number,
	figures = true
) {
	await page.goto( url );
	await expect( page.locator( '.dataviews-view-table' ) ).toHaveCount(
		tables
	);
	await expect(
		page.locator( '.dataviews-view-table' ).first()
	).toBeVisible();
	const found = await drawn( page, figures ? FIGURES : [] );
	expect( found, url ).toHaveLength( tables );
	for ( const table of found ) {
		const what = `${ url }: ${ table.headings
			.map( ( one ) => one.words )
			.join( ' | ' ) }`;
		expect(
			table.headings.filter( ( heading ) => heading.lines > 1 ),
			`${ what }: a heading wraps`
		).toEqual( [] );
		expect( table.title, `${ what }: no title column` ).toBeGreaterThan(
			0
		);
		expect(
			table.title,
			`${ what }: the title column is narrower than ${ table.widest.words }`
		).toBeGreaterThan( table.widest.width );
		expect(
			table.titleLines,
			`${ what }: a title takes more than two lines`
		).toBeLessThanOrEqual( 2 );
		for ( const column of table.figures ) {
			expect(
				column.off.filter( ( off ) => Math.abs( off ) > 1 ),
				`${ what }: ${ column.words } does not end at its cells' end`
			).toEqual( [] );
			expect(
				Math.max( ...column.ends ) - Math.min( ...column.ends ),
				`${ what }: ${ column.words }'s heading and figures end apart: ${ column.ends.join( ', ' ) }`
			).toBeLessThanOrEqual( 1 );
		}
	}
	return found;
}

/**
 * The Catalogue check with a finding about the smoke test deck, which names a chart that is gone, as check.spec.ts
 * has it; the deck is put back after.
 *
 * @param page The page.
 * @param body What to do while the finding is there.
 */
async function withFinding( page: Page, body: () => Promise< void > ) {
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
		await body();
	} finally {
		wp( `eval "delete_post_meta( ${ deck }, '_cbuild_spec_table' );"` );
	}
}

/**
 * An import waiting to be confirmed, whose check lists a change and a row that cannot be read.
 *
 * @param page The page.
 */
async function importWaiting( page: Page ) {
	await page.goto( IMPORT );
	const waiting = page.locator(
		'button[name="cbuild_action"][value="discard"]'
	);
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
	await page.getByRole( 'radio', { name: 'SKU, the sku column' } ).check();
	await answered( page, () =>
		page
			.getByRole( 'button', { name: 'Check the file', exact: true } )
			.click()
	);
	await expect(
		page.locator( 'button[name="cbuild_action"][value="discard"]' )
	).toBeVisible();
}

/**
 * The address of Independent's chart.
 *
 * @param page The page.
 */
async function chartOf( page: Page ): Promise< string > {
	await page.goto( TABLES );
	return ( await page
		.locator( '[data-cbuild-table="cbuild-charts"] .cbuild-table__app' )
		.getByRole( 'link', { name: 'Independent', exact: true } )
		.getAttribute( 'href' ) )!;
}

test.describe( "The admin kit's tables look as core's do", () => {
	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip(
			! javaScriptEnabled,
			"The kit's tables are drawn by the script."
		);
	} );

	// Must 1, 3 and 4 of docs/research/admin-styling-2026.md, and the M15 walkthrough's minor 3: the Catalogue check's
	// Part was some 50 pixels wide, a name on eight lines; Parts using it took three; a chart's headings five.
	test( 'at 1,440 pixels no heading wraps, the title column is the widest, and figures end at the end, in English and in French', async ( {
		page,
	} ) => {
		test.setTimeout( 120_000 );
		await page.setViewportSize( WIDTHS[ 0 ]! );
		await withFinding( page, async () => {
			const chart = await chartOf( page );
			await importWaiting( page );
			const pages: Array< [ string, number ] > = [
				[ CHECK, 1 ],
				[ IMPORT, 2 ],
				[ TABLES, 1 ],
				[ chart, 1 ],
			];
			const found = [];
			for ( const [ url, tables ] of pages ) {
				found.push( ...( await looksAsCore( page, url, tables ) ) );
			}
			// Each column of figures was found, and measured: the import's Row, the list's Sizes and Parts, a chart's
			// measures.
			expect(
				found.flatMap( ( table ) =>
					table.figures.map( ( column ) => column.words )
				)
			).toEqual(
				expect.arrayContaining( [
					'Row',
					'Sizes',
					'Parts',
					'Axle (in)',
					'Height (mm)',
					'Wheel (mm)',
				] )
			);
			// The plugin's own French, whose words are longer (D-234).
			await page.setExtraHTTPHeaders( {
				'x-cbuild-e2e-locale': 'fr_CA',
				'x-cbuild-e2e-translated': '1',
			} );
			for ( const [ url, tables ] of pages ) {
				await looksAsCore( page, url, tables, false );
			}
			await page.setExtraHTTPHeaders( {} );
			await page.goto( IMPORT );
			await answered( page, () =>
				page
					.locator( 'button[name="cbuild_action"][value="discard"]' )
					.click()
			);
		} );
	} );

	// Must 1: the Fix action, primary, was drawn with no opacity until its row was hovered, so the Actions column
	// looked empty.
	test( "the Catalogue check's Fix shows in each row, named by its part", async ( {
		page,
	} ) => {
		await page.setViewportSize( WIDTHS[ 0 ]! );
		await withFinding( page, async () => {
			await page.goto( CHECK );
			const app = page.locator( '.cbuild-table__app' );
			await expect( app.locator( 'tbody tr' ).first() ).toBeVisible();
			await page.mouse.move( 0, 0 );
			const fix = app.getByRole( 'button', {
				name: 'Fix Smoke test deck',
				exact: true,
			} );
			await expect( fix ).toBeVisible();
			await expect( fix ).toHaveText( 'Fix' );
			expect(
				await fix.evaluate( ( button ) => {
					let shown = 1;
					for (
						let at: Element | null = button;
						null !== at;
						at = at.parentElement
					) {
						shown *= Number( getComputedStyle( at ).opacity );
					}
					return shown;
				} )
			).toBe( 1 );
		} );
	} );

	// The M15 walkthrough's should-fix 1: at a phone's width a row's menu was named by its first cell's whole text,
	// the title and the description under it run together.
	test( "at a phone's width each row's menu is named by its row's title alone", async ( {
		page,
	} ) => {
		await page.setViewportSize( WIDTHS[ 1 ]! );
		await withFinding( page, async () => {
			const chart = await chartOf( page );
			for ( const url of [ CHECK, TABLES, chart ] ) {
				await page.goto( url );
				await expect(
					page.locator( '.dataviews-view-table tbody tr' ).first()
				).toBeVisible();
				const named = await page
					.locator(
						':is(.cbuild-table__app, .cbuild-form__app) .dataviews-view-table tbody tr'
					)
					.evaluateAll( ( rows ) =>
						rows.map( ( row ) => ( {
							title:
								row
									.querySelector( '.dataviews-title-field' )
									?.textContent?.trim() ?? '',
							menu:
								row
									.querySelector(
										'.dataviews-all-actions-button'
									)
									?.getAttribute( 'aria-label' ) ?? '',
						} ) )
					);
				expect( named.length, url ).toBeGreaterThan( 0 );
				for ( const row of named ) {
					expect( row.title, url ).not.toBe( '' );
					expect( row.menu, url ).toBe(
						`Actions for ${ row.title }`
					);
				}
			}
			await page.goto( CHECK );
			await expect(
				page.locator( '.cbuild-table__app' ).getByRole( 'button', {
					name: 'Actions for Smoke test deck',
					exact: true,
				} )
			).toBeVisible();
		} );
	} );

	// The M15 walkthrough's should-fix 2: on a phone, Part specs' "Choose an image for Builder test deck 8.0" ran
	// past the panel's right edge, cut off.
	test( "on a phone, Part specs' image button stays inside its panel", async ( {
		page,
	} ) => {
		await page.setViewportSize( WIDTHS[ 1 ]! );
		await login( page );
		await page.goto(
			'/wp-admin/edit.php?post_type=product&s=' +
				encodeURIComponent( 'Builder test deck 8.0' )
		);
		await page
			.locator( '#the-list' )
			.getByRole( 'link', { name: 'Builder test deck 8.0', exact: true } )
			.first()
			.click();
		await expect( page.locator( '#woocommerce-product-data' ) ).toBeVisible(
			{
				timeout: 15_000,
			}
		);
		await expect( async () => {
			await page.locator( 'a[href="#cbuild_part_specs"]' ).click();
			await expect( page.locator( '#cbuild_part_specs' ) ).toBeVisible( {
				timeout: 2000,
			} );
		} ).toPass();
		const choose = page
			.locator( '#cbuild_part_specs' )
			.getByRole( 'button', {
				name: 'Choose an image for Builder test deck 8.0',
			} );
		const picture = page.locator(
			'#cbuild_part_specs details.cbuild-layer'
		);
		if ( null === ( await picture.getAttribute( 'open' ) ) ) {
			await picture.locator( 'summary' ).click();
		}
		await expect( choose ).toBeVisible();
		const [ button, panel ] = await Promise.all( [
			choose.boundingBox(),
			page.locator( '#cbuild_part_specs' ).boundingBox(),
		] );
		expect(
			button!.x,
			'the button starts before the panel'
		).toBeGreaterThanOrEqual( panel!.x - 1 );
		expect(
			button!.x + button!.width,
			"the button's right edge is past the panel's"
		).toBeLessThanOrEqual( panel!.x + panel!.width + 1 );
	} );
} );
