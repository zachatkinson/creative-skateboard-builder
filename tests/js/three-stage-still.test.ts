/**
 * The 3D view's stage (M14, #139). The renderer is a double that counts its frames; three.js's scene, camera
 * and controls are the real ones.
 * The probe's still: when the picture has stopped changing.
 */
import { describe, expect, it, vi } from 'vitest';
import { Texture, type Object3D } from 'three';
import { scene } from './support/scene';
import { frame, open, seen } from './support/stage';

// TEST-2 (the 1.10.0 audit, #325, D-3200): the browser tests read the view as still from the probe, where they once
// read the frame count twice 600 ms apart, which a texture or the room's light arriving later than that fooled.
describe( 'the probe’s still', () => {
	const textured = () => {
		const made = scene();
		made.deck.texture = { top: null, bottom: '/late.png' };
		return made;
	};

	it( 'is still once the first frame is drawn, and not before', () => {
		const { shown } = open();
		expect( shown.probe().still, 'before a scene' ).toBe( false );
		shown.show( scene(), false );
		expect( shown.probe().still, 'its first frame owed' ).toBe( false );
		frame();
		expect( shown.probe().still, 'drawn' ).toBe( true );
		shown.look( 'top' );
		expect( shown.probe().still, 'a move asked for' ).toBe( false );
		frame();
		vi.advanceTimersByTime( 250 );
		frame();
		expect( shown.probe().still, 'mid-move' ).toBe( false );
		vi.advanceTimersByTime( 500 );
		frame();
		frame();
		expect( shown.probe().still, 'the move done' ).toBe( true );
	} );

	it( 'waits for the room’s light, and for its frame', () => {
		const lit = new Texture();
		const { shown } = open( {
			environment: () => ( { texture: lit, dispose: vi.fn() } ),
		} );
		shown.show( scene(), false );
		frame();
		expect( shown.probe().still, 'the light not yet made' ).toBe( false );
		vi.advanceTimersByTime( 1 );
		expect( shown.probe().still, 'its frame owed' ).toBe( false );
		frame();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'is still where the room’s light fails to be made, as the view closes', () => {
		const { shown, failed } = open( {
			environment: () => {
				throw new Error( 'no light' );
			},
		} );
		shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( failed ).toHaveBeenCalled();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'waits for a texture asked for until it arrives, and for its frame', () => {
		let arrived: ( () => void ) | undefined;
		const { shown } = open( {
			texture: ( _url: string, done: () => void ) => {
				arrived = done;
				return new Texture();
			},
		} );
		shown.show( textured(), false );
		frame();
		frame();
		expect( shown.probe().still, 'the texture on its way' ).toBe( false );
		arrived!();
		expect( shown.probe().still, 'its frame owed' ).toBe( false );
		frame();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'is still with a texture refused, in its part’s colour', () => {
		let refused: ( () => void ) | undefined;
		const { shown } = open( {
			texture: (
				_url: string,
				_done: () => void,
				_under: string,
				no?: () => void
			) => {
				const asked = new Texture();
				refused = () => {
					asked.userData.refused = true;
					no?.();
				};
				return asked;
			},
		} );
		shown.show( textured(), false );
		frame();
		expect( shown.probe().still ).toBe( false );
		refused!();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'is not still while a trick plays, and is once it lands', async () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		const played = shown.play( {
			duration: 900,
			pose: ( board: Object3D, progress: number ) =>
				board.position.set( 0, 0, 100 * progress ),
		} );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		vi.advanceTimersByTime( 450 );
		frame();
		expect( shown.probe().still, 'mid-trick' ).toBe( false );
		vi.advanceTimersByTime( 900 );
		frame();
		await expect( played ).resolves.toBe( true );
		frame();
		expect( shown.probe().still, 'landed' ).toBe( true );
	} );

	it( 'is not still while it looks at the box of a trick waiting to be seen', async () => {
		const { shown, renderer } = open();
		renderer.domElement.scrollIntoView = vi.fn();
		shown.show( scene(), false );
		frame();
		renderer.domElement.getBoundingClientRect = () =>
			( {
				top: -300,
				bottom: 0,
				left: 0,
				right: 300,
				width: 300,
				height: 300,
			} ) as DOMRect;
		void shown.play( {
			duration: 900,
			pose: ( board: Object3D, progress: number ) =>
				board.position.set( 0, 0, 100 * progress ),
		} );
		await Promise.resolve();
		await Promise.resolve();
		expect( shown.probe().still ).toBe( false );
		shown.close();
	} );

	it( 'is still once closed', () => {
		const { shown } = open();
		shown.show( scene(), false );
		shown.close();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'says whether the canvas is on the screen as the browser last said', () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		expect( shown.probe().seen ).toBe( true );
		seen!( [ { isIntersecting: false } ] );
		expect( shown.probe().seen ).toBe( false );
		seen!( [ { isIntersecting: true } ] );
		expect( shown.probe().seen ).toBe( true );
	} );
} );
