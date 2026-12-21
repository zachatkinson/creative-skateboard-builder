/**
 * #377 (D-3821): the graphic's corner handles scale it about the opposite corner, its shape kept and never under the
 * size floor; with Option or Alt they turn it about its middle, by 15° with Shift; two fingers twist it; and any turn
 * comes to rest on a quarter within 3°.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import {
	corner,
	least,
	scaled,
	snapped,
	turnedBy,
	twist,
} from '../../assets/src/builder/graphic/handles';

/** A 2:1 picture placed 200,000 wide, 100,000 high, its middle at the deck's. */
const place = { x: 0, y: 0, width: 200000, height: 100000, turn: 0 };
const pixels = { width: 2000, height: 1000 };

describe( 'a corner handle', () => {
	it( 'names its corner', () => {
		expect( [ 'nw', 'ne', 'sw', 'se' ].map( corner ) ).toEqual( [
			{ x: -1, y: -1 },
			{ x: 1, y: -1 },
			{ x: -1, y: 1 },
			{ x: 1, y: 1 },
		] );
	} );

	it( 'scales about the opposite corner, which stays put, its shape kept', () => {
		// The bottom right corner dragged out along the diagonal by a fifth: 240,000 by 120,000, the top left kept.
		const larger = scaled( place, 'se', { x: 40000, y: 20000 }, pixels, 1 );
		expect( larger ).toEqual( {
			x: 20000,
			y: 10000,
			width: 240000,
			height: 120000,
			turn: 0,
		} );
		expect( larger.x - larger.width / 2 ).toBe( place.x - place.width / 2 );
		// A drag across alone counts along the diagonal: its shape is never stretched.
		const across = scaled( place, 'se', { x: 50000, y: 0 }, pixels, 1 );
		expect( across.width / across.height ).toBe( 2 );
		expect( across.width ).toBe( 240000 );
		// The top left corner dragged in: smaller, the bottom right kept.
		const smaller = scaled(
			place,
			'nw',
			{ x: 100000, y: 50000 },
			pixels,
			1
		);
		expect( smaller ).toEqual( {
			x: 50000,
			y: 25000,
			width: 100000,
			height: 50000,
			turn: 0,
		} );
		expect( smaller.x + smaller.width / 2 ).toBe(
			place.x + place.width / 2
		);
		const other = scaled( place, 'ne', { x: 40000, y: -20000 }, pixels, 1 );
		expect( other ).toEqual( {
			x: 20000,
			y: -10000,
			width: 240000,
			height: 120000,
			turn: 0,
		} );
		const last = scaled( place, 'sw', { x: -40000, y: 20000 }, pixels, 1 );
		expect( last ).toEqual( {
			x: -20000,
			y: 10000,
			width: 240000,
			height: 120000,
			turn: 0,
		} );
	} );

	it( 'stops at the size floor, the opposite corner still kept', () => {
		const floored = scaled(
			place,
			'se',
			{ x: -300000, y: -300000 },
			pixels,
			41910
		);
		expect( floored.width ).toBe( 41910 );
		expect( floored.height ).toBe( 20955 );
		expect( floored.x - floored.width / 2 ).toBe( -100000 );
	} );

	it( 'scales a turned graphic along its own sides', () => {
		// Turned a quarter, the bottom right corner is at the deck's bottom left: a drag down and left grows it.
		const turned = { ...place, turn: 90 };
		const larger = scaled(
			turned,
			'se',
			{ x: -20000, y: 40000 },
			pixels,
			1
		);
		expect( larger ).toEqual( {
			x: -10000,
			y: 20000,
			width: 240000,
			height: 120000,
			turn: 90,
		} );
	} );

	it( 'leaves a graphic with no size at the least width written', () => {
		const none = { x: 5, y: 5, width: 0, height: 0, turn: 0 };
		expect(
			scaled( none, 'se', { x: 10, y: 10 }, pixels, 0 )
		).toMatchObject( { width: 1, height: 1 } );
	} );

	it( 'turns about the middle with Option or Alt, and by 15° with Shift', () => {
		// The top right corner, at (100,000, -50,000), taken a quarter round clockwise to (50,000, 100,000).
		expect(
			turnedBy( place, 'ne', { x: -50000, y: 150000 }, false ).turn
		).toBe( 90 );
		// A little: from atan2(-50,000, 100,000) to atan2(-33,000, 108,600), 9.66°, kept to the whole degree, 10
		// (F2-23); with Shift, to 15°.
		const little = { x: 8600, y: 17000 };
		expect( turnedBy( place, 'ne', little, false ).turn ).toBe( 10 );
		expect( turnedBy( place, 'ne', little, true ).turn ).toBe( 15 );
		expect( turnedBy( place, 'ne', little, false ) ).toMatchObject( {
			x: 0,
			y: 0,
			width: 200000,
		} );
		// The other corners, and the other way.
		expect(
			turnedBy( place, 'sw', { x: 50000, y: -150000 }, false ).turn
		).toBe( 90 );
		expect(
			turnedBy( place, 'nw', { x: 150000, y: -50000 }, false ).turn
		).toBe( 90 );
		// Off the deck's middle, about the graphic's own middle: the same sweep turns it the same.
		const away = { ...place, x: 300000, y: -200000 };
		expect(
			turnedBy( away, 'ne', { x: -50000, y: 150000 }, false )
		).toMatchObject( { turn: 90, x: 300000, y: -200000 } );
	} );
} );

describe( 'a turn', () => {
	it( 'comes to rest on a quarter within 3°, and is kept to the degree elsewhere', () => {
		expect(
			[
				0, 2.6, 3, 3.6, 4, 87, 86.4, 93, 177, 183.6, 267, 357, 359.6,
				-2, -90, 450.2,
			].map( ( turn ) => snapped( turn, false ) )
		).toEqual( [
			0, 0, 0, 4, 4, 90, 86, 90, 180, 184, 270, 0, 0, 0, 270, 90,
		] );
	} );

	it( 'with Shift, comes to the nearest 15°', () => {
		expect(
			[ 7, 8, 22, 23, 359, -8 ].map( ( turn ) => snapped( turn, true ) )
		).toEqual( [ 0, 15, 15, 30, 0, 345 ] );
	} );

	it( 'by two fingers, is how far the line between them turned', () => {
		const was: [ { x: number; y: number }, { x: number; y: number } ] = [
			{ x: 0, y: 0 },
			{ x: 10, y: 0 },
		];
		expect(
			twist( was, [
				{ x: 0, y: 0 },
				{ x: 0, y: 10 },
			] )
		).toBeCloseTo( 90 );
		expect(
			twist( was, [
				{ x: 5, y: 5 },
				{ x: 15, y: 5 },
			] )
		).toBe( 0 );
		expect(
			twist( was, [
				{ x: 0, y: 0 },
				{ x: 10, y: -10 },
			] )
		).toBeCloseTo( -45 );
		// From a slant: how far it turned since, not where it points.
		expect(
			twist(
				[
					{ x: 0, y: 0 },
					{ x: 10, y: 10 },
				],
				[
					{ x: 0, y: 0 },
					{ x: 0, y: 10 },
				]
			)
		).toBeCloseTo( 45 );
	} );
} );

describe( 'the size floor', () => {
	// F2-13 (D-3945): the widths the server keeps a graphic sent at its narrowest at, written by CoveringFloorTest from
	// `Domain\Graphic\Covering`, so the floor the script draws before the answer is the server's for each case.
	it( 'is a tenth of the deck across on the shorter side, rounded up, as the server keeps it', () => {
		const cases = JSON.parse(
			readFileSync(
				join( __dirname, 'fixtures/graphic-floor.json' ),
				'utf8'
			)
		) as Record<
			string,
			{
				deck: number;
				pixels: { width: number; height: number };
				least: number;
			}
		>;
		expect( Object.keys( cases ).length ).toBeGreaterThan( 3 );
		for ( const [ name, given ] of Object.entries( cases ) ) {
			expect( {
				name,
				least: least( given.deck, given.pixels ),
			} ).toEqual( {
				name,
				least: given.least,
			} );
		}
	} );

	// A graphic with no height, which the server never keeps, is drawn at the floor across.
	it( 'reads a graphic with no height as one as tall as it is wide', () => {
		expect( least( 100, { width: 5, height: 0 } ) ).toBe( 50 );
	} );
} );
