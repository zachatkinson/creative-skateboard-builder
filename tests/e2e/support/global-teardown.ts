import { removeFirefoxHomes } from './firefox-home';
import { checkLogSinceStart } from './log-leaks';
import { sites } from './site';

/**
 * Once after every spec: the lane's Firefox scratch homes removed, their macOS ACLs cleared first (D-2723); then the
 * plugin's log lines of the run read for a person's address on each of the run's sites, which fails the run (S-3,
 * D-3607, D-3766).
 */
export default function globalTeardown() {
	removeFirefoxHomes( process.cwd(), process.env.CBUILD_PORT || '8898' );
	for ( const site of sites() ) {
		checkLogSinceStart( site );
	}
}
