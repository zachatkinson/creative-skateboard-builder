/**
 * Puts each slot's part on the 3D view's board as the scene asks, swapping only the parts a view changes, and gives back
 * what each part it takes off held (M14, #139).
 */
import type { Group } from 'three';
import type { Renderer } from '../picture';
import { dispose } from './dispose';
import type { Needs } from './needs';
import { drawnFrom, part, type Textures } from './parts';
import { SLOTS, type Slot } from './scene';

/** What the assembly asks of the stage. */
export interface Assembled {
	/** Whether the stage has closed. */
	closed: () => boolean;
	/** Ask for a frame. */
	invalidate: () => void;
}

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
		private readonly stage: Assembled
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

	// A texture is drawn once it has arrived; until then, and where it fails, the part's colour shows.
	private readonly textures: Textures = {
		load: ( url, use, under ) => {
			if ( ! url || this.stage.closed() ) {
				return null;
			}
			const texture = this.needs.texture(
				url,
				() => {
					// An image that arrives after the view has closed is put on nothing.
					if ( this.stage.closed() || ! texture ) {
						return;
					}
					use( texture );
					this.stage.invalidate();
					this.needs.changed?.();
				},
				under
			);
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
