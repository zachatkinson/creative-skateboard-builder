/**
 * WebXR's half of the AR chunk (M16, D-906, D-907, D-911, D-912): the board placed where the floor is hit, held by an anchor, and the reticle.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	BoxGeometry,
	DirectionalLight,
	HemisphereLight,
	Matrix4,
	Mesh,
	MeshBasicMaterial,
	MeshStandardMaterial,
	RingGeometry,
	Vector3,
} from 'three';
import {
	closeSession,
	flush,
	frame,
	open,
	running,
	stands,
} from './support/three-ar-webxr';

closeSession();

describe( 'WebXR', () => {
	// S9-8: a live region is read when its words change while it is shown; the overlay shows once the session runs,
	// so the first line waits for the session's first frame.
	it( 'says to point at the floor at the first frame, once, after the overlay shows', async () => {
		const { needs, draw } = await running();
		expect( needs.said ).not.toHaveBeenCalledWith( 'floor' );
		await draw( frame( null ) );
		expect( needs.said ).toHaveBeenLastCalledWith( 'floor' );
		await draw( frame( null ) );
		expect( needs.said ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'draws each frame the session gives, and nothing for a call with no frame', async () => {
		const { made, draw } = await running();
		made.loop?.( 0 );
		expect( made.render ).not.toHaveBeenCalled();
		await draw( frame( null ) );
		expect( made.render ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'shows the reticle where the floor is hit, and places the board there at real size on a tap (D-907)', async () => {
		const { needs, session, draw, made, placed } = await running();
		await draw( frame( null ) );
		const scene = made.rendered.at( -1 )!;
		const reticle = scene.getObjectByName( 'cbuild-ar-reticle' )!;
		expect( reticle.visible ).toBe( false );
		expect( placed()?.visible ).toBe( false );
		// No floor yet: a tap places nothing.
		session.tap();
		expect( placed()?.visible ).toBe( false );
		await draw( frame( [ 0.5, -1.2, -2 ] ) );
		expect( reticle.visible ).toBe( true );
		expect(
			new Vector3().setFromMatrixPosition( reticle.matrix ).toArray()
		).toEqual( [ 0.5, -1.2, -2 ] );
		session.tap();
		await draw( frame( [ 0.5, -1.2, -2 ] ) );
		expect( placed()?.visible ).toBe( true );
		expect( stands( placed() ) ).toEqual( [ 0.5, -1.2, -2 ] );
		// At real size: the export's root, in metres.
		expect(
			placed()?.getObjectByName( 'cbuild-ar' )?.scale.toArray()
		).toEqual( [ 0.001, 0.001, 0.001 ] );
		expect( needs.said ).toHaveBeenLastCalledWith( 'placed' );
		// A tap elsewhere moves it.
		await draw( frame( [ 1, -1.2, -3 ] ) );
		session.tap();
		await draw( frame( [ 1, -1.2, -3 ] ) );
		expect( stands( placed() ) ).toEqual( [ 1, -1.2, -3 ] );
	} );

	// F1-14 of the 1.13.0 audit (WCAG 4.1.3): a second placement said 'placed' again, the same words, so the live
	// region said nothing. The line is cleared at the tap and said at the session's next frame, as 'floor' is, since
	// WebXR may pause the page's own animation frames during the session (D-3932).
	it( 'says each placement, a second one too: the line cleared at the tap and said at the next frame', async () => {
		const { needs, session, draw } = await running();
		await draw( frame( [ 0.5, -1.2, -2 ] ) );
		session.tap();
		expect( needs.said ).toHaveBeenLastCalledWith( null );
		await draw( frame( [ 0.5, -1.2, -2 ] ) );
		expect( needs.said ).toHaveBeenLastCalledWith( 'placed' );
		await draw( frame( [ 1, -1.2, -3 ] ) );
		session.tap();
		expect( needs.said ).toHaveBeenLastCalledWith( null );
		await draw( frame( [ 1, -1.2, -3 ] ) );
		expect( vi.mocked( needs.said ).mock.calls.slice( -2 ) ).toEqual( [
			[ null ],
			[ 'placed' ],
		] );
		// Said once a placement: a frame after it says nothing more.
		const said = vi.mocked( needs.said ).mock.calls.length;
		await draw( frame( [ 1, -1.2, -3 ] ) );
		expect( needs.said ).toHaveBeenCalledTimes( said );
	} );

	it( 'holds the board by an anchor where the device offers one, and where the hit offers none, where it was put', async () => {
		const space = { anchor: true };
		const { session, draw, placed } = await running();
		const anchoring = frame( [ 0, -1, -1 ], { space, at: null } );
		await draw( anchoring );
		session.tap();
		await flush();
		expect( anchoring.anchored ).toHaveBeenCalledTimes( 1 );
		// The anchor has moved with the device's better sense of the floor.
		await draw( frame( null, { space, at: [ 0.1, -1.05, -1 ] } ) );
		expect( stands( placed() ) ).toEqual( [ 0.1, -1.05, -1 ] );
		// A frame where the anchor isn't tracked leaves the board where it was.
		await draw( frame( null, { space, at: null } ) );
		expect( stands( placed() ) ).toEqual( [ 0.1, -1.05, -1 ] );
	} );

	it( 'keeps the board where it was put where the anchor is refused', async () => {
		const { session, draw, placed } = await running();
		const refusing = frame( [ 0, -1, -1 ], {
			space: {},
			at: [ 9, 9, 9 ],
		} );
		refusing.anchored.mockRejectedValueOnce( new Error( 'no anchor' ) );
		await draw( refusing );
		session.tap();
		await flush();
		await draw( frame( null ) );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
	} );

	it( 'gives back the anchor it held when the board is placed again, and on the end', async () => {
		const space = { anchor: true };
		const { session, draw } = await running();
		const first = frame( [ 0, -1, -1 ], { space, at: null } );
		await draw( first );
		session.tap();
		await flush();
		const held = await first.anchored.mock.results[ 0 ]!.value;
		const second = frame( [ 1, -1, -1 ], { space, at: null } );
		await draw( second );
		session.tap();
		await flush();
		expect( held.delete ).toHaveBeenCalledTimes( 1 );
		const next = await second.anchored.mock.results[ 0 ]!.value;
		await session.end();
		expect( next.delete ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'gives back an anchor that arrives after the board was placed again', async () => {
		const space = { anchor: true };
		const { session, draw } = await running();
		const first = frame( [ 0, -1, -1 ], { space, at: null } );
		let arrive: ( anchor: unknown ) => void = () => undefined;
		const late = { anchorSpace: space, delete: vi.fn() };
		first.anchored.mockReturnValueOnce(
			new Promise( ( resolve ) => {
				arrive = resolve;
			} ) as never
		);
		await draw( first );
		session.tap();
		await draw( frame( [ 1, -1, -1 ] ) );
		session.tap();
		arrive( late );
		await flush();
		expect( late.delete ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'gives back a hit test that arrives after the session has ended', async () => {
		const made = open();
		let arrive: ( source: unknown ) => void = () => undefined;
		made.session.hitTest.mockReturnValueOnce(
			new Promise( ( resolve ) => {
				arrive = resolve;
			} ) as never
		);
		made.xr.press();
		await made.grant();
		await made.session.end();
		const late = { cancel: vi.fn() };
		arrive( late );
		await flush();
		expect( late.cancel ).toHaveBeenCalledTimes( 1 );
		expect( made.needs.opened ).not.toHaveBeenCalled();
		expect( made.needs.failed ).not.toHaveBeenCalled();
	} );

	it( 'gives back an anchor that arrives after the session has ended', async () => {
		const { session, draw } = await running();
		const first = frame( [ 0, -1, -1 ], { space: {}, at: null } );
		let arrive: ( anchor: unknown ) => void = () => undefined;
		const late = { anchorSpace: {}, delete: vi.fn() };
		first.anchored.mockReturnValueOnce(
			new Promise( ( resolve ) => {
				arrive = resolve;
			} ) as never
		);
		await draw( first );
		session.tap();
		await session.end();
		arrive( late );
		await flush();
		expect( late.delete ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'lights the board from above and lays the reticle flat, facing up, in the hit’s whole pose', async () => {
		const { draw, made } = await running();
		const turned = new Matrix4()
			.makeRotationY( 0.5 )
			.setPosition( 0.2, -1, -1 )
			.toArray();
		const tilted = frame( [ 0, 0, 0 ] );
		tilted.getHitTestResults.mockReturnValue( [
			{ getPose: () => ( { transform: { matrix: turned } } ) },
		] as never );
		await draw( tilted );
		const scene = made.rendered.at( -1 )!;
		expect(
			scene.children.filter( ( one ) => one instanceof HemisphereLight )
		).toHaveLength( 1 );
		const sun = scene.children.find(
			( one ) => one instanceof DirectionalLight
		)!;
		// Above and in front of the board, as the 3D view's key light stands.
		expect( sun.position.toArray() ).toEqual( [ 0.5, 2, 1 ] );
		const reticle = scene.getObjectByName( 'cbuild-ar-reticle' ) as Mesh;
		const normal = reticle.geometry.getAttribute( 'normal' );
		expect( [
			normal.getX( 0 ),
			normal.getY( 0 ),
			normal.getZ( 0 ),
		] ).toEqual( [ 0, 1, expect.closeTo( 0 ) ] );
		scene.updateMatrixWorld( true );
		expect( reticle.matrix.toArray() ).toEqual( turned );
	} );

	it( 'shows no reticle and moves no anchored board in a frame with no floor, and draws it all the same', async () => {
		const space = {};
		const { session, draw, made, placed } = await running();
		await draw( frame( [ 0, -1, -1 ], { space, at: null } ) );
		session.tap();
		await flush();
		made.xr.getReferenceSpace.mockReturnValue( null as never );
		const drawn = made.render.mock.calls.length;
		await draw( frame( [ 4, -1, -1 ], { space, at: [ 4, -1, -1 ] } ) );
		expect( made.render.mock.calls.length ).toBe( drawn + 1 );
		const reticle = made.rendered
			.at( -1 )!
			.getObjectByName( 'cbuild-ar-reticle' )!;
		expect( reticle.visible ).toBe( false );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
		session.tap();
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
	} );

	it( 'forgets the floor while the session is not visible, so a tap as it comes back places nothing', async () => {
		const { session, draw, placed } = await running();
		await draw( frame( [ 0, -1, -1 ] ) );
		session.tap();
		await draw( frame( [ 3, -1, -1 ] ) );
		session.show( 'hidden' );
		await draw( frame( [ 5, -1, -1 ] ) );
		session.show( 'visible' );
		session.tap();
		await draw( frame( null ) );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
	} );

	it( 'gives back the reticle on the end', async () => {
		const { session, draw, made } = await running();
		await draw( frame( null ) );
		const reticle = made.rendered
			.at( -1 )!
			.getObjectByName( 'cbuild-ar-reticle' ) as Mesh<
			BoxGeometry,
			MeshStandardMaterial
		>;
		const geometry = vi.spyOn( reticle.geometry, 'dispose' );
		const material = vi.spyOn( reticle.material, 'dispose' );
		await session.end();
		expect( geometry ).toHaveBeenCalledTimes( 1 );
		expect( material ).toHaveBeenCalledTimes( 1 );
	} );

	// F1-15 of the 1.13.0 audit (WCAG 1.4.11): a white ring alone vanished on a pale floor. A dark ring edges it, a
	// child, so the reticle's pose and whether it shows carry over, and it is given back with it (D-3933).
	it( 'edges the reticle with a dark ring, so it shows on a pale floor as on a dark one, and gives it back on the end', async () => {
		const { session, draw, made } = await running();
		await draw( frame( null ) );
		const reticle = made.rendered
			.at( -1 )!
			.getObjectByName( 'cbuild-ar-reticle' ) as Mesh<
			RingGeometry,
			MeshBasicMaterial
		>;
		expect( reticle.children ).toHaveLength( 1 );
		const edge = reticle.children[ 0 ] as Mesh<
			RingGeometry,
			MeshBasicMaterial
		>;
		expect( edge.name ).toBe( 'cbuild-ar-reticle-edge' );
		// Round the white ring, flat in its plane, facing up as it does.
		expect( edge.geometry.parameters.innerRadius ).toBe(
			reticle.geometry.parameters.outerRadius
		);
		expect( edge.geometry.parameters.outerRadius ).toBeGreaterThan(
			reticle.geometry.parameters.outerRadius
		);
		const up = edge.geometry.getAttribute( 'normal' );
		expect( up.getY( 0 ) ).toBeCloseTo( 1, 9 );
		// White on the one, near black on the other: one of the two shows at 3:1 on any floor.
		expect( reticle.material.color.getHex() ).toBe( 0xffffff );
		expect( edge.material.color.getHex() ).toBeLessThan( 0x333333 );
		const geometry = vi.spyOn( edge.geometry, 'dispose' );
		const material = vi.spyOn( edge.material, 'dispose' );
		await session.end();
		expect( geometry ).toHaveBeenCalledTimes( 1 );
		expect( material ).toHaveBeenCalledTimes( 1 );
	} );
} );
