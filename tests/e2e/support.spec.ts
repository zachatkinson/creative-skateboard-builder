import {
	test,
	expect,
	expectedFailures,
	expectedWarnings,
	listen,
	routeToShop,
	SITE,
	type Page,
} from './support/test';
import type { Browser } from '@playwright/test';
import { createServer, type Server, type Socket, AddressInfo } from 'node:net';
import { PLUGIN, unexpected, type Heard, type Judged } from './support/net';
import { answerDrawn, STATE } from './support/state';
import { fixture, pickDeck, ride } from './support/builder';
import { fetchHeld } from './support/held';
import { login } from './support/login';
import { uncovered } from './support/covers';

/**
 * The suites' own support, tested where a test leans on it to be right.
 *
 * - The net for the plugin's failures (support/net.ts, D-3430): its verdict on a page, exactly the 404 or the warning
 *   it must report, read in a context of the case's own; and its wiring, through each test's own fixture, by a case
 *   that declares exactly what it must hear. Its rules are unit-tested in tests/js/e2e-net.test.ts (D-4018).
 * - `answerDrawn` (support/state.ts, D-3431): the press's own answer drawn, not a drawing still due before it.
 * - The shared picks (support/builder.ts, D-3432): a pick returns with its answer drawn.
 * - `fetchHeld` (support/held.ts, #357): a held answer fetched after its test has ended fails nothing, and a GET
 *   whose connection the site dropped is asked again (D-575's rule, as `cli.ts` keeps it).
 * - `uncovered` (support/covers.ts, D-4266): a control the stacked bar's edge cuts is brought clear of it.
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

/** Each case's verdict is read under an ID of its own, so its declarations are never the test's. */
let cases = 0;

/**
 * A record for the net to judge, as a test's own `TestInfo` is (D-4018).
 *
 * @param status How the case ended: passed unless given.
 */
function judged( status: Judged[ 'status' ] = 'passed' ): Judged {
	cases += 1;
	return { testId: `the-nets-case-${ cases }`, status };
}

/**
 * What the net hears in a context of its own, routed and listened to as each test's is, while `act` runs on its page:
 * the test's own context stays quiet, so no case is built to fail (D-4018, amending D-3430).
 *
 * @param browser The browser.
 * @param act     What the page does.
 * @param heard   How many things the case waits to hear, as an event can come after the page's own answer.
 */
async function hear(
	browser: Browser,
	act: ( page: Page ) => Promise< unknown >,
	heard = 0
): Promise< Heard[] > {
	const context = await browser.newContext();
	try {
		await routeToShop( context, new URL( SITE ).origin );
		const said = await listen( context );
		await act( await context.newPage() );
		await expect.poll( () => said.length ).toBeGreaterThanOrEqual( heard );
		return said;
	} finally {
		await context.close();
	}
}

test.describe( "The suites' net for the plugin's own failures (D-3430)", () => {
	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip( ! javaScriptEnabled, 'The page asks with its own script.' );
	} );

	// The verdict, end to end: a context of the case's own, routed and listened to as every test's is, so the test's
	// own context stays quiet and the net's report on the page is compared exactly (D-4018).
	test( 'reports a 404 for one of the plugin’s files, and nothing else', async ( {
		browser,
	} ) => {
		const heard = await hear( browser, askMissing, 1 );
		expect( unexpected( judged(), heard ) ).toEqual( [
			`response 404 from ${ MISSING }`,
		] );
	} );

	test( 'reports a warning from the plugin’s script, and nothing else', async ( {
		browser,
		browserName,
	} ) => {
		test.skip(
			'webkit' === browserName,
			'WebKit names no sourceURL in a stack: the builder’s own warnings are its real files.'
		);
		const left = unexpected(
			judged(),
			await hear( browser, warnFromPlugin, 1 )
		);
		expect( left ).toHaveLength( 1 );
		expect( left[ 0 ] ).toMatch(
			/^console warning: console: The 3D view stopped: a test of the net\./
		);
	} );

	// The wiring, through the test's own fixture: each declares exactly what the net must hear, and a declaration
	// nothing answers fails a test that otherwise passed, so each passes only where the fixture heard exactly it.
	test( 'hears the plugin’s 404 in a test’s own page, and lets it through once declared', async ( {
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

	test( 'hears the plugin’s warning in a test’s own page, and lets it through once declared', async ( {
		page,
		browserName,
	}, info ) => {
		// Skipped where the verdict's case is, and for its reason: WebKit gives no sourceURL in a stack, so the injected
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

	test( 'a connection the site dropped is asked again for a GET, and raised for a POST', async ( {
		page,
	} ) => {
		// A site that drops a connection once it has the request, as the lane's site did under
		// a whole browser run (/verify on 30 Dec, builder-late.spec.ts:486, "socket hang up").
		// The GET's first try is the first connection and its second the next; the POST is the third.
		let connections = 0;
		const flaky = createServer( ( socket ) => {
			connections += 1;
			if ( 1 === connections || 3 === connections ) {
				socket.once( 'data', () => socket.destroy() );
				return;
			}
			socket.once( 'data', () =>
				socket.end(
					'HTTP/1.1 200 OK\r\nContent-Length: 8\r\nConnection: close\r\n\r\nanswered'
				)
			);
		} );
		await new Promise< void >( ( done ) =>
			flaky.listen( 0, '127.0.0.1', done )
		);
		silents.push( flaky );
		flaky.on( 'connection', ( socket ) => sockets.push( socket ) );
		const { port } = flaky.address() as AddressInfo;
		const said: Record< string, string > = {};
		await page.route( '**/held-probe', async ( route ) => {
			const method = route.request().method();
			said[ method ] = await fetchHeld( route, {
				url: `http://127.0.0.1:${ port }/`,
			} ).then(
				async ( answer ) => ( answer ? answer.text() : 'ended' ),
				( error: unknown ) => String( error )
			);
			await route.abort( 'failed' ).catch( () => null );
		} );
		await page.goto( fixture().page );
		await page.evaluate( async () => {
			await fetch( '/held-probe' ).catch( () => null );
			await fetch( '/held-probe', { method: 'POST', body: 'x' } ).catch(
				() => null
			);
		} );
		expect( said.GET, 'a GET dropped is asked again' ).toBe( 'answered' );
		expect(
			said.POST,
			'a POST dropped is raised, as the site may have acted on it'
		).toMatch( /ECONNRESET|socket hang up/i );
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
		await page.goto(
			`${ SITE }/wp-admin/admin.php?page=cbuild&tab=tables`
		);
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

test.describe( 'Bringing controls clear of the stacked bar (D-4266)', () => {
	/**
	 * A page of the builder's stacked layout: a sticky bar at the foot, a long panel, and a control in it.
	 *
	 * @param page The page.
	 */
	const stacked = ( page: Page ) =>
		page.setContent(
			`<style>html { scroll-padding-block-end: 80px; }</style>
			<div class="cbuild">
				<div style="height: 150vh"></div>
				<button type="button" style="height: 40px">Next</button>
				<div style="height: 150vh"></div>
				<div class="cbuild-bar" style="position: sticky; bottom: 0; height: 80px; background: #fff; z-index: 1"></div>
			</div>`
		);

	test( 'scrolls a control the bar’s edge cuts clear of it', async ( {
		page,
	} ) => {
		await stacked( page );
		const button = page.getByRole( 'button', { name: 'Next' } );
		await page.evaluate( () => {
			const box = document
				.querySelector( 'button' )!
				.getBoundingClientRect();
			// Its foot 70 px above the window's, across the 80 px bar's edge.
			window.scrollBy( 0, box.bottom - window.innerHeight + 70 );
		} );
		await uncovered( page );
		const [ control, bar ] = await Promise.all( [
			button.boundingBox(),
			page.locator( '.cbuild-bar' ).boundingBox(),
		] );
		expect( control!.y + control!.height ).toBeLessThanOrEqual( bar!.y );
	} );
} );
