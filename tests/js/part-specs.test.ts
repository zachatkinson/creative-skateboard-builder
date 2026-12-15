import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { REACH } from '../../assets/src/admin/reach-event';
import { layers, type Chosen, type Media } from '../../assets/src/admin/media';
import {
	field,
	named,
	open,
	type Query,
} from '../../assets/src/admin/part-link';
import { kit, opens } from '../../assets/src/admin/part-kit';
import { start } from '../../assets/src/admin/part-specs';
import type { PackQuery } from '../../assets/src/admin/pack-order';
import { settle } from '../../assets/src/admin/settle';
import { enable, groups } from '../../assets/src/admin/spec-groups';

/**
 * The product screen's script (D-083, D-086): the Catalogue check's links open the tab or the variation they name.
 * jQuery here is a double with the two things the script asks of it; the browser tests run the real one
 * (tests/e2e/check.spec.ts, tests/e2e/part-specs.spec.ts).
 */

interface Heard {
	element: Element;
	event: string;
	run: () => void;
}

interface Promised {
	element: Element;
	finish: () => void;
}

function jQuery() {
	const heard: Heard[] = [];
	const promised: Promised[] = [];
	const ready: Array< () => void > = [];
	const $ = ( ( target: Element | ( () => void ) ) => {
		if ( typeof target === 'function' ) {
			ready.push( target );
			return undefined;
		}
		return {
			one: ( event: string, run: () => void ) =>
				heard.push( { element: target, event, run } ),
			// The Mixed pack's order listens with it (pack-order.ts); part-link.ts never does.
			on: () => undefined,
			promise: () => ( {
				done: ( finish: () => void ) =>
					promised.push( { element: target, finish } ),
			} ),
		};
	} ) as Query & PackQuery;
	return { $, heard, promised, ready };
}

// A variation's row as WooCommerce prints it, with the plugin's fields inside unless left out.
function variation(
	id: number,
	closed: boolean,
	fields = true,
	content = true
) {
	const inner = `${
		fields
			? `<div class="cbuild-part-specs"><input type="hidden" value="x"><details><summary id="first-${ id }">Deck</summary><input id="field-${ id }"></details></div>`
			: ''
	}<input type="hidden" class="variable_post_id" value="${ id }">`;
	return `<div class="woocommerce_variation wc-metabox${
		closed ? ' closed' : ''
	}" id="row-${ id }">
		<h3>#${ id }</h3>
		${ content ? `<div class="wc-metabox-content">${ inner }</div>` : inner }
	</div>`;
}

function screen( rows = '', box = true ) {
	document.body.innerHTML = `
		<ul class="wc-tabs">
			<li><a href="#general_product_data">General</a></li>
			<li><a href="#cbuild_part_specs">Part specs</a></li>
			<li><a href="#variable_product_options">Variations</a></li>
		</ul>
		<div ${ box ? 'id="woocommerce-product-data"' : '' }>
			<div id="cbuild_part_specs"><input type="hidden" value="x"><input id="panel-first"><select id="panel-second"></select><details id="group"><summary>Deck</summary><input id="cbuild-spec-deck-width"></details><select id="cbuild-spec-chart"></select></div>
			<div id="variable_product_options">${ rows }</div>
		</div>`;
}

// Every click on the page, by what was clicked.
function clicks(): string[] {
	const seen: string[] = [];
	document.body.addEventListener( 'click', ( event ) => {
		const target = event.target as HTMLElement;
		seen.push( target.getAttribute( 'href' ) ?? target.tagName );
	} );
	return seen;
}

// Where focus is, asked of the page the fixture drew.
function focus(): Element | null {
	return document.body.ownerDocument.activeElement;
}

const scrolled: Array< [ Element, unknown ] > = [];

beforeEach( () => {
	scrolled.length = 0;
	Element.prototype.scrollIntoView = function ( how?: unknown ) {
		scrolled.push( [ this, how ] );
	};
} );

describe( 'what an address names', () => {
	it( 'is the panel, a variation by its ID, or nothing of ours', () => {
		expect( named( '#cbuild_part_specs' ) ).toBe( 'panel' );
		expect( named( '#cbuild_variation_412' ) ).toBe( '412' );
		expect( named( '#cbuild_variation_0' ) ).toBe( '0' );
		for ( const hash of [
			'',
			'#',
			'#general_product_data',
			'cbuild_part_specs',
			'#cbuild_part_specs_more',
			'#cbuild_variation_',
			'#cbuild_variation_12x',
			'#cbuild_variation_x12',
			'x#cbuild_variation_12',
			'#cbuild_variation_12 ',
		] ) {
			expect( [ hash, named( hash ) ] ).toEqual( [ hash, null ] );
		}
	} );
} );

describe( 'a field of the panel', () => {
	// Issue #19: a value that was not saved is named in a notice, and the notice is a link to its field.
	it( "is named by its ID, and a variation's field or anything else is not", () => {
		expect( field( '#cbuild-spec-deck-width' ) ).toBe(
			'cbuild-spec-deck-width'
		);
		expect( field( '#cbuild-spec-chart' ) ).toBe( 'cbuild-spec-chart' );
		for ( const hash of [
			'',
			'#cbuild-spec-',
			'#cbuild-spec-3-deck-width',
			'#cbuild-spec-deck_width',
			'#cbuild-spec-deck-',
			'#cbuild-spec--deck',
			'cbuild-spec-chart',
			'#cbuild-spec-chart ',
			'x#cbuild-spec-chart',
			'#cbuild_part_specs',
		] ) {
			expect( [ hash, field( hash ) ] ).toEqual( [ hash, null ] );
		}
	} );

	it( 'has its tab and its group opened, and is scrolled and moved to', () => {
		screen();
		const seen = clicks();
		const { $, heard } = jQuery();
		const own = document.getElementById(
			'cbuild-spec-deck-width'
		) as HTMLElement;
		const focused: unknown[] = [];
		const native = own.focus.bind( own );
		own.focus = ( how?: FocusOptions ) => {
			focused.push( how );
			native( how );
		};
		open( document, '#cbuild-spec-deck-width', $ );
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
		expect( document.getElementById( 'group' ) ).toHaveProperty(
			'open',
			true
		);
		expect( scrolled ).toEqual( [ [ own, { block: 'center' } ] ] );
		expect( focus() ).toBe( own );
		expect( focused ).toEqual( [ { preventScroll: true } ] );
		expect( heard ).toEqual( [] );
	} );

	it( 'in no group is moved to all the same', () => {
		screen();
		const { $ } = jQuery();
		open( document, '#cbuild-spec-chart', $ );
		expect( focus()?.id ).toBe( 'cbuild-spec-chart' );
		expect( document.getElementById( 'group' ) ).toHaveProperty(
			'open',
			false
		);
	} );

	// The M15 walkthrough's #5 (D-791): the Catalogue check links a spec the part's kind may not have; the link still
	// lands on the part's specs.
	it( 'that the screen does not have opens the panel', () => {
		screen();
		const seen = clicks();
		const { $, heard } = jQuery();
		open( document, '#cbuild-spec-wheelbase', $ );
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
		expect( scrolled ).toEqual( [
			[
				document.getElementById( 'cbuild_part_specs' ),
				{ block: 'start' },
			],
		] );
		expect( focus()?.id ).toBe( 'panel-first' );
		expect( heard ).toEqual( [] );
	} );
} );

// The M15 walkthrough's #5 (D-791): a part a preset names sold out is put right on its stock.
describe( "the part's stock", () => {
	function inventory( fields: string ) {
		screen();
		document
			.querySelector( 'ul.wc-tabs' )
			?.insertAdjacentHTML(
				'beforeend',
				'<li><a href="#inventory_product_data">Inventory</a></li>'
			);
		document
			.getElementById( 'woocommerce-product-data' )
			?.insertAdjacentHTML(
				'beforeend',
				`<div id="inventory_product_data"><input id="_sku">${ fields }</div>`
			);
	}

	it( 'opens the Inventory tab and moves to the quantity where the stock is managed', () => {
		inventory(
			'<input type="checkbox" id="_manage_stock"><div class="stock_fields"><input id="_stock"></div><p><input type="radio" name="_stock_status" id="_stock_status_instock"></p>'
		);
		const seen = clicks();
		const { $, heard } = jQuery();
		open( document, '#cbuild_stock', $ );
		expect( seen ).toEqual( [ '#inventory_product_data' ] );
		expect( focus()?.id ).toBe( '_stock' );
		expect( scrolled ).toEqual( [
			[ document.getElementById( '_stock' ), { block: 'center' } ],
		] );
		expect( heard ).toEqual( [] );
	} );

	it( 'moves to the status where the quantity is hidden, by its wrapper or itself', () => {
		inventory(
			'<input type="checkbox" id="_manage_stock"><div class="stock_fields" style="display: none"><input id="_stock"></div><p><input type="radio" name="_stock_status" id="_stock_status_instock"></p>'
		);
		const { $ } = jQuery();
		open( document, '#cbuild_stock', $ );
		expect( focus()?.id ).toBe( '_stock_status_instock' );
		inventory(
			'<input type="checkbox" id="_manage_stock"><input id="_stock" hidden><select name="_stock_status" id="_stock_status"></select>'
		);
		open( document, '#cbuild_stock', $ );
		expect( focus()?.id ).toBe( '_stock_status' );
	} );

	it( 'moves to whether it is managed where neither shows, and to the tab where nothing does', () => {
		inventory(
			'<input type="checkbox" id="_manage_stock"><p style="display: none"><input name="_stock_status" id="_stock_status"></p>'
		);
		const { $ } = jQuery();
		open( document, '#cbuild_stock', $ );
		expect( focus()?.id ).toBe( '_manage_stock' );
		inventory( '' );
		const panel = document.getElementById(
			'inventory_product_data'
		) as HTMLElement;
		panel.tabIndex = -1;
		open( document, '#cbuild_stock', $ );
		expect( focus() ).toBe( panel );
	} );

	// The 1.10.0 audit's ALL-I-13: a screen with no Inventory panel, as a product type that hides it, is left as it is.
	it( 'leaves the screen as it is where it has no Inventory panel', () => {
		screen();
		const { $ } = jQuery();
		const before = focus();
		expect( () => open( document, '#cbuild_stock', $ ) ).not.toThrow();
		expect( focus() ).toBe( before );
	} );

	it( 'is not a field of the panel, a variation or the panel', () => {
		expect( field( '#cbuild_stock' ) ).toBeNull();
		expect( named( '#cbuild_stock' ) ).toBeNull();
	} );
} );

describe( 'the Part specs tab', () => {
	it( 'is opened and scrolled to when the address names it', () => {
		screen();
		const seen = clicks();
		const { $, heard } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
		expect( scrolled ).toEqual( [
			[
				document.getElementById( 'cbuild_part_specs' ),
				{ block: 'start' },
			],
		] );
		expect( heard ).toEqual( [] );
	} );

	it( 'is left alone by an address that names nothing of ours', () => {
		screen( variation( 7, true ) );
		const seen = clicks();
		const { $, heard } = jQuery();
		open( document, '#general_product_data', $ );
		open( document, '', $ );
		expect( seen ).toEqual( [] );
		expect( scrolled ).toEqual( [] );
		expect( heard ).toEqual( [] );
	} );

	it( 'is not an error on a screen without the tab', () => {
		document.body.innerHTML = '';
		const { $ } = jQuery();
		expect( () => open( document, '#cbuild_part_specs', $ ) ).not.toThrow();
		expect( scrolled ).toEqual( [] );
	} );
} );

describe( 'a variation', () => {
	it( 'has the Variations tab opened, and waits for WooCommerce to load its rows', () => {
		screen( variation( 7, true ) );
		const seen = clicks();
		const { $, heard } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		expect( seen ).toEqual( [ '#variable_product_options' ] );
		expect( heard ).toHaveLength( 1 );
		expect( heard[ 0 ]?.element ).toBe(
			document.getElementById( 'woocommerce-product-data' )
		);
		expect( heard[ 0 ]?.event ).toBe( 'woocommerce_variations_loaded' );
		// Nothing is opened or scrolled to until the rows are there.
		expect( scrolled ).toEqual( [] );
	} );

	it( 'is opened when closed, and scrolled to once its row has finished opening', () => {
		screen(
			variation( 6, true ) + variation( 7, true ) + variation( 77, true )
		);
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		const seen = clicks();
		heard[ 0 ]?.run();
		expect( seen ).toEqual( [ 'H3' ] );
		const row = document.getElementById( 'row-7' ) as HTMLElement;
		expect( promised ).toHaveLength( 1 );
		expect( promised[ 0 ]?.element ).toBe(
			row.querySelector( '.wc-metabox-content' )
		);
		expect( scrolled ).toEqual( [] );
		promised[ 0 ]?.finish();
		expect( scrolled ).toEqual( [
			[ row.querySelector( '.cbuild-part-specs' ), { block: 'start' } ],
		] );
	} );

	it( 'with no heading to click is still scrolled to', () => {
		screen( variation( 7, true ) );
		document.querySelector( '#row-7 h3' )?.remove();
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		expect( () => heard[ 0 ]?.run() ).not.toThrow();
		promised[ 0 ]?.finish();
		expect( scrolled ).toHaveLength( 1 );
	} );

	it( 'is not clicked shut when it is already open', () => {
		screen( variation( 7, false ) );
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		const seen = clicks();
		heard[ 0 ]?.run();
		expect( seen ).toEqual( [] );
		promised[ 0 ]?.finish();
		expect( scrolled ).toHaveLength( 1 );
	} );

	it( "is scrolled to by its row when it has none of the plugin's fields", () => {
		screen( variation( 7, true, false ) );
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		heard[ 0 ]?.run();
		promised[ 0 ]?.finish();
		expect( scrolled ).toEqual( [
			[ document.getElementById( 'row-7' ), { block: 'start' } ],
		] );
	} );

	it( 'is scrolled to at once when its row has nothing that opens', () => {
		screen( variation( 7, false, true, false ) );
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		heard[ 0 ]?.run();
		expect( promised ).toEqual( [] );
		expect( scrolled ).toEqual( [
			[
				document.querySelector( '#row-7 .cbuild-part-specs' ),
				{ block: 'start' },
			],
		] );
	} );

	it( 'on a later page is left to WooCommerce: nothing is opened or scrolled to', () => {
		screen( variation( 6, true ) + variation( 77, true ) );
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		const seen = clicks();
		heard[ 0 ]?.run();
		expect( seen ).toEqual( [] );
		expect( promised ).toEqual( [] );
		expect( scrolled ).toEqual( [] );
	} );

	it( 'is nothing to do on a screen without the product data box', () => {
		screen( variation( 7, true ), false );
		const seen = clicks();
		const { $, heard } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		expect( seen ).toEqual( [] );
		expect( heard ).toEqual( [] );
	} );
} );

describe( 'focus', () => {
	// Claude in Cowork's review of milestone 3, minor 8: the links scrolled, and left focus at the top of the page.
	it( "moves to the panel's first field, past a hidden one", () => {
		screen();
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		expect( focus()?.id ).toBe( 'panel-first' );
	} );

	it( "moves to a variation's first group once its row has opened, not before", () => {
		screen( variation( 6, true ) + variation( 7, true ) );
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		heard[ 0 ]?.run();
		expect( focus() ).toBe( document.body );
		promised[ 0 ]?.finish();
		expect( focus()?.id ).toBe( 'first-7' );
	} );

	it( 'stays where it is when what is shown has no control', () => {
		screen( variation( 7, true, false ) );
		const { $, heard, promised } = jQuery();
		open( document, '#cbuild_variation_7', $ );
		heard[ 0 ]?.run();
		expect( () => promised[ 0 ]?.finish() ).not.toThrow();
		expect( focus() ).toBe( document.body );
	} );

	it( 'does not scroll a second time', () => {
		screen();
		const focused: unknown[] = [];
		const panel = document.getElementById( 'panel-first' ) as HTMLElement;
		panel.focus = ( how?: unknown ) => {
			focused.push( how );
		};
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		expect( focused ).toEqual( [ { preventScroll: true } ] );
	} );
} );

// D-1066: a variation's kit is drawn some frames after its script loads, and may show only its cards' headings.
describe( 'focus in the admin kit', () => {
	const frames: FrameRequestCallback[] = [];
	const panel = ( app: string, mounted = true ) => {
		screen();
		document.getElementById( 'cbuild_part_specs' )!.innerHTML = mounted
			? `<div class="cbuild-form"><div class="cbuild-form__server" hidden><input id="server"></div><div class="cbuild-form__app">${ app }</div></div>`
			: `<div hidden><input id="server"></div>${ app }`;
	};
	const run = () => frames.splice( 0 ).forEach( ( one ) => one( 0 ) );

	beforeEach( () => {
		frames.length = 0;
		vi.stubGlobal( 'requestAnimationFrame', ( one: FrameRequestCallback ) =>
			frames.push( one )
		);
		return () => vi.unstubAllGlobals();
	} );

	it( 'waits a frame at a time for the kit to draw a control, scrolled to once, and gives up after 30', () => {
		panel( '' );
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		let waited = 0;
		while ( frames.length > 0 && waited < 100 ) {
			run();
			waited++;
		}
		expect( [ waited, scrolled.length, focus() ] ).toEqual( [
			30,
			1,
			document.body,
		] );
	} );

	it( 'moves to the control the kit draws, once drawn', () => {
		panel( '' );
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		run();
		document.querySelector( '.cbuild-form__app' )!.innerHTML =
			'<div role="button" tabindex="0" id="heading">Deck</div>';
		run();
		// The one frame asked for now is what was scrolled to being checked (settle.ts), not another wait.
		expect( [ focus()?.id, frames.length, scrolled.length ] ).toEqual( [
			'heading',
			1,
			1,
		] );
	} );

	it( 'does not wait where the kit shows a control already, or where there is no kit', () => {
		panel( '<div role="button" tabindex="0" id="heading">Deck</div>' );
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		// One frame, for what was scrolled to to be checked (settle.ts), not a wait.
		expect( [ focus()?.id, frames.length ] ).toEqual( [ 'heading', 1 ] );
		frames.length = 0;
		panel( '', false );
		open( document, '#cbuild_part_specs', $ );
		expect( frames ).toHaveLength( 0 );
	} );

	it( 'stops waiting once what it waits for leaves the page, and has no frames to wait for with no window', () => {
		panel( '' );
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		expect( frames ).toHaveLength( 1 );
		document.getElementById( 'cbuild_part_specs' )!.remove();
		run();
		expect( frames ).toHaveLength( 0 );
		const page = document.implementation.createHTMLDocument( '' );
		panel( '' );
		page.body.innerHTML = document.body.innerHTML;
		expect( () => open( page, '#cbuild_part_specs', $ ) ).not.toThrow();
		expect( frames ).toHaveLength( 0 );
	} );
} );

describe( 'the script', () => {
	it( 'waits for the page, then opens what the address names', () => {
		screen();
		const seen = clicks();
		const { $, ready } = jQuery();
		const spy = vi.fn( $ ) as unknown as Query & PackQuery;
		start( {
			jQuery: spy,
			document,
			location: { hash: '#cbuild_part_specs' },
			addEventListener: () => undefined,
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		expect( ready ).toHaveLength( 1 );
		expect( seen ).toEqual( [] );
		ready[ 0 ]?.();
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
	} );

	it( 'opens what the address names each time it changes', () => {
		screen();
		const seen = clicks();
		const { $, ready } = jQuery();
		const location = { hash: '' };
		const heard: Record< string, () => void > = {};
		start( {
			jQuery: $,
			document,
			location,
			addEventListener: ( event: string, run: () => void ) => {
				heard[ event ] = run;
			},
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		ready[ 0 ]?.();
		expect( seen ).toEqual( [] );
		location.hash = '#cbuild-spec-deck-width';
		heard.hashchange?.();
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
		expect( focus()?.id ).toBe( 'cbuild-spec-deck-width' );
		expect( Object.keys( heard ) ).toEqual( [ 'hashchange' ] );
	} );

	// The 1.8.0 release audit's UX-1 (D-2059): the Mixed pack's "Wheels in this pack" search, once WooCommerce has
	// drawn it, is named by its label, as the Build tab's searches are.
	it( "names the Mixed pack's search by its label once the page is ready", () => {
		screen();
		document
			.getElementById( 'cbuild_part_specs' )!
			.insertAdjacentHTML(
				'beforeend',
				'<label for="cbuild-pack" id="cbuild-pack-label">Wheels in this pack</label><select id="cbuild-pack" class="select2-hidden-accessible" multiple></select><span class="select2-container"><span class="select2-selection select2-selection--multiple"><ul class="select2-selection__rendered"><li class="select2-search"><input class="select2-search__field"></li></ul></span></span>'
			);
		const { $, ready } = jQuery();
		start( {
			jQuery: $,
			document,
			location: { hash: '' },
			addEventListener: () => undefined,
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		const box = document.querySelector(
			'#cbuild-pack + .select2-container .select2-selection'
		);
		expect( box?.hasAttribute( 'aria-labelledby' ) ).toBe( false );
		ready[ 0 ]?.();
		expect( box?.getAttribute( 'role' ) ).toBe( 'group' );
		expect( box?.getAttribute( 'aria-labelledby' ) ).toBe(
			'cbuild-pack-label'
		);
		expect(
			box
				?.querySelector( '.select2-search__field' )
				?.getAttribute( 'aria-labelledby' )
		).toBe( 'cbuild-pack-label' );
	} );

	// The 1.8.0 release audit's UX-2 (D-2059): the Mixed pack's wheels each have Move up and Move down, once the page
	// is ready.
	it( "gives the Mixed pack's wheels their moves once the page is ready", () => {
		screen();
		document
			.getElementById( 'cbuild_part_specs' )!
			.insertAdjacentHTML(
				'beforeend',
				'<select id="cbuild-pack" multiple><option value="1" selected>Retna 52</option><option value="2" selected>Retna 54</option></select><span data-cbuild-pack-order="cbuild-pack" data-cbuild-up="Move up" data-cbuild-down="Move down" hidden></span>'
			);
		const { $, ready } = jQuery();
		start( {
			jQuery: $,
			document,
			location: { hash: '' },
			addEventListener: () => undefined,
			// WordPress's scripts with no a11y among them: nothing is said.
			wp: {},
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		const list = document.querySelector< HTMLElement >(
			'[data-cbuild-pack-order]'
		)!;
		expect( list.hidden ).toBe( true );
		ready[ 0 ]?.();
		expect( list.hidden ).toBe( false );
		expect( list.querySelectorAll( 'button' ) ).toHaveLength( 4 );
	} );

	it( 'does nothing where jQuery is not loaded', () => {
		screen();
		const seen = clicks();
		expect( () =>
			start( {
				document,
				location: { hash: '#cbuild_part_specs' },
			} as unknown as Window )
		).not.toThrow();
		expect( seen ).toEqual( [] );
	} );

	it( 'hands jQuery itself on, so a variation is waited for', () => {
		screen( variation( 7, true ) );
		const { $, heard, ready } = jQuery();
		start( {
			jQuery: $,
			document,
			location: { hash: '#cbuild_variation_7' },
			addEventListener: () => undefined,
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		ready[ 0 ]?.();
		expect( heard ).toHaveLength( 1 );
	} );
} );

// Issue #23 beside #19: a notice's link names a field in a group that is closed, whose fields are disabled.
describe( 'a field a notice names, in a closed group', () => {
	it( 'has its group opened and enabled before focus moves to it', () => {
		screen();
		const target = document.getElementById(
			'cbuild-spec-deck-width'
		) as HTMLInputElement;
		target.disabled = true;
		const { $ } = jQuery();
		open( document, '#cbuild-spec-deck-width', $ );
		expect( target.disabled ).toBe( false );
		expect( document.getElementById( 'group' ) ).toHaveProperty(
			'open',
			true
		);
		expect( focus() ).toBe( target );
	} );
} );

// Issue #23: a closed group's fields are drawn disabled, so a part with no specs adds nothing to the product's form.
describe( 'a closed group', () => {
	// Each test's own page, which neither the script's import nor an earlier test has listened on, so what a test
	// names as the listener is the one that hears (ALL-L4-10).
	let page: Document;
	beforeEach( () => {
		page = document.implementation.createHTMLDocument( '' );
	} );
	const drawn = () => {
		page.body.innerHTML = `
			<div class="cbuild-part-specs">
				<details id="deck"><summary>Deck</summary><input id="width" disabled><select id="pattern" disabled></select></details>
				<details id="trucks"><summary>Trucks</summary><input id="axle" disabled></details>
			</div>
			<details id="other"><summary>Another plugin's</summary><input id="theirs" disabled></details>`;
	};
	const disabled = ( id: string ) =>
		( page.getElementById( id ) as HTMLInputElement ).disabled;
	const toggle = ( id: string, isOpen: boolean ) => {
		const group = page.getElementById( id ) as HTMLDetailsElement;
		group.open = isOpen;
		// The browser's own event does not bubble; the script hears it on its way down.
		group.dispatchEvent( new Event( 'toggle' ) );
	};

	it( 'has its fields enabled when it opens, and no other group has', () => {
		drawn();
		groups( page );
		toggle( 'deck', true );
		expect( disabled( 'width' ) ).toBe( false );
		expect( disabled( 'pattern' ) ).toBe( false );
		expect( disabled( 'axle' ) ).toBe( true );
	} );

	it( 'keeps them enabled when it closes again, so what was typed is still sent', () => {
		drawn();
		groups( page );
		toggle( 'deck', true );
		toggle( 'deck', false );
		expect( disabled( 'width' ) ).toBe( false );
	} );

	it( 'is not touched while it stays closed, and nothing outside the panel is', () => {
		drawn();
		groups( page );
		toggle( 'trucks', false );
		toggle( 'other', true );
		expect( disabled( 'axle' ) ).toBe( true );
		expect( disabled( 'theirs' ) ).toBe( true );
	} );

	it( 'is heard in a variation WooCommerce loads later', () => {
		groups( page );
		drawn();
		toggle( 'trucks', true );
		expect( disabled( 'axle' ) ).toBe( false );
	} );

	it( 'can be enabled directly', () => {
		drawn();
		enable( page.getElementById( 'trucks' ) as Element );
		expect( disabled( 'axle' ) ).toBe( false );
		expect( disabled( 'width' ) ).toBe( true );
	} );

	it( 'is listened for when the script starts, with or without jQuery', () => {
		drawn();
		start( {
			document: page,
			location: { hash: '' },
		} as unknown as Window );
		toggle( 'deck', true );
		expect( disabled( 'width' ) ).toBe( false );
	} );

	// A page no other test has started the script on, so the listener is this start's own.
	it( 'is listened for by each start, on the page it is given', () => {
		page.body.innerHTML =
			'<div class="cbuild-part-specs"><details id="deck"><input id="width" disabled></details></div>';
		const group = page.getElementById( 'deck' ) as HTMLDetailsElement;
		const width = page.getElementById( 'width' ) as HTMLInputElement;
		group.open = true;
		group.dispatchEvent( new Event( 'toggle' ) );
		expect( width.disabled ).toBe( true );
		start( {
			document: page,
			location: { hash: '' },
		} as unknown as Window );
		group.dispatchEvent( new Event( 'toggle' ) );
		expect( width.disabled ).toBe( false );
	} );

	it( 'is listened for from the moment the page loads the script', async () => {
		const heard = vi.spyOn( document, 'addEventListener' );
		vi.resetModules();
		await import( '../../assets/src/admin/part-specs' );
		expect( heard ).toHaveBeenCalledWith(
			'toggle',
			expect.any( Function ),
			true
		);
	} );
} );

// Issue #23, seen once: the page moved after the jump, and the focused summary ended up above the viewport.
describe( 'what was scrolled to', () => {
	/**
	 * The screen, with one element above the window, and the frames it waits on held to run by hand.
	 *
	 * @param id The element's id.
	 */
	const above = ( id: string ) => {
		screen();
		const frames: Array< () => void > = [];
		const shown = document.getElementById( id ) as HTMLElement;
		shown.getBoundingClientRect = () =>
			( { top: -300, bottom: -270 } ) as DOMRect;
		vi.spyOn(
			document.defaultView as Window,
			'requestAnimationFrame'
		).mockImplementation( ( run: FrameRequestCallback ) =>
			frames.push( () => run( 0 ) )
		);
		return { frames, shown };
	};
	const view = ( height: number ) => {
		const frames: Array< () => void > = [];
		return {
			frames,
			innerHeight: height,
			requestAnimationFrame: ( run: () => void ) => frames.push( run ),
		};
	};
	const at = ( top: number, bottom: number ) => {
		const target = document.createElement( 'summary' );
		target.getBoundingClientRect = () => ( { top, bottom } ) as DOMRect;
		return target;
	};

	it( 'is checked a frame later, and brought back when it is above the viewport', () => {
		const win = view( 800 );
		const target = at( -200, -170 );
		settle( win, target );
		expect( scrolled ).toEqual( [] );
		win.frames[ 0 ]?.();
		expect( scrolled ).toEqual( [ [ target, { block: 'center' } ] ] );
	} );

	it( 'is brought back when it is below the viewport', () => {
		const win = view( 800 );
		const target = at( 790, 820 );
		settle( win, target );
		win.frames[ 0 ]?.();
		expect( scrolled ).toHaveLength( 1 );
	} );

	it( 'is left alone when it is in view, edge to edge', () => {
		const win = view( 800 );
		settle( win, at( 0, 800 ) );
		win.frames[ 0 ]?.();
		expect( scrolled ).toEqual( [] );
	} );

	it( 'is nothing to do without a window, or with nothing focused', () => {
		expect( () => settle( null, at( -5, 0 ) ) ).not.toThrow();
		const win = view( 800 );
		expect( () => settle( win, null ) ).not.toThrow();
		expect( win.frames ).toEqual( [] );
	} );

	it( 'is the field, when the address names one', () => {
		const { frames, shown: own } = above( 'cbuild-spec-deck-width' );
		const { $ } = jQuery();
		open( document, '#cbuild-spec-deck-width', $ );
		scrolled.length = 0;
		frames[ 0 ]?.();
		expect( scrolled ).toEqual( [ [ own, { block: 'center' } ] ] );
	} );

	it( 'is left as it is where the window has no frames to wait for', () => {
		expect( () =>
			settle( { innerHeight: 800 }, at( -200, -170 ) )
		).not.toThrow();
		expect( scrolled ).toEqual( [] );
	} );

	it( 'is the control focus moved to, when the address names the panel', () => {
		const { frames, shown: first } = above( 'panel-first' );
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $ );
		scrolled.length = 0;
		frames[ 0 ]?.();
		expect( scrolled ).toEqual( [ [ first, { block: 'center' } ] ] );
	} );
} );

// Spec, Admin, Milestone 7: the Layer image field takes an image from the Media Library.
describe( 'the Layer image field', () => {
	function markup( preview = true ): string {
		return `<div class="cbuild-part-specs"><details class="cbuild-layer">
			<input id="cbuild-spec-layer" name="cbuild_layer" value="" disabled>
			<button type="button" class="cbuild-layer__choose" data-cbuild-layer="cbuild-spec-layer" data-cbuild-title="Layer image" data-cbuild-types="image/png,image/webp,image/avif" hidden>Choose an image</button>
			${
				preview
					? '<figure id="cbuild-spec-layer-preview"><div><img alt="" src="" hidden></div></figure>'
					: ''
			}
		</details></div>`;
	}

	function modal( chosen: Chosen | undefined ) {
		const asked: Parameters< Media >[] = [];
		const opened = vi.fn();
		let select: () => void = () => undefined;
		const media: Media = ( options ) => {
			asked.push( [ options ] );
			return {
				on: ( event, heard ) => {
					if ( 'select' === event ) {
						select = heard;
					}
				},
				open: opened,
				state: () => ( {
					get: ( name ) => ( {
						first: () =>
							'selection' === name && chosen
								? { toJSON: () => chosen }
								: undefined,
					} ),
				} ),
			};
		};
		return { media, asked, opened, select: () => select() };
	}

	beforeEach( () => {
		document.body.innerHTML = '';
	} );

	it( 'leaves the button hidden where the page has no media modal, so the ID is typed', () => {
		document.body.innerHTML = markup();
		layers( document, undefined );
		expect(
			document.querySelector< HTMLButtonElement >(
				'.cbuild-layer__choose'
			)?.hidden
		).toBe( true );
	} );

	it( 'shows the button and opens the modal for the layer types the server lists on it', () => {
		document.body.innerHTML = markup();
		const { media, asked, opened } = modal( undefined );
		layers( document, media );
		const button = document.querySelector< HTMLButtonElement >(
			'.cbuild-layer__choose'
		);
		expect( button?.hidden ).toBe( false );
		button?.click();
		expect( asked ).toEqual( [
			[
				{
					title: 'Layer image',
					multiple: false,
					library: {
						type: [ 'image/png', 'image/webp', 'image/avif' ],
					},
				},
			],
		] );
		expect( opened ).toHaveBeenCalledOnce();
	} );

	// #286 (D-2613): WordPress's modal gives the focus back, on Escape or Close, to what had it when it opened
	// (media-views.js, Modal's open and close). Safari on a Mac doesn't focus a button on a click, so the modal found
	// nothing to give it back to; the press focuses its button first, on every browser.
	it( 'has its Choose button focused as the modal opens, so the modal gives the focus back to it', () => {
		document.body.innerHTML = markup();
		const { media, opened } = modal( undefined );
		const focused: ( Element | null )[] = [];
		opened.mockImplementation( () =>
			focused.push( document.body.ownerDocument.activeElement )
		);
		layers( document, media );
		const button = document.querySelector< HTMLButtonElement >(
			'.cbuild-layer__choose'
		);
		// A click that doesn't focus its button, as Safari's on a Mac.
		button?.dispatchEvent( new MouseEvent( 'click', { bubbles: true } ) );
		expect( focused ).toEqual( [ button ] );
	} );

	it( 'fills the field and the preview with the image chosen, and says the field changed', () => {
		document.body.innerHTML = markup();
		const { media, select } = modal( {
			id: 42,
			url: 'https://example.com/deck.png',
		} );
		layers( document, media );
		const input =
			document.querySelector< HTMLInputElement >( '#cbuild-spec-layer' );
		// WooCommerce hears the change on the variation's row, not on the field (meta-boxes-product-variation.js).
		const changed = vi.fn();
		document.body.addEventListener( 'change', changed );
		document
			.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
			?.click();
		select();
		expect( input?.value ).toBe( '42' );
		expect( input?.disabled ).toBe( false );
		expect( changed ).toHaveBeenCalledOnce();
		document.body.removeEventListener( 'change', changed );
		const image = document.querySelector( 'img' );
		expect( image?.getAttribute( 'src' ) ).toBe(
			'https://example.com/deck.png'
		);
		expect( image?.hidden ).toBe( false );
	} );

	it( 'changes nothing when the modal closes with nothing chosen, and fills a field with no preview', () => {
		document.body.innerHTML = markup( false );
		const none = modal( undefined );
		layers( document, none.media );
		const input =
			document.querySelector< HTMLInputElement >( '#cbuild-spec-layer' );
		document
			.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
			?.click();
		none.select();
		expect( input?.value ).toBe( '' );

		document.body.innerHTML = markup( false );
		const one = modal( { id: 7, url: 'https://example.com/w.webp' } );
		layers( document, one.media );
		document
			.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
			?.click();
		one.select();
		expect(
			document.querySelector< HTMLInputElement >( '#cbuild-spec-layer' )
				?.value
		).toBe( '7' );
	} );

	it( 'shows the button of a variation that arrives later, and ignores other clicks', async () => {
		const { media, opened } = modal( undefined );
		layers( document, media );
		document.body.insertAdjacentHTML( 'beforeend', markup() );
		await Promise.resolve();
		const button = document.querySelector< HTMLButtonElement >(
			'.cbuild-layer__choose'
		);
		expect( button?.hidden ).toBe( false );
		document.querySelector( 'input' )?.click();
		button?.setAttribute( 'data-cbuild-layer', 'nowhere' );
		button?.click();
		expect( opened ).not.toHaveBeenCalled();
	} );

	// On a page of its own, which no earlier test has bound, so its own watch is the one that hears the arrival.
	it( 'shows the button of a variation that arrives deep inside a row already on the page', async () => {
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = '<div id="variations"><div id="row"></div></div>';
		// What the page held before is settled first, so only the variation's arrival is heard.
		await Promise.resolve();
		layers( page, modal( undefined ).media );
		page.getElementById( 'row' )?.insertAdjacentHTML(
			'beforeend',
			markup()
		);
		await Promise.resolve();
		expect(
			page.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
				?.hidden
		).toBe( false );
	} );

	// The 1.6.0 audit's S6-2: a kit's screen loads Part specs' script and the Build tab's, each with its own copy of
	// this module, and a press on a preset's Choose opened two modals, one over the other.
	it( 'opens one modal for a press where two scripts on the page bind the fields', async () => {
		document.body.innerHTML = markup();
		const { media, opened } = modal( undefined );
		layers( document, media );
		vi.resetModules();
		const other = await import( '../../assets/src/admin/media' );
		other.layers( document, media );
		document
			.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
			?.click();
		expect( opened ).toHaveBeenCalledOnce();
	} );

	it( 'keeps what its own click would do from happening, and what a click elsewhere does', () => {
		document.body.innerHTML = `${ markup() }<input type="checkbox" id="other">`;
		layers( document, modal( undefined ).media );
		const click = ( target: Element | null ) =>
			target?.dispatchEvent(
				new MouseEvent( 'click', { bubbles: true, cancelable: true } )
			);
		expect(
			click( document.querySelector( '.cbuild-layer__choose' ) ),
			'the Choose button'
		).toBe( false );
		const other = document.querySelector< HTMLInputElement >( '#other' );
		other?.click();
		expect( other?.checked, 'a checkbox elsewhere' ).toBe( true );
	} );

	it( 'opens the modal for any image, untitled, where the button names no types and no title', () => {
		document.body.innerHTML = markup()
			.replace( ' data-cbuild-title="Layer image"', '' )
			.replace(
				' data-cbuild-types="image/png,image/webp,image/avif"',
				''
			);
		const { media, asked, opened } = modal( undefined );
		layers( document, media );
		document
			.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
			?.click();
		expect( asked ).toEqual( [
			[ { title: '', multiple: false, library: { type: [] } } ],
		] );
		expect( opened ).toHaveBeenCalledOnce();
	} );
} );

// D-621: the admin kit for the panel is an entry of its own, loaded the first time the panel or a variation is opened.
// The admin styling research's Should 6 (D-1066): where the Media Library's modal opens, the Picture card shows the
// image, Choose and Remove, not the ID's field, which stays the page's without a script.
describe( 'the Picture card', () => {
	function markup( value = '45' ): string {
		return `<div id="cbuild-spec-layer-picture">
			<p class="cbuild-layer__field"><input class="short cbuild-layer__id" id="cbuild-spec-layer" name="cbuild_layer" value="${ value }" disabled></p>
			<figure id="cbuild-spec-layer-preview"><div><img alt="" src="https://example.com/old.png"${
				value ? '' : ' hidden'
			}></div></figure>
			<p><button type="button" class="cbuild-layer__choose" data-cbuild-layer="cbuild-spec-layer" data-cbuild-types="image/png" hidden>Choose</button>
			<button type="button" class="cbuild-layer__remove" data-cbuild-remove-layer="cbuild-spec-layer" hidden>Remove</button></p>
		</div>
		<button type="button" class="cbuild-layer__choose" hidden>Names no field</button>
		<p><input class="short" id="preset-image" value="9"><button type="button" class="cbuild-layer__choose" data-cbuild-layer="preset-image" hidden>Choose a photo</button></p>`;
	}
	const media: Media = () => ( {
		on: ( _event, heard ) => heard(),
		open: () => undefined,
		state: () => ( {
			get: () => ( {
				first: () => ( {
					toJSON: () => ( {
						id: 7,
						url: 'https://example.com/new.png',
					} ),
				} ),
			} ),
		} ),
	} );
	const one = < T extends HTMLElement >( selector: string ) =>
		document.querySelector< T >( selector ) as T;

	it( "hides the ID's field and shows Remove for an image, where the modal opens; leaves other fields alone", () => {
		document.body.innerHTML = markup();
		layers( document, media );
		expect( one( '.cbuild-layer__field' ).hidden ).toBe( true );
		expect( one( '.cbuild-layer__remove' ).hidden ).toBe( false );
		expect( one( '#preset-image' ).closest( 'p' )?.hidden ).toBe( false );
	} );

	it( 'keeps Remove hidden with no image, and shows nothing of it with no modal', () => {
		document.body.innerHTML = markup( '' );
		layers( document, media );
		expect( one( '.cbuild-layer__remove' ).hidden ).toBe( true );
		document.body.innerHTML = markup();
		layers( document, undefined );
		expect( one( '.cbuild-layer__field' ).hidden ).toBe( false );
		expect( one( '.cbuild-layer__remove' ).hidden ).toBe( true );
	} );

	it( 'shows Remove once an image is chosen', () => {
		document.body.innerHTML = markup( '' );
		layers( document, media );
		one< HTMLButtonElement >( '.cbuild-layer__choose' ).click();
		expect( one< HTMLInputElement >( '#cbuild-spec-layer' ).value ).toBe(
			'7'
		);
		expect( one( '.cbuild-layer__remove' ).hidden ).toBe( false );
	} );

	it( 'takes the image off: the field emptied, sent and said changed, the preview and Remove hidden, focus on Choose', () => {
		document.body.innerHTML = markup();
		layers( document, media );
		const changed = vi.fn();
		document.body.addEventListener( 'change', changed );
		one< HTMLButtonElement >( '.cbuild-layer__remove' ).click();
		document.body.removeEventListener( 'change', changed );
		const input = one< HTMLInputElement >( '#cbuild-spec-layer' );
		expect( [ input.value, input.disabled ] ).toEqual( [ '', false ] );
		expect( changed ).toHaveBeenCalledOnce();
		expect( one( 'img' ).hidden ).toBe( true );
		expect( one( '.cbuild-layer__remove' ).hidden ).toBe( true );
		expect( input.ownerDocument.activeElement ).toBe(
			one( '.cbuild-layer__choose' )
		);
	} );

	// ALL-H-6 (D-3344): Choose and Remove are found by the field's ID, whatever the ID holds: a quote in it made the
	// selector throw, so Remove stayed hidden and focus was lost.
	it( 'finds Choose and Remove by the field, whatever its ID holds', () => {
		document.body.innerHTML = markup( '' ).replaceAll(
			'cbuild-spec-layer',
			'cbuild-spec-&quot;layer\\'
		);
		layers( document, media );
		expect( () =>
			one< HTMLButtonElement >( '.cbuild-layer__choose' ).click()
		).not.toThrow();
		expect( one( '.cbuild-layer__remove' ).hidden ).toBe( false );
		expect( () =>
			one< HTMLButtonElement >( '.cbuild-layer__remove' ).click()
		).not.toThrow();
		expect( focus() ).toBe( one( '.cbuild-layer__choose' ) );
	} );

	it( 'hears a click on what is not an element, and does nothing', () => {
		document.body.innerHTML = markup();
		layers( document, media );
		const failed = vi.fn();
		window.addEventListener( 'error', failed );
		document.body.firstChild?.dispatchEvent(
			new Event( 'click', { bubbles: true } )
		);
		document.dispatchEvent( new Event( 'click' ) );
		window.removeEventListener( 'error', failed );
		expect( failed ).not.toHaveBeenCalled();
		expect( one< HTMLInputElement >( '#cbuild-spec-layer' ).value ).toBe(
			'45'
		);
	} );

	it( 'shows a Remove that arrives later, and leaves one that names no field, or a field with no preview or Choose', () => {
		document.body.innerHTML = '';
		layers( document, media );
		document.body.innerHTML = markup();
		return Promise.resolve().then( () => {
			expect( one( '.cbuild-layer__remove' ).hidden ).toBe( false );
			one( 'figure' ).remove();
			one( '.cbuild-layer__choose' ).remove();
			one< HTMLButtonElement >( '.cbuild-layer__remove' ).click();
			expect(
				one< HTMLInputElement >( '#cbuild-spec-layer' ).value
			).toBe( '' );
			const stray = Object.assign( document.createElement( 'button' ), {
				className: 'cbuild-layer__remove',
			} );
			document.body.append( stray );
			expect( () => stray.click() ).not.toThrow();
			return Promise.resolve().then( () =>
				expect(
					stray.hidden,
					'a Remove that names no field has no image to take off'
				).toBe( true )
			);
		} );
	} );
} );

describe( 'the admin kit', () => {
	// The listeners a test puts on the page for the address handed on, taken off after it (ALL-L4-10).
	let listening: AbortController;
	beforeEach( () => {
		listening = new AbortController();
	} );
	afterEach( () => {
		listening.abort();
	} );

	/**
	 * Each field handed on as the one the address names, heard on the page until the test ends.
	 */
	const reached = (): Element[] => {
		const handed: Element[] = [];
		document.addEventListener(
			REACH,
			( event ) => handed.push( event.target as Element ),
			{ signal: listening.signal }
		);
		return handed;
	};

	// A window of its own, whose document is a copy of the page, with frames run at once: each loads the kit once.
	function host(): Window {
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = document.body.innerHTML;
		return {
			document: page,
			requestAnimationFrame: ( run: FrameRequestCallback ) => {
				run( 0 );
				return 0;
			},
		} as unknown as Window;
	}

	// The scripts a page was given, by their address.
	function scripts( page: Document = document ): string[] {
		return Array.from(
			page.head.querySelectorAll< HTMLScriptElement >( 'script' )
		).map( ( script ) => script.getAttribute( 'src' ) ?? '' );
	}

	// The panel as the server draws it with the kit: the address, and a control the kit stands in front of.
	function drawn( address = 'https://shop.example/kit.js?ver=1' ) {
		screen();
		const panel = document.getElementById( 'cbuild_part_specs' );
		panel?.setAttribute( 'data-cbuild-kit', address );
		panel?.insertAdjacentHTML(
			'beforeend',
			'<div class="cbuild-form"><div class="cbuild-form__server"><input id="cbuild-spec-deck-length"></div></div>'
		);
	}

	beforeEach( () => {
		document.head.innerHTML = '';
	} );

	it( 'is loaded once however often it is asked for, and says so once it has loaded', async () => {
		drawn();
		const win = host();
		const first = kit( win );
		const second = kit( win );
		expect( scripts( win.document ) ).toEqual( [
			'https://shop.example/kit.js?ver=1',
		] );
		win.document.head
			.querySelector( 'script' )
			?.dispatchEvent( new Event( 'load' ) );
		await expect( first ).resolves.toBe( true );
		await expect( second ).resolves.toBe( true );
		expect( scripts( win.document ) ).toHaveLength( 1 );
	} );

	// D-681: the script the screens share comes first, then the panel's own, each its own address.
	it( 'is each script the panel names, in order, and loaded once all of them have', async () => {
		drawn(
			'https://shop.example/kit.js?ver=1 https://shop.example/part-specs-form.js?ver=2'
		);
		const win = host();
		let loaded = false;
		const loading = kit( win ).then( ( done ) => {
			loaded = done;
			return done;
		} );
		expect( scripts( win.document ) ).toEqual( [
			'https://shop.example/kit.js?ver=1',
			'https://shop.example/part-specs-form.js?ver=2',
		] );
		const [ first, second ] = Array.from(
			win.document.head.querySelectorAll( 'script' )
		);
		// Run in the order given, as the page's own scripts are, though each is fetched at once.
		expect( [ first?.async, second?.async ] ).toEqual( [ false, false ] );
		first?.dispatchEvent( new Event( 'load' ) );
		await Promise.resolve();
		expect( loaded ).toBe( false );
		second?.dispatchEvent( new Event( 'load' ) );
		await expect( loading ).resolves.toBe( true );
		expect( kit( win ) ).toBe( kit( win ) );
		expect( scripts( win.document ) ).toHaveLength( 2 );
	} );

	it( 'is not loaded where any of its scripts fails', async () => {
		drawn(
			'https://shop.example/kit.js?ver=1 https://shop.example/part-specs-form.js?ver=2'
		);
		const win = host();
		const loading = kit( win );
		const [ first, second ] = Array.from(
			win.document.head.querySelectorAll( 'script' )
		);
		second?.dispatchEvent( new Event( 'load' ) );
		first?.dispatchEvent( new Event( 'error' ) );
		await expect( loading ).resolves.toBe( false );
	} );

	it( "that fails to load says so, and the server's form stays the panel", async () => {
		drawn();
		const win = host();
		const loading = kit( win );
		win.document.head
			.querySelector( 'script' )
			?.dispatchEvent( new Event( 'error' ) );
		await expect( loading ).resolves.toBe( false );
	} );

	it( 'is not loaded where the panel carries no address', async () => {
		screen();
		const none = host();
		await expect( kit( none ) ).resolves.toBe( false );
		drawn( '' );
		const empty = host();
		await expect( kit( empty ) ).resolves.toBe( false );
		expect( [
			...scripts( none.document ),
			...scripts( empty.document ),
		] ).toEqual( [] );
	} );

	it( "is loaded by a press on the tab, a variation's heading or Expand, and by nothing else", () => {
		drawn();
		document
			.getElementById( 'variable_product_options' )
			?.insertAdjacentHTML(
				'beforeend',
				'<a class="expand_all" href="#">Expand</a>' +
					variation( 3, true )
			);
		for ( const [ selector, loads ] of [
			[ 'a[href="#general_product_data"]', false ],
			[ '#row-3 .wc-metabox-content input', false ],
			[ 'a[href="#cbuild_part_specs"]', true ],
			[ '#row-3 > h3', true ],
			[ '.expand_all', true ],
		] as const ) {
			const win = host();
			opens( win );
			win.document.querySelector< HTMLElement >( selector )?.click();
			expect( [ selector, scripts( win.document ).length ] ).toEqual( [
				selector,
				loads ? 1 : 0,
			] );
		}
	} );

	it( 'is handed a field the address names that it stands in front of, once drawn', async () => {
		drawn();
		const seen = clicks();
		const handed = reached();
		const { $ } = jQuery();
		open( document, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( true )
		);
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
		expect( handed ).toEqual( [] );
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
		expect( handed[ 0 ]?.id ).toBe( 'cbuild-spec-deck-length' );
	} );

	// D-1066: the Picture's field is in a part the server drew, which the kit has moved into its card.
	it( 'is handed a field of a part the server drew, which it holds in its card', async () => {
		drawn();
		document
			.querySelector( '.cbuild-form' )
			?.insertAdjacentHTML(
				'afterbegin',
				'<div class="cbuild-form__app"><input id="cbuild-spec-layer"></div>'
			);
		const handed = reached();
		const { $ } = jQuery();
		open( document, '#cbuild-spec-layer', $, () =>
			Promise.resolve( true )
		);
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
		expect( handed[ 0 ]?.id ).toBe( 'cbuild-spec-layer' );
	} );

	// D-1066: with the Picture a card of the kit, a variation whose cards are all shut shows no field, only the
	// cards' headings, which are buttons; focus goes to the first.
	it( "moves focus to the first card's heading, where every card of the kit is shut", async () => {
		document.body.innerHTML = `
			<div id="${ 'cbuild_part_specs' }"><div class="cbuild-form">
				<div class="cbuild-form__server" hidden><input id="cbuild-spec-deck-width"></div>
				<div class="cbuild-form__app">
					<div role="button" tabindex="0" id="heading-deck" aria-expanded="false">Deck</div>
					<div hidden><input id="kit-deck-width"></div>
				</div>
			</div></div>`;
		const app = document.querySelector( '.cbuild-form__app' )!;
		const drawnLater = app.innerHTML;
		app.innerHTML = '';
		// Frames run by hand, so the wait is counted in frames and not in a real time (ALL-L4-6).
		const frames: FrameRequestCallback[] = [];
		vi.spyOn( window, 'requestAnimationFrame' ).mockImplementation(
			( run: FrameRequestCallback ) => frames.push( run )
		);
		const flush = (): void =>
			frames.splice( 0 ).forEach( ( run ) => run( 0 ) );
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $, () =>
			Promise.resolve( true )
		);
		// The kit draws its cards some frames after its script loads. Until then nothing is focused: the server's own
		// control is hidden behind the kit, and is not taken in its place (ALL-L-5, D-2956).
		await vi.waitFor( () => expect( frames.length ).toBeGreaterThan( 0 ) );
		for ( let frame = 0; frame < 5; frame++ ) {
			flush();
			await Promise.resolve();
		}
		expect( frames, 'still waiting for the cards' ).not.toHaveLength( 0 );
		expect( focus() ).toBe( document.body );
		app.innerHTML = drawnLater;
		flush();
		await vi.waitFor( () => expect( focus()?.id ).toBe( 'heading-deck' ) );
	} );

	it( "that did not load leaves the field to the server's control, as before", async () => {
		drawn();
		const { $ } = jQuery();
		const handed = reached();
		open( document, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( false )
		);
		await vi.waitFor( () =>
			expect( focus()?.id ).toBe( 'cbuild-spec-deck-length' )
		);
		expect( handed ).toEqual( [] );
		// A field outside the kit's server form is the server's either way.
		open( document, '#cbuild-spec-deck-width', $, () =>
			Promise.resolve( true )
		);
		expect( focus()?.id ).toBe( 'cbuild-spec-deck-width' );
	} );

	it( 'is waited for before focus moves into the panel, past what it hides', async () => {
		drawn();
		const panel = document.getElementById( 'cbuild_part_specs' );
		panel?.insertAdjacentHTML(
			'afterbegin',
			'<div hidden><input id="hidden-first"></div>'
		);
		const { $ } = jQuery();
		let loaded: ( done: boolean ) => void = () => undefined;
		open(
			document,
			'#cbuild_part_specs',
			$,
			() =>
				new Promise( ( done ) => {
					loaded = done;
				} )
		);
		expect( focus()?.id ).not.toBe( 'panel-first' );
		loaded( true );
		await vi.waitFor( () => expect( focus()?.id ).toBe( 'panel-first' ) );
	} );

	// On a page of its own (#220): started on the test file's document, a click there also reached every click listener
	// an earlier test's start() left on it, each loading the kit for its own window, a second script in the head.
	it( 'is asked for by the script where the panel carries its address, and not where it does not', () => {
		drawn();
		const { $, ready } = jQuery();
		const win = Object.assign( host(), {
			jQuery: $,
			location: { hash: '#cbuild-spec-deck-length' },
			addEventListener: () => undefined,
		} ) as unknown as Window & { jQuery?: Query & PackQuery };
		start( win );
		ready[ 0 ]?.();
		expect( scripts( win.document ) ).toEqual( [
			'https://shop.example/kit.js?ver=1',
		] );
	} );

	it( 'is named by the event the kit listens for', () => {
		expect( REACH ).toBe( 'cbuild-reach' );
	} );

	it( 'is not asked for by the script on a page with no panel, which it still starts on', () => {
		const { $, ready } = jQuery();
		const heard: string[] = [];
		const win = {
			document: document.implementation.createHTMLDocument( '' ),
			jQuery: $,
			location: { hash: '#cbuild_part_specs' },
			addEventListener: ( type: string ) => heard.push( type ),
		} as unknown as Window & { jQuery?: Query & PackQuery };
		start( win );
		ready[ 0 ]?.();
		expect( heard ).toEqual( [ 'hashchange' ] );
		expect( scripts( win.document ) ).toEqual( [] );
	} );

	it( 'is not loaded on a page with no panel', async () => {
		const bare = {
			document: document.implementation.createHTMLDocument( '' ),
		} as unknown as Window;
		await expect( kit( bare ) ).resolves.toBe( false );
	} );

	it( "is loaded on the press's way down, before a handler on what was pressed can stop it", () => {
		drawn();
		const win = host();
		opens( win );
		const tabLink = win.document.querySelector< HTMLElement >(
			'a[href="#cbuild_part_specs"]'
		)!;
		tabLink.addEventListener( 'click', ( event ) =>
			event.stopPropagation()
		);
		tabLink.click();
		expect( scripts( win.document ) ).toHaveLength( 1 );
	} );

	it( 'is loaded by a press once the script has started', () => {
		drawn();
		const win = host();
		start( win as Window & { jQuery?: Query & PackQuery } );
		win.document
			.querySelector< HTMLElement >( 'a[href="#cbuild_part_specs"]' )!
			.click();
		expect( scripts( win.document ) ).toHaveLength( 1 );
	} );

	it( 'is handed the field two frames after it loads, once React has drawn DataForm', async () => {
		drawn();
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal( 'requestAnimationFrame', ( run: FrameRequestCallback ) =>
			frames.push( run )
		);
		const handed = reached();
		const { $ } = jQuery();
		open( document, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( true )
		);
		await vi.waitFor( () => expect( frames ).toHaveLength( 1 ) );
		frames.splice( 0 ).forEach( ( run ) => run( 0 ) );
		expect( handed ).toEqual( [] );
		expect( frames ).toHaveLength( 1 );
		frames.splice( 0 ).forEach( ( run ) => run( 0 ) );
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
		vi.unstubAllGlobals();
	} );

	it( 'is handed the field at once on a page with no window to draw in', async () => {
		drawn();
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = document.body.innerHTML;
		const handed: Element[] = [];
		page.addEventListener( REACH, ( event ) =>
			handed.push( event.target as Element )
		);
		const { $ } = jQuery();
		open( page, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( true )
		);
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
	} );
} );
