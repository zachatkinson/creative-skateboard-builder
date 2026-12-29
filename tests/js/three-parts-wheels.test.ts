/**
 * The 3D view's parts (M14, #139): the wheels, with a face and of a pack.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	Box3,
	type BufferAttribute,
	LatheGeometry,
	Texture,
	Vector3,
	type Group,
} from 'three';
import { wheels } from '../../assets/src/builder/three/parts';
import { asked, COLOURS } from '../../assets/src/builder/three/materials';
import { spot } from '../../assets/src/builder/three/shapes';
import { photoUv } from '../../assets/src/builder/three/wheel-shapes';
import { scene } from './support/scene';
import { look, meshes, none } from './support/three-parts';

describe( 'wheels', () => {
	it( 'is none without wheels', () => {
		expect( wheels( { ...scene(), wheels: null }, none ) ).toBeNull();
	} );

	it( 'puts a lathe of the wheel’s profile at each place, sharing one shape', () => {
		const group = wheels( scene(), none );
		expect( group?.userData ).toEqual( { slot: 'wheels', part: 303 } );
		const four = meshes( group );
		expect( four ).toHaveLength( 4 );
		expect( four[ 0 ]!.geometry ).toBeInstanceOf( LatheGeometry );
		expect( four[ 1 ]!.geometry ).toBe( four[ 0 ]!.geometry );
		expect( four[ 3 ]!.material ).toBe( four[ 0 ]!.material );
		expect(
			( four[ 0 ]!.geometry as LatheGeometry ).parameters.segments
		).toBe( 48 );
		expect( four[ 0 ]!.position.toArray() ).toEqual( [
			207.963, 88.775, -63,
		] );
		const box = new Box3().setFromObject( four[ 0 ]! );
		const size = box.getSize( new Vector3() );
		expect( size.y ).toBeCloseTo( 32, 3 );
		expect( size.x ).toBeCloseTo( 54, 0 );
		expect( look( four[ 0 ] ).color.getHexString() ).toBe( 'f4f1ea' );
		// Urethane: a little glossy, and lit by the room at 70 %, so a near-white wheel shows its shading (D-2136).
		expect( look( four[ 0 ] ).roughness ).toBe( 0.42 );
		expect( look( four[ 0 ] ).envMapIntensity ).toBe( 0.7 );
	} );

	it( 'is the plain urethane’s colour without one, and its texture with one', () => {
		const plain = scene();
		plain.wheels!.color = null;
		expect(
			look( meshes( wheels( plain, none ) )[ 0 ] ).color.getHexString()
		).toBe( COLOURS.wheel.slice( 1 ) );
		plain.wheels!.texture = '/wheel.png';
		const load = vi.fn(
			(
				_url: string | null | undefined,
				use: ( t: Texture ) => void
			) => {
				use( new Texture() );
				return null;
			}
		);
		const [ one ] = meshes( wheels( plain, { load } ) );
		expect( load ).toHaveBeenCalledWith(
			'/wheel.png',
			expect.any( Function ),
			COLOURS.wheel
		);
		expect( look( one ).map ).toBeInstanceOf( Texture );
	} );
} );

describe( 'wheels with a face', () => {
	const faced = () => {
		const made = scene();
		made.wheels!.color = '#c81e28';
		made.wheels!.texture = '/wheel-layer.png';
		made.wheels!.face = {
			url: '/wheel-768x768.jpg',
			x: 625,
			y: 625,
			size: 8750,
		};
		return made;
	};
	const loaded = () =>
		vi.fn(
			(
				_url: string | null | undefined,
				use: ( t: Texture ) => void
			) => {
				use( new Texture() );
				return null;
			}
		);

	it( 'maps each wheel’s outer half from the photo and draws the rest in the tread’s colour', () => {
		const load = loaded();
		const group = wheels( faced(), { load } );
		const four = ( group?.children ?? [] ) as Group[];
		expect( four ).toHaveLength( 4 );
		const [ outer, rest ] = meshes( four[ 0 ]! );
		expect( outer!.geometry ).toBeInstanceOf( LatheGeometry );
		expect( look( outer ).map ).toBeInstanceOf( Texture );
		expect( look( rest ).map ).toBeNull();
		expect( look( rest ).color.getHexString() ).toBe( 'c81e28' );
		// Both halves urethane, as the plain wheel is (D-2136); the rest asks for no photo.
		for ( const half of [ outer, rest ] ) {
			expect( look( half ) ).toMatchObject( {
				roughness: 0.42,
				envMapIntensity: 0.7,
			} );
		}
		expect( asked( look( rest ) ) ).toBeUndefined();
		expect( load ).toHaveBeenCalledWith(
			'/wheel-768x768.jpg',
			expect.any( Function ),
			'#c81e28'
		);
		expect( load ).not.toHaveBeenCalledWith(
			'/wheel-layer.png',
			expect.any( Function ),
			expect.anything()
		);
		// One shape for the four, each half's.
		expect( meshes( four[ 3 ]! )[ 0 ]!.geometry ).toBe( outer!.geometry );
	} );

	it( 'projects the photo along the axle: the axle at the box’s centre, the edge at its sides', () => {
		const [ outer ] = meshes(
			( wheels( faced(), { load: loaded() } )?.children ??
				[] )[ 0 ] as Group
		);
		const position = outer!.geometry.getAttribute( 'position' );
		const uv = outer!.geometry.getAttribute( 'uv' );
		for ( let at = 0; at < position.count; at++ ) {
			const [ u, v ] = photoUv(
				position.getX( at ),
				position.getZ( at ),
				27,
				{ x: 625, y: 625, w: 8750, h: 8750 }
			);
			expect( uv.getX( at ) ).toBeCloseTo( u, 6 );
			expect( uv.getY( at ) ).toBeCloseTo( v, 6 );
		}
		const us = Array.from( { length: uv.count }, ( _, at ) =>
			uv.getX( at )
		);
		expect( Math.max( ...us ) ).toBeCloseTo( 0.9375, 3 );
		expect( Math.min( ...us ) ).toBeCloseTo( 0.0625, 3 );
	} );

	it( 'turns the wheels on the far side half round, so each outer half faces out and reads the right way round', () => {
		const made = faced();
		const four = ( wheels( made, { load: loaded() } )?.children ??
			[] ) as Group[];
		made.wheels!.places.forEach( ( place, at ) => {
			const one = four[ at ]!;
			expect( one.rotation.z ).toBeCloseTo(
				( place[ 1 ] ?? 0 ) > 0 ? Math.PI : 0,
				9
			);
			expect( one.position.toArray() ).toEqual( spot( place ) );
		} );
		const box = new Box3().setFromObject( four[ 0 ]! );
		expect( box.getSize( new Vector3() ).y ).toBeCloseTo( 32, 3 );
	} );

	it( 'turns no wheel on the middle line, and marks the photo’s places for the GPU', () => {
		const made = faced();
		made.wheels!.places = [ [ 100, 0, -30 ] ];
		const [ one ] = ( wheels( made, { load: loaded() } )?.children ??
			[] ) as Group[];
		expect( one!.rotation.z ).toBe( 0 );
		const [ outer ] = meshes( one! );
		expect(
			( outer!.geometry.getAttribute( 'uv' ) as BufferAttribute ).version
		).toBeGreaterThan( 0 );
	} );
} );

// L1-8 (D-1954, D-1860): a pack's four faces, one a wheel in the places' order, each with its own tread.
describe( 'wheels of a pack', () => {
	const PACK = [
		{ url: '/a.jpg', x: 0, y: 0, w: 5000, h: 5000, tread: '#112233' },
		{ url: '/a.jpg', x: 5000, y: 0, w: 5000, h: 5000, tread: '#445566' },
		{ url: '/c.jpg', x: 100, y: 200, w: 2500, h: 9000, tread: '#778899' },
		{ url: '/d.jpg', x: 300, y: 400, w: 9000, h: 9000, tread: '#aabbcc' },
	];
	const packed = () => {
		const made = scene();
		made.wheels!.color = '#c81e28';
		made.wheels!.face = {
			url: '/pack.jpg',
			x: 625,
			y: 625,
			size: 8750,
		};
		made.wheels!.faces = structuredClone( PACK );
		return made;
	};
	const loaded = () =>
		vi.fn(
			(
				_url: string | null | undefined,
				use: ( t: Texture ) => void
			) => {
				use( new Texture() );
				return null;
			}
		);

	it( 'maps each wheel from its own face, in the places’ order, its rest in its own tread', () => {
		const load = loaded();
		const four = ( wheels( packed(), { load } )?.children ??
			[] ) as Group[];
		expect( four ).toHaveLength( 4 );
		PACK.forEach( ( own, at ) => {
			const [ outer, rest ] = meshes( four[ at ]! );
			expect( look( rest ).color.getHexString() ).toBe(
				own.tread.slice( 1 )
			);
			expect( look( outer ).map ).toBeInstanceOf( Texture );
			expect( load ).toHaveBeenCalledWith(
				own.url,
				expect.any( Function ),
				own.tread
			);
			const position = outer!.geometry.getAttribute( 'position' );
			const uv = outer!.geometry.getAttribute( 'uv' );
			for ( const point of [ 0, Math.floor( position.count / 2 ) ] ) {
				const [ u, v ] = photoUv(
					position.getX( point ),
					position.getZ( point ),
					27,
					own
				);
				expect( uv.getX( point ) ).toBeCloseTo( u, 6 );
				expect( uv.getY( point ) ).toBeCloseTo( v, 6 );
			}
			expect( four[ at ]!.position.toArray() ).toEqual(
				spot( packed().wheels!.places[ at ]! )
			);
		} );
		// Each face its own shape and photo; the rest of the profile is one for all.
		const [ a, b ] = [ four[ 0 ]!, four[ 1 ]! ].map( meshes );
		expect( b![ 0 ]!.geometry ).not.toBe( a![ 0 ]!.geometry );
		expect( b![ 0 ]!.material ).not.toBe( a![ 0 ]!.material );
		expect( b![ 1 ]!.material ).not.toBe( a![ 1 ]!.material );
		expect( b![ 1 ]!.geometry ).toBe( a![ 1 ]!.geometry );
		// The pack's own photo is no wheel's face once the four are there.
		expect( load ).not.toHaveBeenCalledWith(
			'/pack.jpg',
			expect.any( Function ),
			expect.anything()
		);
		// A row's face is as tall as it is wide on the wheel: its box is a quarter of the photo's width and all its height.
		const row = meshes( four[ 2 ]! )[ 0 ]!.geometry.getAttribute( 'uv' );
		const us = Array.from( { length: row.count }, ( _, at ) =>
			row.getX( at )
		);
		const vs = Array.from( { length: row.count }, ( _, at ) =>
			row.getY( at )
		);
		expect( Math.max( ...us ) - Math.min( ...us ) ).toBeCloseTo( 0.25, 2 );
		expect( Math.max( ...vs ) - Math.min( ...vs ) ).toBeCloseTo( 0.9, 2 );
	} );

	it( 'draws the single face, as before, where the wheels are no pack', () => {
		const load = loaded();
		const made = packed();
		made.wheels!.faces = [];
		const four = ( wheels( made, { load } )?.children ?? [] ) as Group[];
		expect( four ).toHaveLength( 4 );
		expect( look( meshes( four[ 1 ]! )[ 1 ] ).color.getHexString() ).toBe(
			'c81e28'
		);
		expect( load ).toHaveBeenCalledWith(
			'/pack.jpg',
			expect.any( Function ),
			'#c81e28'
		);
		// One face for the four: one outer shape, one photo, one rest and one tread between them.
		const [ first, last ] = [ four[ 0 ]!, four[ 3 ]! ].map( meshes );
		// TJS-27: its meshes counted, each shared.
		expect( first ).toHaveLength( 2 );
		expect( last ).toHaveLength( 2 );
		last!.forEach( ( piece, at ) => {
			expect( piece.geometry ).toBe( first![ at ]!.geometry );
			expect( piece.material ).toBe( first![ at ]!.material );
		} );
		delete made.wheels!.faces;
		expect( wheels( made, { load } )?.children ?? [] ).toHaveLength( 4 );
	} );
} );

// L1-8 (D-1953, D-1860): the bearings the build counts, in each wheel's two seats, in their photo's colour.
