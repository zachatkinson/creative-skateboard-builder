/**
 * The 3D view's world: the scene with no ground of its own, a camera with its key light, the board's group in the
 * scene's axes, and the controls that turn the camera about it.
 */
import {
	DirectionalLight,
	Group,
	HemisphereLight,
	PerspectiveCamera,
	Scene as World,
	type Object3D,
} from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { FOV } from './aim';
import { MOVES, type Moves } from './needs';

/**
 * Make the world on a canvas.
 *
 * @param canvas The canvas the controls listen on.
 * @param moves  Whether the controls zoom and pan, the kit's switches (D-1951).
 */
export function world(
	canvas: HTMLCanvasElement,
	moves: Moves = MOVES
): {
	world: World;
	camera: PerspectiveCamera;
	board: Group;
	controls: OrbitControls;
} {
	// No ground of its own: the canvas is clear, and the frame's ground, the builder's, shows through it.
	const made = new World();
	const camera = new PerspectiveCamera( FOV, 1, 10, 20000 );
	// The key light follows the camera, so the side looked at is lit.
	const key = new DirectionalLight( 0xffffff, 1.1 );
	key.position.set( 0.4, 1, 0.6 );
	camera.add( key );
	made.add( new HemisphereLight( 0xffffff, 0x8a8780, 0.7 ), camera );
	// The board in the scene's axes, z up, turned into three's, y up; a trick moves this group.
	const board = new Group();
	board.name = 'board';
	made.add( upright( board ) );
	const controls = new OrbitControls( camera, canvas );
	// A vertical swipe on a phone scrolls the page: the controls take a sideways drag and two fingers.
	canvas.style.touchAction = 'pan-y';
	// The kit's switches (D-1951): without zoom the wheel is the page's and a pinch does nothing; with pan, a right or
	// a Shift drag and two fingers move the board (OrbitControls' own buttons and touches).
	controls.enableZoom = moves.zoom;
	controls.enablePan = moves.pan;
	controls.minDistance = 150;
	controls.maxDistance = 4000;
	return { world: made, camera, board, controls };
}

/**
 * A group in the scene's axes, z up, turned into three's, y up.
 *
 * @param object What is in the scene's axes.
 * @return The group that turns it.
 */
export function upright( object: Object3D ): Group {
	const axes = new Group();
	axes.rotation.x = -Math.PI / 2;
	axes.add( object );
	return axes;
}
