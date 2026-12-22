import { test as base } from '@playwright/test';
import type { BrowserContext, Page } from '@playwright/test';
import path from 'node:path';
import { SITE, sites } from './site';
import { holdAlone, holdShared } from './quiet';
import { recordCoverage, recording } from './coverage';
import { STATE, trackState } from './state';
import { servedNote, watchServed } from './served';
import {
	type Heard,
	PLUGIN,
	isAbort,
	isOurs,
	sentOn,
	unexpected,
	wasSentOn,
} from './net';

import { WAIT_POLLING } from './expect';
export { expect, WAIT_POLLING } from './expect';
export type { Locator, Page } from '@playwright/test';
export { SITE } from './site';
export { expectedFailures, expectedWarnings } from './net';

/**
 * Playwright's test, with every request to the shop under test marked `X-Creative-Test: 1`, as the agency's other
 * plugins mark theirs, so a run against a real shop (WP_BASE_URL) is told apart from shoppers. Only the shop's own
 * origin gets the header: on a cross-origin request (a theme's web fonts) it would force a CORS preflight. Of that
 * origin, its static files outside the plugin's folder are left to the browser (routed(), D-3774).
 */
export const test = base.extend< {
	coverage: void;
	pluginErrors: void;
	quiet: void;
} >( {
	// With two workers on one runner (D-3766), a test tagged @quiet runs with the runner to itself: it holds the run's
	// quiet lock alone, and every other test holds it shared (support/quiet.ts, D-3788). First, so the wait is over
	// before the test's browser context is made. Its own time limit: a wait for the other worker's test in hand is not
	// the test's time. With one site there is one worker, and nothing to wait for.
	quiet: [
		async ( {}, provide, info ) => {
			const [ first, ...rest ] = sites();
			if ( ! first || 0 === rest.length ) {
				await provide( undefined );
				return;
			}
			const dir = path.join(
				first.root,
				'tmp',
				`e2e-quiet-${ first.port }`
			);
			const release = info.tags.includes( '@quiet' )
				? await holdAlone( dir )
				: await holdShared( dir );
			try {
				await provide( undefined );
			} finally {
				release();
			}
		},
		{ auto: true, timeout: 600_000 },
	],
	// The suites fail on the plugin's own errors (AUDIT.md, Resilience): an exception thrown from one of its scripts, a
	// console error or warning one of them logs, a response of 400 or more or a failed request on its files or routes,
	// on any page of the test's (the 1.9.0 audit's TEST-2, D-2260; the 1.11.0 audit's ALL-J-1, D-3430). A test that
	// makes one on purpose declares it (support/net.ts).
	pluginErrors: [
		async ( { context }, provide, info ) => {
			const heard = await listen( context );
			await provide( undefined );
			const left = unexpected( info, heard );
			if ( left.length > 0 ) {
				throw new Error(
					`The plugin's own scripts or routes failed, or a failure the test declared never came (TEST-2, D-2260, D-3430):\n${ left.join(
						'\n'
					) }`
				);
			}
		},
		{ auto: true },
	],
	// With CBUILD_COVERAGE_MAP=1 in Chromium, the builder's modules each test reached, for the browser map (W5-cov).
	coverage: [
		async ( { browser, context }, provide, info ) => {
			if ( ! recording( browser ) ) {
				await provide( undefined );
				return;
			}
			await recordCoverage( browser, context, info, () =>
				provide( undefined )
			);
		},
		{ auto: true },
	],
	context: async ( { context, baseURL }, provide ) => {
		await routeToShop( context, new URL( baseURL || SITE ).origin );
		await provide( context );
	},
	// The builder's pieces are hydrated one region at a time (D-296), and in WebKit, which has no scheduler.yield,
	// that takes some 100 ms past the load: a press before then is sent as the page would send it without the script.
	// A page the store runs on waits for the builder's ready mark, set by its last region, as a shopper sees it settle.
	page: async ( { page, javaScriptEnabled, browserName }, provide, info ) => {
		// CBUILD_CPU_SLOW=<rate> slows the page's CPU that many times in Chromium, as a loaded machine slows it, so a
		// test that waits on time and not on the state it needs fails on a quiet machine too (D-2611). A test that sets
		// its own rate sets it over this one. Unset, nothing is slowed.
		const slow = Number( process.env.CBUILD_CPU_SLOW ?? 0 );
		if ( slow > 1 && 'chromium' === browserName ) {
			await (
				await page.context().newCDPSession( page )
			).send( 'Emulation.setCPUThrottlingRate', { rate: slow } );
		}
		if ( false !== javaScriptEnabled ) {
			trackState( page );
			await page.addInitScript( countStart );
			const ready = () => builderReady( page );
			for ( const name of [
				'goto',
				'reload',
				'goBack',
				'goForward',
			] as const ) {
				const move = page[ name ].bind( page ) as (
					...args: unknown[]
				) => Promise< unknown >;
				if ( 'goto' === name ) {
					asServed.set( page, page.goto.bind( page ) );
				}
				( page as unknown as Record< string, unknown > )[ name ] =
					async ( ...args: unknown[] ) => {
						const answer = await move( ...args );
						await ready();
						return answer;
					};
			}
		}
		const served = watchServed( page );
		await provide( page );
		// A failed test says what page it was last served: its status, title and the body's first 2 KB, so a check that
		// finds nothing the server always writes tells the builder's page from an error page under load (#292, D-2790).
		if ( info.status !== info.expectedStatus ) {
			const title = await page
				.title()
				.catch( () => '(the tab was closed)' );
			await info.attach( 'the page served', {
				body: servedNote( await served(), title ),
				contentType: 'text/plain',
			} );
		}
	},
} );

/**
 * A static file's ending, of the kinds a page of the shop loads: scripts, styles and their maps, pictures, fonts, 3D
 * models and media.
 */
const STATIC =
	'm?js|css|map|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|otf|eot|glb|gltf|bin|hdr|ktx2|wasm|mp4|webm|json';

/**
 * The shop's addresses the context's route takes: every one of its origin's but a static file of WordPress's,
 * WooCommerce's, a theme's or an upload's, under wp-admin, wp-includes or wp-content and outside the plugin's own
 * folder. The web server sends those without PHP, so the header that tells a test from a shopper means nothing to
 * them, and none is ours for the net (support/net.ts). Each request the route takes costs a trip to the test's
 * process: 9 to 64 ms in WebKit, 2 to 21 in Chromium, on a page that loads a hundred files or more (D-3774). A
 * pattern, not a function, so Playwright matches it in the browser's driver and a file it doesn't take never makes
 * the trip.
 *
 * @param origin The shop's origin.
 */
export function routed( origin: string ): RegExp {
	const at = origin.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
	return new RegExp(
		`^${ at }/(?!(?:wp-admin|wp-includes|wp-content)/(?!plugins/creative-skateboard-builder/)[^?#]*\\.(?:${ STATIC })(?:[?#]|$))`
	);
}

/** Each page's own goto, before the fixture made it wait for the ready mark. */
const asServed = new WeakMap< Page, Page[ 'goto' ] >();

/**
 * Load a page as the server sends it, with no wait for the builder's ready mark: for a test whose store never runs, as
 * one that stops the builder's script, where the fixture's goto would wait and then fail. Its own failures, a 500 or a
 * timeout, still fail the test: two tests that swallowed any error of the fixture's goto to step past the wait hid
 * them (the 1.11.0 audit's ALL-J-11).
 *
 * @param page    The page.
 * @param url     The address.
 * @param options Playwright's goto options.
 */
export function gotoAsServed(
	page: Page,
	url: string,
	options?: Parameters< Page[ 'goto' ] >[ 1 ]
): ReturnType< Page[ 'goto' ] > {
	const own = asServed.get( page );
	return own ? own( url, options ) : page.goto( url, options );
}

/**
 * Waits for the builder's ready mark, set once its last region is hydrated (D-296). A page with no builder has nothing
 * to wait for, nor one whose scripts don't run: the page fixture's init script (countStart) sets `cbuildStart` before
 * any of the page's scripts, so it is missing exactly where JavaScript is off, and the mark never comes. jQuery was the
 * sign before, which a theme or a page that loads none would read as JavaScript off (the 1.9.0 audit's ALL-H4-4).
 *
 * @param page The page.
 */
export async function builderReady( page: Page ): Promise< void > {
	try {
		await page.waitForFunction(
			() =>
				! document.querySelector( '.cbuild' ) ||
				! ( 'cbuildStart' in window ) ||
				null !== document.querySelector( '.cbuild[data-ready]' ),
			undefined,
			{ timeout: 15000, polling: WAIT_POLLING }
		);
	} catch ( error ) {
		throw new Error(
			`${ String( error ) }\nThe builder's ready mark never came. Where the page's start stood (#93): ${ JSON.stringify(
				await startSeen( page )
			) }`,
			{ cause: error }
		);
	}
}

interface Start {
	contentLoaded: number;
	yields: number;
	resumed: number;
	errors: string[];
	marks: string[];
	hydrated: string;
}

/**
 * Counts, from before any of the page's scripts run, what the Interactivity runtime's start waits on: the
 * DOMContentLoaded event, and each `scheduler.yield()` it hydrates between, asked and resumed (wp-includes'
 * interactivity module: `onDOMReady( hydrateRegions )`, `splitTask`). In Firefox the runtime once hydrated no region
 * at all, WooCommerce's Mini-Cart's included, with no error (#93); the counts say which wait it stopped in.
 * The wrapper calls the browser's own `yield()` and only counts its answer.
 */
function countStart() {
	const start: Start = {
		contentLoaded: -1,
		yields: 0,
		resumed: 0,
		errors: [],
		marks: [],
		hydrated: '',
	};
	( window as unknown as { cbuildStart: Start } ).cbuildStart = start;
	// An error or a promise no one handled, a module's that failed to load among them, said where the trace may not.
	window.addEventListener(
		'error',
		( event: Event ) => {
			start.errors.push(
				event instanceof ErrorEvent
					? `${ event.message } (${ event.filename }:${ event.lineno })`
					: `${ ( event.target as Element | null )?.outerHTML?.slice( 0, 120 ) } failed to load`
			);
		},
		true
	);
	// What a script said went wrong without throwing: the Interactivity runtime logs a directive's error (#93).
	// eslint-disable-next-line no-console -- the diagnostic wraps it, and passes every message on.
	const said = console.error.bind( console );
	// eslint-disable-next-line no-console -- as above.
	console.error = ( ...args: unknown[] ) => {
		start.errors.push(
			`console: ${ args
				.map( ( arg ) =>
					arg instanceof Error
						? `${ arg.message } ${ arg.stack ?? '' }`
						: String( arg )
				)
				.join( ' ' )
				.slice( 0, 400 ) }`
		);
		said( ...args );
	};
	window.addEventListener( 'unhandledrejection', ( event ) => {
		start.errors.push( `unhandled: ${ String( event.reason ) }` );
	} );
	document.addEventListener( 'DOMContentLoaded', () => {
		start.contentLoaded = performance.now();
		// The ready mark's every change, and the bar's, with its time: set and taken away again, or never set (#93).
		new MutationObserver( ( changes ) => {
			for ( const change of changes ) {
				const element = change.target as Element;
				start.marks.push(
					`${ Math.round( performance.now() ) } ${
						element.className.split( ' ' )[ 0 ]
					} ${ change.attributeName } ${
						element.hasAttribute( change.attributeName! )
							? 'on'
							: 'off'
					}`
				);
			}
		} ).observe( document.body, {
			subtree: true,
			attributeFilter: [ 'data-ready' ],
		} );
	} );
	const scheduler = (
		window as unknown as { scheduler?: { yield?: () => Promise< void > } }
	 ).scheduler;
	const native = scheduler?.yield?.bind( scheduler );
	if ( scheduler && native ) {
		scheduler.yield = () => {
			// The first yield is the runtime's hydration starting: when, and what the page's timing said of
			// DOMContentLoaded then. Firefox says 1 ms before the event in about a load in a thousand (#93, D-2080).
			if ( 0 === start.yields++ ) {
				const [ navigation ] = performance.getEntriesByType(
					'navigation'
				) as PerformanceNavigationTiming[];
				start.hydrated = `${ Math.round( performance.now() ) } ms, ${
					document.readyState
				}, contentLoadedStart ${
					navigation?.domContentLoadedEventStart ?? 'none'
				}`;
			}
			return native().then( () => {
				start.resumed++;
			} );
		};
	}
}

/**
 * What a page that never set the ready mark had done: its counts and errors from `countStart()`, its load, its
 * regions, whether the runtime's module ran to its end (one of its last statements marks the history entry with
 * `wpInteractivityId`), when the runtime and the builder's script arrived, and whether a yield and a timer asked now
 * are answered within a second.
 *
 * @param page The page.
 */
async function startSeen( page: Page ): Promise< unknown > {
	return page
		.evaluate( async () => {
			const start = ( window as unknown as { cbuildStart?: Start } )
				.cbuildStart;
			const counted = start ? { ...start } : null;
			const [ navigation ] = performance.getEntriesByType(
				'navigation'
			) as PerformanceNavigationTiming[];
			const within = ( answer: Promise< unknown > ) =>
				Promise.race( [
					answer.then( () => 'answered' ),
					new Promise( ( done ) =>
						// Fixed wait: the one second a scheduler answer is given to come in; a bound the probe reports, not a wait for the page.
						setTimeout( () => done( 'not within 1 s' ), 1000 )
					),
				] );
			const scheduler = (
				window as unknown as {
					scheduler?: { yield?: () => Promise< void > };
				}
			 ).scheduler;
			return {
				counted,
				runtimeRan:
					'object' === typeof window.history.state &&
					null !== window.history.state &&
					'wpInteractivityId' in window.history.state,
				scripts: performance
					.getEntriesByType( 'resource' )
					.filter( ( entry ) =>
						/interactivity\/index|builder\/view/.test( entry.name )
					)
					.map(
						( entry ) =>
							`${ new URL( entry.name ).pathname } ${ Math.round(
								entry.startTime
							) } to ${ Math.round(
								( entry as PerformanceResourceTiming )
									.responseEnd
							) } ms`
					),
				readyState: document.readyState,
				contentLoadedStart: navigation?.domContentLoadedEventStart,
				loadEnd: navigation?.loadEventEnd,
				regions: document.querySelectorAll( '[data-wp-interactive]' )
					.length,
				yieldNow: scheduler?.yield
					? await within( scheduler.yield() )
					: 'no scheduler.yield',
				timerNow: await within(
					// Fixed wait: a timer of 0 ms is what the probe asks whether the main thread runs; the span is the case.
					new Promise( ( done ) => setTimeout( done, 0 ) )
				),
				frameNow: await within(
					new Promise( ( done ) => requestAnimationFrame( done ) )
				),
				// Whether any region's effects ran: callbacks.busy, a watch, sets aria-busy on the builder.
				busySet:
					document
						.querySelector( '.cbuild' )
						?.getAttribute( 'aria-busy' ) ?? 'none',
				bars: document.querySelectorAll( '.cbuild-bar' ).length,
				// Whether the builder's init callback ran and its step re-rendered: it sets state.live, which hides
				// the search's Go button the server shows (#93). "shown" with no mark: no effect of the builder's ran.
				initSeen: ( () => {
					const go = document.querySelector( '.cbuild-search__go' );
					if ( ! go ) {
						return 'no search';
					}
					return go.hasAttribute( 'hidden' ) ? 'hidden' : 'shown';
				} )(),
				visible: document.visibilityState,
			};
		} )
		.catch( ( error: unknown ) => String( error ) );
}

/**
 * Waits until WordPress's emoji script is done with the page. Core asks a worker whether the browser draws emoji
 * itself, keeps the answer in sessionStorage, and where it does not (the test browsers, headless; Chrome on Windows,
 * for flags) adds twemoji and wp-emoji, often after the page's load; wp-emoji then reads the whole page in one task as
 * it loads, or on its 50 ms timer if twemoji came second (wp-emoji-loader.js, wp-emoji.js `load()`). At four times
 * slower on CI's runner that task fell on the first pick of the paint test (#49). The wait is for the answer, then for
 * both scripts where they are needed, then for the page to fetch nothing for half a second. The reads wp-emoji's
 * observer makes on each change after that stay in what is measured, as a shopper whose browser loads it has them.
 *
 * @param page The page.
 */
export async function emojiDone( page: Page ) {
	await page.waitForFunction(
		() => {
			const settings = (
				window as unknown as {
					_wpemojiSettings?: { supports?: { everything?: boolean } };
				}
			 )._wpemojiSettings;
			if ( ! settings?.supports ) {
				return true;
			}
			try {
				if (
					null === sessionStorage.getItem( 'wpEmojiSettingsSupports' )
				) {
					return false;
				}
			} catch {
				// No storage: the answer is not kept, and its settings are read as they stand.
			}
			return (
				false !== settings.supports.everything ||
				( 'twemoji' in window &&
					undefined !==
						( window as unknown as { wp?: { emoji?: unknown } } ).wp
							?.emoji )
			);
		},
		undefined,
		{ timeout: 15000, polling: WAIT_POLLING }
	);
	await settled( page );
}

/**
 * A number as the page writes it for the project's locale: French writes a decimal comma. The page formats a value
 * it shows with WordPress's `number_format_i18n()`, so the expectation follows the locale the project asks for.
 *
 * @param project The Playwright project's name.
 * @param text    Text holding a number written with a point.
 */
export function inLocale( project: string, text: string ): string {
	return project === 'fr-ca' ? text.replace( /(\d)\.(\d)/g, '$1,$2' ) : text;
}

/**
 * Does something that sends a form, and waits for the page that answers. The wait is for the next `load` event, set
 * before the form is sent: `waitForLoadState( 'load' )` is already true of the page the form is on, so it waited for
 * nothing, and a `goto` straight after could cancel the post before the server had it (CI, 10 November 2026:
 * settings.spec.ts on webkit-phone).
 *
 * @param page The page.
 * @param send What sends the form: a click, or Enter on its button.
 */
export async function answered( page: Page, send: () => Promise< void > ) {
	// The form's own navigation, waited for too, so a press that sends nothing fails here and says so, not later at the
	// next check, as it did under WebKit when Save build was pressed before the page's load (#50).
	await Promise.all( [
		page
			.waitForRequest( ( request ) => request.isNavigationRequest(), {
				timeout: 15000,
			} )
			.catch( () => {
				throw new Error(
					'The form sent nothing: no page was asked for within 15 s.'
				);
			} ),
		page.waitForEvent( 'load' ),
		send(),
	] );
	// The page that answered, with the store running on it where it runs at all.
	await builderReady( page );
	// WooCommerce puts focus on the answer's notice again 500 ms after the page is ready, which can scroll the page to
	// it: a press measured before then and made after lands on whatever the scroll brought under the pointer. Delete
	// under My builds, measured with the page scrolled down to it, was pressed on blank space once the page was back at
	// the notice, and sent nothing (CI run 51035513845, firefox-phone, storefront; D-4059). Only where its script marked
	// a notice, so where it runs.
	if (
		( await page.locator( '[role="alert"][tabindex="-1"]' ).count() ) > 0
	) {
		await noticeFocusDone( page );
	}
}

/**
 * Waits until WooCommerce has finished putting focus on its notice. It does so twice: once as the page loads, and again
 * from a timer it sets 500 ms after DOMContentLoaded (woocommerce.js:243, focus_populate_live_region). Focus taken
 * between the two is taken back, and a key pressed then falls on the notice (CI run 44307517356). A timer set here to
 * end no sooner than WooCommerce's runs after it, as the HTML standard orders timers, so this waits for that one.
 *
 * @param page The page.
 */
export async function noticeFocusDone( page: Page ) {
	await page.waitForLoadState( 'domcontentloaded' );
	await page.evaluate(
		() =>
			new Promise< void >( ( resolve ) => {
				const [ entry ] = performance.getEntriesByType(
					'navigation'
				) as PerformanceNavigationTiming[];
				const due = ( entry?.domContentLoadedEventEnd ?? 0 ) + 500;
				// Fixed wait: 500 ms after DOMContentLoaded is the span the measure is read after; the span is the case.
				setTimeout(
					resolve,
					Math.max( 0, Math.ceil( due - performance.now() ) )
				);
			} )
	);
}

/**
 * Waits until the page has loaded and has fetched nothing more for half a second, by the page's own resource timing.
 * It stands where `waitForLoadState( 'networkidle' )` stood: under Firefox that wait never ended on the cart and the
 * checkout, though every request had been answered within a second (issue #35, CI, 12 November 2026).
 *
 * @param page The page.
 */
export async function settled( page: Page ) {
	await page.waitForLoadState( 'load' );
	const fetched = () =>
		page.evaluate( () => {
			// The browser keeps 250 entries unless told otherwise, so a page past that read as quiet after one
			// turn (ALL-K-9, D-3008).
			performance.setResourceTimingBufferSize( 10_000 );
			return performance.getEntriesByType( 'resource' ).length;
		} );
	let before = -1;
	let now = await fetched();
	while ( now !== before ) {
		before = now;
		// Fixed wait: half a second with no new fetch is what settled means here, as networkidle meant it.
		await page.waitForTimeout( 500 );
		now = await fetched();
	}
}

/**
 * Route the context's requests to the shop through the test's process: each marked `X-Creative-Test: 1` and as sent on
 * to the shop's server, for the net (`sentOn()`). The `context` fixture routes every test's so; `support.spec.ts` routes
 * a context of its own the same way, to read the net's verdict on it (D-4018).
 *
 * @param context The browser context.
 * @param origin  The shop's origin.
 */
export async function routeToShop(
	context: BrowserContext,
	origin: string
): Promise< void > {
	// CBUILD_STATE_DELAY=<ms> holds each state route answer that long, as a lane's site answered under three lanes'
	// load (#226, #279): a flake that waits on time and not on the answer fails the same way on a quiet machine
	// (D-2611). Unset, nothing is held.
	const delay = Number( process.env.CBUILD_STATE_DELAY ?? 0 );
	await context.route( routed( origin ), async ( route ) => {
		const request = route.request();
		sentOn( request );
		const go = () =>
			route.continue( {
				headers: {
					...request.headers(),
					'x-creative-test': '1',
				},
			} );
		if ( delay > 0 && STATE.test( request.url() ) ) {
			// Fixed wait: the delay a test asks for on the state route; the span is the case.
			await new Promise( ( done ) => setTimeout( done, delay ) );
			// A request the page aborted while it was held is gone.
			await go().catch( () => undefined );
			return;
		}
		await go();
	} );
}

/**
 * Listen to the context as the net does: an exception thrown from one of the plugin's scripts, a console error or
 * warning one of them logs, and a response of 400 or more or a failed request on its files or routes, on any of its
 * pages. The `pluginErrors` fixture listens to every test's so; `support.spec.ts` listens to a context of its own, to
 * read the net's verdict on it (D-4018).
 *
 * @param context The browser context.
 * @return Everything heard, filled as it is heard.
 */
export async function listen( context: BrowserContext ): Promise< Heard[] > {
	const heard: Heard[] = [];
	// A console error is told by the stack that logs it: the browser gives a module script's message no
	// address, and a file that didn't load is the browser's own word, which a test that blocks one expects.
	await context.exposeFunction(
		'cbuildPluginError',
		( said: string, kind: 'error' | 'warning' ) => {
			heard.push( { kind, said: `console: ${ said }` } );
		}
	);
	await context.addInitScript( ( plugin: string ) => {
		for ( const kind of [ 'error', 'warn' ] as const ) {
			// eslint-disable-next-line no-console -- the page's own console, wrapped to read its stack.
			const logged = console[ kind ].bind( console );
			// eslint-disable-next-line no-console -- as above.
			console[ kind ] = ( ...said: unknown[] ) => {
				const stack = new Error().stack ?? '';
				// The warning is the file's that logged it: the stack's first frame in a file, past this
				// wrapper. A plugin file lower in the stack does not make it the plugin's: jQuery Migrate's
				// notice on WooCommerce's settings script, which answered a change the builder's script fired,
				// or WordPress components' on a drag the admin kit set up, is that library's. What the plugin's
				// own files log, three.js among them in its bundle, is the plugin's.
				const by = stack
					.split( '\n' )
					.find( ( frame ) => /https?:\/\//.test( frame ) );
				if ( by?.includes( plugin ) ) {
					(
						window as unknown as {
							cbuildPluginError: (
								said: string,
								kind: string
							) => void;
						}
					 ).cbuildPluginError(
						`${ said.map( String ).join( ' ' ) }\n${ stack }`,
						'warn' === kind ? 'warning' : 'error'
					);
				}
				logged( ...said );
			};
		}
	}, PLUGIN );
	const watch = ( watched: Page ) => {
		watched.on( 'pageerror', ( error ) => {
			if ( ( error.stack ?? '' ).includes( PLUGIN ) ) {
				heard.push( {
					kind: 'error',
					said: `${ error.message }\n${ error.stack }`,
				} );
			}
		} );
		watched.on( 'response', ( response ) => {
			const request = response.request();
			if (
				response.status() >= 400 &&
				wasSentOn( request ) &&
				isOurs( request.url() )
			) {
				heard.push( {
					kind: 'response',
					url: request.url(),
					status: response.status(),
					said: '',
				} );
			}
		} );
		watched.on( 'requestfailed', ( request ) => {
			const error = request.failure()?.errorText ?? '';
			if (
				! isAbort( error ) &&
				wasSentOn( request ) &&
				isOurs( request.url() )
			) {
				heard.push( {
					kind: 'request',
					url: request.url(),
					said: error,
				} );
			}
		} );
	};
	context.pages().forEach( watch );
	context.on( 'page', watch );
	return heard;
}
