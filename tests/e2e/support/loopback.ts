/**
 * `localhost` answered as the loopback address in the test runner's own process, without asking the operating system,
 * as Chromium, Firefox and WebKit do (RFC 6761, section 6.3) (#226, D-1600).
 *
 * Playwright's request contexts (`page.request`, `request.newContext()`) look a host up through Node's
 * `dns.promises.lookup()`, once for IPv6 and once for IPv4, and wait for both. On macOS each of those goes to the
 * system's resolver, which under a loaded machine sometimes answers `localhost` only after its 5 s timeout: a probe
 * beside a three-worker browser run saw 5 lookups of 3,602 take 5,001 to 5,003 ms, and 3 request-context reads take
 * 5,048 to 5,060 ms, while a connection to either address took under 30 ms. A cart read sent from a test took 10,048 ms
 * on a loaded run, its server side unmeasured then (#226). The browser never asks the resolver for `localhost`, so a
 * shopper's page never waits on it, and the test's own reads now don't either. Every other name is looked up as
 * before.
 */
import nodeDns from 'node:dns';

type Answer = { address: string; family: number };
type Options = { family?: number | string; all?: boolean };
type Lookup = (
	hostname: string,
	options?: Options | number
) => Promise< unknown >;

/** The marker on a lookup this module has already wrapped, so a second call wraps nothing twice. */
const WRAPPED = Symbol.for( 'cbuild.loopback' );

/**
 * Whether a name is `localhost` or one under it, which RFC 6761 gives to the loopback address alone.
 *
 * @param hostname The name looked up.
 * @return Whether it is a loopback name.
 */
export function isLoopbackName( hostname: string ): boolean {
	const name = hostname.toLowerCase().replace( /\.$/, '' );
	return 'localhost' === name || name.endsWith( '.localhost' );
}

/**
 * The loopback addresses for a lookup's options, in the order Node's own result order gives.
 *
 * @param options The lookup's options: a family of 4 or 6 (or IPv4, IPv6), or none for both.
 * @param order   Node's result order: ipv4first puts 127.0.0.1 first, any other ::1.
 * @return The addresses.
 */
export function loopback(
	options: Options = {},
	order = 'verbatim'
): Answer[] {
	const v6 = { address: '::1', family: 6 };
	const v4 = { address: '127.0.0.1', family: 4 };
	const family = String( options.family ?? 0 ).replace( /^IPv/i, '' );
	if ( '6' === family ) {
		return [ v6 ];
	}
	if ( '4' === family ) {
		return [ v4 ];
	}
	return 'ipv4first' === order ? [ v4, v6 ] : [ v6, v4 ];
}

/**
 * Answer loopback names in this process from the loopback addresses, and pass every other name to the lookup as it
 * was. Called once by playwright.config.ts, which every worker loads.
 *
 * @param dns Node's dns module, or a double of it.
 */
export function answerLocalhost( dns: typeof nodeDns = nodeDns ): void {
	const promises = dns.promises as unknown as { lookup: Lookup };
	const was = promises.lookup as Lookup & { [ WRAPPED ]?: true };
	if ( was[ WRAPPED ] ) {
		return;
	}
	const wrapped = ( hostname: string, options?: Options | number ) => {
		if ( ! isLoopbackName( hostname ) ) {
			return was.call( promises, hostname, options );
		}
		// Node takes the family alone in place of the options too.
		const asked: Options =
			'object' === typeof options ? options : { family: options ?? 0 };
		const answers = loopback( asked, dns.getDefaultResultOrder() );
		return Promise.resolve( asked.all ? answers : answers[ 0 ] );
	};
	Object.defineProperty( wrapped, WRAPPED, { value: true } );
	promises.lookup = wrapped;
}
