/**
 * Opens the previous release's admin screens as the shop's admin, while tools/upgrade/loaded.php records the classes
 * they load (B11, D-1540): each address given, relative to wp-admin, with `cbuild_measure=1` added, the flag the
 * recorder hears. On the Spec tables screen the first table's own page is opened too. Each screen must answer with
 * WordPress's admin page and no critical error; its address and title are printed.
 *
 *   node tools/upgrade/screens.mjs <address>… (CBUILD_PORT's site, else 8898)
 *
 * When a screen fails, its picture and HTML are kept in tmp/upgrade/screens-failure.png and .html.
 */
import { mkdirSync, writeFileSync } from 'node:fs';
import { chromium } from '@playwright/test';

const FAILED = 'tmp/upgrade';
const site = `http://localhost:${ process.env.CBUILD_PORT || '8898' }`;
const addresses = process.argv.slice( 2 );
if ( ! addresses.length ) {
	process.stderr.write( 'Usage: node tools/upgrade/screens.mjs <address>…\n' );
	process.exit( 2 );
}
const measured = ( address ) =>
	`/wp-admin/${ address }${ address.includes( '?' ) ? '&' : '?' }cbuild_measure=1`;

const browser = await chromium.launch();
let page;
try {
	const context = await browser.newContext( { baseURL: site } );
	page = await context.newPage();
	page.setDefaultTimeout( Number( process.env.CBUILD_UPLOAD_TIMEOUT || 60_000 ) );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.WP_ADMIN_USER || 'admin' );
	await page.fill( '#user_pass', process.env.WP_ADMIN_PASS || 'password' );
	await Promise.all( [ page.waitForURL( /wp-admin/ ), page.click( '#wp-submit' ) ] );
	const open = async ( address ) => {
		const response = await page.goto( measured( address ) );
		const text = await page.locator( 'body' ).innerText();
		if ( ! response?.ok() || ! ( await page.locator( '#wpbody' ).count() ) || /critical error/i.test( text ) ) {
			throw new Error( `${ address } answered ${ response?.status() } without an admin page, or with a critical error.` );
		}
		process.stdout.write( `${ address }: ${ await page.title() }\n` );
	};
	for ( const address of addresses ) {
		await open( address );
		if ( /^admin\.php\?page=cbuild$/.test( address ) ) {
			const link = page.locator( 'a[href*="table="]' );
			const table = ( await link.count() ) ? await link.first().getAttribute( 'href' ) : null;
			if ( table ) {
				await open( table.replace( /^.*\/wp-admin\//, '' ).replace( /&?cbuild_measure=1/, '' ) );
			}
		}
	}
} catch ( error ) {
	if ( page ) {
		mkdirSync( FAILED, { recursive: true } );
		await page.screenshot( { path: `${ FAILED }/screens-failure.png`, fullPage: true } ).catch( () => {} );
		writeFileSync( `${ FAILED }/screens-failure.html`, await page.content().catch( () => '' ) );
		process.stderr.write( `An admin screen failed at ${ page.url() }: its picture and HTML are in ${ FAILED }/screens-failure.png and .html.\n` );
	}
	throw error;
} finally {
	await browser.close();
}
