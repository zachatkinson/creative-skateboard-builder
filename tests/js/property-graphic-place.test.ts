/**
 * Properties of the editor's numbers (graphic/place.ts and keys.ts; M20 item 4, D-2120): a key or a button's name of
 * any text is a known move or none, a move of any placement keeps its numbers whole and its turn in a circle, and the
 * box the server writes, of any text, gives a width and a length that are numbers.
 */
import fc from 'fast-check';
import { describe, expect, it } from 'vitest';
import {
	KEYS,
	MOVES,
	keyed,
	named,
} from '../../assets/src/builder/graphic-keys';
import {
	framed,
	moved,
	styles,
	written,
} from '../../assets/src/builder/graphic/place';

/** A whole number of micrometres, as the server keeps a placement. */
const whole = fc.integer( { min: -2_000_000, max: 2_000_000 } );

const place = fc.record( {
	x: whole,
	y: whole,
	width: fc.integer( { min: 1, max: 2_000_000 } ),
	height: fc.integer( { min: 1, max: 2_000_000 } ),
	turn: fc.integer( { min: 0, max: 359 } ),
} );

/** A graphic's size in pixels, as the server measured it. */
const pixels = fc.record( {
	width: fc.integer( { min: 1, max: 30_000 } ),
	height: fc.integer( { min: 1, max: 30_000 } ),
} );

describe( "the editor's numbers, from any input", () => {
	it( 'reads a key or a button of any name as a known move, or none', () => {
		fc.assert(
			fc.property(
				fc.oneof( fc.string(), fc.constantFrom( ...MOVES ) ),
				( text ) => {
					for ( const move of [ keyed( text ), named( text ) ] ) {
						expect( null === move || MOVES.includes( move ) ).toBe(
							true
						);
					}
					expect( named( text ) ).toBe(
						( MOVES as readonly string[] ).includes( text )
							? text
							: null
					);
				}
			)
		);
	} );

	// ALL-R-6 (D-2964): the generator above gives `keyed()` a key it takes in no run of two hundred, since it adds
	// the moves' names and not the keys. Each key the editor takes is its move, over the editor's own table, so a key
	// added there is read here too (F2-21): Shift's { and } among them.
	it( 'reads each key the editor takes as its move', () => {
		expect( Object.keys( KEYS ) ).toEqual(
			expect.arrayContaining( [ '{', '}' ] )
		);
		fc.assert(
			fc.property(
				fc.constantFrom( ...Object.entries( KEYS ) ),
				( [ key, move ] ) => {
					expect( keyed( key ) ).toBe( move );
					expect( MOVES ).toContain( move );
				}
			)
		);
	} );

	it( 'moves any placement to whole numbers, at least 1 wide, its turn within a circle', () => {
		fc.assert(
			fc.property(
				place,
				fc.constantFrom( ...MOVES ),
				pixels,
				( from, move, size ) => {
					const to = moved( from, move, size );
					for ( const number of [
						to.x,
						to.y,
						to.width,
						to.height,
					] ) {
						expect( Number.isInteger( number ) ).toBe( true );
					}
					expect( to.width ).toBeGreaterThanOrEqual( 1 );
					expect( to.turn ).toBeGreaterThanOrEqual( 0 );
					expect( to.turn ).toBeLessThan( 360 );
					expect( written( to ) ).toMatch( /^-?\d+,-?\d+,\d+,\d+$/ );
				}
			)
		);
	} );

	it( 'reads a width and a length that are numbers from a box of any text', () => {
		fc.assert(
			fc.property(
				fc.oneof(
					fc.string(),
					// With parts that read as numbers and are not finite, which no run reached before (ALL-R-6).
					fc
						.array(
							fc.oneof(
								whole.map( String ),
								fc.constantFrom(
									'Infinity',
									'-Infinity',
									'1e999',
									'-1e999',
									'NaN'
								),
								fc.string()
							),
							{ maxLength: 6 }
						)
						.map( ( parts ) => parts.join( ' ' ) )
				),
				( box ) => {
					const { width, height } = framed( box );
					expect( Number.isFinite( width ) ).toBe( true );
					expect( Number.isFinite( height ) ).toBe( true );
				}
			)
		);
	} );

	it( 'draws a box the server wrote with its own width and length', () => {
		fc.assert(
			fc.property( whole, whole, whole, whole, ( a, b, c, d ) => {
				expect( framed( `${ a } ${ b } ${ c } ${ d }` ) ).toEqual( {
					width: c,
					height: d,
				} );
			} )
		);
	} );

	it( 'writes styles with no number that is not one, for any placement in any frame', () => {
		const size = fc.record( {
			width: fc.integer( { min: 0, max: 2_000_000 } ),
			height: fc.integer( { min: 0, max: 2_000_000 } ),
		} );
		fc.assert(
			fc.property( size, size, place, ( frame, bleed, at ) => {
				const { outside, art } = styles( frame, bleed, at );
				expect( outside + art ).not.toMatch( /NaN|Infinity/ );
			} )
		);
	} );
} );
