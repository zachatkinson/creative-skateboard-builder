/**
 * The builder's add with JavaScript (spec: How a build travels, "Adding to the cart posts the build to the Store
 * API's cart/add-item route with the build as item data"; D-155). The nonce is asked for when the shopper adds, never
 * printed in a page a cache may keep, and anything but a line added is a failure the form answers.
 */
import { describe, expect, it } from 'vitest';
import { add, body } from '../../assets/src/builder/cart';

const CART = 'https://shop.example/wp-json/wc/store/v1/cart';

const FIELDS: Array< [ string, string ] > = [
	[ 'add-to-cart', '7' ],
	[ 'cbuild[picks][deck]', '101' ],
	[ 'cbuild[picks][trucks]', '139' ],
	[ 'cbuild[picks][risers]', '0' ],
	[ 'cbuild[assembly]', '1' ],
	[ 'unrelated', 'x' ],
];

interface Asked {
	url: string;
	init: RequestInit | undefined;
}

function fetcher( ...responses: Array< Response | Error > ) {
	const asked: Asked[] = [];
	const fetch = ( url: string, init?: RequestInit ): Promise< Response > => {
		asked.push( { url, init } );
		const next = responses.shift();
		if ( undefined === next ) {
			throw new Error( 'Nothing more was expected.' );
		}
		return next instanceof Error
			? Promise.reject( next )
			: Promise.resolve( next );
	};
	return { asked, fetch };
}

function nonced( nonce: string | null, status = 200 ): Response {
	return new Response( '{}', {
		status,
		headers: null === nonce ? {} : { Nonce: nonce },
	} );
}

describe( 'the build as the Store API takes it', () => {
	it( "is the kit's ID, quantity one, and the picks and assembly under cbuild", () => {
		expect( body( FIELDS ) ).toEqual( {
			id: 7,
			quantity: 1,
			cbuild: {
				picks: { deck: 101, trucks: 139, risers: 0 },
				assembly: true,
			},
		} );
		expect(
			body( [
				[ 'add-to-cart', '7' ],
				[ 'cbuild[assembly]', '0' ],
			] )
		).toEqual( {
			id: 7,
			quantity: 1,
			cbuild: { picks: {}, assembly: false },
		} );
	} );

	it( 'leaves assembly out where the form does not say, for the kit to decide', () => {
		expect( body( [ [ 'add-to-cart', '7' ] ] ) ).toEqual( {
			id: 7,
			quantity: 1,
			cbuild: { picks: {} },
		} );
	} );

	it( 'takes as a pick only a field named as one, whole', () => {
		expect(
			body( [
				[ 'add-to-cart', '7' ],
				[ 'old-cbuild[picks][deck]', '101' ],
				[ 'cbuild[picks][deck][]', '102' ],
			] )
		).toEqual( { id: 7, quantity: 1, cbuild: { picks: {} } } );
	} );

	// JS-2 (the 1.8.0 release audit, D-2023): a slot's key is the server's to judge (Domain\Kit\KeyPattern), so the
	// script writes no copy of its rule and carries whatever key the form names.
	it( 'carries any key the form names a pick by, for the server to judge', () => {
		const long = 'a'.repeat( 40 );
		expect(
			body( [
				[ 'add-to-cart', '7' ],
				[ 'cbuild[picks][Deck-2]', '5' ],
				[ `cbuild[picks][${ long }]`, '6' ],
				[ 'cbuild[picks][]', '8' ],
			] ).cbuild.picks
		).toEqual( { 'Deck-2': 5, [ long ]: 6 } );
	} );

	it( 'carries the build it replaces, where Edit build sent one', () => {
		expect(
			body( [
				[ 'add-to-cart', '7' ],
				[ 'cbuild[replace]', 'abc-123' ],
			] )
		).toEqual( {
			id: 7,
			quantity: 1,
			cbuild: { picks: {}, replace: 'abc-123' },
		} );
	} );

	it( 'leaves out who the board is for, which no form sends from 1.14.0 (#420)', () => {
		expect(
			body( [
				[ 'add-to-cart', '7' ],
				[ 'cbuild[for]', 'gift' ],
			] )
		).toEqual( {
			id: 7,
			quantity: 1,
			cbuild: { picks: {} },
		} );
		expect( body( [ [ 'cbuild[_for]', 'gift' ] ] ).cbuild ).toEqual( {
			picks: {},
		} );
	} );

	it( "carries the own graphic's confirmations as ticked, and only as ticked", () => {
		expect(
			body( [
				[ 'add-to-cart', '7' ],
				[ 'cbuild[proof]', '1' ],
				[ 'cbuild[rights]', '1' ],
			] ).cbuild
		).toEqual( { picks: {}, proof: true, rights: true } );
		expect(
			body( [
				[ 'cbuild[proof]', '0' ],
				[ 'cbuild[rights]', 'yes' ],
			] ).cbuild
		).toEqual( { picks: {}, proof: false, rights: false } );
		expect( body( [ [ 'cbuild[rights]', '1' ] ] ).cbuild ).toEqual( {
			picks: {},
			rights: true,
		} );
	} );

	// #323 (D-3171): the third, that a graphic that may print a little soft is wanted printed as it is.
	it( 'carries the soft graphic confirmation as ticked, and no field named like it', () => {
		expect(
			body( [
				[ 'cbuild[proof]', '1' ],
				[ 'cbuild[rights]', '1' ],
				[ 'cbuild[soft]', '1' ],
			] ).cbuild
		).toEqual( { picks: {}, proof: true, rights: true, soft: true } );
		expect( body( [ [ 'cbuild[soft]', 'on' ] ] ).cbuild ).toEqual( {
			picks: {},
			soft: false,
		} );
		expect(
			body( [
				[ 'xcbuild[soft]', '1' ],
				[ 'cbuild[soft]x', '1' ],
				[ 'cbuild[softer]', '1' ],
				[ 'cbuild[proofs]', '1' ],
				[ 'cbuild[]', '1' ],
			] ).cbuild
		).toEqual( { picks: {} } );
	} );
} );

describe( 'adding', () => {
	it( 'asks the cart for a nonce, then posts the build with it', async () => {
		const { asked, fetch } = fetcher(
			nonced( 'n0nce' ),
			new Response( '{}', { status: 201 } )
		);
		expect( await add( { cart: CART, fetch }, body( FIELDS ) ) ).toBe(
			true
		);
		expect( asked ).toHaveLength( 2 );
		expect( asked[ 0 ]!.url ).toBe( CART );
		expect( asked[ 0 ]!.init ).toMatchObject( {
			headers: { Accept: 'application/json' },
		} );
		// Unset, fetch's own default: same-origin, the cookie sent to the shop alone (D-4252).
		expect( asked[ 0 ]!.init?.credentials ).toBeUndefined();
		expect( asked[ 1 ]!.init?.credentials ).toBeUndefined();
		expect( asked[ 1 ]!.url ).toBe( CART + '/add-item' );
		expect( asked[ 1 ]!.init ).toMatchObject( {
			method: 'POST',
			headers: {
				Accept: 'application/json',
				'Content-Type': 'application/json',
				Nonce: 'n0nce',
			},
		} );
		expect( JSON.parse( String( asked[ 1 ]!.init?.body ) ) ).toEqual(
			body( FIELDS )
		);
	} );

	it( 'keeps a cart endpoint that is itself a query, as plain permalinks have it', async () => {
		const plain = 'https://shop.example/?rest_route=/wc/store/v1/cart';
		const { asked, fetch } = fetcher(
			nonced( 'n' ),
			new Response( '{}', { status: 201 } )
		);
		await add( { cart: plain, fetch }, body( FIELDS ) );
		expect( asked[ 1 ]!.url ).toBe(
			'https://shop.example/?rest_route=%2Fwc%2Fstore%2Fv1%2Fcart%2Fadd-item'
		);
	} );

	// The 1.13.0 whole read's F3-12: a language plugin's query on rest_url() stays a query, the route's path on the path.
	it( 'puts the route on the path of a cart address that carries a query, as a language plugin gives it', async () => {
		const french = 'https://shop.example/wp-json/wc/store/v1/cart?lang=fr';
		const { asked, fetch } = fetcher(
			nonced( 'n' ),
			new Response( '{}', { status: 201 } )
		);
		await add( { cart: french, fetch }, body( FIELDS ) );
		expect( asked[ 1 ]!.url ).toBe(
			'https://shop.example/wp-json/wc/store/v1/cart/add-item?lang=fr'
		);
	} );

	it( 'fails, posting nothing, when the cart gives no nonce or cannot be read', async () => {
		for ( const first of [
			nonced( null ),
			nonced( 'n', 500 ),
			new Error( 'offline' ),
		] ) {
			const { asked, fetch } = fetcher( first );
			expect( await add( { cart: CART, fetch }, body( FIELDS ) ) ).toBe(
				false
			);
			expect( asked ).toHaveLength( 1 );
		}
	} );

	it( 'fails when the Store API refuses the build or cannot be reached', async () => {
		for ( const second of [
			new Response( '{"code":"cbuild_build_refused"}', { status: 400 } ),
			new Error( 'offline' ),
		] ) {
			const { fetch } = fetcher( nonced( 'n' ), second );
			expect( await add( { cart: CART, fetch }, body( FIELDS ) ) ).toBe(
				false
			);
		}
	} );

	it( 'fails, asking nothing, with no cart to ask', async () => {
		const { asked, fetch } = fetcher();
		expect( await add( { cart: '', fetch }, body( FIELDS ) ) ).toBe(
			false
		);
		expect( asked ).toHaveLength( 0 );
	} );
} );
