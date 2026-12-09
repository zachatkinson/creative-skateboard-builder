/**
 * Properties of a press on one of the builder's links (link-actions.ts `follow`; M20 item 4, D-2120): the link's
 * address is the page's markup, which a theme or another plugin may write. For any address, a link on the page's own
 * origin is asked of the route with its own fields, any other is left to the browser, and nothing throws.
 */
import fc from 'fast-check';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import { linkActions } from '../../assets/src/builder/link-actions';

const navigator = vi.hoisted( () => ( { go: vi.fn() } ) );

vi.mock( '../../assets/src/builder/nav', () => ( {
	nav: () => navigator,
	narrows: () => undefined,
} ) );

/** Addresses of every kind: the page's own, another site's, other schemes, and text the parser refuses. */
const address = fc.oneof(
	fc.webUrl( { withQueryParameters: true, withFragments: true } ),
	fc.webPath().map( ( path ) => window.location.origin + path ),
	fc
		.tuple(
			fc.constantFrom( 'https://', 'http://[', '//[', 'javascript:', '' ),
			fc.string()
		)
		.map( ( [ start, rest ] ) => start + rest ),
	fc.string()
);

beforeEach( () => {
	navigator.go.mockClear();
} );

afterEach( () => {
	setElement( null );
} );

describe( "a press on one of the builder's links, at any address", () => {
	it( "is asked of the route where it is the page's own origin, left to the browser otherwise, and never throws", () => {
		fc.assert(
			fc.property( address, ( href ) => {
				navigator.go.mockClear();
				const link = document.createElement( 'a' );
				link.setAttribute( 'href', href );
				setElement( link );
				const press = new MouseEvent( 'click', {
					cancelable: true,
					button: 0,
				} );
				expect( () => linkActions.follow( press ) ).not.toThrow();
				let own = false;
				try {
					own =
						new URL( link.href ).origin === window.location.origin;
				} catch {
					// No address: the browser's.
				}
				expect( [
					press.defaultPrevented,
					navigator.go.mock.calls.length,
				] ).toEqual( own ? [ true, 1 ] : [ false, 0 ] );
			} )
		);
	} );
} );
