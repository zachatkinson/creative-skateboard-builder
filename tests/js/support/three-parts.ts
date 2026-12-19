import { Mesh, MeshStandardMaterial, type Group } from 'three';

export const none = { load: () => null };

/**
 * A group's meshes.
 *
 * @param group The group.
 */
export function meshes( group: Group | null ): Mesh[] {
	return ( group?.children ?? [] ).filter(
		( child ): child is Mesh => child instanceof Mesh
	);
}

/**
 * A mesh's material, as the parts make it.
 *
 * @param mesh The mesh.
 */
export function look( mesh: Mesh | undefined ): MeshStandardMaterial {
	return mesh?.material as MeshStandardMaterial;
}
