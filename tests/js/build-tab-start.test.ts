/**
 * The Build tab's script (spec: Admin, The kit's Build tab): what it does as the page loads it.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { kits } from './support/build-tab-kit';
import { type Query } from '../../assets/src/admin/build-rows';
import { start } from '../../assets/src/admin/build-tab';
import {
	cleanScreen,
	disabled,
	focus,
	order,
	press,
	screen,
} from './support/build-tab';

vi.mock(
	'../../assets/src/admin/form/draw',
	async () => ( await import( './support/build-tab-kit' ) ).draw
);

cleanScreen();

describe( 'start', () => {
	function win( hash: string, more: object = {} ) {
		const heard: Record< string, () => void > = {};
		return {
			heard,
			window: {
				document,
				location: { hash },
				addEventListener: ( event: string, run: () => void ) => {
					heard[ event ] = run;
				},
				innerHeight: 600,
				...more,
			} as unknown as Window & { jQuery?: Query },
		};
	}

	it( "waits for jQuery's ready, then makes the rows move, opens what the address names, and speaks through wp.a11y", () => {
		screen();
		const ready: Array< () => void > = [];
		const sortable = vi.fn();
		const speak = vi.fn();
		const jQuery = ( ( target: Element | ( () => void ) ) => {
			if ( typeof target === 'function' ) {
				ready.push( target );
				return undefined;
			}
			return { sortable };
		} ) as Query;
		const { window: view, heard } = win( '#cbuild-kit-slots-1-units', {
			jQuery,
			wp: { a11y: { speak } },
		} );

		start( view );
		expect( focus()?.id ).not.toBe( 'cbuild-kit-slots-1-units' );
		ready[ 0 ]?.();
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-1-units' );
		expect( sortable ).toHaveBeenCalledTimes( 1 );

		press( 1, 'down' ).click();
		expect( speak ).toHaveBeenCalledWith( 'Trucks is now slot 3 of 3.' );

		view.location.hash = '#cbuild-kit-slots-0-label';
		heard.hashchange?.();
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-0-label' );
	} );

	it( 'runs at once without jQuery on a page that is loaded, and speaks nothing without wp.a11y', () => {
		screen();
		const { window: view } = win( '#cbuild-kit-slots-2-label' );
		start( view );
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-2-label' );
		press( 2, 'up' ).click();
		expect( order() ).toEqual( [ 'Deck', 'Wheels', 'Trucks' ] );
	} );

	// M17's cohesion review, C-102: the headings are build-headings.ts's, started beside the rows.
	it( "writes a slot's heading as its label is typed", () => {
		screen();
		start( win( '' ).window );
		const label = document.getElementById(
			'cbuild-kit-slots-1-label'
		) as HTMLInputElement;
		label.value = 'Hangers';
		label.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect(
			document.querySelector(
				'#cbuild-kit-slots-1 .cbuild-kit-slot__name'
			)?.textContent
		).toBe( 'Hangers' );
	} );

	it( 'speaks nothing where wp is loaded without a11y', () => {
		screen();
		const { window: view } = win( '', { wp: {} } );
		expect( () => start( view ) ).not.toThrow();
		press( 2, 'up' ).click();
		expect( order() ).toEqual( [ 'Deck', 'Wheels', 'Trucks' ] );
	} );

	it( 'waits for the page where it is still loading', () => {
		screen();
		const heard: Record< string, () => void > = {};
		const doc = {
			readyState: 'loading',
			addEventListener: ( event: string, run: () => void ) => {
				heard[ event ] = run;
			},
			querySelectorAll: () => [],
			getElementById: () => null,
		};
		const { window: view } = win( '', { document: doc } );
		start( view );
		expect( Object.keys( heard ) ).toEqual( [ 'DOMContentLoaded' ] );
		expect( () => heard.DOMContentLoaded?.() ).not.toThrow();
	} );
} );

describe( 'the script, when the page loads it', () => {
	afterEach( () => {
		window.location.hash = '';
	} );

	it( 'starts itself on the window', async () => {
		screen();
		window.location.hash = '#cbuild-kit-slots-2-label';
		vi.resetModules();
		const before = kits.mounted;
		await import( '../../assets/src/admin/build-tab' );
		expect( kits.mounted, 'the admin kit first' ).toBe( before + 1 );
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-2-label' );
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-0:up',
			'cbuild-kit-slots-2:down',
		] );
	} );
} );

// The Width guide section as the tab prints it (1.2.0, #114): every row the list takes, those past what is kept and
// one empty one waiting hidden, and the buttons hidden until the script shows them.
