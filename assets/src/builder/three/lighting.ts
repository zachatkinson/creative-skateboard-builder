/**
 * The 3D view's room lighting (D-492, F48): made once the first frame is drawn, in an idle moment where the browser has
 * them, or else on a task of its own, since its first build takes a while. Where shaders compile in parallel, the lit
 * scene's are compiled before the lighting goes on, so no frame stops to compile them.
 */
import type { PerspectiveCamera, Scene as World, Texture } from 'three';
import type { Drawing, Needs } from './needs';

/** What the lighting tells the stage, and asks of it. */
export interface Lit {
	/** Whether the stage has closed. */
	closed: () => boolean;
	/** Ask for a frame. */
	invalidate: () => void;
	/** Close the stage, and say why. */
	fail: ( why: unknown ) => void;
}

/**
 * The lighting of a stage's world.
 *
 * @param needs    What the stage was given.
 * @param renderer The stage's renderer.
 * @param world    The stage's world.
 * @param camera   The stage's camera.
 * @param stage    What the lighting tells the stage, and asks of it.
 * @return `light()`, run after each frame, which lights the room once, and `close()`, which gives the lighting back.
 */
export function lighting(
	needs: Pick< Needs, 'environment' | 'compile' >,
	renderer: Drawing,
	world: World,
	camera: PerspectiveCamera,
	stage: Lit
): { light: () => void; close: () => void } {
	const view = renderer.domElement.ownerDocument.defaultView ?? window;
	let lit: { texture: Texture; dispose: () => void } | null = null;
	let waiting = 0;
	let idle = false;
	const light = (): void => {
		const { environment } = needs;
		if ( 0 !== waiting || ! environment ) {
			return;
		}
		const run = (): void => {
			// None runs once closed: close() takes the waiting run away.
			try {
				lit = environment( renderer ) ?? null;
				const texture = lit?.texture ?? null;
				const on = (): void => {
					if ( ! stage.closed() ) {
						world.environment = texture;
						stage.invalidate();
					}
				};
				if ( needs.compile && texture ) {
					// The compile reads the scene as it is called, so the scene is lit for the call alone.
					world.environment = texture;
					const compiled = needs.compile( world, camera );
					world.environment = null;
					compiled.then( on, on );
				} else {
					on();
				}
			} catch ( error ) {
				stage.fail( error );
			}
		};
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
	return { light, close };
}
