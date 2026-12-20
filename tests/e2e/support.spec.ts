import {
	test,
	expect,
	expectedFailures,
	expectedWarnings,
	SITE,
	type Page,
} from './support/test';
import { createServer, type Server, type Socket, AddressInfo } from 'node:net';
import { PLUGIN } from './support/net';
import { answerDrawn, STATE } from './support/state';
import { fixture, pickDeck, ride } from './support/builder';
import { fetchHeld } from './support/held';
import { login } from './support/login';

/**
 * The suites' own support, tested where a test leans on it to be right.
 *
 * - The net for the plugin's failures (support/net.ts, D-3430): what it must fail, and what it lets through. A test
 *   the net fails is marked `test.fail()`, so it passes only where the net threw.
 * - `answerDrawn` (support/state.ts, D-3431): the press's own answer drawn, not a drawing still due before it.
 * - The shared picks (support/builder.ts, D-3432): a pick returns with its answer drawn.
 * - `fetchHeld` (support/held.ts, #357): a held answer fetched after its test has ended fails nothing.
 * - The scripts' build (D-3769): CBUILD_E2E_SCRIPT_DEBUG says what the run's site serves, `on` (wp-env's SCRIPT_DEBUG,
 *   the default), `off`, or `admin`, the development scripts for the administrator alone, by login()'s cookie.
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

	// Each step is the test's to release, not a clock's (D-3530): the earlier answer is held until the test lets it
	// go, and the press's own is drawn only when the test says. A 400 ms answer against an 800 ms timer let a slow
	// runner hear the earlier request after the helper had settled, or draw it late (CI run 49431338129, the oldest
	// leg: "the press's own answer was drawn", received undefined).
	test( 'lets a drawing still due from before the press come first, and then waits for the press’s own', async ( {
		page,
	} ) => {
		const route = `${ SITE }/wp-json/cbuild/v1/kits/1/state?cbuild%5Bstep%5D=deck`;
		let release = () => {};
		const released = new Promise< void >( ( done ) => {
			release = done;
		} );
		await page.route( route, async ( held ) => {
			await released;
			await held.fulfill( {
				status: 200,
				contentType: 'application/json',
				body: '{}',
				headers: { 'access-control-allow-origin': '*' },
			} );
		} );
		await page.goto( `${ SITE }/` );
		await page.setContent( '<button type="button">Pick</button>' );
		const heard = page.waitForRequest( route );
		await page.evaluate( ( url ) => {
			const seen = window as Window & {
				own?: boolean;
				earlier?: boolean;
				draw?: () => void;
			};
			const drawn = () =>
				document.dispatchEvent( new CustomEvent( 'cbuild:rendered' ) );
			// An earlier pick's answer, still on its way at the press, drawn when it comes.
			void fetch( url ).then( () => {
				seen.earlier = true;
				drawn();
			} );
			// The press's own answer, drawn when the test says.
			document
				.querySelector( 'button' )!
				.addEventListener( 'click', () => {
					seen.draw = () => {
						seen.own = true;
						drawn();
					};
				} );
		}, route );
		await heard;
		let returned = false;
		const waited = answerDrawn( page, () =>
			page.getByRole( 'button' ).click()
		).then( () => {
			returned = true;
		} );
		// The helper settles on the earlier answer first: while it is held, nothing is pressed. A helper that pressed
		// now would count the earlier drawing as the press's own.
		await page.evaluate(
			// Fixed wait: a second with nothing pressed is what the helper must not count as the press's own; the span is the case.
			() => new Promise( ( done ) => setTimeout( done, 1000 ) )
		);
		expect(
			await page.evaluate(
				() =>
					'function' ===
					typeof ( window as Window & { draw?: () => void } ).draw
			),
			'nothing is pressed while an earlier answer is on its way'
		).toBe( false );
		// Let go, the earlier answer is drawn, and then the press comes.
		release();
		await expect
			.poll( () =>
				page.evaluate(
					() =>
						'function' ===
						typeof ( window as Window & { draw?: () => void } ).draw
				)
			)
			.toBe( true );
		expect(
			await page.evaluate(
				() => ( window as Window & { earlier?: boolean } ).earlier
			),
			'the earlier answer was drawn before the press'
		).toBe( true );
		// Pressed, with the earlier answer drawn: the helper still waits, for the press's own.
		await page.evaluate(
			// Fixed wait: 300 ms with the press made is the span the helper must still wait through; the span is the case.
			() => new Promise( ( done ) => setTimeout( done, 300 ) )
		);
		expect( returned, 'the helper waits past the earlier drawing' ).toBe(
			false
		);
		await page.evaluate( () =>
			( window as Window & { draw?: () => void } ).draw!()
		);
		await waited;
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
			// Fixed wait: a slow site, the answer 1.5 s after the press; the span is the case.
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

test.describe( 'A held answer (#357)', () => {
	// The servers that never answer, closed with the browser's sockets to them once this group has run: the test that
	// leaves a fetch in flight must not leave its socket open for every test the worker runs after it (the 1.12.0
	// release audit's T-13, D-3731). Not at the test's end, which would reset the very fetch it leaves in flight.
	const silents: Server[] = [];
	const sockets: Socket[] = [];
	test.afterAll( () => {
		for ( const socket of sockets.splice( 0 ) ) {
			socket.destroy();
		}
		for ( const silent of silents.splice( 0 ) ) {
			silent.close();
		}
	} );

	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip( ! javaScriptEnabled, 'The answer is asked by the script.' );
	} );

	test( 'a site that cannot be reached fails the fetch with its cause, not later on what the page drew (T-12)', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		let said = '';
		await page.route( '**/held-probe', async ( route ) => {
			// Nothing listens on port 1.
			said = await fetchHeld( route, {
				url: 'http://127.0.0.1:1/',
			} ).then(
				() => 'answered',
				( error: unknown ) => String( error )
			);
			await route.abort( 'failed' ).catch( () => null );
		} );
		await page.evaluate( () =>
			fetch( '/held-probe' ).catch( () => 'refused' )
		);
		expect(
			said,
			'the cause is raised, not swallowed as an ended test'
		).toMatch( /ECONNREFUSED|connect/i );
	} );

	test( 'still in flight as its test ends fails nothing', async ( {
		page,
	} ) => {
		// A site that takes the request and never answers, so the fetch is in flight when the test ends, as on CI's
		// slow runner (run 49609600104).
		const silent = createServer( () => undefined );
		await new Promise< void >( ( done ) =>
			silent.listen( 0, '127.0.0.1', done )
		);
		const { port } = silent.address() as AddressInfo;
		silents.push( silent );
		silent.on( 'connection', ( socket ) => sockets.push( socket ) );
		test.info().attach( 'port', { body: String( port ) } );
		await page.goto( fixture().page );
		let inFlight: () => void = () => undefined;
		const fetching = new Promise< void >( ( done ) => ( inFlight = done ) );
		await page.route( STATE, async ( route ) => {
			const answered = fetchHeld( route, {
				url: `http://127.0.0.1:${ port }/`,
			} );
			inFlight();
			const answer = await answered;
			if ( answer ) {
				await route.fulfill( { response: answer } ).catch( () => null );
			}
		} );
		// The press alone, not ride(), which waits for the answer.
		await page
			.locator( '.cbuild-width__option', {
				has: page.locator( '.cbuild-chip__text', { hasText: /^8″$/ } ),
			} )
			.click();
		await fetching;
		silent.unref();
	} );
} );

test.describe( 'The scripts the site serves (D-3769)', () => {
	const asked = process.env.CBUILD_E2E_SCRIPT_DEBUG || 'on';

	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip( ! javaScriptEnabled, 'A page without script loads none.' );
	} );

	test( 'the admin gets React’s development build where the run asks for it, and the minified one where not', async ( {
		page,
	} ) => {
		await login( page );
		await page.goto( `${ SITE }/wp-admin/admin.php?page=cbuild` );
		await expect
			.poll( () => page.evaluate( () => 'React' in window ) )
			.toBe( true );
		// Minified, the admin's scripts come joined through load-scripts.php, so the development build is the one named.
		const development = page.locator(
			'script[src*="/js/dist/vendor/react.js"]'
		);
		await expect( development ).toHaveCount( 'off' === asked ? 0 : 1 );
	} );

	test( 'a visitor gets the Interactivity API’s minified module unless the run asks for every script unminified', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		const map = await page
			.locator( 'script[type="importmap"]' )
			.first()
			.textContent();
		const imports = (
			JSON.parse( map ?? '{}' ) as {
				imports?: Record< string, string >;
			}
		 ).imports;
		const module = imports?.[ '@wordpress/interactivity' ] ?? '';
		expect( module, 'the page maps the Interactivity API' ).not.toBe( '' );
		expect( module ).toMatch(
			'on' === asked ? /\/index\.js/ : /\/index\.min\.js/
		);
	} );
} );
