import path from 'node:path';

/**
 * A browser site the tests run against: its port on localhost and the checkout it mounts, whose tmp/ holds what its
 * fixtures write and its tests' lock.
 */
export interface Site {
	/** The port it serves on. */
	port: string;
	/** The checkout it mounts as the plugin. */
	root: string;
}

/**
 * The browser sites of the run, one a Playwright worker (G2, D-3766). CBUILD_E2E_SITES lists them as `port:root`
 * words, as tools/e2e-sites.sh starts them in a CI shard; unset, the run has one site, wp-env's browser site on
 * CBUILD_PORT (8898 by default) mounting this checkout, and one worker, as every lane runs.
 *
 * @param list The list, CBUILD_E2E_SITES by default.
 */
export function sites( list = process.env.CBUILD_E2E_SITES ?? '' ): Site[] {
	const words = list.split( /\s+/ ).filter( Boolean );
	if ( 0 === words.length ) {
		return [
			{
				port: process.env.CBUILD_PORT || '8898',
				root: process.cwd(),
			},
		];
	}
	return words.map( ( word ) => {
		const at = word.indexOf( ':' );
		const port = word.slice( 0, at );
		const root = word.slice( at + 1 );
		if ( at < 1 || ! /^\d+$/.test( port ) || ! path.isAbsolute( root ) ) {
			throw new Error(
				`CBUILD_E2E_SITES holds '${ word }', not a port and an absolute checkout as port:/path.`
			);
		}
		return { port, root };
	} );
}

/**
 * This process's site: the worker's by its parallel index, which a worker started again after a failure keeps, so a
 * worker's tests always reach the same site; the first in the runner, which has no index.
 *
 * @param list  The run's sites.
 * @param index The worker's parallel index, TEST_PARALLEL_INDEX by default.
 */
export function siteOf(
	list: Site[] = sites(),
	index = process.env.TEST_PARALLEL_INDEX
): Site {
	const at = Number( index ?? 0 );
	const site = list[ at ];
	if ( undefined === site ) {
		throw new Error(
			`Worker ${ at } has no site: the run lists ${ list.length }.`
		);
	}
	return site;
}

/**
 * A site's address.
 *
 * @param site The site.
 */
export const urlOf = ( site: Site ): string =>
	`http://localhost:${ site.port }`;

/**
 * The browser site's address: WP_BASE_URL when it is set, else this worker's site (siteOf()). A second checkout runs
 * its own pair of sites on other ports through `bash tools/lane.sh 2 …`, which sets CBUILD_PORT (tools/ports.sh), so
 * its browser tests never reach the first checkout's site.
 */
export const SITE = process.env.WP_BASE_URL || urlOf( siteOf() );

/**
 * A file under a site's tmp/, where its fixtures write and its PHP is run from.
 *
 * @param name The file's name under tmp/.
 * @param site The site, this worker's by default.
 */
export const siteTmp = ( name: string, site: Site = siteOf() ): string =>
	path.join( site.root, 'tmp', name );

/**
 * The integration site's address, beside the browser site: CBUILD_TESTS_PORT, or the files' own 8899 where neither
 * port is set (tools/ports.sh). A lane that names its browser port and not its tests port is refused, not sent to
 * lane 1's site, as a fallback of 8899 once sent it (the 1.11.0 audit's ALL-J2-13, D-3438).
 */
export function testsSite(): string {
	const port = process.env.CBUILD_TESTS_PORT;
	if ( undefined === port || '' === port ) {
		if ( process.env.CBUILD_PORT && '8898' !== process.env.CBUILD_PORT ) {
			throw new Error(
				`CBUILD_PORT is ${ process.env.CBUILD_PORT } and CBUILD_TESTS_PORT is unset: run through bash tools/lane.sh, which sets both.`
			);
		}
		return 'http://localhost:8899';
	}
	return `http://localhost:${ port }`;
}
