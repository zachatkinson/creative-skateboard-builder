/**
 * One place's move in a list the staff reorder (the 1.13.0 release audit's ADM-20, D-3899): the Build tab's rows and
 * the Mixed pack's wheels move through it, so they swap and tell the form the same way.
 */
import { describe, expect, it } from 'vitest';
import { moveStep } from '../../assets/src/admin/move-step';
import { readFileSync } from 'node:fs';

function list() {
	document.body.innerHTML =
		'<form><ol><li>a</li><li>b</li><li>c</li></ol></form>';
	const parent = document.querySelector< HTMLElement >( 'ol' )!;
	const items = Array.from( parent.children );
	return { parent, items };
}
const order = ( parent: HTMLElement ) =>
	Array.from( parent.children ).map( ( item ) => item.textContent );

describe( 'moveStep', () => {
	it( 'moves an item up or down one place and tells the form', () => {
		const { parent, items } = list();
		let told = 0;
		document
			.querySelector( 'form' )!
			.addEventListener( 'change', () => ( told += 1 ) );
		expect( moveStep( parent, items, 1, true ) ).toBe( items[ 0 ] );
		expect( order( parent ) ).toEqual( [ 'b', 'a', 'c' ] );
		expect( told ).toBe( 1 );
		const again = Array.from( parent.children );
		expect( moveStep( parent, again, 1, false ) ).toBe( again[ 2 ] );
		expect( order( parent ) ).toEqual( [ 'b', 'c', 'a' ] );
		expect( told ).toBe( 2 );
	} );

	it( 'leaves the ends and a place outside the list as they are, untold', () => {
		const { parent, items } = list();
		let told = 0;
		document
			.querySelector( 'form' )!
			.addEventListener( 'change', () => ( told += 1 ) );
		expect( moveStep( parent, items, 0, true ) ).toBeUndefined();
		expect( moveStep( parent, items, 2, false ) ).toBeUndefined();
		expect( moveStep( parent, items, 5, true ) ).toBeUndefined();
		expect( order( parent ) ).toEqual( [ 'a', 'b', 'c' ] );
		expect( told ).toBe( 0 );
	} );

	it( 'is the one swap both lists make', () => {
		for ( const file of [ 'build-rows.ts', 'pack-order.ts' ] ) {
			const code = readFileSync(
				`${ __dirname }/../../assets/src/admin/${ file }`,
				'utf8'
			);
			expect( code ).toContain( 'moveStep(' );
			expect( code ).not.toContain( '.insertBefore(' );
		}
	} );
} );
