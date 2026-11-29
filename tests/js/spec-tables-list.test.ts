/**
 * The list of makers' charts on the admin kit (D-641): the description the server prints beside its table, Delete
 * sending the server's own form with the chart's ID, and Add a chart moving to the maker's name.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
	chartsOf,
	remove,
	toName,
	type Chart,
} from '../../assets/src/admin/spec-tables-list';

const chart: Chart = {
	id: 42,
	name: 'Independent',
	sizes: 11,
	parts: 12,
	read_on: '2026-11-10',
	url: '/wp-admin/admin.php?page=cbuild&table=42',
	delete: '/wp-admin/admin.php?page=cbuild&table=42&delete=1',
	question: 'Delete the chart Independent?',
	lose: '12 parts take figures from this chart and will lose them.',
};

function list( json: string ): HTMLElement {
	document.body.innerHTML = `<div class="cbuild-charts"><script type="application/json" class="cbuild-charts__description">${ json }</script><div class="cbuild-charts__server"></div><form class="cbuild-charts__delete" hidden><input type="hidden" name="_wpnonce" value="abc"><input type="hidden" name="cbuild_action" value="delete"><input type="hidden" name="cbuild_table" value=""></form></div>`;
	return document.querySelector( '.cbuild-charts' ) as HTMLElement;
}

afterEach( () => {
	document.body.innerHTML = '';
} );

describe( 'the list of charts', () => {
	it( 'reads the description the server printed beside its table', () => {
		const words = { maker: 'Maker' };
		expect(
			chartsOf( list( JSON.stringify( { charts: [ chart ], words } ) ) )
		).toEqual( { charts: [ chart ], words } );
	} );

	it( "leaves the server's table as it is where the description can't be read", () => {
		expect( () => chartsOf( list( '{not json' ) ) ).toThrow(
			'no description the script can read'
		);
	} );

	it( "sends the server's own delete form for the chart, with its nonce", () => {
		const form = list( '{}' ).querySelector( 'form' ) as HTMLFormElement;
		const submit = vi.fn();
		remove( form, chart, submit );
		expect( submit ).toHaveBeenCalledWith( form );
		expect( new FormData( form ).get( 'cbuild_table' ) ).toBe( '42' );
		expect( new FormData( form ).get( '_wpnonce' ) ).toBe( 'abc' );
	} );

	it( 'sends nothing from a form with no place for the chart', () => {
		document.body.innerHTML = '<form></form>';
		const submit = vi.fn();
		remove(
			document.querySelector( 'form' ) as HTMLFormElement,
			chart,
			submit
		);
		expect( submit ).not.toHaveBeenCalled();
	} );

	it( "moves to the maker's name, the server's own where the kit is not mounted", async () => {
		document.body.innerHTML =
			'<button>Add a chart</button><input id="cbuild-name" name="cbuild_name">';
		await toName();
		const name = document.getElementById( 'cbuild-name' ) as HTMLElement;
		expect( name.ownerDocument.activeElement ).toBe( name );
		document.body.innerHTML = '';
		await expect( toName() ).resolves.toBeUndefined();
	} );
} );
