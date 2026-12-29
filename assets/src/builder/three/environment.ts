/**
 * Makes the room's environment map the 3D view is lit by once its first frame is drawn (D-492).
 */
import { PMREMGenerator, type WebGLRenderer } from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import type { Environment } from './needs';

/**
 * The room's environment map, prefiltered on the renderer, and what gives it back. It takes three's own renderer, which
 * the chunk's entry holds, not the stage's narrower `Drawing` (S5-3). The generator is given back at once: it keeps its
 * own cube target, about 4 MB on the GPU, until then, and the map it made is the caller's (ROT-F-601, D-492).
 *
 * @param renderer The 3D view's renderer.
 */
export function environment( renderer: WebGLRenderer ): Environment {
	const generator = new PMREMGenerator( renderer );
	const room = new RoomEnvironment();
	const target = generator.fromScene( room, 0.04 );
	room.dispose();
	generator.dispose();
	return {
		texture: target.texture,
		dispose: () => target.dispose(),
	};
}
