/**
 * The 3D view's room lighting (D-492, F48): made once the first frame is drawn, in an idle moment where the browser has
 * them, or else on a task of its own, since its first build takes a while. Where shaders compile in parallel, the lit
 * scene's are compiled before the lighting goes on, so no frame stops to compile them.
 */
import type { PerspectiveCamera, Scene as World, Texture } from 'three';
import { windowOf } from './dom';
import type { Drawing, Needs, Staging } from './needs';

/** What the lighting tells the stage, and asks of it. */
export interface Lit extends Staging {
	/** Close the stage, and say why. */
	fail: ( why: unknown ) => void;
}

/** The room the lighting lights: the stage's renderer, world and camera, and what it tells the stage. */
interface Room {
	renderer: Drawing;
	world: World;
	camera: PerspectiveCamera;
	stage: Lit;
}

/** The environment made, as `Needs.environment` gives it. */
type Made = { texture: Texture; dispose: () => void } | null;

/**
 * Light the room once (F1-13): make the environment, compile the lit scene's shaders where the browser compiles in
 * parallel, then turn the light on, unless the stage has closed meanwhile. A failure closes the stage.
 *
 * @param environment What makes the room's lighting.
 * @param compile     What compiles a scene's shaders ahead, where given.
 * @param room        The room.
 * @param told        Told of the environment made, to give back on close, and when the light is on.
 * @param told.kept   Told of the environment made.
 * @param told.on     Told once the light is on.
 */
function lightRoom(
	environment: NonNullable< Needs[ 'environment' ] >,
	compile: Needs[ 'compile' ],
	room: Room,
	told: { kept: ( made: Made ) => void; on: () => void }
): void {
	const { renderer, world, camera, stage } = room;
	try {
		const made = environment( renderer ) ?? null;
		told.kept( made );
		const texture = made?.texture ?? null;
		const lights = (): void => {
			told.on();
			if ( ! stage.closed() ) {
				world.environment = texture;
				stage.invalidate();
			}
		};
		if ( compile && texture ) {
			// The compile reads the scene as it is called, so the scene is lit for the call alone.
			world.environment = texture;
			const compiled = compile( world, camera );
			world.environment = null;
			compiled.then( lights, lights );
		} else {
			lights();
		}
	} catch ( error ) {
		// The stage closes, and a closed view is still (D-3200).
		stage.fail( error );
	}
}

/**
 * The lighting of a stage's world.
 *
 * @param needs    What the stage was given.
 * @param renderer The stage's renderer.
 * @param world    The stage's world.
 * @param camera   The stage's camera.
 * @param stage    What the lighting tells the stage, and asks of it.
 * @return `light()`, run after each frame, which lights the room once, `lit()`, whether the room's light is on,
 *         failed or none is to come, which a test waits for before it reads the view as still (TEST-2, D-3200), and `close()`, which gives the lighting back.
 */
export function lighting(
	needs: Pick< Needs, 'environment' | 'compile' >,
	renderer: Drawing,
	world: World,
	camera: PerspectiveCamera,
	stage: Lit
): { light: () => void; lit: () => boolean; close: () => void } {
	const view = windowOf( renderer.domElement );
	let lit: Made = null;
	let waiting = 0;
	let idle = false;
	let on = ! needs.environment;
	const light = (): void => {
		const { environment } = needs;
		if ( 0 !== waiting || ! environment ) {
			return;
		}
		// None runs once closed: close() takes the waiting run away.
		const run = (): void =>
			lightRoom(
				environment,
				needs.compile,
				{ renderer, world, camera, stage },
				{
					kept: ( made ) => {
						lit = made;
					},
					on: () => {
						on = true;
					},
				}
			);
		idle = 'function' === typeof view.requestIdleCallback;
		waiting = idle
			? view.requestIdleCallback( run, { timeout: 1000 } )
			: view.setTimeout( run, 0 );
	};
	const close = (): void => {
		if ( idle ) {
			view.cancelIdleCallback( waiting );
		} else {
			view.clearTimeout( waiting );
		}
		lit?.texture.dispose();
		lit?.dispose();
		world.environment = null;
	};
	return { light, lit: () => on, close };
}
