/**
 * The admin kit's saved views (D-580): a table's view, kept for each user in core's preferences, which core saves to
 * the user's `persisted_preferences` meta on every admin page. The plugin keeps its own scope, one per screen, and
 * keeps what the user chose: the columns, sort, filters and page size, not the page they were on or what they searched.
 */
import { describe, expect, it } from 'vitest';
import { savedView } from '../../assets/src/admin/form/views';

type View = {
	type: string;
	page?: number;
	search?: string;
	perPage?: number;
	sort?: { field: string; direction: string };
};

/**
 * A stand-in for `@wordpress/data` holding core's preferences store.
 *
 * @param held What the store holds, by scope and name.
 */
function registry( held: Record< string, Record< string, unknown > > ) {
	const asked: string[] = [];
	return {
		asked,
		select: ( store: string ) => {
			asked.push( store );
			return {
				get: ( scope: string, name: string ) => held[ scope ]?.[ name ],
			};
		},
		dispatch: ( store: string ) => {
			asked.push( store );
			return {
				set: ( scope: string, name: string, value: unknown ) => {
					held[ scope ] = { ...held[ scope ], [ name ]: value };
				},
			};
		},
	};
}

const fallback: View = { type: 'table', page: 1, perPage: 20 };

describe( 'a saved view', () => {
	it( "is the screen's default until the user changes it", () => {
		const data = registry( {} );
		expect( savedView( 'check', fallback, data ).load() ).toEqual(
			fallback
		);
		expect( data.asked ).toEqual( [ 'core/preferences' ] );
	} );

	it( "keeps the user's choices in the screen's own scope, without the page or the search", () => {
		const held: Record< string, Record< string, unknown > > = {};
		const view = savedView( 'check', fallback, registry( held ) );
		view.save( {
			type: 'table',
			page: 4,
			search: 'deck',
			perPage: 50,
			sort: { field: 'kit', direction: 'asc' },
		} );
		expect( held ).toEqual( {
			'creative-skateboard-builder/check': {
				view: {
					type: 'table',
					perPage: 50,
					sort: { field: 'kit', direction: 'asc' },
				},
			},
		} );
		expect( view.load() ).toEqual( {
			type: 'table',
			page: 1,
			perPage: 50,
			sort: { field: 'kit', direction: 'asc' },
		} );
	} );

	it( "takes a saved view of another shape for the screen's default", () => {
		const view = savedView(
			'check',
			fallback,
			registry( {
				'creative-skateboard-builder/check': { view: 'table' },
			} )
		);
		expect( view.load() ).toEqual( fallback );
	} );

	it( 'is the default as it is, its page too, where nothing was kept', () => {
		const third = { ...fallback, page: 3 };
		const data = {
			select: () => ( { get: () => null } ),
			dispatch: () => ( { set: () => {} } ),
		};
		expect( savedView( 'check', third, data ).load() ).toBe( third );
	} );
} );
