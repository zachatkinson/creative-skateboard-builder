/**
 * The 3D view's framing (M14, #139): the pixel ratio, the camera's easing, aim and distance, the director's fit, and
 * everything given back by dispose.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	BoxGeometry,
	PerspectiveCamera,
	Group,
	Mesh,
	MeshStandardMaterial,
	Texture,
} from 'three';
import { FOV, aim, distance } from '../../assets/src/builder/three/aim';
import {
	Director,
	ease,
	progress as progressAt,
} from '../../assets/src/builder/three/director';
import { ends, mm } from '../../assets/src/builder/three/shapes';
import { RATIO, ratio } from '../../assets/src/builder/three/frames';
import { dispose } from '../../assets/src/builder/three/assembly';
import { scene } from './support/scene';
import './support/stage';

describe( 'ratio', () => {
	it( 'is the screen’s, at most 2', () => {
		expect( ratio( 1, undefined ) ).toBe( 1 );
		expect( ratio( 3, undefined ) ).toBe( RATIO.most );
		expect( ratio( 3, 8 ) ).toBe( 2 );
	} );

	it( 'is at most 1.5 with 4 GB of memory or less', () => {
		expect( ratio( 3, 4 ) ).toBe( 1.5 );
		expect( ratio( 3, 2 ) ).toBe( 1.5 );
		expect( ratio( 3, 4.5 ) ).toBe( 2 );
		expect( ratio( 1, 2 ) ).toBe( 1 );
	} );

	it( 'is 1 where the screen says none', () => {
		expect( ratio( 0, undefined ) ).toBe( 1 );
		expect( ratio( -1, undefined ) ).toBe( 1 );
	} );
} );

describe( 'ease', () => {
	it( 'eases in and out', () => {
		expect( ease( 0 ) ).toBe( 0 );
		expect( ease( 0.25 ) ).toBe( 0.125 );
		expect( ease( 0.5 ) ).toBe( 0.5 );
		expect( ease( 0.75 ) ).toBe( 0.875 );
		expect( ease( 1 ) ).toBe( 1 );
	} );
} );

describe( 'aim', () => {
	it( 'looks down on the top, up at the underside, and close at the tail’s truck from beyond it, a little above the deck', () => {
		expect( aim( 'top', false ) ).toEqual( {
			from: [ 0, 1, -0.0001 ],
			at: 0,
			near: 1,
		} );
		expect( aim( 'under', true ) ).toEqual( {
			from: [ 0, -1, -0.0001 ],
			at: 0,
			near: 1,
		} );
		// D-2136: beyond the tail, three-quarters to the side and a little above the deck, looking along the board.
		expect( aim( 'graphic', true ) ).toEqual( {
			from: [ -1, 0.1, -0.55 ],
			at: -0.5,
			near: 0.24,
		} );
	} );

	it( 'looks at the side level with the deck’s edge, turned a little toward the nose (#171)', () => {
		for ( const top of [ true, false ] ) {
			expect( aim( 'side', top ) ).toEqual( {
				from: [ -0.3, 0, -1 ],
				at: 0,
				near: 1,
			} );
		}
	} );

	// F43 (D-583): from the -x and -z side, with three's y up, the screen's right is -x, so the nose (+x) is on the left.
	it( 'puts the nose on the screen’s left at every place, as the flat board on a phone has it', () => {
		for ( const place of [
			'top',
			'under',
			'side',
			'graphic',
			'reset',
		] as const ) {
			for ( const top of [ true, false ] ) {
				const [ x, y, z ] = aim( place, top ).from;
				// The camera's right, up × back, with up y: ( z, 0, -x ). Its x is the nose's place across the screen.
				const right = [ z, 0, -x ];
				expect(
					right[ 0 ],
					`${ place }: the nose to the left`
				).toBeLessThan( 0 );
				expect( Math.abs( y ) ).toBeLessThanOrEqual( 1 );
			}
		}
	} );

	it( 'resets to three-quarters above for a top’s step, below for the rest', () => {
		expect( aim( 'reset', true ).from ).toEqual( [ -0.55, 0.6, -0.75 ] );
		expect( aim( 'reset', false ).from ).toEqual( [ -0.55, -0.6, -0.75 ] );
		expect( aim( 'reset', false ).at ).toBe( 0 );
		expect( aim( 'reset', false ).near ).toBe( 1 );
	} );
} );

describe( 'distance', () => {
	it( 'fits the deck in the narrower of the lens’s two angles, with a margin', () => {
		const half = Math.tan( ( FOV * Math.PI ) / 360 );
		expect( distance( 800, 2 ) ).toBeCloseTo( ( 400 * 1.2 ) / half, 6 );
		const across = Math.atan( half * 0.5 );
		expect( distance( 800, 0.5 ) ).toBeCloseTo(
			( 400 * 1.2 ) / Math.tan( across ),
			6
		);
		expect( distance( 800, 0.5 ) ).toBeGreaterThan( distance( 800, 1 ) );
	} );
} );

describe( 'progress', () => {
	it( 'is none before the start, its share part way, and whole past the end (C-21)', () => {
		expect( progressAt( 100, 200, 500 ) ).toBe( 0 );
		expect( progressAt( 200, 200, 500 ) ).toBe( 0 );
		expect( progressAt( 450, 200, 500 ) ).toBe( 0.5 );
		expect( progressAt( 700, 200, 500 ) ).toBe( 1 );
		expect( progressAt( 900, 200, 500 ) ).toBe( 1 );
	} );
} );

describe( 'Director.fit', () => {
	/**
	 * A director on a real camera; fitting reads only the deck.
	 */
	function director(): Director {
		return new Director(
			new PerspectiveCamera(),
			{} as ConstructorParameters< typeof Director >[ 1 ],
			window,
			() => false,
			() => undefined
		);
	}

	it( 'fits the camera to the deck’s length, end to end (C-14)', () => {
		const directed = director();
		const deck = scene().deck;
		directed.fit( deck );
		const { nose, tail } = ends( deck );
		expect( directed.length ).toBeCloseTo( nose - tail, 6 );
		expect( directed.length ).toBeCloseTo( mm( deck.length ), 6 );
	} );

	it( 'fits the camera to the deck’s width where that is the more (C-14)', () => {
		const directed = director();
		const deck = scene().deck;
		deck.width = ( deck.length ?? 0 ) * 2;
		directed.fit( deck );
		expect( directed.length ).toBeCloseTo( mm( deck.width ), 6 );
	} );
} );

describe( 'dispose', () => {
	it( 'gives back each geometry, material and texture once, however many share it', () => {
		const shape = new BoxGeometry();
		const map = new Texture();
		const paint = new MeshStandardMaterial( { map } );
		const plain = new MeshStandardMaterial();
		// A texture whose image has not arrived is kept on its material, and given back too.
		const pending = new Texture();
		plain.userData.texture = pending;
		const group = new Group();
		group.add(
			new Mesh( shape, paint ),
			new Mesh( shape, [ paint, plain ] ),
			new Group()
		);
		const given = [
			vi.spyOn( shape, 'dispose' ),
			vi.spyOn( map, 'dispose' ),
			vi.spyOn( paint, 'dispose' ),
			vi.spyOn( plain, 'dispose' ),
			vi.spyOn( pending, 'dispose' ),
		];
		dispose( group );
		for ( const spy of given ) {
			expect( spy ).toHaveBeenCalledTimes( 1 );
		}
	} );
} );
