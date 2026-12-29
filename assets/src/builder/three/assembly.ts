/**
 * Puts each slot's part on the 3D view's board as the scene asks, swapping only the parts a view changes, and gives back
 * what each part it takes off held (M14, #139).
 */
import {
	Mesh,
	type Group,
	type Material,
	type Object3D,
	type Texture,
} from 'three';
import type { Renderer } from '../picture';
import type { Needs, Staging } from './needs';
import { asked, type Textures } from './materials';
import { drawnFrom, part } from './parts';
import { SLOTS, type Slot } from './scene';

export class Assembly {
	/** Each slot's part as drawn: what it was drawn from, and its group, or null for an empty slot. */
	private readonly drawn = new Map<
		Slot,
		{ from: string; group: Group | null }
	>();

	/**
	 * Assemble parts on a board.
	 *
	 * @param board The board's group.
	 * @param maple The deck's maple.
	 * @param needs Where the parts' textures come from, and whom a texture's arrival is told.
	 * @param stage What the assembly asks of the stage.
	 */
	constructor(
		private readonly board: Group,
		private readonly maple: string,
		private readonly needs: Pick< Needs, 'texture' | 'changed' >,
		private readonly stage: Staging
	) {}

	/**
	 * Put each slot's part on the board where the scene changed it, its old group given back.
	 *
	 * @param scene The scene.
	 * @return Whether any part changed.
	 */
	place(
		scene: NonNullable< Parameters< Renderer[ 'show' ] >[ 0 ] >
	): boolean {
		let changed = false;
		for ( const slot of SLOTS ) {
			const from = drawnFrom( slot, scene );
			const was = this.drawn.get( slot );
			if ( was?.from === from ) {
				continue;
			}
			changed = true;
			if ( was?.group ) {
				this.board.remove( was.group );
				dispose( was.group );
			}
			// An empty slot is noted too, so the next view that leaves it empty changes nothing.
			const group = part( slot, scene, this.textures, this.maple );
			if ( group ) {
				this.board.add( group );
			}
			this.drawn.set( slot, { from, group } );
		}
		return changed;
	}

	// A texture is drawn once it has arrived; until then, and where it fails, the part's colour shows. A loader may say
	// it arrived before it returns the texture, as one holding the image already would: the arrival is kept until the
	// texture is in hand, never read from inside its own callback, where it threw and the view fell to 2D (D-2178's
	// cause, D-2364).
	private readonly textures: Textures = {
		load: ( url, onto, under, laid ) => {
			if ( ! url || this.stage.closed() ) {
				return null;
			}
			let texture: Texture | null = null;
			let early = false;
			// Given back with its part, as when a second pick replaced it within one load (ROT-F-602, D-4134).
			let given = false;
			const put = ( arrived: Texture ): void => {
				// An image that arrives after the view has closed, or after its part was given back, is put on nothing,
				// and tells of no change: AR exports once a pick (D-1852).
				if ( this.stage.closed() || given ) {
					return;
				}
				onto( arrived );
				this.stage.invalidate();
				this.needs.changed?.();
			};
			texture = this.needs.texture(
				url,
				() => {
					if ( texture ) {
						put( texture );
					} else {
						early = true;
					}
				},
				under,
				() => {
					// A refused image changes nothing drawn, but AR's export stops waiting for it (F2, D-1852).
					if ( ! this.stage.closed() && ! given ) {
						this.needs.changed?.();
					}
				},
				...( laid ? [ laid ] : [] )
			);
			texture?.addEventListener( 'dispose', () => {
				given = true;
			} );
			if ( early && texture ) {
				put( texture );
			}
			return texture;
		},
	};

	/**
	 * Each slot's group, by its ID, for a test.
	 */
	groups(): Partial< Record< Slot, string > > {
		const groups: Partial< Record< Slot, string > > = {};
		for ( const [ slot, { group } ] of this.drawn ) {
			if ( group ) {
				groups[ slot ] = group.uuid;
			}
		}
		return groups;
	}

	/**
	 * Give back every part's geometries, materials and textures.
	 */
	close(): void {
		for ( const { group } of this.drawn.values() ) {
			if ( group ) {
				dispose( group );
			}
		}
		this.drawn.clear();
	}
}

/**
 * Give back a group's geometries, materials and textures, each once, however many of its meshes share it.
 *
 * @param root The group.
 */
export function dispose( root: Object3D ): void {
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
			for ( const texture of [ map, asked( one ) ] ) {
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
