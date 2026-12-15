/**
 * The 3D view's stage (M14, #139). The renderer is a double that counts its frames; three.js's scene, camera
 * and controls are the real ones.
 * The room's lighting after the first frame, the shaders compiled first, and the failures that close the view.
 */
import { describe, expect, it, vi } from 'vitest';
import { Texture, type Object3D } from 'three';
import { scene } from './support/scene';
import { frame, open, stages } from './support/stage';

describe( 'stage', () => {
	it( 'lights the room after the first frame, and gives the light back on close', () => {
		const lit = new Texture();
		const given = vi.fn();
		const environment = vi.fn( () => ( { texture: lit, dispose: given } ) );
		const { shown, frames, renderer } = open( { environment } );
		shown.show( scene(), false );
		expect( environment ).not.toHaveBeenCalled();
		frame();
		expect( environment ).not.toHaveBeenCalled();
		vi.advanceTimersByTime( 1 );
		expect( environment ).toHaveBeenCalledWith( renderer );
		frame();
		expect( frames() ).toBe( 2 );
		expect(
			( renderer.last!.world as unknown as { environment: Texture } )
				.environment
		).toBe( lit );
		shown.look( 'top' );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( environment ).toHaveBeenCalledTimes( 1 );
		const texture = vi.spyOn( lit, 'dispose' );
		shown.close();
		expect( given ).toHaveBeenCalled();
		expect( texture ).toHaveBeenCalled();
	} );

	// F48 (#187, Cowork's review of 1.4.0; D-593): where the browser compiles shaders in parallel, the first frame
	// waits for the board's shaders to compile off the main thread, and the lighting's are compiled before it is on.
	it( 'draws its first frame once its shaders have compiled, where they compile in parallel', async () => {
		let compiled: () => void = () => undefined;
		const compile = vi.fn(
			() =>
				new Promise< void >( ( done ) => {
					compiled = done;
				} )
		);
		const { shown, frames, renderer } = open( { compile } );
		shown.show( scene(), false );
		frame();
		expect( compile ).toHaveBeenCalledTimes( 1 );
		const [ world ] = compile.mock.calls[ 0 ] as unknown as [ Object3D ];
		expect( world.getObjectByName( 'board' ) ).toBeDefined();
		expect( frames(), 'no frame while the shaders compile' ).toBe( 0 );
		compiled();
		await Promise.resolve();
		frame();
		expect( frames() ).toBe( 1 );
		// A later view's parts are drawn at once; only the first frame waits.
		shown.look( 'top' );
		frame();
		expect( frames() ).toBeGreaterThan( 1 );
		shown.show( scene(), true );
		frame();
		expect( compile ).toHaveBeenCalledTimes( 1 );
		expect( renderer.disposed ).toBe( 0 );
	} );

	it( 'draws its first frame anyway where the compile fails', async () => {
		const { shown, frames, failed } = open( {
			compile: () => Promise.reject( new Error( 'lost' ) ),
		} );
		shown.show( scene(), false );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		expect( frames() ).toBe( 1 );
		expect( failed ).not.toHaveBeenCalled();
	} );

	it( 'compiles the lighting’s shaders before the lighting is on', async () => {
		const lit = new Texture();
		let compiled: () => void = () => undefined;
		const environments: unknown[] = [];
		const compile = vi.fn( ( world: Object3D ) => {
			environments.push(
				( world as unknown as { environment: unknown } ).environment
			);
			return new Promise< void >( ( done ) => {
				compiled = done;
			} );
		} );
		const { shown, renderer } = open( {
			compile,
			environment: () => ( { texture: lit, dispose: vi.fn() } ),
		} );
		const world = () =>
			renderer.last!.world as unknown as { environment: unknown };
		shown.show( scene(), false );
		compiled();
		await Promise.resolve();
		frame();
		vi.advanceTimersByTime( 1 );
		// Compiled as it will be drawn, with the lighting, and drawn without it until then.
		expect( environments ).toEqual( [ null, lit ] );
		shown.look( 'top' );
		frame();
		expect( world().environment ).toBeNull();
		compiled();
		await Promise.resolve();
		frame();
		expect( world().environment ).toBe( lit );
	} );

	it( 'lights the room in an idle moment where the browser has one', () => {
		const idle: ( () => void )[] = [];
		const options: unknown[] = [];
		const cancelled: number[] = [];
		const was = {
			request: window.requestIdleCallback,
			cancel: window.cancelIdleCallback,
		};
		window.requestIdleCallback = ( ( run: () => void, given: unknown ) => {
			idle.push( run );
			options.push( given );
			return 7;
		} ) as typeof window.requestIdleCallback;
		window.cancelIdleCallback = ( ( id: number ) =>
			cancelled.push( id ) ) as typeof window.cancelIdleCallback;
		try {
			const environment = vi.fn( () => null );
			const { shown } = open( { environment } );
			shown.show( scene(), false );
			frame();
			vi.advanceTimersByTime( 1 );
			expect( environment ).not.toHaveBeenCalled();
			expect( options ).toEqual( [ { timeout: 1000 } ] );
			idle[ 0 ]!();
			expect( environment ).toHaveBeenCalledTimes( 1 );
			const other = open( { environment } );
			other.shown.show( scene(), false );
			frame();
			other.shown.close();
			expect( cancelled ).toEqual( [ 7 ] );
		} finally {
			// Closed while the window still has its idle callbacks, which the stage hands back.
			stages.splice( 0 ).forEach( ( shown ) => shown.close() );
			window.requestIdleCallback = was.request;
			window.cancelIdleCallback = was.cancel;
		}
	} );

	it( 'lights nothing once closed, and takes no lighting', () => {
		const environment = vi.fn( () => null );
		const { shown } = open( { environment } );
		shown.show( scene(), false );
		frame();
		shown.close();
		vi.advanceTimersByTime( 1 );
		expect( environment ).not.toHaveBeenCalled();
		const unlit = open( { environment } );
		unlit.shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( environment ).toHaveBeenCalledTimes( 1 );
		expect( unlit.failed ).not.toHaveBeenCalled();
	} );

	it( 'fails where the lighting throws', () => {
		const { shown, failed, renderer } = open( {
			environment: () => {
				throw new Error( 'shader' );
			},
		} );
		shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( failed ).toHaveBeenCalledWith( new Error( 'shader' ) );
		expect( renderer.disposed ).toBe( 1 );
	} );

	it( 'fails once and closes where the context is lost', () => {
		const { shown, failed, renderer, frames } = open();
		shown.show( scene(), false );
		frame();
		const event = new Event( 'webglcontextlost', { cancelable: true } );
		renderer.domElement.dispatchEvent( event );
		expect( event.defaultPrevented ).toBe( true );
		expect( failed ).toHaveBeenCalledTimes( 1 );
		expect( shown.probe().closed ).toBe( true );
		expect( renderer.disposed ).toBe( 1 );
		renderer.domElement.dispatchEvent( new Event( 'webglcontextlost' ) );
		expect( failed ).toHaveBeenCalledTimes( 1 );
		shown.show( scene(), true );
		frame();
		expect( frames() ).toBe( 1 );
	} );

	it( 'fails where drawing throws', () => {
		const { shown, failed, renderer } = open();
		renderer.render = () => {
			throw new Error( 'draw' );
		};
		shown.show( scene(), false );
		frame();
		expect( failed ).toHaveBeenCalledWith( new Error( 'draw' ) );
		expect( shown.probe().closed ).toBe( true );
	} );

	it( 'fails where a scene cannot be drawn', () => {
		const { shown, failed } = open();
		const broken = scene();
		( broken.deck as { holes: unknown } ).holes = null;
		shown.show( broken, false );
		expect( failed ).toHaveBeenCalledTimes( 1 );
	} );
} );
