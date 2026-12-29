/**
 * A wheel's and its bearings' lathe profiles from the scene's sizes (M14, #139; moved out of shapes.ts by F1-1 of the
 * 1.13.0 audit, D-3930): the wheel's turning with its seats, the bearing's races and shield, the profile's halves and
 * where a face's point falls on its photo. The scene is the contract's fixture.
 */
import { describe, expect, it } from 'vitest';
import {
	BEARING,
	bearingRaces,
	bearingRing,
	halves,
	photoUv,
	profile,
	seated,
	WHEEL,
} from '../../assets/src/builder/three/wheel-shapes';
import { TRUCK } from '../../assets/src/builder/three/hardware';
import { scene } from './support/scene';
import { area } from './support/area';

describe( 'profile', () => {
	const wheels = scene().wheels!;

	it( 'is the wheel’s own diameter, width and contact band', () => {
		const points = profile( wheels );
		const radii = points.map( ( [ r ] ) => r );
		const widths = points.map( ( [ , y ] ) => y );
		expect( Math.max( ...radii ) ).toBeCloseTo( 27, 9 );
		expect( Math.min( ...widths ) ).toBeCloseTo( -16, 9 );
		expect( Math.max( ...widths ) ).toBeCloseTo( 16, 9 );
		const band = points.filter( ( [ r ] ) => Math.abs( r - 27 ) < 1e-9 );
		expect(
			band.map( ( [ , y ] ) => y ).sort( ( a, b ) => a - b )
		).toEqual( [ -9, 9 ] );
	} );

	it( 'holds a 608 bearing’s seat and the axle’s hole, and closes', () => {
		const points = profile( wheels );
		expect( points[ 0 ] ).toEqual( [ TRUCK.axle, -16 + BEARING.depth ] );
		expect( points[ 1 ] ).toEqual( [
			BEARING.radius,
			-16 + BEARING.depth,
		] );
		// The seat's rim, where the face is dished in by a millimetre.
		expect( points[ 2 ] ).toEqual( [ BEARING.radius, -16 + WHEEL.dish ] );
		expect( points.at( -1 ) ).toEqual( points[ 0 ] );
		expect( points.at( -2 ) ).toEqual( [ TRUCK.axle, 16 - BEARING.depth ] );
		// The face runs from the seat out to its lip, a third of the way to the tread, then rounds over its shoulder in
		// twelve steps to the band.
		expect( points[ 3 ] ).toEqual( [ 11 + ( 27 - 11 ) * WHEEL.lip, -16 ] );
		expect( points[ 3 + WHEEL.shoulder ]![ 0 ] ).toBeCloseTo( 27, 9 );
		expect( points[ 3 + WHEEL.shoulder ]![ 1 ] ).toBeCloseTo( -9, 9 );
		expect( points[ 2 + WHEEL.shoulder ]![ 0 ] ).toBeLessThan( 27 );
	} );

	it( 'takes half the width as the band where the scene has none, and keeps the band inside the width', () => {
		const none = profile( { ...wheels, contact: 0 } );
		expect(
			none
				.filter( ( [ r ] ) => Math.abs( r - 27 ) < 1e-9 )
				.map( ( [ , y ] ) => y )
		).toEqual( [ -8, 8 ] );
		const wide = profile( { ...wheels, contact: 50000 } );
		expect(
			wide
				.filter( ( [ r ] ) => Math.abs( r - 27 ) < 1e-9 )
				.map( ( [ , y ] ) => y )
		).toEqual( [ -16, 16 ] );
	} );

	it( 'fits the seat into a small wheel', () => {
		const small = profile( { ...wheels, diameter: 20000, width: 10000 } );
		expect( small[ 1 ] ).toEqual( [ 6, -5 + 4 ] );
		expect( small[ 0 ]![ 0 ] ).toBe( 3 );
	} );
} );

describe( 'photoUv', () => {
	// The face's box: from 625 to 9375 ten-thousandths of the photo across and down.
	const box = { x: 625, y: 625, w: 8750, h: 8750 };

	it( 'puts the axle at the box’s centre and the tread’s edge at its sides', () => {
		const [ u, v ] = photoUv( 0, 0, 27, box );
		expect( u ).toBeCloseTo( 0.5, 9 );
		expect( v ).toBeCloseTo( 0.5, 9 );
		expect( photoUv( 27, 0, 27, box )[ 0 ] ).toBeCloseTo( 0.9375, 9 );
		expect( photoUv( -27, 0, 27, box )[ 0 ] ).toBeCloseTo( 0.0625, 9 );
	} );

	it( 'reads the photo’s top as up: a texture’s v runs from its foot', () => {
		expect( photoUv( 0, 27, 27, box )[ 1 ] ).toBeCloseTo( 1 - 0.0625, 9 );
		expect( photoUv( 0, -27, 27, box )[ 1 ] ).toBeCloseTo( 0.0625, 9 );
	} );

	it( 'follows a box off the photo’s centre', () => {
		const [ u, v ] = photoUv( 0, 0, 27, {
			x: 1000,
			y: 2000,
			w: 6000,
			h: 6000,
		} );
		expect( u ).toBeCloseTo( 0.4, 9 );
		expect( v ).toBeCloseTo( 1 - 0.5, 9 );
	} );

	// A pack's face from a row of four (D-1954): its own width and height, each in its side's ten-thousandths.
	it( 'spans a box as wide and as high as it is given', () => {
		const row = { x: 2500, y: 0, w: 2500, h: 10000 };
		expect( photoUv( -27, 0, 27, row )[ 0 ] ).toBeCloseTo( 0.25, 9 );
		expect( photoUv( 27, 0, 27, row )[ 0 ] ).toBeCloseTo( 0.5, 9 );
		expect( photoUv( 0, 27, 27, row )[ 1 ] ).toBeCloseTo( 1, 9 );
		expect( photoUv( 0, -27, 27, row )[ 1 ] ).toBeCloseTo( 0, 9 );
	} );
} );

// L1-8 (D-1860, D-2121): a bearing fills the outer seat, its races' faces just inside the wheel's dished face and
// its shield set in between them.
describe( 'a bearing', () => {
	it( 'has its seat, its hole and the face’s dish from the wheel', () => {
		expect( seated( scene().wheels! ) ).toEqual( {
			half: 16,
			seat: 11,
			depth: 7,
			hole: 4,
			dish: 1,
		} );
		// A shallow seat dishes the face by a quarter of its depth at most.
		expect(
			seated( { ...scene().wheels!, width: 3000 } ).dish
		).toBeCloseTo( 0.3, 9 );
	} );

	it( 'is races from the axle’s hole to just inside the seat, cut away between them for the shield', () => {
		const wheel = scene().wheels!;
		const front = -16 + 1 + 1.5;
		const outer = 11 * 0.96;
		const across = outer - 4;
		const inner = 4 + across * 0.3;
		const rim = outer - across * 0.18;
		const shield = front + 0.6;
		const races = bearingRaces( wheel );
		const expected = [
			[ outer, front ],
			[ outer, -16 + 7 ],
			[ 4, -16 + 7 ],
			[ 4, front ],
			[ inner, front ],
			[ inner, shield ],
			[ rim, shield ],
			[ rim, front ],
			[ outer, front ],
		];
		expect( races ).toHaveLength( expected.length );
		races.forEach( ( [ r, y ], at ) => {
			expect( r ).toBeCloseTo( expected[ at ]![ 0 ]!, 9 );
			expect( y ).toBeCloseTo( expected[ at ]![ 1 ]!, 9 );
		} );
		const ring = bearingRing( wheel );
		const shown = ( front + shield ) / 2;
		[
			[ rim, shown ],
			[ rim, shield ],
			[ inner, shield ],
			[ inner, shown ],
			[ rim, shown ],
		].forEach( ( [ r, y ], at ) => {
			expect( ring[ at ]![ 0 ] ).toBeCloseTo( r!, 9 );
			expect( ring[ at ]![ 1 ] ).toBeCloseTo( y!, 9 );
		} );
	} );

	it( 'winds both counter-clockwise, so their faces look out', () => {
		const wheel = scene().wheels!;
		expect( area( bearingRaces( wheel ) ) ).toBeGreaterThan( 0 );
		expect( area( bearingRing( wheel ) ) ).toBeGreaterThan( 0 );
	} );

	it( 'sets its faces in by a quarter of a shallow seat', () => {
		const wheel = { ...scene().wheels!, width: 2000 };
		const { half, depth, dish } = seated( wheel );
		expect( depth ).toBeCloseTo( 0.8, 9 );
		expect( dish ).toBeCloseTo( 0.2, 9 );
		const front = -half + dish + 0.2;
		expect( bearingRaces( wheel )[ 0 ]![ 1 ] ).toBeCloseTo( front, 9 );
		expect( bearingRaces( wheel )[ 5 ]![ 1 ] ).toBeCloseTo(
			front + ( depth - dish ) / 4,
			9
		);
	} );
} );

describe( 'halves', () => {
	const points = profile( scene().wheels! );

	it( 'splits the profile at its outer half: the face and its shoulder, and the rest from where that ends', () => {
		const { outer, rest } = halves( points );
		expect( outer.every( ( [ , y ] ) => y < 0 ) ).toBe( true );
		expect( outer[ 0 ] ).toEqual( points[ 0 ] );
		expect( rest[ 0 ] ).toEqual( outer.at( -1 ) );
		expect( outer.length + rest.length - 1 ).toBe( points.length );
		expect( rest.at( -1 ) ).toEqual( points.at( -1 ) );
	} );

	it( 'takes a point on the middle line into the rest, and the whole profile as the outer half where none is past it or the first is', () => {
		expect(
			halves( [
				[ 1, -2 ],
				[ 2, 0 ],
				[ 3, 1 ],
			] )
		).toEqual( {
			outer: [ [ 1, -2 ] ],
			rest: [
				[ 1, -2 ],
				[ 2, 0 ],
				[ 3, 1 ],
			],
		} );
		expect(
			halves( [
				[ 1, -2 ],
				[ 2, -1 ],
			] )
		).toEqual( {
			outer: [
				[ 1, -2 ],
				[ 2, -1 ],
			],
			rest: [ [ 2, -1 ] ],
		} );
		expect(
			halves( [
				[ 1, 0 ],
				[ 2, 1 ],
			] )
		).toEqual( {
			outer: [
				[ 1, 0 ],
				[ 2, 1 ],
			],
			rest: [ [ 2, 1 ] ],
		} );
	} );
} );
