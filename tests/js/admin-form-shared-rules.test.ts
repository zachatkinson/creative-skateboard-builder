/**
 * The rules the 1.14.0 audit's ADM-602 to ADM-614 found written more than once in the admin kit, each now said in one
 * place: where a row can move, a list's fixed column, a written control, one kit mounted, the groups a control is
 * folded into, a control's refusal, a field's card and the mount's class names.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { canMove } from '../../assets/src/admin/form/list-actions';
import { FIXED_COLUMN } from '../../assets/src/admin/form/list-columns';
import { sent } from '../../assets/src/admin/form/inputs';
import { tried } from '../../assets/src/admin/form/each-kit';
import { unfold } from '../../assets/src/admin/form/unfold';
import { cardOf, refusal } from '../../assets/src/admin/form/describe';
import type { Description } from '../../assets/src/admin/form/describe';
import { KIT, SERVER, SUMMARY } from '../../assets/src/admin/form/classes';
import { VARIATIONS } from '../../assets/src/admin/media';

afterEach( () => {
	document.body.innerHTML = '';
	vi.restoreAllMocks();
} );

describe( 'where a row can move (ADM-602)', () => {
	it( 'moves within the list and no further', () => {
		const acts = { count: 3 };
		expect( canMove( acts, 0, -1 ) ).toBe( false );
		expect( canMove( acts, 0, 1 ) ).toBe( true );
		expect( canMove( acts, 1, -1 ) ).toBe( true );
		expect( canMove( acts, 2, 1 ) ).toBe( false );
		expect( canMove( acts, 2, -1 ) ).toBe( true );
		expect( canMove( { count: 1 }, 0, 1 ) ).toBe( false );
	} );
} );

describe( "a list's column (ADM-603)", () => {
	it( 'is never sorted, hidden or filtered', () => {
		expect( FIXED_COLUMN ).toEqual( {
			enableSorting: false,
			enableHiding: false,
			filterBy: false,
		} );
	} );
} );

describe( 'a written control (ADM-605)', () => {
	it( 'is turned on and fires one bubbling change', () => {
		document.body.innerHTML =
			'<form><input name="layer" value="" disabled></form>';
		const input = document.querySelector( 'input' )!;
		const heard: boolean[] = [];
		document
			.querySelector( 'form' )!
			.addEventListener( 'change', ( event ) =>
				heard.push( event.bubbles )
			);
		sent( input );
		expect( input.disabled ).toBe( false );
		expect( heard ).toEqual( [ true ] );
	} );
} );

describe( 'one kit mounted (ADM-606)', () => {
	it( 'gives back what gives it back, or null with why reported', () => {
		const kit = document.createElement( 'div' );
		const giveBack = () => undefined;
		expect( tried( kit, () => giveBack ) ).toBe( giveBack );
		const reported = vi
			.spyOn( globalThis, 'reportError' )
			.mockImplementation( () => undefined );
		const broken = new Error( 'no' );
		expect(
			tried( kit, () => {
				throw broken;
			} )
		).toBeNull();
		expect( reported ).toHaveBeenCalledWith( broken );
	} );
} );

describe( 'the groups a control is folded into (ADM-607)', () => {
	it( 'opens each group it sits in, and no other', () => {
		document.body.innerHTML = `<details id="outer"><details id="inner"><input id="found"></details></details><details id="other"></details>`;
		unfold( document.getElementById( 'found' )! );
		const open = Array.from(
			document.querySelectorAll( 'details' ),
			( group ) => [ group.id, group.open ]
		);
		expect( open ).toEqual( [
			[ 'outer', true ],
			[ 'inner', true ],
			[ 'other', false ],
		] );
	} );
} );

describe( "a control's refusal and a field's card (ADM-608, ADM-614)", () => {
	it( 'holds the message as DataForm reads it', () => {
		expect( refusal( 'Too long.' ) ).toEqual( {
			custom: { type: 'invalid', message: 'Too long.' },
		} );
	} );
	it( 'finds the card a field is drawn in, or none', () => {
		const description = {
			cards: [
				{ id: 'first', fields: [ 'a' ] },
				{ id: 'second', fields: [ 'b', 'c' ] },
			],
		} as unknown as Description;
		expect( cardOf( description, 'c' )?.id ).toBe( 'second' );
		expect( cardOf( description, 'z' ) ).toBeUndefined();
	} );
} );

describe( "the mount's class names and the variations' box (ADM-604, ADM-609)", () => {
	it( 'are the ones the server draws', () => {
		expect( [ KIT, SERVER, SUMMARY ] ).toEqual( [
			'.cbuild-form',
			'.cbuild-form__server',
			'.cbuild-form__summary',
		] );
		expect( VARIATIONS ).toBe( 'variable_product_options' );
	} );
} );
