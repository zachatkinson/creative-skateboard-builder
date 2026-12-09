import { removeFirefoxHomes } from './firefox-home';

/**
 * Once after every spec: the lane's Firefox scratch homes removed, their macOS ACLs cleared first (D-2723).
 */
export default function globalTeardown() {
	removeFirefoxHomes( process.cwd(), process.env.CBUILD_PORT || '8898' );
}
