/**
 * Each admin screen's script (M15): what it starts as the page loads. The Settings screen mounts the kit's forms, the
 * Catalogue check and the import its tables too, the import follows its progress, and the spec tables mount their
 * list of charts as the kit's table and the header's Add chart. What each start does is tested in its own file; here, only that each screen starts it.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

const started = vi.hoisted( () => [] as string[] );

vi.mock( '../../assets/src/admin/form/draw', () => ( {
	mountAll: () => started.push( 'forms' ),
} ) );
vi.mock( '../../assets/src/admin/form/table-view', () => ( {
	mountTables: () => started.push( 'tables' ),
} ) );
vi.mock( '../../assets/src/admin/progress', () => ( {
	follow: () => started.push( 'progress' ),
} ) );
vi.mock( '../../assets/src/admin/spec-tables-add', () => ( {
	mountAdding: () => started.push( 'adding' ),
} ) );

beforeEach( () => {
	started.splice( 0 );
	vi.resetModules();
} );

describe( "each screen's script", () => {
	it( 'mounts the forms on Settings', async () => {
		await import( '../../assets/src/admin/settings' );
		expect( started ).toEqual( [ 'forms' ] );
	} );

	it( 'mounts the forms and the table on the Catalogue check', async () => {
		await import( '../../assets/src/admin/check' );
		expect( started ).toEqual( [ 'forms', 'tables' ] );
	} );

	it( 'mounts the forms and the tables on the import, and follows its progress', async () => {
		await import( '../../assets/src/admin/import' );
		expect( started ).toEqual( [ 'forms', 'tables', 'progress' ] );
	} );

	// The 1.6.0 audit's S6-1 (D-1826): the list of charts is the kit's table, as every other list.
	it( "mounts the forms, the kit's table of charts and the header's Add chart on the spec tables", async () => {
		await import( '../../assets/src/admin/spec-tables' );
		expect( started ).toEqual( [ 'forms', 'tables', 'adding' ] );
	} );
} );
