/**
 * Makes the room's environment map the 3D view is lit by once its first frame is drawn (D-492).
 */
import { PMREMGenerator, type Texture, type WebGLRenderer } from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

/**
 * The room's environment map, prefiltered on the renderer, and what gives it back. It takes three's own renderer, which
 * the chunk's entry holds, not the stage's narrower `Drawing` (S5-3).
 *
 * @param renderer The 3D view's renderer.
 */
export function environment( renderer: WebGLRenderer ): {
	texture: Texture;
	dispose: () => void;
} {
	const generator = new PMREMGenerator( renderer );
	const room = new RoomEnvironment();
	const target = generator.fromScene( room, 0.04 );
	room.dispose();
	return {
		texture: target.texture,
		dispose: () => {
			target.dispose();
			generator.dispose();
		},
	};
}
