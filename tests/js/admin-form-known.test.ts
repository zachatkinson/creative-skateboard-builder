/**
 * What a kept view knew (#258, D-2172): a filter that shows some values shows too each value the table opens showing
 * that the view did not know, and nothing else changes.
 */
import { describe, expect, it, vi } from 'vitest';
import type { View } from '@wordpress/dataviews';
import {
	caughtUp,
	knowing,
	remembering,
} from '../../assets/src/admin/form/known';
import { viewOf } from '../../assets/src/admin/form/table';
import type { TableDescription } from '../../assets/src/admin/form/table';

const table = {
	id: 'cbuild-x',
	label: 'X',
	columns: [
		{ id: 'part', label: 'Part', search: true },
		{
			id: 'kind',
			label: 'Kind',
			search: false,
			elements: [
				{ value: 'out', label: 'Out' },
				{ value: 'new', label: 'New' },
			],
			shown: [ 'out', 'new' ],
		},
		{
			id: 'size',
			label: 'Size',
			search: false,
			elements: [ { value: '8', label: 'Eight' } ],
		},
	],
	rows: [],
	perPage: 20,
} as unknown as TableDescription;

const view = ( rest: Record< string, unknown > ) =>
	( { type: 'table', ...rest } ) as unknown as View;

describe( 'a kept view, caught up', () => {
	it( 'leaves a view with no filters as it is, without what it knew', () => {
		expect( caughtUp( table, view( { known: { kind: [] } } ) ) ).toEqual( {
			type: 'table',
		} );
	} );

	it( 'leaves a filter on no column, or on a column with no values, as it is', () => {
		const filters = [
			{ field: 'gone', operator: 'isAny', value: [ 'x' ] },
			{ field: 'part', operator: 'isAny', value: [ 'x' ] },
		];
		expect( caughtUp( table, view( { filters } ) ).filters ).toEqual(
			filters
		);
	} );

	it( 'adds nothing to a column the table opens unfiltered, or that added nothing', () => {
		const filters = [ { field: 'size', operator: 'isAny', value: [] } ];
		expect( caughtUp( table, view( { filters } ) ).filters ).toEqual(
			filters
		);
		const kind = [ { field: 'kind', operator: 'isAny', value: [ 'out' ] } ];
		expect(
			caughtUp( table, view( { filters: kind } ) ).filters,
			'a view kept before 1.9.0 knew each value no column says it added'
		).toEqual( kind );
	} );

	// ALL-F2-1 (D-2415): DataViews' Add filter keeps a filter with no value until one is chosen, and JSON drops the
	// undefined, so a view kept then has a filter on the column with no value at all. Spread, it threw "is not
	// iterable" after the server's table was hidden, and the Catalogue check showed nothing on every load.
	it( 'leaves a filter with no value as it is, since it shows every value', () => {
		const filters = [ { field: 'kind', operator: 'isAny' } ];
		expect( caughtUp( table, view( { filters } ) ).filters ).toEqual(
			filters
		);
	} );

	it( 'opens the default view, and reports why, where a kept view cannot be read', () => {
		const reported = vi.fn();
		vi.stubGlobal( 'reportError', reported );
		const broken = new Error( 'unreadable' );
		const kept = remembering( table, {
			load: () => {
				throw broken;
			},
			save: () => undefined,
		} );
		expect( kept.load() ).toEqual( viewOf( table ) );
		expect( reported ).toHaveBeenCalledWith( broken );
		vi.unstubAllGlobals();
	} );

	it( 'keeps with a view each filtered column’s values, not a column with none', () => {
		expect( knowing( table, view( {} ) ) ).toEqual( {
			type: 'table',
			known: { kind: [ 'out', 'new' ], size: [ '8' ] },
		} );
	} );
} );
