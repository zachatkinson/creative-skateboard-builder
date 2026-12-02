/**
 * Gives back what a part's group holds on the GPU: its geometries, materials and textures, each once.
 */
import { Mesh, type Material, type Object3D, type Texture } from 'three';

/**
 * Give back a group's geometries, materials and textures, each once, however many of its meshes share it.
 *
 * @param root The group.
 */
export function release( root: Object3D ): void {
	const given = new Set< { dispose: () => void } >();
	root.traverse( ( node ) => {
		if ( ! ( node instanceof Mesh ) ) {
			return;
		}
		given.add( node.geometry );
		const materials = ( [] as Material[] ).concat( node.material );
		for ( const one of materials ) {
			given.add( one );
			const map = ( one as Material & { map?: Texture | null } ).map;
			// A texture whose image has not arrived waits on its material, not as its map (F1).
			const waiting = one.userData.texture as Texture | null | undefined;
			for ( const texture of [ map, waiting ] ) {
				if ( texture ) {
					given.add( texture );
				}
			}
		}
	} );
	for ( const one of given ) {
		one.dispose();
	}
}
