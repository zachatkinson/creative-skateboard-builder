/**
 * The navigator's answers asked ahead (spec: How it fits): a step asked before the shopper moves, its answer kept
 * fresh for the move made with the same fields, and given up where it is stale or overtaken. Split from
 * `navigate.test.ts` by what it tests (gate 46).
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	Navigator,
	FRESH,
	LIMIT,
	SLOW,
	type Move,
} from '../../assets/src/builder/navigate';
import {
	view,
	answer,
	type Harness,
	harness,
	settle,
	givenUpAtLimit,
} from './support/navigate';

describe( 'Navigator, asked ahead', () => {
	beforeEach( () => {
		vi.useFakeTimers();
	} );
	afterEach( () => {
		vi.useRealTimers();
	} );

	const NEXT_STEP: Array< [ string, string ] > = [
		[ 'cbuild[deck]', '12' ],
		[ 'cbuild[step]', 'trucks' ],
	];
	const move = ( h: Harness, fields = NEXT_STEP ): Move => ( {
		fields,
		history: 'push',
		fallback: () => h.fallbacks.push( 'form' ),
	} );

	it( 'asks once, says and shows nothing, and the move made with the same fields takes its answer at once', async () => {
		expect( FRESH ).toBe( 60_000 );
		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		expect( h.asked ).toHaveLength( 1 );
		expect( h.asked[ 0 ]!.searchParams.get( 'cbuild[step]' ) ).toBe(
			'trucks'
		);
		h.reply( answer( { view: view( 'https://shop.example/?trucks' ) } ) );
		await settle();
		vi.advanceTimersByTime( SLOW );
		expect( h.shown ).toEqual( [] );
		expect( h.pending ).toEqual( [] );
		expect( h.pushed ).toEqual( [] );

		navigator.go( move( h ) );
		await settle();
		expect( h.asked, 'nothing asked again' ).toHaveLength( 1 );
		expect( h.shown ).toEqual( [ view( 'https://shop.example/?trucks' ) ] );
		expect( h.pushed ).toEqual( [ 'https://shop.example/?trucks' ] );
		expect( h.pending ).toEqual( [ false ] );
	} );

	it( 'forgets the answer asked ahead, and the move asks again (D-2162)', async () => {
		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		h.reply( answer( { view: view( 'https://shop.example/?trucks' ) } ) );
		await settle();
		navigator.forget();
		navigator.go( move( h ) );
		expect( h.asked, 'asked again' ).toHaveLength( 2 );
		navigator.prefetch( NEXT_STEP );
		expect( h.asked, 'and ahead again' ).toHaveLength( 3 );
	} );

	it( 'waits for an answer asked ahead and still on its way, rather than asking again', async () => {
		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		navigator.go( move( h ) );
		expect( h.asked ).toHaveLength( 1 );
		vi.advanceTimersByTime( SLOW );
		expect( h.pending, 'the press waits as any does' ).toEqual( [ true ] );
		h.reply( answer( { view: view( 'https://shop.example/?trucks' ) } ) );
		await settle();
		expect( h.shown ).toHaveLength( 1 );
		expect( h.pending ).toEqual( [ true, false ] );
	} );

	it( 'asks ahead once for the same fields while fresh, and again once past FRESH', () => {
		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		vi.advanceTimersByTime( FRESH - 1 );
		navigator.prefetch( NEXT_STEP );
		expect( h.asked ).toHaveLength( 1 );
		vi.advanceTimersByTime( 1 );
		navigator.prefetch( NEXT_STEP );
		expect( h.asked ).toHaveLength( 2 );
		navigator.prefetch( [ ...NEXT_STEP, [ 'cbuild[trucks]', '30' ] ] );
		expect( h.asked, 'other fields asked for at once' ).toHaveLength( 3 );
	} );

	it( 'asks the route again for a move past FRESH, or with other fields, and forgets what it asked ahead', async () => {
		const stale = harness();
		const late = new Navigator( stale.deps );
		late.prefetch( NEXT_STEP );
		stale.reply(
			answer( { view: view( 'https://shop.example/?stale' ) } )
		);
		await settle();
		vi.advanceTimersByTime( FRESH );
		late.go( move( stale ) );
		expect( stale.asked ).toHaveLength( 2 );

		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		h.reply( answer( { view: view( 'https://shop.example/?trucks' ) } ) );
		await settle();
		navigator.go( move( h, [ [ 'cbuild[deck]', '11' ] ] ) );
		expect( h.asked ).toHaveLength( 2 );
		h.reply( answer( { view: view( 'https://shop.example/?other' ) } ) );
		await settle();
		navigator.go( move( h ) );
		expect( h.asked, 'what was asked ahead is forgotten' ).toHaveLength(
			3
		);
	} );

	it( 'asks the route again where what it asked ahead was no view, or the rate limit', async () => {
		for ( const failed of [
			answer( null, 500 ),
			answer( { message: 'Try again in a minute.' }, 429 ),
		] ) {
			const h = harness();
			const navigator = new Navigator( h.deps );
			navigator.prefetch( NEXT_STEP );
			h.reply( failed );
			await settle();
			expect( h.limited, 'nothing said for it' ).toEqual( [] );
			navigator.go( move( h ) );
			await settle();
			expect( h.asked ).toHaveLength( 2 );
			h.reply(
				answer( { view: view( 'https://shop.example/?trucks' ) } )
			);
			await settle();
			expect( h.shown ).toEqual( [
				view( 'https://shop.example/?trucks' ),
			] );
			expect( h.fallbacks ).toEqual( [] );
		}
	} );

	// WebKit fails what was asked ahead as the page moves away, and a request asked again then is refused aloud, an error
	// in the page's console (CI run 52746913223, webkit). Nothing waits on it: the move that takes its failure asks
	// again itself, once more where that fails (#436, D-4253).
	it( 'asks nothing again where what it asked ahead failed, and the move that takes it asks for itself', async () => {
		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		h.reply( new TypeError( 'Load failed' ) );
		await settle();
		expect( h.asked, 'not asked again' ).toHaveLength( 1 );
		navigator.go( move( h ) );
		await settle();
		expect( h.asked, 'the move asks' ).toHaveLength( 2 );
		h.reply( new TypeError( 'Load failed' ) );
		await settle();
		expect( h.asked, 'and once more' ).toHaveLength( 3 );
	} );

	it( 'lets no later move abort what it asked ahead', () => {
		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		navigator.go( move( h, [ [ 'cbuild[deck]', '11' ] ] ) );
		expect( h.inits[ 0 ]?.signal?.aborted ).toBe( false );
		navigator.go( move( h, [ [ 'cbuild[deck]', '13' ] ] ) );
		expect( h.inits[ 0 ]?.signal?.aborted ).toBe( false );
		expect( h.inits[ 1 ]?.signal?.aborted ).toBe( true );
	} );

	it( 'gives up nothing it asked ahead once answered, however long it is kept', async () => {
		const h = harness();
		new Navigator( h.deps ).prefetch( NEXT_STEP );
		h.reply( answer( { view: view( 'https://shop.example/?trucks' ) } ) );
		await settle();
		await vi.advanceTimersByTimeAsync( LIMIT );
		expect( h.inits[ 0 ]?.signal?.aborted ).toBe( false );
		expect( vi.getTimerCount() ).toBe( 0 );
	} );

	it( 'gives up what it asked ahead past LIMIT, so a move waiting for it stops waiting and says so (D-364)', async () => {
		const h = harness();
		const navigator = new Navigator( h.deps );
		navigator.prefetch( NEXT_STEP );
		navigator.go( move( h ) );
		expect(
			h.asked,
			'the move waits for what was asked ahead'
		).toHaveLength( 1 );
		await givenUpAtLimit( h, 'what was asked ahead is given up' );
		expect( h.pending ).toEqual( [ true, false ] );
		expect( h.shown ).toEqual( [] );
		expect( h.fallbacks ).toEqual( [] );
	} );
} );
