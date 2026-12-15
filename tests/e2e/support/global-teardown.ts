import { removeFirefoxHomes } from './firefox-home';
import { checkLogSinceStart } from './log-leaks';

/**
 * Once after every spec: the lane's Firefox scratch homes removed, their macOS ACLs cleared first (D-2723); then the
 * plugin's log lines of the run read for a person's address, which fails the run (S-3, D-3607).
 */
export default function globalTeardown() {
	removeFirefoxHomes( process.cwd(), process.env.CBUILD_PORT || '8898' );
	checkLogSinceStart();
}
