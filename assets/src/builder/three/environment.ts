/**
 * Makes the room's environment map the 3D view is lit by once its first frame is drawn (D-492).
 */
import { PMREMGenerator, type WebGLRenderer } from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import type { Drawing, Needs } from './needs';

/**
 * The room's environment map, prefiltered on the renderer, and what gives it back.
 *
 * @param drawing The 3D view's renderer.
 */
export const environment: NonNullable< Needs[ 'environment' ] > = (
	drawing: Drawing
) => {
	const generator = new PMREMGenerator( drawing as unknown as WebGLRenderer );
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
};
