/**
 * The floor's soft shadow under the board (D-2121): a plane on the ground the wheels stand on, in a blob of black that
 * fades to nothing at its edges, baked once in code. It is the world's, not the board's, so a trick lifts the board
 * off it, AR's export leaves it behind (D-904), and it draws over whatever ground the frame shows: on the dark scheme
 * it is a deeper dark. It looks up alone, so from under the board it is not there to see through.
 */
import {
	DataTexture,
	LinearFilter,
	LinearMipmapLinearFilter,
	Mesh,
	MeshBasicMaterial,
	type Object3D,
	PlaneGeometry,
} from 'three';
import { ends, mm } from './shapes';
import type { Scene } from './scene';
import { TRUCK } from './truck';
import { upright } from './world';

/**
 * The shadow's texture's side in pixels, its darkness at the middle, how square its blob is, where its fade starts as
 * a share of the way out, and how much larger than the deck's length and width it lies.
 */
export const FLOOR = {
	pixels: 64,
	dark: 0.5,
	power: 2.6,
	fade: 0.15,
	along: 1.1,
	across: 1.8,
} as const;

/**
 * How dark the shadow is at a point of its plane, from 0 to 1 across each side: darkest at the middle, fading out as
 * a rounded box to nothing at the edge.
 *
 * @param u From -1 to 1 along.
 * @param v From -1 to 1 across.
 */
export function shade( u: number, v: number ): number {
	const out =
		( Math.abs( u ) ** FLOOR.power + Math.abs( v ) ** FLOOR.power ) **
		( 1 / FLOOR.power );
	const t = Math.min(
		Math.max( ( out - FLOOR.fade ) / ( 1 - FLOOR.fade ), 0 ),
		1
	);
	const fall = 1 - t * t * ( 3 - 2 * t );
	return FLOOR.dark * fall;
}

/**
 * The shadow's texture: black, its alpha the shade at each pixel's centre.
 */
export function blob(): DataTexture {
	const side = FLOOR.pixels;
	// A pixel's centre, from -1 to 1 along its row or its column.
	const centre = ( at: number ) => ( ( at + 0.5 ) / side ) * 2 - 1;
	const data = Uint8Array.from( { length: side * side * 4 }, ( _, at ) => {
		const pixel = Math.floor( at / 4 );
		return 3 === at % 4
			? Math.round(
					255 *
						shade(
							centre( pixel % side ),
							centre( Math.floor( pixel / side ) )
						)
				)
			: 0;
	} );
	const made = new DataTexture( data, side, side );
	// Smooth, and mipmapped, so the fade holds at the grazing angle the close-up sees it from.
	made.magFilter = LinearFilter;
	made.minFilter = LinearMipmapLinearFilter;
	made.generateMipmaps = true;
	made.needsUpdate = true;
	return made;
}

/**
 * Where the ground is under a scene, in millimetres on its z: under the lowest wheel, or the trucks' hangers where
 * there are no wheels, or the deck's underside where there is neither.
 *
 * @param scene The scene.
 */
export function ground( scene: Scene ): number {
	const { wheels, trucks } = scene;
	if ( wheels && wheels.places.length > 0 ) {
		return (
			Math.min( ...wheels.places.map( ( place ) => mm( place[ 2 ] ) ) ) -
			mm( wheels.diameter ) / 2
		);
	}
	if ( trucks && trucks.centres.length > 0 ) {
		return (
			Math.min(
				...trucks.centres.map( ( centre ) => mm( centre[ 2 ] ) )
			) - TRUCK.hanger
		);
	}
	return -mm( scene.deck.thickness );
}

/** The floor's shadow in a world: placed under each scene, and given back at the end. */
export interface Floor {
	/** Lay the shadow under a scene's board. */
	place: ( scene: Scene ) => void;
	/** Give back its geometry, material and texture. */
	close: () => void;
}

/**
 * The floor's shadow, added to a world.
 *
 * @param world The world, in three's axes.
 */
export function floor( world: Object3D ): Floor {
	const texture = blob();
	const plane = new PlaneGeometry( 1, 1 );
	const look = new MeshBasicMaterial( {
		color: 0x000000,
		map: texture,
		transparent: true,
		depthWrite: false,
		toneMapped: false,
	} );
	const shadow = new Mesh( plane, look );
	shadow.name = 'floor';
	shadow.visible = false;
	// In the scene's axes, as the board is: the plane faces up its z.
	const axes = upright( shadow );
	world.add( axes );
	return {
		place: ( scene ) => {
			const { nose, tail } = ends( scene.deck );
			shadow.scale.set(
				( nose - tail ) * FLOOR.along,
				mm( scene.deck.width ) * FLOOR.across,
				1
			);
			// Just under the ground, so a wheel's foot is never cut by it.
			shadow.position.set(
				( nose + tail ) / 2,
				0,
				ground( scene ) - 0.5
			);
			shadow.visible = true;
		},
		close: () => {
			world.remove( axes );
			plane.dispose();
			look.dispose();
			texture.dispose();
		},
	};
}
