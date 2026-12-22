/**
 * The 3D view's parts (M14, #139): the trucks.
 */
import { describe, expect, it } from 'vitest';
import { Box3, CylinderGeometry, Mesh, Vector3, type Group } from 'three';
import { TRUCK } from '../../assets/src/builder/three/hardware';
import { trucks, wheels } from '../../assets/src/builder/three/parts';
import { COLOURS, FINISHES } from '../../assets/src/builder/three/materials';
import { scene } from './support/scene';
import { look, meshes, none } from './support/three-parts';

describe( 'trucks', () => {
	/**
	 * A truck's pieces by name, the first of each, from the group's meshes.
	 *
	 * @param group The trucks' group.
	 */
	const named = ( group: Group | null ): Record< string, Mesh > => {
		const found: Record< string, Mesh > = {};
		for ( const one of meshes( group ) ) {
			found[ one.name ] ??= one;
		}
		return found;
	};

	it( 'is none without trucks', () => {
		expect( trucks( { ...scene(), trucks: null } ) ).toBeNull();
		expect( trucks( { deck: scene().deck } ) ).toBeNull();
	} );

	it( 'puts each on its holes, its axle the truck’s height under the deck', () => {
		// The scene's own centres (F9), between each truck's rows of holes.
		const group = trucks( scene() );
		expect( group?.userData ).toEqual( { slot: 'trucks', part: 202 } );
		const parts = meshes( group );
		expect( parts ).toHaveLength( 46 );
		const { baseplate, axle, hanger } = named( group );
		expect( baseplate!.position.x ).toBeCloseTo( 207.963, 6 );
		expect( baseplate!.position.y ).toBeCloseTo( 0, 6 );
		expect( baseplate!.position.z ).toBeCloseTo( -11 - TRUCK.plate / 2, 6 );
		expect( parts[ 23 ]!.name ).toBe( 'baseplate' );
		expect( parts[ 23 ]!.position.x ).toBeCloseTo( -207.963, 6 );
		// The baseplate's size, its rounded edges and all (D-2121).
		expect(
			new Box3()
				.setFromObject( baseplate! )
				.getSize( new Vector3() )
				.toArray()
				.map( ( one ) => Math.round( one * 1e6 ) / 1e6 )
		).toEqual( [ 70, 55, 6 ] );
		expect( axle!.position.z ).toBeCloseTo( -63, 6 );
		// The axle's width, and past each end a speed washer, the nylock nut, its collar and a millimetre (D-2136).
		const rod = ( axle!.geometry as CylinderGeometry ).parameters;
		expect( rod.radiusTop ).toBe( TRUCK.axle );
		expect( rod.height ).toBeCloseTo(
			209.55 + 2 * ( 1.2 + 5.5 + 5.5 * 0.45 + 1 ),
			6
		);
		// The hanger's triangle reaches the hanger's width across, about the axle.
		const across = new Box3()
			.setFromObject( hanger! )
			.getSize( new Vector3() );
		expect( across.y ).toBeCloseTo( 140, 3 );
	} );

	// F9: the axle's height is the server's, sent as each truck's centre, as the wheels' places are; nothing here
	// measures it again, so a truck and its wheels move together.
	it( 'draws each truck at the scene’s axle centre, and the wheels at theirs alike', () => {
		const taller = scene();
		taller.trucks!.centres = [
			[ 207963, 0, -66000 ],
			[ -207963, 0, -66000 ],
		];
		taller.wheels!.places = taller.wheels!.places.map( ( [ x, y ] ) => [
			x ?? 0,
			y ?? 0,
			-66000,
		] );
		const { baseplate, axle } = named( trucks( taller ) );
		expect( axle!.position.z ).toBeCloseTo( -66, 6 );
		expect( baseplate!.position.z ).toBeCloseTo( -11 - TRUCK.plate / 2, 6 );
		expect( meshes( wheels( taller, none ) )[ 0 ]!.position.z ).toBeCloseTo(
			-66,
			6
		);
		// The truck's height alone, with the centres the same, moves nothing: it is not measured again.
		const same = scene();
		same.trucks!.height += 5000;
		expect( named( trucks( same ) ).axle!.position.z ).toBeCloseTo(
			-63,
			6
		);
		// A truck on a centre off the line, as another plugin's answer may put it, is drawn there.
		const moved = scene();
		moved.trucks!.centres = [ [ 100000, 5000, -63000 ] ];
		const one = meshes( trucks( moved ) );
		expect( one ).toHaveLength( 23 );
		expect( one[ 0 ]!.position.x ).toBeCloseTo( 100, 6 );
		expect( one[ 0 ]!.position.y ).toBeCloseTo( 5, 6 );
	} );

	it( 'is the truck’s colour, or the plain metal’s, on its hanger, with a silver baseplate, urethane bushings and steel', () => {
		const pieces = named( trucks( scene() ) );
		expect( look( pieces.hanger ).color.getHexString() ).toBe( 'b8bcc2' );
		expect( look( pieces.hanger ).metalness ).toBe( 0.8 );
		expect( look( pieces.hanger ).roughness ).toBe( 0.35 );
		expect( look( pieces.baseplate ).color.getHexString() ).toBe(
			COLOURS.baseplate.slice( 1 )
		);
		expect( look( pieces.bushing ).color.getHexString() ).toBe(
			COLOURS.bushing.slice( 1 )
		);
		expect( look( pieces.bushing ).metalness ).toBe( 0 );
		expect( look( pieces.nut ).color.getHexString() ).toBe(
			COLOURS.steel.slice( 1 )
		);
		const plain = scene();
		plain.trucks!.color = null;
		expect(
			look( named( trucks( plain ) ).hanger ).color.getHexString()
		).toBe( COLOURS.truck.slice( 1 ) );
		plain.trucks!.color = '#112233';
		const coloured = named( trucks( plain ) );
		expect( look( coloured.hanger ).color.getHexString() ).toBe( '112233' );
		expect( look( coloured.arm ).color.getHexString() ).toBe( '112233' );
		expect( look( coloured.baseplate ).color.getHexString() ).toBe(
			COLOURS.baseplate.slice( 1 )
		);
	} );

	// D-2011: the bushings in the colour the trucks' `bushing_colour` spec names, the usual urethane where none, as
	// a scene from before 1.8.0 has.
	it( 'draws the bushings in the colour the scene gives, and the usual urethane where none', () => {
		const given = scene();
		given.trucks!.bushings = { color: '#2f6cc8' };
		const blue = meshes( trucks( given ) ).filter(
			( mesh ) => 'bushing' === mesh.name
		);
		expect( blue ).toHaveLength( 4 );
		for ( const bushing of blue ) {
			expect( look( bushing ).color.getHexString() ).toBe( '2f6cc8' );
			expect( look( bushing ).metalness ).toBe( 0 );
		}
		given.trucks!.bushings = { color: null };
		expect(
			look( named( trucks( given ) ).bushing ).color.getHexString()
		).toBe( COLOURS.bushing.slice( 1 ) );
		delete given.trucks!.bushings;
		expect(
			look( named( trucks( given ) ).bushing ).color.getHexString()
		).toBe( COLOURS.bushing.slice( 1 ) );
	} );

	// L1-8 (D-1953, D-1860): the hanger, the baseplate and their finish from the scene, the usual colours where none.
	it( 'takes the hanger’s and the baseplate’s colours from the scene, and draws each finish', () => {
		const given = scene();
		given.trucks!.color = '#26272b';
		given.trucks!.finish = 'black';
		given.trucks!.baseplate.color = '#b8bcc2';
		const black = named( trucks( given ) );
		for ( const piece of [ 'hanger', 'arm', 'pivot' ] ) {
			expect( look( black[ piece ] ).color.getHexString() ).toBe(
				'26272b'
			);
			expect( look( black[ piece ] ) ).toMatchObject( FINISHES.black );
		}
		expect( look( black.baseplate ).color.getHexString() ).toBe( 'b8bcc2' );
		expect( look( black.baseplate ) ).toMatchObject( FINISHES.raw );
		for ( const finish of [ 'raw', 'gold', 'colour' ] as const ) {
			given.trucks!.finish = finish;
			expect( look( named( trucks( given ) ).hanger ) ).toMatchObject(
				FINISHES[ finish ]
			);
		}
		// A finish the photo gave none of, or a scene from before 1.8.0, is drawn as raw metal.
		given.trucks!.finish = null;
		expect( look( named( trucks( given ) ).hanger ) ).toMatchObject(
			FINISHES.raw
		);
		delete given.trucks!.finish;
		delete given.trucks!.baseplate.color;
		const before = named( trucks( given ) );
		expect( look( before.hanger ) ).toMatchObject( FINISHES.raw );
		expect( look( before.baseplate ).color.getHexString() ).toBe(
			COLOURS.baseplate.slice( 1 )
		);
		// Each finish looks its own: paint is the least metal, and black is rougher than raw.
		expect( FINISHES.colour.metalness ).toBeLessThan(
			FINISHES.black.metalness
		);
		expect( FINISHES.black.roughness ).toBeGreaterThan(
			FINISHES.raw.roughness
		);
	} );

	it( 'stands under a riser', () => {
		const raised = { ...scene(), risers: { part: 9, thickness: 3175 } };
		// The server's centres, under the riser too.
		raised.trucks!.centres = [
			[ 207963, 0, -66175 ],
			[ -207963, 0, -66175 ],
		];
		const { baseplate, axle } = named( trucks( raised ) );
		expect( baseplate!.position.z ).toBeCloseTo( -11 - 3.175 - 3, 6 );
		expect( axle!.position.z ).toBeCloseTo( -66.175, 6 );
	} );

	it( 'keeps every piece in order where the truck is shorter than its baseplate', () => {
		const low = scene();
		low.trucks!.height = 1000;
		low.trucks!.centres = [
			[ 207963, 0, -12000 ],
			[ -207963, 0, -12000 ],
		];
		const pieces = meshes( trucks( low ) );
		expect( pieces.length ).toBeGreaterThan( 0 );
		for ( const one of pieces ) {
			const box = new Box3().setFromObject( one );
			expect( Number.isFinite( box.min.z ) ).toBe( true );
		}
		// Every piece a truck of the usual height has, in the order it builds them (ALL-L5-3).
		const names = ( made: Mesh[] ) => made.map( ( one ) => one.name );
		expect( names( pieces ) ).toEqual(
			names( meshes( trucks( scene() ) ) )
		);
	} );
} );
