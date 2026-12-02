/**
 * A USDZ read back for the export's tests (M16, D-904): the files in its zip, the stage's metadata, and every mesh's
 * points carried through the transforms of the Xforms above it, so a test measures the board as Quick Look places it.
 * It reads what three's USDZExporter writes (`USDZExporter.js`): nested `def` blocks, each with one
 * `matrix4d xformOp:transform`, a mesh referring to its geometry's file or holding its points inline.
 */
import { Box3, Matrix4, Vector3 } from 'three';
import { unzipSync, strFromU8 } from 'three/examples/jsm/libs/fflate.module.js';

export interface Read {
	/** Each USD file in the zip, as text. */
	files: Record< string, string >;
	/** Every file in the zip, as bytes. */
	all: Record< string, Uint8Array >;
	/** The stage's `metersPerUnit` and `upAxis`, and its anchoring's two tokens. */
	stage: {
		metersPerUnit: number;
		upAxis: string;
		anchoring: string;
		alignment: string;
	};
	/** Each Xform's world matrix, by its name, in the order written. */
	xforms: Array< { name: string; world: Matrix4 } >;
	/** Each mesh's points in the stage's space, by its path of names from the root, `Root/…/wheels/Object_12`. */
	meshes: Array< { name: string; box: Box3 } >;
	/** The box around every point. */
	bounds: Box3;
}

const numbers = ( text: string ): number[] =>
	( text.match( /-?\d+(?:\.\d+)?(?:e[-+]?\d+)?/gi ) ?? [] ).map( Number );

/**
 * The points written as `point3f[] points = [(x, y, z), …]`.
 *
 * @param text A file's text, or a mesh's block.
 */
function points( text: string ): Vector3[] {
	const list = /point3f\[\] points = \[([^\]]*)\]/.exec( text );
	const flat = numbers( list?.[ 1 ] ?? '' );
	const out: Vector3[] = [];
	for ( let at = 0; at + 2 < flat.length; at += 3 ) {
		out.push( new Vector3( flat[ at ], flat[ at + 1 ], flat[ at + 2 ] ) );
	}
	return out;
}

/**
 * Read a USDZ.
 *
 * @param bytes The file.
 */
export function readUsdz( bytes: ArrayBuffer ): Read {
	const zip = unzipSync( new Uint8Array( bytes ) );
	const files: Record< string, string > = {};
	for ( const [ name, data ] of Object.entries( zip ) ) {
		if ( name.endsWith( '.usda' ) ) {
			files[ name ] = strFromU8( data );
		}
	}
	const model = files[ 'model.usda' ] ?? '';
	const stage = {
		metersPerUnit: Number(
			/metersPerUnit = ([\d.]+)/.exec( model )?.[ 1 ]
		),
		upAxis: /upAxis = "(\w+)"/.exec( model )?.[ 1 ] ?? '',
		anchoring:
			/preliminary:anchoring:type = "(\w+)"/.exec( model )?.[ 1 ] ?? '',
		alignment:
			/preliminary:planeAnchoring:alignment = "(\w+)"/.exec(
				model
			)?.[ 1 ] ?? '',
	};

	// Walk the blocks: a `def` opens a frame at its `{`, its transform sets the frame's world from its parent's, and its
	// reference or inline points are measured once the block's own lines have been read, at its `}`.
	const xforms: Read[ 'xforms' ] = [];
	const meshes: Read[ 'meshes' ] = [];
	const bounds = new Box3();
	type Frame = {
		name: string;
		world: Matrix4;
		geometry: string | null;
		inline: string[];
		isDef: boolean;
	};
	const stack: Frame[] = [
		{
			name: '',
			world: new Matrix4(),
			geometry: null,
			inline: [],
			isDef: false,
		},
	];
	let pending: { name: string; geometry: string | null } | null = null;
	const measure = ( frame: Frame, found: Vector3[] ): void => {
		if ( found.length === 0 ) {
			return;
		}
		const box = new Box3();
		for ( const point of found ) {
			box.expandByPoint( point.clone().applyMatrix4( frame.world ) );
		}
		const path = stack
			.filter( ( one ) => one.isDef )
			.map( ( one ) => one.name )
			.concat( frame.name )
			.join( '/' );
		meshes.push( { name: path, box } );
		bounds.union( box );
	};
	for ( const line of model.split( '\n' ) ) {
		const def = /^\s*def (\w+) "([^"]+)"/.exec( line );
		if ( def ) {
			pending = { name: def[ 2 ] ?? '', geometry: null };
		}
		const reference = /@\.\/(geometries\/[^@]+)@/.exec( line );
		if ( reference && pending ) {
			pending.geometry = reference[ 1 ] ?? null;
		}
		const top = stack[ stack.length - 1 ];
		if ( ! top ) {
			break;
		}
		// A block opens on a line ending in `{`: a def's alone on its line, or a metadata dictionary's after its name.
		if ( /\{\s*$/.test( line ) ) {
			stack.push( {
				name: pending?.name ?? '',
				world: top.world.clone(),
				geometry: pending?.geometry ?? null,
				inline: [],
				isDef: pending !== null && /^\s*\{\s*$/.test( line ),
			} );
			pending = null;
			continue;
		}
		const transform = /matrix4d xformOp:transform = (.*)$/.exec( line );
		if ( transform ) {
			const parent = stack[ stack.length - 2 ]?.world ?? new Matrix4();
			top.world = parent
				.clone()
				.multiply(
					new Matrix4().fromArray( numbers( transform[ 1 ] ?? '' ) )
				);
			xforms.push( { name: top.name, world: top.world } );
			continue;
		}
		if ( /^\s*\}\s*$/.test( line ) ) {
			const frame = stack.pop();
			if ( frame?.isDef ) {
				measure(
					frame,
					frame.geometry
						? points( files[ frame.geometry ] ?? '' )
						: points( frame.inline.join( '\n' ) )
				);
			}
			continue;
		}
		top.inline.push( line );
	}
	return { files, all: zip, stage, xforms, meshes, bounds };
}
