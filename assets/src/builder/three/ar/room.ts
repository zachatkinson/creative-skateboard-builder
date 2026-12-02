/**
 * Builds the room a WebXR session draws: the board's export in metres, held out of sight until it is placed, the
 * reticle that shows where the floor is hit, and the room's own lights (D-904, D-906).
 */
import {
	DirectionalLight,
	Group,
	HemisphereLight,
	Mesh,
	MeshBasicMaterial,
	PerspectiveCamera,
	RingGeometry,
	Scene,
	type Object3D,
} from 'three';
import { exportRoot } from './export';

/** What a session draws, and gives back on its end. */
export interface Room {
	scene: Scene;
	camera: PerspectiveCamera;
	/** Where the floor is hit: placed by the hit's whole pose, and shown at each frame that has one. */
	reticle: Mesh< RingGeometry, MeshBasicMaterial >;
	/** What holds the board's export: placed, turned and shown by the session. */
	holder: Group;
	/** Give back the export's copies and the reticle's. */
	dispose: () => void;
}

/**
 * The reticle: a flat ring, facing up, placed by the hit's whole pose. Each frame says whether it shows, before it is
 * drawn.
 */
function ring(): Mesh< RingGeometry, MeshBasicMaterial > {
	const reticle = new Mesh(
		new RingGeometry( 0.1, 0.12, 32 ).rotateX( -Math.PI / 2 ),
		new MeshBasicMaterial()
	);
	reticle.name = 'cbuild-ar-reticle';
	reticle.matrixAutoUpdate = false;
	return reticle;
}

/**
 * The room for the 3D view's board.
 *
 * @param board The 3D view's board.
 */
export function room( board: Object3D ): Room {
	const made = exportRoot( board );
	const holder = new Group();
	holder.visible = false;
	holder.add( made.root );
	const reticle = ring();
	const sun = new DirectionalLight( 0xffffff, 1.5 );
	sun.position.set( 0.5, 2, 1 );
	const scene = new Scene();
	scene.add(
		new HemisphereLight( 0xffffff, 0x666666, 2 ),
		sun,
		reticle,
		holder
	);
	return {
		scene,
		camera: new PerspectiveCamera(),
		reticle,
		holder,
		dispose: () => {
			made.dispose();
			reticle.geometry.dispose();
			reticle.material.dispose();
		},
	};
}
