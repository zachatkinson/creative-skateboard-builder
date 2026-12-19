/**
 * The Build tab's script (spec: Admin, The kit's Build tab): the searches the tab's fields hold.
 */
import { describe, expect, it, vi } from 'vitest';
import { type Query } from '../../assets/src/admin/build-rows';
import { searches } from '../../assets/src/admin/build-searches';
import { start } from '../../assets/src/admin/build-tab';
import { cleanScreen } from './support/build-tab';

vi.mock(
	'../../assets/src/admin/form/draw',
	async () => ( await import( './support/build-tab-kit' ) ).draw
);

cleanScreen();

describe( 'searches', () => {
	// WooCommerce's searches as selectWoo draws them: the select hidden, and its box after it.
	function drawn( id: string, multiple: boolean, labelled = true, box = '' ) {
		const label = labelled
			? `<label for="${ id }" id="${ id }-label">Label of ${ id }</label>`
			: `<label for="${ id }">Label of ${ id }</label>`;
		const inner = multiple
			? '<span class="select2-selection select2-selection--multiple" aria-haspopup="true" aria-expanded="false"><ul class="select2-selection__rendered"><li class="select2-search"><input class="select2-search__field" role="textbox"></li></ul></span>'
			: `<span class="select2-selection select2-selection--single" role="combobox" aria-labelledby="select2-${ id }-container"><span class="select2-selection__rendered" id="select2-${ id }-container" role="textbox">None</span></span>`;
		return `${ label }<select id="${ id }" class="select2-hidden-accessible"${
			multiple ? ' multiple' : ''
		}></select><span class="select2-container">${ box || inner }</span>`;
	}
	const box = ( id: string ) =>
		document.querySelector(
			`#${ id } + .select2-container .select2-selection`
		);
	const search = ( id: string ) =>
		document.querySelector(
			`#${ id } + .select2-container .select2-search__field`
		);
	const value = ( id: string ) =>
		document.querySelector(
			`#${ id } + .select2-container .select2-selection__rendered`
		);

	it( 'names a search for one part by its label, then the part, on the box and on the value inside it', () => {
		document.body.innerHTML = `<div id="cbuild_build">${ drawn(
			'one',
			false
		) }</div>`;
		searches( document );
		expect( box( 'one' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'one-label select2-one-container'
		);
		expect( box( 'one' )?.getAttribute( 'role' ) ).toBe( 'combobox' );
		expect( value( 'one' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'one-label'
		);
	} );

	it( 'names a search for several, and its search box, by its label, and makes its box a group', () => {
		document.body.innerHTML = `<div id="cbuild_build">${ drawn(
			'several',
			true
		) }</div>`;
		searches( document );
		expect( box( 'several' )?.getAttribute( 'role' ) ).toBe( 'group' );
		expect( box( 'several' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'several-label'
		);
		expect( search( 'several' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'several-label'
		);
	} );

	it( 'names a box with no value or search inside it by its label alone', () => {
		document.body.innerHTML = `<div id="cbuild_build">${ drawn(
			'bare',
			false,
			true,
			'<span class="select2-selection"></span>'
		) }${ drawn(
			'empty',
			true,
			true,
			'<span class="select2-selection"></span>'
		) }</div>`;
		searches( document );
		expect( box( 'bare' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'bare-label'
		);
		expect( box( 'empty' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'empty-label'
		);
	} );

	it( 'leaves alone a search with no label of its own, one not drawn yet, and one outside the tab', () => {
		document.body.innerHTML = `<div id="cbuild_build">${ drawn(
			'unlabelled',
			false,
			false
		) }<label for="plain" id="plain-label">Plain</label><select id="plain"></select><span class="select2-container"><span class="select2-selection"></span></span><label for="alone" id="alone-label">Alone</label><select id="alone" class="select2-hidden-accessible"></select></div>${ drawn(
			'elsewhere',
			true
		) }`;
		expect( () => searches( document ) ).not.toThrow();
		expect( box( 'unlabelled' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'select2-unlabelled-container'
		);
		expect( box( 'plain' )?.hasAttribute( 'aria-labelledby' ) ).toBe(
			false
		);
		expect( box( 'elsewhere' )?.hasAttribute( 'role' ) ).toBe( false );
		expect( search( 'elsewhere' )?.hasAttribute( 'aria-labelledby' ) ).toBe(
			false
		);
	} );

	// The 1.8.0 release audit's UX-1 (D-2059): the Part specs panel's Mixed pack search was named by nothing, as only
	// the Build tab's were named.
	it( "names the searches of the panel it is given, and leaves the Build tab's to its own call", () => {
		document.body.innerHTML = `<div id="cbuild_part_specs">${ drawn(
			'pack',
			true
		) }</div><div id="cbuild_build">${ drawn( 'slot', true ) }</div>`;
		searches( document, 'cbuild_part_specs' );
		expect( box( 'pack' )?.getAttribute( 'role' ) ).toBe( 'group' );
		expect( box( 'pack' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'pack-label'
		);
		expect( search( 'pack' )?.getAttribute( 'aria-labelledby' ) ).toBe(
			'pack-label'
		);
		expect( box( 'slot' )?.hasAttribute( 'role' ) ).toBe( false );
	} );

	it( 'is run once the page is ready, after WooCommerce has drawn its searches', () => {
		document.body.innerHTML = `<div id="cbuild_build">${ drawn(
			'ready',
			true
		) }</div>`;
		const ready: Array< () => void > = [];
		const jQuery = ( ( target: Element | ( () => void ) ) => {
			if ( typeof target === 'function' ) {
				ready.push( target );
			}
			return {};
		} ) as Query;
		start( {
			document,
			location: { hash: '' },
			addEventListener: () => undefined,
			jQuery,
		} as unknown as Window & { jQuery?: Query } );
		expect( box( 'ready' )?.hasAttribute( 'role' ) ).toBe( false );
		ready[ 0 ]?.();
		expect( box( 'ready' )?.getAttribute( 'role' ) ).toBe( 'group' );
	} );
} );
