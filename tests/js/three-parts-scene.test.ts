/**
 * The 3D view's parts (M14, #139): each slot's group, and what a group is drawn from.
 */
import { describe, expect, it } from 'vitest';
import { drawnFrom, part } from '../../assets/src/builder/three/parts';
import { COLOURS } from '../../assets/src/builder/three/materials';
import { SLOTS } from '../../assets/src/builder/three/scene';
import { scene } from './support/scene';
import { none } from './support/three-parts';

describe( 'part', () => {
	it( 'makes each slot’s group', () => {
		const full = { ...scene(), risers: { part: 9, thickness: 3175 } };
		for ( const slot of SLOTS ) {
			expect( part( slot, full, none, COLOURS.maple )?.name ).toBe(
				slot
			);
		}
	} );
} );

describe( 'drawnFrom', () => {
	it( 'changes for a part’s own change, and for those it stands on, and no other', () => {
		const before = scene();
		const after = scene();
		after.wheels!.color = '#000000';
		const changed = SLOTS.filter(
			( slot ) => drawnFrom( slot, before ) !== drawnFrom( slot, after )
		);
		expect( changed ).toEqual( [ 'wheels' ] );
		const thicker = scene();
		thicker.deck.thickness = 12000;
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, thicker )
			)
		).toEqual( [ 'deck', 'trucks', 'risers', 'bolts' ] );
		const gripped = { ...scene(), grip: { part: 5, texture: null } };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, gripped )
			)
		).toEqual( [ 'deck' ] );
		const raised = { ...scene(), risers: { part: 9, thickness: 3175 } };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, raised )
			)
		).toEqual( [ 'trucks', 'risers', 'bolts' ] );
		// The bolts' nuts hang under the riser and the baseplate (D-2121): a thicker riser, or no trucks, moves them.
		const deeper = { ...scene(), risers: { part: 9, thickness: 6350 } };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, raised ) !== drawnFrom( slot, deeper )
			)
		).toEqual( [ 'trucks', 'risers', 'bolts' ] );
		// A graphic placed on the underside is the deck's alone: the bolts stand on neither it nor its texture.
		const placed = scene();
		placed.deck.art = { x: 0, y: 0, width: 1, height: 1, turn: 0 };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, placed )
			)
		).toEqual( [ 'deck' ] );
		expect( JSON.parse( drawnFrom( 'bolts', before ) ) ).toEqual( [
			before.bolts,
			{ ...before.deck, texture: null, art: null },
			0,
			true,
		] );
		expect(
			JSON.parse( drawnFrom( 'bolts', { ...scene(), trucks: null } ) ).at(
				-1
			)
		).toBe( false );
		const other = scene();
		other.trucks!.axle = 215000;
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, other )
			)
		).toEqual( [ 'trucks', 'risers' ] );
		const longer = scene();
		longer.bolts!.length = 30000;
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, longer )
			)
		).toEqual( [ 'bolts' ] );
	} );

	it( 'reads a missing slot as empty', () => {
		const bare = { deck: scene().deck };
		const empty = {
			deck: scene().deck,
			trucks: null,
			wheels: null,
			risers: null,
			bolts: null,
			grip: null,
		};
		for ( const slot of SLOTS ) {
			expect( drawnFrom( slot, bare ) ).toBe( drawnFrom( slot, empty ) );
		}
	} );
} );
