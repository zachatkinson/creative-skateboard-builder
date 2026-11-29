/**
 * Part specs' script as it loads (part-specs-form.ts, D-621): the product's tab mounted at once, the variations
 * watched, and an address handed to the kit, as part-specs.ts hands one, reached in DataForm, brought to the middle of
 * the screen and settled there. The kit's own parts are stood in for; each is tested in its own file.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const seen = vi.hoisted( () => ( {
	mounted: [] as unknown[],
	watched: [] as unknown[][],
	reached: [] as unknown[],
	settled: [] as unknown[][],
	found: null as HTMLElement | null,
} ) );

vi.mock( '../../assets/src/admin/form/draw', () => ( {
	mountAll: ( within: unknown ) => seen.mounted.push( within ),
	watchVariations: ( ...args: unknown[] ) => seen.watched.push( args ),
} ) );
vi.mock( '../../assets/src/admin/form/reach', () => ( {
	reach: async ( server: unknown ) => {
		seen.reached.push( server );
		return seen.found;
	},
} ) );
vi.mock( '../../assets/src/admin/settle', () => ( {
	settle: ( ...args: unknown[] ) => seen.settled.push( args ),
} ) );

beforeEach( () => {
	seen.mounted.length = 0;
	seen.watched.length = 0;
	seen.reached.length = 0;
	seen.settled.length = 0;
	seen.found = null;
	vi.resetModules();
} );

afterEach( () => {
	document.body.innerHTML = '';
} );

/** Loads the script, as the product screen does. */
async function load() {
	return import( '../../assets/src/admin/part-specs-form' );
}

describe( "Part specs' script", () => {
	it( "mounts the product's tab at once, and watches the variations as they open", async () => {
		document.body.innerHTML = '<div id="cbuild_part_specs"></div>';
		const { opened, start } = await load();
		expect( seen.mounted ).toEqual( [
			document.getElementById( 'cbuild_part_specs' ),
		] );
		expect( seen.watched ).toEqual( [ [ document, opened ] ] );
		void start;
	} );

	it( 'mounts no tab where the page has none, and still watches the variations', async () => {
		await load();
		expect( seen.mounted ).toEqual( [] );
		expect( seen.watched ).toHaveLength( 1 );
	} );

	it( "reaches DataForm's control for an address handed to it, and brings it to the middle of the screen", async () => {
		document.body.innerHTML =
			'<input id="cbuild-spec-deck-width"><input id="dataform-1">';
		await load();
		const found = document.getElementById( 'dataform-1' )!;
		const scroll = vi.fn();
		found.scrollIntoView = scroll;
		seen.found = found;
		const server = document.getElementById( 'cbuild-spec-deck-width' )!;
		server.dispatchEvent( new Event( 'cbuild-reach', { bubbles: true } ) );
		// Each test loads the script again, and the page keeps each load's listener: every one answers alike.
		await vi.waitFor( () =>
			expect( seen.settled.length ).toBe( seen.reached.length )
		);
		expect( seen.reached.length ).toBeGreaterThan( 0 );
		expect( seen.reached.every( ( one ) => one === server ) ).toBe( true );
		expect( scroll ).toHaveBeenCalledWith( { block: 'center' } );
		expect( seen.settled[ 0 ] ).toEqual( [ window, found ] );
	} );

	it( 'settles nothing where no control was reached', async () => {
		document.body.innerHTML = '<input id="cbuild-spec-deck-width">';
		await load();
		document
			.getElementById( 'cbuild-spec-deck-width' )!
			.dispatchEvent( new Event( 'cbuild-reach', { bubbles: true } ) );
		await vi.waitFor( () =>
			expect( seen.settled.length ).toBeGreaterThan( 0 )
		);
		expect( seen.settled[ 0 ] ).toEqual( [ window, null ] );
	} );

	it( 'hears no address handed to the page itself', async () => {
		await load();
		document.dispatchEvent( new Event( 'cbuild-reach' ) );
		await Promise.resolve();
		expect( seen.reached ).toEqual( [] );
	} );
} );
