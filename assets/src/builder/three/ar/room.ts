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
	/** Give back the export's copies and the reticle's, its edge's too. */
	dispose: () => void;
}

/** The reticle's white ring, and the dark ring round it, in metres from its middle. */
const RETICLE = { inner: 0.1, outer: 0.12, edge: 0.135 } as const;

/**
 * A flat ring, facing up.
 *
 * @param inner  Its inner radius.
 * @param outer  Its outer radius.
 * @param colour Its colour.
 */
function flatRing(
	inner: number,
	outer: number,
	colour: number
): Mesh< RingGeometry, MeshBasicMaterial > {
	return new Mesh(
		new RingGeometry( inner, outer, 32 ).rotateX( -Math.PI / 2 ),
		new MeshBasicMaterial( { color: colour } )
	);
}

/**
 * The reticle: a flat white ring, facing up, placed by the hit's whole pose, edged by a dark ring, so one of the two
 * shows on a pale floor or a dark one (WCAG 1.4.11; F1-15, D-3933). The edge is its child, so the pose and whether it
 * shows carry over. Each frame says whether it shows, before it is drawn.
 */
function ring(): Mesh< RingGeometry, MeshBasicMaterial > {
	const reticle = flatRing( RETICLE.inner, RETICLE.outer, 0xffffff );
	reticle.name = 'cbuild-ar-reticle';
	reticle.matrixAutoUpdate = false;
	const edge = flatRing( RETICLE.outer, RETICLE.edge, 0x1a1a1a );
	edge.name = 'cbuild-ar-reticle-edge';
	reticle.add( edge );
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
			for ( const one of [ reticle, ...reticle.children ] ) {
				const { geometry, material } = one as typeof reticle;
				geometry.dispose();
				material.dispose();
			}
		},
	};
}
