/**
 * What the browser had when an update's step failed, kept for the reader: the page's picture and its HTML in
 * tmp/upgrade/<name>-failure.png and .html, and a line saying where, or that the picture was not kept and why. The
 * picture has a wait of its own, CBUILD_CAPTURE_TIMEOUT (30 s): a page too busy to answer within the step's wait is
 * often the page worth seeing (#275, D-2447). upload.mjs and screens.mjs each call it (the 1.11.0 audit's ALL-I2-3,
 * D-3369); screens.mjs said its picture was kept when it was not.
 */
import { mkdirSync, writeFileSync } from 'node:fs';

// Where a failed step's page is kept.
export const FAILED = 'tmp/upgrade';

/**
 * Keeps the failed page.
 *
 * @param {import('@playwright/test').Page} page The page.
 * @param {string}                          name The files' name, before `-failure`.
 * @param {string}                          what What failed, to open the line with: "The upload screen".
 * @return {Promise<boolean>} Whether the picture was kept.
 */
export const keepFailed = async ( page, name, what ) => {
	mkdirSync( FAILED, { recursive: true } );
	const pictured = await page
		.screenshot( {
			path: `${ FAILED }/${ name }-failure.png`,
			fullPage: true,
			timeout: Number( process.env.CBUILD_CAPTURE_TIMEOUT || 30_000 ),
		} )
		.then( () => true )
		.catch( ( failure ) => {
			process.stderr.write(
				`The failed page's picture was not kept: ${ failure.message.split( '\n' )[ 0 ] }\n`
			);
			return false;
		} );
	writeFileSync(
		`${ FAILED }/${ name }-failure.html`,
		await page.content().catch( () => '' )
	);
	process.stderr.write(
		pictured
			? `${ what } failed at ${ page.url() }: its picture and HTML are in ${ FAILED }/${ name }-failure.png and .html.\n`
			: `${ what } failed at ${ page.url() }: its HTML is in ${ FAILED }/${ name }-failure.html.\n`
	);
	return pictured;
};
