/**
 * The floor's soft shadow (D-2121): darkest under the board's middle and gone at its edges, laid on the ground the
 * wheels stand on, the world's and not the board's, and given back at the end.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	LinearFilter,
	LinearMipmapLinearFilter,
	Mesh,
	type MeshBasicMaterial,
	Scene as World,
} from 'three';
import {
	FLOOR,
	blob,
	floor,
	ground,
	shade,
} from '../../assets/src/builder/three/floor';
import { ends } from '../../assets/src/builder/three/shapes';
import { TRUCK } from '../../assets/src/builder/three/hardware';
import { scene } from './support/scene';

describe( 'shade', () => {
	it( 'is darkest at the middle, as dark to where its fade starts, and nothing at the edge', () => {
		expect( shade( 0, 0 ) ).toBe( FLOOR.dark );
		expect( shade( FLOOR.fade, 0 ) ).toBe( FLOOR.dark );
		expect( shade( 1, 0 ) ).toBe( 0 );
		expect( shade( 0, -1 ) ).toBe( 0 );
		expect( shade( 1, 1 ) ).toBe( 0 );
	} );

	it( 'fades smoothly out, as a rounded box', () => {
		let last = Infinity;
		for ( let out = 0; out <= 1; out += 0.05 ) {
			const now = shade( out, 0 );
			expect( now ).toBeLessThanOrEqual( last );
			last = now;
		}
		// Half way through the fade, half as dark.
		const half = FLOOR.fade + ( 1 - FLOOR.fade ) / 2;
		expect( shade( half, 0 ) ).toBeCloseTo( FLOOR.dark / 2, 9 );
		// A corner is the box's power from the middle, nearer than a circle's.
		const corner = 0.5;
		const out = ( 2 * corner ** FLOOR.power ) ** ( 1 / FLOOR.power );
		expect( shade( corner, corner ) ).toBeCloseTo( shade( out, 0 ), 9 );
		expect( shade( -corner, corner ) ).toBe( shade( corner, corner ) );
	} );
} );

describe( 'blob', () => {
	it( 'is black, its alpha the shade at each pixel’s centre, smooth and mipmapped', () => {
		const texture = blob();
		const side = FLOOR.pixels;
		expect( [ texture.image.width, texture.image.height ] ).toEqual( [
			side,
			side,
		] );
		const data = texture.image.data as Uint8Array;
		const pixel = ( column: number, row: number ) =>
			Array.from(
				data.slice(
					( row * side + column ) * 4,
					( row * side + column ) * 4 + 4
				)
			);
		const centre = ( 0.5 / side ) * 2 - 1;
		expect( pixel( 0, 0 ) ).toEqual( [
			0,
			0,
			0,
			Math.round( 255 * shade( centre, centre ) ),
		] );
		expect( pixel( side / 2, side / 2 ) ).toEqual( [
			0,
			0,
			0,
			Math.round( 255 * FLOOR.dark ),
		] );
		const along = ( 3.5 / side ) * 2 - 1;
		const across = ( 40.5 / side ) * 2 - 1;
		expect( pixel( 3, 40 )[ 3 ] ).toBe(
			Math.round( 255 * shade( along, across ) )
		);
		expect( texture.magFilter ).toBe( LinearFilter );
		expect( texture.minFilter ).toBe( LinearMipmapLinearFilter );
		expect( texture.generateMipmaps ).toBe( true );
		expect( texture.version ).toBeGreaterThan( 0 );
	} );
} );

describe( 'ground', () => {
	it( 'is under the lowest wheel', () => {
		const given = scene();
		expect( ground( given ) ).toBeCloseTo( -63 - 27, 9 );
		given.wheels!.places = given.wheels!.places.map( ( [ x, y ], at ) => [
			x ?? 0,
			y ?? 0,
			0 === at ? -70000 : -63000,
		] );
		expect( ground( given ) ).toBeCloseTo( -70 - 27, 9 );
	} );

	it( 'is under the hangers without wheels, and the deck’s underside with neither', () => {
		const given = { ...scene(), wheels: null };
		expect( ground( given ) ).toBeCloseTo( -63 - TRUCK.hanger, 9 );
		given.trucks!.centres = [
			[ 1, 0, -50000 ],
			[ -1, 0, -60000 ],
		];
		expect( ground( given ) ).toBeCloseTo( -60 - TRUCK.hanger, 9 );
		const placeless = scene();
		placeless.wheels!.places = [];
		expect( ground( placeless ) ).toBeCloseTo( -63 - TRUCK.hanger, 9 );
		const bare = { deck: scene().deck };
		expect( ground( bare ) ).toBeCloseTo( -11, 9 );
		expect(
			ground( { ...bare, trucks: { ...scene().trucks!, centres: [] } } )
		).toBeCloseTo( -11, 9 );
	} );
} );

describe( 'floor', () => {
	it( 'lies in the world, unseen until a scene is placed, in the scene’s axes', () => {
		const world = new World();
		floor( world );
		expect( world.children ).toHaveLength( 1 );
		const axes = world.children[ 0 ]!;
		expect( axes.rotation.x ).toBeCloseTo( -Math.PI / 2, 9 );
		const shadow = axes.children[ 0 ] as Mesh;
		expect( shadow ).toBeInstanceOf( Mesh );
		expect( shadow.name ).toBe( 'floor' );
		expect( shadow.visible ).toBe( false );
		const look = shadow.material as MeshBasicMaterial;
		expect( look.color.getHex() ).toBe( 0 );
		expect( look ).toMatchObject( {
			transparent: true,
			depthWrite: false,
			toneMapped: false,
		} );
		expect( look.map ).not.toBeNull();
	} );

	it( 'lies just under the wheels, centred on the deck and larger than it', () => {
		const world = new World();
		const laid = floor( world );
		const given = scene();
		laid.place( given );
		const shadow = world.children[ 0 ]!.children[ 0 ] as Mesh;
		expect( shadow.visible ).toBe( true );
		// The fixture's nose is longer than its tail: the shadow is centred between their tips.
		const { nose, tail } = ends( given.deck );
		expect( nose + tail ).toBeCloseTo( 12.7, 6 );
		expect( shadow.position.x ).toBeCloseTo( ( nose + tail ) / 2, 9 );
		expect( shadow.position.y ).toBe( 0 );
		expect( shadow.position.z ).toBeCloseTo( -90.5, 9 );
		expect( shadow.scale.x ).toBeCloseTo(
			( nose - tail ) * FLOOR.along,
			6
		);
		expect( shadow.scale.y ).toBeCloseTo( 209.55 * FLOOR.across, 6 );
		expect( shadow.scale.z ).toBe( 1 );
	} );

	it( 'gives back its geometry, material and texture, and leaves the world', () => {
		const world = new World();
		const laid = floor( world );
		const shadow = world.children[ 0 ]!.children[ 0 ] as Mesh;
		const look = shadow.material as MeshBasicMaterial;
		const spies = [
			vi.spyOn( shadow.geometry, 'dispose' ),
			vi.spyOn( look, 'dispose' ),
			vi.spyOn( look.map!, 'dispose' ),
		];
		laid.close();
		for ( const spy of spies ) {
			expect( spy ).toHaveBeenCalledOnce();
		}
		expect( world.children ).toHaveLength( 0 );
	} );
} );
