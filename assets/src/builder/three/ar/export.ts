/**
 * AR's export (M16): one root for Quick Look and WebXR, made from the 3D view's own board (D-900, D-904).
 *
 * - **The root:** a copy of the board at rest, turned from the scene's z up to three's y up as the stage turns it,
 *   scaled from millimetres to metres, and lifted by its lowest point, the wheels' bottom or the deck's, so that point
 *   is the floor. The 3D view's board, its pose and its materials are left as they are.
 * - **The plies:** their stripes are a `DataTexture`, which the exporter throws on, so the copy draws them on a canvas
 *   and the edge keeps its plies (the options audit's Q9, amending D-905's flat maple).
 * - **A texture not drawn:** a part's map is set only once its image has arrived, as a canvas the view drew itself,
 *   and a graphic another host refuses never arrives (D-592). So every map the copy meets can be exported, and a part
 *   whose texture was asked for and isn't drawn is already in its colour: the export names its slot in `missing`, for
 *   the line beside the button (D-905, D-912).
 * - **The USDZ:** three's `USDZExporter` with Quick Look's options, 2048-pixel textures so the deck's rendition stays
 *   whole, on a horizontal plane.
 */
import {
	Box3,
	CanvasTexture,
	DataTexture,
	Group,
	Mesh,
	type MeshStandardMaterial,
	type Object3D,
} from 'three';
import { USDZExporter } from 'three/examples/jsm/exporters/USDZExporter.js';
import type { Slot } from '../scene';

/** The exporter's options (D-905). */
export const EXPORT = {
	quickLookCompatible: true,
	maxTextureSize: 2048,
	ar: {
		anchoring: { type: 'plane' },
		planeAnchoring: { alignment: 'horizontal' },
	},
} as const;

/**
 * What the export makes: its root, the slots whose texture was asked for and isn't drawn, and a way to give back what
 * it made, once drawn (WebXR, D-1049): its materials and the plies' canvas, never the 3D view's own.
 */
export interface Made {
	root: Group;
	missing: Slot[];
	dispose: () => void;
}

/**
 * A `DataTexture`'s pixels on an offscreen canvas, with its wrapping and its colour space, which the exporter can draw;
 * none where the browser has no `OffscreenCanvas` or gives it no 2D context, and the edge is then in its maple.
 *
 * @param texture The texture.
 */
function canvasCopy( texture: DataTexture ): CanvasTexture | null {
	const { data, width, height } = texture.image as {
		data: Uint8Array;
		width: number;
		height: number;
	};
	// Off the page: drawn only for the exporter, never shown, so no element is made (gate 14).
	const canvas =
		typeof OffscreenCanvas === 'undefined'
			? null
			: new OffscreenCanvas( width, height );
	const context = canvas?.getContext( '2d' ) ?? null;
	if ( ! canvas || ! context ) {
		return null;
	}
	const pixels = context.createImageData( width, height );
	pixels.data.set( data );
	context.putImageData( pixels, 0, 0 );
	const copy = new CanvasTexture( canvas as unknown as HTMLCanvasElement );
	copy.colorSpace = texture.colorSpace;
	copy.wrapS = texture.wrapS;
	copy.flipY = texture.flipY;
	return copy;
}

/**
 * The export's copy of a mesh's material, the plies' stripes on a canvas.
 *
 * @param material The 3D view's material.
 * @param made     What the copy makes, kept to be given back: the material, and the plies' canvas.
 */
function exportable(
	material: MeshStandardMaterial,
	made: { dispose: () => void }[]
): MeshStandardMaterial {
	// Cloned with its userData set aside: three copies userData through JSON, and the part's texture kept there would
	// be drawn to a data URL for nothing.
	const kept = material.userData;
	material.userData = {};
	const copy = material.clone();
	material.userData = kept;
	made.push( copy );
	if ( material.map instanceof DataTexture ) {
		copy.map = canvasCopy( material.map );
		if ( copy.map ) {
			made.push( copy.map );
		}
	}
	return copy;
}

/**
 * The slot a mesh draws: its nearest group that names one (parts.ts).
 *
 * @param object The mesh.
 */
function slotOf( object: Object3D ): Slot {
	let at: Object3D | null = object;
	while ( at && ! at.userData.slot ) {
		at = at.parent;
	}
	return at?.userData.slot as Slot;
}

/**
 * The slots whose texture was asked for and isn't drawn: each such part is in its colour (D-905, D-912).
 *
 * @param board The 3D view's board group.
 */
export function missing( board: Object3D ): Slot[] {
	const found = new Set< Slot >();
	board.traverse( ( object ) => {
		if ( ! ( object instanceof Mesh ) ) {
			return;
		}
		// Every part's mesh has one material (parts.ts).
		const material = object.material as MeshStandardMaterial;
		if ( material.userData.texture && ! material.map ) {
			found.add( slotOf( object ) );
		}
	} );
	return [ ...found ];
}

/**
 * The export's root: the board at rest, in metres, y up, standing on its lowest point.
 *
 * @param board The 3D view's board group, in the scene's axes and millimetres, a group a slot.
 */
export function exportRoot( board: Object3D ): Made {
	const left = missing( board );
	const copy = board.clone( true );
	copy.position.set( 0, 0, 0 );
	copy.rotation.set( 0, 0, 0 );
	const made: { dispose: () => void }[] = [];
	copy.traverse( ( object ) => {
		if ( ! ( object instanceof Mesh ) ) {
			return;
		}
		object.material = exportable(
			object.material as MeshStandardMaterial,
			made
		);
	} );
	// The scene's z up turned into three's y up, as the stage turns it.
	const axes = new Group();
	axes.rotation.x = -Math.PI / 2;
	axes.add( copy );
	const root = new Group();
	root.name = 'cbuild-ar';
	root.scale.setScalar( 0.001 );
	root.add( axes );
	root.position.y = -new Box3().setFromObject( root ).min.y;
	// The exporter writes each object's own matrix as it stands, so the lift must be in it.
	root.updateMatrix();
	return {
		root,
		missing: left,
		dispose: () => {
			for ( const one of made.splice( 0 ) ) {
				one.dispose();
			}
		},
	};
}

/**
 * The USDZ of a root, for Quick Look.
 *
 * @param root The export's root.
 */
export async function usdz( root: Group ): Promise< ArrayBuffer > {
	const bytes = await new USDZExporter().parseAsync( root, EXPORT );
	return bytes.buffer.slice(
		bytes.byteOffset,
		bytes.byteOffset + bytes.byteLength
	) as ArrayBuffer;
}
