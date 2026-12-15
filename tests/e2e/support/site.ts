/**
 * The browser site's address: WP_BASE_URL when it is set, else wp-env's browser site on CBUILD_PORT, 8898 by default.
 * A second checkout runs its own pair of sites on other ports through `bash tools/lane.sh 2 …`, which sets CBUILD_PORT
 * (tools/ports.sh), so its browser tests never reach the first checkout's site.
 */
export const SITE =
	process.env.WP_BASE_URL ||
	`http://localhost:${ process.env.CBUILD_PORT || '8898' }`;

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
