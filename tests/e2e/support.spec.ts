import {
	test,
	expect,
	expectedFailures,
	expectedWarnings,
	SITE,
	type Page,
} from './support/test';
import { PLUGIN } from './support/net';
import { answerDrawn, STATE } from './support/state';
import { fixture, pickDeck, ride } from './support/builder';

/**
 * The suites' own support, tested where a test leans on it to be right.
 *
 * - The net for the plugin's failures (support/net.ts, D-3430): what it must fail, and what it lets through. A test
 *   the net fails is marked `test.fail()`, so it passes only where the net threw.
 * - `answerDrawn` (support/state.ts, D-3431): the press's own answer drawn, not a drawing still due before it.
 * - The shared picks (support/builder.ts, D-3432): a pick returns with its answer drawn.
 */

/** A file under the plugin's folder that the server doesn't have. */
const MISSING = `${ SITE }/wp-content${ PLUGIN }build/no-such-file-for-the-net.js`;

/**
 * Ask for the missing file from a page of the shop, and read the status the page got.
 *
 * @param page The page.
 */
async function askMissing( page: Page ): Promise< number > {
	await page.goto( `${ SITE }/` );
	return page.evaluate(
		async ( url ) => ( await fetch( url ) ).status,
		MISSING
	);
}

/**
 * Log a warning from a script whose address is the plugin's, as the builder warns where it gives up (failure.ts).
 *
 * @param page The page.
 */
async function warnFromPlugin( page: Page ): Promise< void > {
	await page.goto( `${ SITE }/` );
	await page.addScriptTag( {
		content: `console.warn( 'The 3D view stopped: a test of the net.' );\n//# sourceURL=${ SITE }/wp-content${ PLUGIN }build/net-test.js`,
	} );
}

test.describe( "The suites' net for the plugin's own failures (D-3430)", () => {
	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip( ! javaScriptEnabled, 'The page asks with its own script.' );
	} );

	test( 'fails a test whose page got a 404 for one of the plugin’s files', async ( {
		page,
	} ) => {
		test.fail(
			true,
			'The net throws once the test is done: the server’s 404 on the plugin’s file.'
		);
		expect( await askMissing( page ) ).toBe( 404 );
	} );

	test( 'lets the same 404 through once the test declares it', async ( {
		page,
	}, info ) => {
		expectedFailures( info, {
			url: /no-such-file-for-the-net\.js$/,
			status: 404,
		} );
		expect( await askMissing( page ) ).toBe( 404 );
	} );

	test( 'lets a 404 through that the test’s own route answered', async ( {
		page,
	} ) => {
		await page.route( MISSING, ( route ) =>
			route.fulfill( { status: 404, body: '' } )
		);
		expect( await askMissing( page ) ).toBe( 404 );
	} );

	test( 'fails a test whose page heard a warning from the plugin’s script', async ( {
		page,
		browserName,
	} ) => {
		test.skip(
			'webkit' === browserName,
			'WebKit names no sourceURL in a stack: the builder’s own warnings are its real files.'
		);
		test.fail(
			true,
			'The net throws once the test is done: the plugin’s console warning.'
		);
		await warnFromPlugin( page );
	} );

	test( 'lets the same warning through once the test declares it', async ( {
		page,
		browserName,
	}, info ) => {
		// Skipped where the test above is, and for its reason: WebKit gives no sourceURL in a stack, so the injected
		// warning is never the plugin's there, and a declared warning that can never arrive fails the test.
		test.skip(
			'webkit' === browserName,
			'WebKit names no sourceURL in a stack, so the declared warning can never arrive.'
		);
		expectedWarnings( info, /^console: The 3D view stopped/ );
		await warnFromPlugin( page );
	} );

	// A test that skips where the page can't do what it tests, once the page has said so, as a 3D test on a browser
	// with no WebGL 2: it ends skipped, not failed.
	test( 'lets a test skip that heard the plugin warn before it skipped', async ( {
		page,
	} ) => {
		await warnFromPlugin( page );
		test.skip(
			true,
			'Skipped after the warning, as a 3D test with no WebGL 2.'
		);
	} );

	// Another plugin's script that warns when the builder's script calls it, as WooCommerce's settings script warned
	// through jQuery Migrate on a change event the builder fired: the warning is that script's.
	test( 'lets through a warning another plugin’s script logs, when the plugin’s script called it', async ( {
		page,
	} ) => {
		await page.goto( `${ SITE }/` );
		await page.addScriptTag( {
			content: `window.cbuildNetOther = () => console.warn( 'Another plugin warns.' );\n//# sourceURL=${ SITE }/wp-content/plugins/another-plugin/net-test.js`,
		} );
		await page.addScriptTag( {
			content: `window.cbuildNetOther();\n//# sourceURL=${ SITE }/wp-content${ PLUGIN }build/net-test-caller.js`,
		} );
	} );
} );

test.describe( 'Waiting for the answer a press asked for (D-3431)', () => {
	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip( ! javaScriptEnabled, 'The builder draws with its script.' );
	} );

	test( 'lets a drawing still due from before the press come first, and then waits for the press’s own', async ( {
		page,
	} ) => {
		const route = `${ SITE }/wp-json/cbuild/v1/kits/1/state?cbuild%5Bstep%5D=deck`;
		await page.route( route, async ( held ) => {
			await new Promise( ( done ) => setTimeout( done, 400 ) );
			await held.fulfill( {
				status: 200,
				contentType: 'application/json',
				body: '{}',
				headers: { 'access-control-allow-origin': '*' },
			} );
		} );
		await page.goto( `${ SITE }/` );
		await page.setContent( '<button type="button">Pick</button>' );
		await page.evaluate( ( url ) => {
			const drawn = () =>
				document.dispatchEvent( new CustomEvent( 'cbuild:rendered' ) );
			// An earlier pick's answer, still on its way at the press, drawn when it comes.
			void fetch( url ).then( drawn );
			// The press's own answer, drawn well after the earlier one.
			document
				.querySelector( 'button' )!
				.addEventListener( 'click', () => {
					setTimeout( () => {
						( window as Window & { own?: boolean } ).own = true;
						drawn();
					}, 800 );
				} );
		}, route );
		await answerDrawn( page, () => page.getByRole( 'button' ).click() );
		expect(
			await page.evaluate(
				() => ( window as Window & { own?: boolean } ).own
			),
			'the press’s own answer was drawn'
		).toBe( true );
	} );
} );

test.describe( 'A shared pick (D-3432)', () => {
	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip( ! javaScriptEnabled, 'The answer is drawn by the script.' );
	} );

	test( 'returns once the pick’s own answer is drawn, however late it comes', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		await ride( page, '8″' );
		// A slow site: the pick's answer a second and a half after the press.
		await page.route( STATE, async ( route ) => {
			await new Promise( ( done ) => setTimeout( done, 1500 ) );
			await route.continue().catch( () => undefined );
		} );
		await pickDeck( page, '8.0' );
		// Read once, at once: the answer puts the deck in the page's address.
		expect(
			new URL( page.url() ).searchParams.has( 'cbuild[deck]' ),
			'the pick’s answer is in the page'
		).toBe( true );
	} );
} );
