import { appendFileSync, mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import type { Browser, BrowserContext, Page, TestInfo } from '@playwright/test';
import { reached, type Ran } from './reached';
import type { SourceMap } from './source-map';

/**
 * The record of which builder modules a test's pages ran, written to tmp/coverage-map/ when CBUILD_COVERAGE_MAP=1 in
 * Chromium, for tools/browser-map.mjs to make the browser map from (W5-cov).
 */

/** Where the records are written, one file a project and process, a line a test. */
export const RECORDS = path.join( process.cwd(), 'tmp', 'coverage-map' );

/** One script's coverage, as Chromium gives it. */
interface Entry {
	url: string;
	source?: string;
	functions: Ran[];
}

/**
 * Whether this run records coverage: asked for, in Chromium, whose coverage is the only one Playwright reads.
 *
 * @param browser The test's browser.
 */
export function recording( browser: Browser ): boolean {
	return (
		'1' === process.env.CBUILD_COVERAGE_MAP &&
		'chromium' === browser.browserType().name()
	);
}

/**
 * A built script's source map, read from the build the site serves: the plugin's folder is the checkout. A script
 * built without one is refused, so a map left from an older build is never read against it.
 *
 * @param url  The script's address on the site.
 * @param code The script's text, as the page loaded it.
 */
function mapOf( url: string, code: string ): SourceMap {
	const at = new URL( url ).pathname.indexOf( '/build/' );
	const file = path.join(
		process.cwd(),
		new URL( url ).pathname.slice( at + 1 ) + '.map'
	);
	try {
		if ( ! code.includes( '//# sourceMappingURL=' ) ) {
			throw new Error( `${ url } was built without a source map.` );
		}
		return JSON.parse( readFileSync( file, 'utf8' ) ) as SourceMap;
	} catch ( error ) {
		throw new Error(
			`${ file } can't be read. The coverage map needs the build's source maps: WP_DEVTOOL=source-map npm run build.`,
			{ cause: error }
		);
	}
}

/**
 * The builder's modules the scripts ran code of: those under build/builder/, mapped back through their source maps.
 *
 * @param entries Every page's coverage.
 */
export function modulesOf( entries: Entry[] ): string[] {
	const modules = new Set< string >();
	for ( const entry of entries ) {
		if ( ! /\/build\/builder\/[^/?]+\.js(\?|$)/.test( entry.url ) ) {
			continue;
		}
		const code = entry.source ?? '';
		for ( const module of reached(
			entry.functions,
			mapOf( entry.url, code ),
			code
		) ) {
			modules.add( module );
		}
	}
	return [ ...modules ].sort();
}

/**
 * Watches every page the test opens, through its own context or a context it makes, and gives each page's coverage
 * once, before the page or its context closes, or at the test's end.
 */
class Watch {
	private readonly started = new Map< Page, Promise< void > >();
	private readonly given = new Set< Page >();
	readonly entries: Entry[] = [];

	page = ( page: Page ): void => {
		if ( this.started.has( page ) ) {
			return;
		}
		this.started.set(
			page,
			page.coverage
				.startJSCoverage( { resetOnNavigation: false } )
				.catch( () => undefined )
		);
		const close = page.close.bind( page );
		page.close = async ( ...args ) => {
			await this.give( page );
			return close( ...args );
		};
	};

	context = ( context: BrowserContext ): void => {
		context.pages().forEach( this.page );
		context.on( 'page', this.page );
		const close = context.close.bind( context );
		context.close = async ( ...args ) => {
			await Promise.all( context.pages().map( this.give ) );
			return close( ...args );
		};
	};

	give = async ( page: Page ): Promise< void > => {
		if ( this.given.has( page ) ) {
			return;
		}
		this.given.add( page );
		await this.started.get( page );
		if ( ! page.isClosed() ) {
			this.entries.push(
				...( ( await page.coverage
					.stopJSCoverage()
					.catch( () => [] ) ) as Entry[] )
			);
		}
	};

	all = (): Promise< void[] > =>
		Promise.all( [ ...this.started.keys() ].map( this.give ) );
}

/**
 * Records the builder's modules a test reached: its pages' coverage from the first to the last, the pages of a
 * context the test makes itself included, as one line of tmp/coverage-map/.
 *
 * @param browser The test's browser.
 * @param context The test's own context.
 * @param info    The test.
 * @param run     Runs the test.
 */
export async function recordCoverage(
	browser: Browser,
	context: BrowserContext,
	info: TestInfo,
	run: () => Promise< void >
): Promise< void > {
	const watch = new Watch();
	watch.context( context );
	const make = browser.newContext.bind( browser );
	browser.newContext = async ( ...args ) => {
		const made = await make( ...args );
		watch.context( made );
		return made;
	};
	try {
		await run();
	} finally {
		browser.newContext = make;
		await watch.all();
		mkdirSync( RECORDS, { recursive: true } );
		appendFileSync(
			path.join(
				RECORDS,
				`${ info.project.name }-${ process.pid }.jsonl`
			),
			JSON.stringify( {
				spec: path
					.relative( process.cwd(), info.file )
					.split( path.sep )
					.join( '/' ),
				test: info.titlePath.slice( 1 ).join( ' > ' ),
				project: info.project.name,
				modules: modulesOf( watch.entries ),
			} ) + '\n'
		);
	}
}
