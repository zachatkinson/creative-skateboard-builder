/**
 * The motion module (spec: Milestone 11, the motion; D-256, D-257, D-305): the money and the count, which change in place.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { count } from '../../assets/src/builder/count';
import { cut } from '../../assets/src/builder/cut';
import { money, type Currency } from '../../assets/src/builder/money';
import { settleMotion } from './support/motion';

settleMotion();

describe( 'money', () => {
	const dollars: Currency = {
		code: 'USD',
		symbol: '$',
		decimals: 2,
		decimal_separator: '.',
		thousand_separator: ',',
		format: '%1$s%2$s',
	};

	it( 'writes an amount as wc_price() does, in each of WooCommerce’s formats', () => {
		expect( money( 18400, dollars ) ).toBe( '$184.00' );
		expect( money( 123456789, dollars ) ).toBe( '$1,234,567.89' );
		expect( money( 5, dollars ) ).toBe( '$0.05' );
		expect( money( 0, dollars ) ).toBe( '$0.00' );
		expect( money( -1250, dollars ) ).toBe( '-$12.50' );
		// fr_CA: a comma for the decimals, a no-break space for thousands and before the symbol on the right.
		const french = {
			code: 'CAD',
			symbol: '$',
			decimals: 2,
			decimal_separator: ',',
			thousand_separator: ' ',
			format: '%2$s %1$s',
		};
		expect( money( 123456, french ) ).toBe( '1 234,56 $' );
		expect( money( 18400, { ...dollars, format: '%1$s %2$s' } ) ).toBe(
			'$ 184.00'
		);
		expect(
			money( 18400, { ...dollars, format: '%2$s%1$s', symbol: '€' } )
		).toBe( '184.00€' );
	} );

	it( 'writes a currency with no decimals, or three, and a decimals count that is no whole number', () => {
		const yen = { ...dollars, symbol: '¥', decimals: 0 };
		expect( money( 18400, yen ) ).toBe( '¥18,400' );
		expect(
			money( 1234567, { ...dollars, symbol: 'KD', decimals: 3 } )
		).toBe( 'KD1,234.567' );
		expect( money( 999, { ...dollars, decimals: 2.7 } ) ).toBe( '$9.99' );
		expect( money( 999, { ...dollars, decimals: -1 } ) ).toBe( '$999' );
	} );
} );

describe( 'count', () => {
	const dollars: Currency = {
		code: 'USD',
		symbol: '$',
		decimals: 2,
		decimal_separator: '.',
		thousand_separator: ',',
		format: '%1$s%2$s',
	};
	let frames: Array< ( now: number ) => void >;
	let cancelled: number[];

	beforeEach( () => {
		frames = [];
		cancelled = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( callback: ( now: number ) => void ) => frames.push( callback )
		);
		vi.stubGlobal( 'cancelAnimationFrame', ( frame: number ) =>
			cancelled.push( frame )
		);
	} );

	function run( now: number ): void {
		const next = frames.splice( 0 );
		next.forEach( ( frame ) => frame( now ) );
	}

	it( 'counts from the old amount to the new over 300 ms, easing out, and lands on the server’s string', () => {
		const shown: string[] = [];
		count(
			10000,
			20000,
			'$200.00',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		expect( shown ).toEqual( [ '$100.00' ] );
		run( 1000 );
		run( 1150 );
		run( 1299 );
		run( 1300 );
		expect( shown ).toEqual( [
			'$100.00',
			'$100.00',
			'$187.50',
			'$200.00',
			'$200.00',
		] );
		expect( frames ).toEqual( [] );
	} );

	// S5-13: the frames are written by the shop's settings, not through WooCommerce's filters. Where the server's own
	// string isn't what they write, as on a shop that trims zeros, the total changes at once, never in another shape.
	it( 'changes at once where the server writes the total another way than the frames would', () => {
		const shown: string[] = [];
		count(
			11800,
			12000,
			'$120',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		expect( shown ).toEqual( [ '$120' ] );
		expect( frames ).toEqual( [] );
	} );

	it( 'counts down as well', () => {
		const shown: string[] = [];
		count(
			20000,
			10000,
			'$100.00',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		run( 0 );
		run( 150 );
		expect( shown.at( -1 ) ).toBe( '$112.50' );
	} );

	// Each with the server's string the frames would write, so only the reason named stops the count.
	it( 'changes at once where it is calm, where nothing changed, or where the browser has no frames', () => {
		const shown: string[] = [];
		count(
			100,
			200,
			'$2.00',
			dollars,
			( text ) => shown.push( text ),
			true
		);
		expect( shown, 'calm' ).toEqual( [ '$2.00' ] );
		expect( frames, 'calm' ).toEqual( [] );
		count(
			200,
			200,
			'$2.00',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		expect( shown, 'the same' ).toEqual( [ '$2.00', '$2.00' ] );
		expect( frames, 'the same' ).toEqual( [] );
		vi.stubGlobal( 'requestAnimationFrame', undefined );
		count(
			100,
			300,
			'$3.00',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		expect( shown, 'no frames' ).toEqual( [ '$2.00', '$2.00', '$3.00' ] );
	} );

	it( 'lands at once when cut short, or when a newer total starts counting', () => {
		const shown: string[] = [];
		count(
			100,
			200,
			'$2.00',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		run( 0 );
		cut();
		expect( shown ).toEqual( [ '$1.00', '$1.00', '$2.00' ] );
		expect( cancelled ).toHaveLength( 1 );
		run( 100 );
		expect( shown.at( -1 ), 'the frame waiting is cancelled' ).not.toBe(
			'$1.00'
		);
		count(
			100,
			300,
			'$3.00',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		const second = shown.length;
		count(
			300,
			500,
			'$5.00',
			dollars,
			( text ) => shown.push( text ),
			false
		);
		expect(
			shown.slice( second ),
			'the second lands, the third starts'
		).toEqual( [ '$3.00', '$3.00' ] );
		cut();
		expect( shown.at( -1 ) ).toBe( '$5.00' );
		cut();
		expect( shown.filter( ( text ) => '$5.00' === text ) ).toHaveLength(
			1
		);
	} );
} );
