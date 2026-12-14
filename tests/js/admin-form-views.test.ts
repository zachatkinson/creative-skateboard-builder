/**
 * The admin kit's saved views (D-580): a table's view, kept for each user in core's preferences, which core saves to
 * the user's `persisted_preferences` meta on every admin page. The plugin keeps its own scope, one per screen, and
 * keeps what the user chose: the columns, sort, filters and page size, not the page they were on or what they searched.
 */
import { describe, expect, it, vi } from 'vitest';
import { savedView } from '../../assets/src/admin/form/views';

/** `@wordpress/data` as the page has it, for a view saved with no registry given: what it holds and what it gives. */
const wp = vi.hoisted( () => ( {
	held: {} as Record< string, unknown >,
	actions: undefined as unknown,
	asked: [] as string[],
} ) );

vi.mock( '@wordpress/data', () => ( {
	select: ( store: string ) => {
		wp.asked.push( store );
		return {
			get: ( scope: string, name: string ) =>
				wp.held[ `${ scope } ${ name }` ],
		};
	},
	dispatch: ( store: string ) => {
		wp.asked.push( store );
		return wp.actions;
	},
} ) );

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
		expect(
			savedView(
				'creative-skateboard-builder/check',
				fallback,
				data
			).load()
		).toEqual( fallback );
		expect( data.asked ).toEqual( [ 'core/preferences' ] );
	} );

	// The 1.10.0 audit's ALL-I-10: the scope is the server's, in full (Table::kept()), so the script keeps no copy of
	// the plugin's, which the uninstaller takes out.
	it( "keeps the user's choices in the screen's own scope, as the server names it, without the page or the search", () => {
		const held: Record< string, Record< string, unknown > > = {};
		const view = savedView(
			'creative-skateboard-builder/check',
			fallback,
			registry( held )
		);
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
			'creative-skateboard-builder/check',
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
		expect(
			savedView( 'creative-skateboard-builder/check', third, data ).load()
		).toBe( third );
	} );

	it( "is kept in core's preferences through `@wordpress/data` where no registry is given", () => {
		wp.asked = [];
		wp.held = {
			'creative-skateboard-builder/import view': { perPage: 5 },
		};
		const view = savedView(
			'creative-skateboard-builder/import',
			fallback
		);
		expect( view.load() ).toEqual( { ...fallback, perPage: 5, page: 1 } );
		const calls: unknown[][] = [];
		const actions = {
			set( this: unknown, ...args: unknown[] ) {
				calls.push( [ this, ...args ] );
			},
		};
		wp.actions = actions;
		view.save( { type: 'list', page: 2, search: 'wheel' } );
		expect( calls ).toEqual( [
			[
				actions,
				'creative-skateboard-builder/import',
				'view',
				{ type: 'list' },
			],
		] );
		expect( wp.asked ).toEqual( [
			'core/preferences',
			'core/preferences',
		] );
	} );

	it( 'says so where the store keeps no preference', () => {
		wp.actions = undefined;
		expect( () =>
			savedView( 'creative-skateboard-builder/import', fallback ).save( {
				type: 'list',
			} )
		).toThrow( 'The store core/preferences keeps no preference.' );
		wp.actions = { set: 'not an action' };
		expect( () =>
			savedView( 'creative-skateboard-builder/import', fallback ).save( {
				type: 'list',
			} )
		).toThrow( 'The store core/preferences keeps no preference.' );
	} );
} );
