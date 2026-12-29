/**
 * The product screen's script (D-083, D-086): what an address names, and the panel, the stock field and the variations it opens and scrolls to.
 */
import { describe, expect, it } from 'vitest';
import { field, named, open } from '../../assets/src/admin/part-link';
import {
	clicks,
	focus,
	jQuery,
	recordScrolling,
	screen,
	scrolled,
	variation,
} from './support/part-specs';

recordScrolling();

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
		expect( heard[ 0 ]?.event ).toBe(
			'woocommerce_variations_loaded.cbuildPartLink'
		);
		// Nothing is opened or scrolled to until the rows are there.
		expect( scrolled ).toEqual( [] );
	} );

	// The rotation read's ROT-A-603: WooCommerce loads the rows, and says so, only where there are none, so a second
	// link waited for an event that never came, and the first link's wait was left to move focus later.
	it( 'is reached at once where WooCommerce has loaded its rows, and a wait left by an earlier link is dropped', () => {
		screen(
			`<div class="woocommerce_variations">${ variation(
				6,
				true
			) }${ variation( 7, true ) }</div>`
		);
		const { $, heard, promised } = jQuery();
		const box = document.getElementById( 'woocommerce-product-data' );
		$( box as Element ).one(
			'woocommerce_variations_loaded.cbuildPartLink',
			() => undefined
		);
		const seen = clicks();
		open( document, '#cbuild_variation_7', $ );
		expect( heard ).toEqual( [] );
		expect( seen ).toEqual( [ '#variable_product_options', 'H3' ] );
		promised[ 0 ]?.finish();
		const row = document.getElementById( 'row-7' ) as HTMLElement;
		expect( scrolled ).toEqual( [
			[ row.querySelector( '.cbuild-part-specs' ), { block: 'start' } ],
		] );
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
