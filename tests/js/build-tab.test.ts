import { readFileSync } from 'node:fs';
import path from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

// The admin kit's mount, which the script starts first as the page loads; the kit's own tests mount it for real.
const kits = vi.hoisted( () => ( { mounted: 0 } ) );
vi.mock( '../../assets/src/admin/form/draw', () => ( {
	mountAll: () => {
		kits.mounted++;
		return [];
	},
} ) );
import { add, adds, remove } from '../../assets/src/admin/build-adds';
import { field, find, open } from '../../assets/src/admin/build-link';
import { heading, headings } from '../../assets/src/admin/build-headings';
import {
	edges,
	LIST,
	move,
	ROW,
	rows,
	type Query,
} from '../../assets/src/admin/build-rows';
import { searches } from '../../assets/src/admin/build-searches';
import { start } from '../../assets/src/admin/build-tab';

/**
 * The Build tab's script (spec: Admin, The kit's Build tab): a slot's row moves by its buttons as well as by
 * dragging (WCAG 2.5.7), and a notice's link opens the tab and moves to its field. The browser tests run it on the
 * real screen (tests/e2e/build-tab.spec.ts).
 */

// A slot's row as the tab prints it.
function row( at: number, label: string ) {
	return `<fieldset id="cbuild-kit-slots-${ at }" class="cbuild-kit-row">
		<legend>Slot: ${ label }</legend>
		<p class="cbuild-kit-moves">
			<span class="cbuild-kit-handle"></span>
			<button type="button" data-cbuild-move="up">Move up</button>
			<button type="button" data-cbuild-move="down">Move down</button>
		</p>
		<details class="cbuild-kit-fold"><summary><span class="cbuild-kit-slot__name">${ label }</span> <span class="cbuild-kit-slot__count">1 per build</span></summary>
			<input type="hidden" name="cbuild_kit[slots][${ at }][key]" value="k${ at }">
			<input id="cbuild-kit-slots-${ at }-label" name="cbuild_kit[slots][${ at }][label]" value="${ label }">
			<input id="cbuild-kit-slots-${ at }-units" name="cbuild_kit[slots][${ at }][units]" value="1">
			<select id="cbuild-kit-slots-${ at }-sources-brands" multiple></select>
			<details class="inner"><summary>Attribute values</summary><select id="cbuild-kit-slots-${ at }-sources-attributes-pa_width"></select></details>
		</details>
	</fieldset>`;
}

function screen( labels = [ 'Deck', 'Trucks', 'Wheels' ] ) {
	document.body.innerHTML = `
		<ul class="wc-tabs"><li><a href="#general">General</a></li><li><a href="#cbuild_build">Build</a></li></ul>
		<form><div id="cbuild_build">
			<div id="cbuild-kit-slots">
				<h3>Slots</h3>
				<div class="cbuild-kit-rows" data-cbuild-moved="%1$s is now slot %2$d of %3$d." data-cbuild-per="%s per build">
					${ labels.map( ( label, at ) => row( at, label ) ).join( '' ) }
				</div>
			</div>
			<div id="cbuild-kit-presets"><div><fieldset id="cbuild-kit-presets-0"><input id="cbuild-kit-presets-0-name"></fieldset></div></div>
			<div id="cbuild-kit-empty"><p>Nothing to hold focus.</p></div>
		</div></form>`;
	const list = document.querySelector( '.cbuild-kit-rows' ) as HTMLElement;
	return { list };
}

// Where focus is, asked of the page the fixture drew.
function focus(): Element | null {
	return document.body.ownerDocument.activeElement;
}

function order() {
	return Array.from(
		document.querySelectorAll< HTMLInputElement >( 'input[id$="-label"]' )
	).map( ( input ) => input.value );
}

function press( at: number, direction: 'up' | 'down' ) {
	const pressed = document.querySelector< HTMLButtonElement >(
		`#cbuild-kit-slots-${ at } button[data-cbuild-move="${ direction }"]`
	) as HTMLButtonElement;
	pressed.focus();
	return pressed;
}

function disabled() {
	return Array.from(
		document.querySelectorAll< HTMLButtonElement >(
			'button[data-cbuild-move]'
		)
	)
		.filter( ( button ) => button.disabled )
		.map(
			( button ) =>
				`${ button.closest( 'fieldset' )?.id }:${
					button.dataset.cbuildMove
				}`
		);
}

beforeEach( () => {
	document.body.innerHTML = '';
	Element.prototype.scrollIntoView = vi.fn();
} );

describe( 'field', () => {
	it( 'reads an ID of the tab from the address', () => {
		expect( field( '#cbuild-kit-slots-2-units' ) ).toBe(
			'cbuild-kit-slots-2-units'
		);
		expect( field( '#cbuild-kit-rules-r1-axle_fit' ) ).toBe(
			'cbuild-kit-rules-r1-axle_fit'
		);
		expect( field( '#cbuild-kit-presets' ) ).toBe( 'cbuild-kit-presets' );
	} );

	it( 'reads nothing from any other address', () => {
		for ( const hash of [
			'',
			'#',
			'#cbuild-kit',
			'#cbuild-kit-',
			'#cbuild-spec-deck-width',
			'#cbuild-kit-slots-2-units"]',
			'#xcbuild-kit-slots',
			'#cbuild-kit-Slots',
		] ) {
			expect( field( hash ) ).toBeNull();
		}
	} );
} );

describe( 'field, of an address with more before it', () => {
	it( 'reads nothing: the ID is the whole of the address', () => {
		expect( field( '#general#cbuild-kit-slots-1-units' ) ).toBeNull();
	} );
} );

describe( 'find', () => {
	it( "stops at the tab's own prefix, whatever else on the page is named like it", () => {
		screen();
		document.body.insertAdjacentHTML(
			'beforeend',
			'<div id="cbuild-kit"></div><div id="cbuild"></div><div id="cbuil"></div>'
		);
		expect( find( document, 'cbuild-kit-nowhere-1' ) ).toBeNull();
		expect( find( document, 'cbuild-kit' ) ).toBeNull();
	} );

	it( 'finds a field by its ID', () => {
		screen();
		expect( find( document, 'cbuild-kit-slots-1-units' )?.id ).toBe(
			'cbuild-kit-slots-1-units'
		);
	} );

	it( 'leads an ID inside a field to the field, and a field that is not there to its row or its section', () => {
		screen();
		expect(
			find( document, 'cbuild-kit-slots-1-sources-brands-0' )?.id
		).toBe( 'cbuild-kit-slots-1-sources-brands' );
		expect( find( document, 'cbuild-kit-slots-1-key' )?.id ).toBe(
			'cbuild-kit-slots-1'
		);
		expect( find( document, 'cbuild-kit-slots-9-units' )?.id ).toBe(
			'cbuild-kit-slots'
		);
	} );

	it( "finds nothing for an ID that is not the tab's, or for none", () => {
		screen();
		expect( find( document, 'cbuild-kit-nowhere-1' ) ).toBeNull();
		expect( find( document, 'cbuild-kit' ) ).toBeNull();
		expect( find( document, '' ) ).toBeNull();
	} );
} );

describe( 'open', () => {
	it( 'opens the Build tab and moves to the field', () => {
		screen();
		const tab = vi.fn();
		document
			.querySelector( 'a[href="#cbuild_build"]' )
			?.addEventListener( 'click', tab );
		const other = vi.fn();
		document
			.querySelector( 'a[href="#general"]' )
			?.addEventListener( 'click', other );

		open( document, '#cbuild-kit-slots-1-units' );

		expect( tab ).toHaveBeenCalledTimes( 1 );
		expect( other ).not.toHaveBeenCalled();
		const target = document.getElementById( 'cbuild-kit-slots-1-units' );
		expect( focus() ).toBe( target );
		expect( target?.scrollIntoView ).toHaveBeenCalledWith( {
			block: 'center',
		} );
	} );

	it( 'opens the group a field is folded into', () => {
		screen();
		const outer = document.querySelector(
			'#cbuild-kit-slots-2 details.cbuild-kit-fold'
		) as HTMLDetailsElement;
		const group = document.querySelector(
			'#cbuild-kit-slots-2 details.inner'
		) as HTMLDetailsElement;
		expect( outer.open ).toBe( false );
		expect( group.open ).toBe( false );
		open( document, '#cbuild-kit-slots-2-sources-attributes-pa_width-0' );
		expect( group.open ).toBe( true );
		expect( outer.open ).toBe( true );
		expect( focus()?.id ).toBe(
			'cbuild-kit-slots-2-sources-attributes-pa_width'
		);
		// A field in the outer group alone leaves another row's groups shut.
		open( document, '#cbuild-kit-slots-1-units' );
		expect(
			document.querySelectorAll( '#cbuild-kit-slots-1 details[open]' )
				.length
		).toBe( 1 );
	} );

	it( 'moves to the first control of a row or a section, which take no focus themselves', () => {
		screen();
		open( document, '#cbuild-kit-presets' );
		expect( focus()?.id ).toBe( 'cbuild-kit-presets-0-name' );
		// A row's first control that can take focus: Move up is switched off on the first row once the rows are made to move.
		rows( document );
		open( document, '#cbuild-kit-slots-0-key' );
		expect( ( focus() as HTMLElement ).dataset.cbuildMove ).toBe( 'down' );
	} );

	it( 'does nothing for an address that names nothing of the tab, and survives a section with no control', () => {
		screen();
		const tab = vi.fn();
		document
			.querySelector( 'a[href="#cbuild_build"]' )
			?.addEventListener( 'click', tab );
		open( document, '#cbuild_part_specs' );
		open( document, '#cbuild-kit-nowhere' );
		expect( tab ).not.toHaveBeenCalled();
		open( document, '#cbuild-kit-empty' );
		expect( tab ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'moves focus without a scroll of its own, and brings the field back a frame later if the page moved', () => {
		screen();
		const target = document.getElementById(
			'cbuild-kit-slots-1-units'
		) as HTMLElement;
		const focused = vi.spyOn( target, 'focus' );
		target.getBoundingClientRect = () =>
			( { top: -300, bottom: -270 } ) as DOMRect;
		const frames: Array< () => void > = [];
		const view = document.defaultView as Window;
		const real = view.requestAnimationFrame;
		view.requestAnimationFrame = ( run: FrameRequestCallback ) =>
			frames.push( () => run( 0 ) );
		try {
			open( document, '#cbuild-kit-slots-1-units' );
		} finally {
			view.requestAnimationFrame = real;
		}

		expect( focused ).toHaveBeenCalledWith( { preventScroll: true } );
		expect( target.scrollIntoView ).toHaveBeenCalledTimes( 1 );
		expect( frames ).toHaveLength( 1 );
		frames[ 0 ]?.();
		expect( target.scrollIntoView ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'works on a screen with no tabs', () => {
		screen();
		document.querySelector( '.wc-tabs' )?.remove();
		open( document, '#cbuild-kit-slots-0-label' );
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-0-label' );
	} );
} );

describe( 'open, while the admin kit stands in front of the tab', () => {
	// The tab inside the kit's mount (D-609): the server's controls hidden behind DataForm's, the slots moved into their
	// card, and the kit's summary of what was refused, its links to the server's ids.
	function kit() {
		screen();
		const panel = document.getElementById( 'cbuild_build' )!;
		const slots = document.getElementById( 'cbuild-kit-slots' )!;
		panel.innerHTML = `<div class="cbuild-form">
			<div class="notice cbuild-form__summary"><ul>
				<li><a href="#cbuild-kit-settings" data-cbuild-field="stage_side">Stage side: choose one.</a></li>
				<li><a href="#cbuild-kit-settings-lead_days" data-cbuild-field="lead_days">Assembly time: type days.</a></li>
			</ul></div>
			<div class="cbuild-form__app"><div id="cbuild-kit-slots-card"></div></div>
			<div class="cbuild-form__server" hidden>
				<div id="cbuild-kit-settings"><input id="cbuild-kit-settings-lead_days"><input id="cbuild-kit-settings-motion"></div>
			</div>
		</div>`;
		document.getElementById( 'cbuild-kit-slots-card' )!.append( slots );
		const clicked: string[] = [];
		panel.querySelectorAll( '.cbuild-form__summary a' ).forEach( ( link ) =>
			link.addEventListener( 'click', ( event ) => {
				event.preventDefault();
				clicked.push( link.getAttribute( 'data-cbuild-field' )! );
			} )
		);
		return clicked;
	}

	it( "leads a notice's link to the kit's own link for the field, which opens its card", () => {
		const clicked = kit();
		open( document, '#cbuild-kit-settings-lead_days' );
		expect( clicked ).toEqual( [ 'lead_days' ] );
		expect( focus()?.id ).not.toBe( 'cbuild-kit-settings-lead_days' );
	} );

	it( 'takes the link that names the most of the field, and none that names another', () => {
		const clicked = kit();
		open( document, '#cbuild-kit-settings-motion' );
		expect( clicked, 'the section, which names it' ).toEqual( [
			'stage_side',
		] );
	} );

	it( 'moves to a field in a part the server drew, which the kit shows as it is', () => {
		const clicked = kit();
		open( document, '#cbuild-kit-slots-1-units' );
		expect( clicked ).toEqual( [] );
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-1-units' );
	} );

	it( 'takes the link that names the most of the field, whatever their order', () => {
		const clicked = kit();
		const list = document.querySelector( '.cbuild-form__summary ul' )!;
		list.append( list.firstElementChild! );
		open( document, '#cbuild-kit-settings-lead_days' );
		expect( clicked ).toEqual( [ 'lead_days' ] );
	} );

	it( 'reads a link with no address as naming no field', () => {
		const clicked = kit();
		document
			.querySelectorAll( '.cbuild-form__summary a' )
			.forEach( ( link ) => link.removeAttribute( 'href' ) );
		open( document, '#cbuild-kit-settings-lead_days' );
		expect( clicked ).toEqual( [] );
	} );

	it( 'does nothing for a hidden field the kit has no link for', () => {
		const clicked = kit();
		document.querySelector( '.cbuild-form__summary' )!.remove();
		open( document, '#cbuild-kit-settings-motion' );
		expect( clicked ).toEqual( [] );
		expect( focus() ).toBe( document.body );
	} );
} );

describe( 'edges', () => {
	it( 'switches off Move up on the first row and Move down on the last', () => {
		const { list } = screen();
		edges( list );
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-0:up',
			'cbuild-kit-slots-2:down',
		] );
	} );

	it( 'switches both off on a row that is alone, and survives a row with no buttons', () => {
		const { list } = screen( [ 'Deck' ] );
		edges( list );
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-0:up',
			'cbuild-kit-slots-0:down',
		] );
		document.querySelector( '.cbuild-kit-moves' )?.remove();
		expect( () => edges( list ) ).not.toThrow();
	} );
} );

describe( 'move', () => {
	it( 'moves a row up one place, keeps focus on the button and says where the row is', () => {
		const { list } = screen();
		edges( list );
		const speak = vi.fn();
		const pressed = press( 2, 'up' );

		move( pressed, speak );

		expect( order() ).toEqual( [ 'Deck', 'Wheels', 'Trucks' ] );
		expect( focus() ).toBe( pressed );
		expect( speak ).toHaveBeenCalledWith( 'Wheels is now slot 2 of 3.' );
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-0:up',
			'cbuild-kit-slots-1:down',
		] );
	} );

	it( 'says the move to the form, as a change, so the page warns before it is left', () => {
		screen();
		const changed = vi.fn();
		document.querySelector( 'form' )!.addEventListener( 'change', changed );
		move( press( 1, 'up' ) );
		expect( changed ).toHaveBeenCalledTimes( 1 );
		// The trucks' row, first now.
		move( press( 1, 'up' ) );
		expect( changed, 'not where nothing moved' ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'moves a row down one place', () => {
		const { list } = screen();
		edges( list );
		const speak = vi.fn();
		move( press( 0, 'down' ), speak );
		expect( order() ).toEqual( [ 'Trucks', 'Deck', 'Wheels' ] );
		expect( speak ).toHaveBeenCalledWith( 'Deck is now slot 2 of 3.' );
	} );

	it( "gives focus to the row's other button when the one pressed has nowhere left to go", () => {
		const { list } = screen();
		edges( list );
		const pressed = press( 1, 'up' );
		move( pressed );
		expect( order() ).toEqual( [ 'Trucks', 'Deck', 'Wheels' ] );
		expect( pressed.disabled ).toBe( true );
		expect( ( focus() as HTMLElement ).dataset.cbuildMove ).toBe( 'down' );
		expect( focus()?.closest( 'fieldset' )?.id ).toBe(
			'cbuild-kit-slots-1'
		);

		const down = press( 1, 'down' );
		move( down );
		move( down );
		expect( order() ).toEqual( [ 'Deck', 'Wheels', 'Trucks' ] );
		expect( ( focus() as HTMLElement ).dataset.cbuildMove ).toBe( 'up' );
	} );

	it( 'leaves a row at the end where it is', () => {
		screen();
		const speak = vi.fn();
		move( press( 0, 'up' ), speak );
		move( press( 2, 'down' ), speak );
		expect( order() ).toEqual( [ 'Deck', 'Trucks', 'Wheels' ] );
		expect( speak ).not.toHaveBeenCalled();
	} );

	it( 'counts the rows alone, whatever else the list holds', () => {
		const { list } = screen();
		list.insertAdjacentHTML(
			'afterbegin',
			'<p>Drag a slot to move it.</p>'
		);
		list.insertAdjacentHTML( 'beforeend', '<p>Add a slot below.</p>' );
		edges( list );
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-0:up',
			'cbuild-kit-slots-2:down',
		] );
		const speak = vi.fn();
		move( press( 2, 'up' ), speak );
		expect( speak ).toHaveBeenCalledWith( 'Wheels is now slot 2 of 3.' );
	} );

	it( 'says a name without the space around it, and survives a row whose other button is gone', () => {
		screen();
		const speak = vi.fn();
		const legend = document.querySelector(
			'#cbuild-kit-slots-1 legend'
		) as HTMLElement;
		legend.textContent = '\n\t\tSlot: Trucks\n\t';
		(
			document.getElementById(
				'cbuild-kit-slots-1-label'
			) as HTMLInputElement
		 ).value = '';
		// A row with no key, as the guide's are, is named by its legend.
		document
			.querySelector( '#cbuild-kit-slots-1 input[name$="[key]"]' )!
			.remove();
		document
			.querySelector(
				'#cbuild-kit-slots-1 button[data-cbuild-move="down"]'
			)
			?.remove();
		expect( () => move( press( 1, 'up' ), speak ) ).not.toThrow();
		expect( speak ).toHaveBeenCalledWith(
			'Slot: Trucks is now slot 1 of 3.'
		);
		expect( order() ).toEqual( [ '', 'Deck', 'Wheels' ] );
	} );

	// ALL-L4-11: a row is named as its heading names it, by its label trimmed or else its key, so a label of spaces
	// still says which slot moved.
	it( 'names a row with no label by its key, as its heading does, and says nothing where the page gives no words', () => {
		const { list } = screen();
		const speak = vi.fn();
		(
			document.getElementById(
				'cbuild-kit-slots-2-label'
			) as HTMLInputElement
		 ).value = '  ';
		move( press( 2, 'up' ), speak );
		expect( speak ).toHaveBeenCalledWith( 'k2 is now slot 2 of 3.' );

		document
			.querySelectorAll(
				'legend, input[id$="-label"], input[name$="[key]"]'
			)
			.forEach( ( named ) => named.remove() );
		move( press( 2, 'up' ), speak );
		expect( speak ).toHaveBeenLastCalledWith( ' is now slot 1 of 3.' );

		speak.mockClear();
		delete list.dataset.cbuildMoved;
		move( press( 2, 'down' ), speak );
		expect( speak ).not.toHaveBeenCalled();
	} );

	it( 'does nothing for a button that is in no row', () => {
		screen();
		const stray = document.createElement( 'button' );
		stray.dataset.cbuildMove = 'up';
		document.body.append( stray );
		expect( () => move( stray ) ).not.toThrow();
		const loose = document.createElement( 'fieldset' );
		loose.className = 'cbuild-kit-row';
		loose.append( stray );
		expect( () => move( stray ) ).not.toThrow();
	} );
} );

describe( 'rows', () => {
	it( 'moves a row when its button is clicked, and hears a click inside the button', () => {
		screen();
		const speak = vi.fn();
		rows( document, speak );
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-0:up',
			'cbuild-kit-slots-2:down',
		] );
		const pressed = press( 1, 'down' );
		const icon = document.createElement( 'span' );
		pressed.append( icon );
		icon.click();
		expect( order() ).toEqual( [ 'Deck', 'Wheels', 'Trucks' ] );
		expect( speak ).toHaveBeenCalledWith( 'Trucks is now slot 3 of 3.' );
	} );

	it( 'leaves other clicks alone: a button outside the rows, and what is not an element', () => {
		screen();
		rows( document );
		const stray = document.createElement( 'button' );
		stray.type = 'button';
		stray.dataset.cbuildMove = 'down';
		document.getElementById( 'cbuild-kit-presets-0' )?.append( stray );
		stray.click();
		document.getElementById( 'cbuild-kit-slots-0-label' )?.click();
		document
			.querySelector( '.cbuild-kit-rows' )
			?.dispatchEvent( new Event( 'click' ) );
		expect( order() ).toEqual( [ 'Deck', 'Trucks', 'Wheels' ] );
	} );

	it( 'makes the rows drag by their handle where jQuery UI is loaded, and sets the ends again after a drag', () => {
		const { list } = screen();
		const sortable = vi.fn();
		const $ = ( () => ( { sortable } ) ) as unknown as Query;
		rows( document, undefined, $ );
		expect( sortable ).toHaveBeenCalledTimes( 1 );
		const options = sortable.mock.calls[ 0 ]?.[ 0 ] as {
			items: string;
			handle: string;
			axis: string;
			update: () => void;
		};
		expect( options.items ).toBe( '> .cbuild-kit-row' );
		expect( options.handle ).toBe( '.cbuild-kit-handle' );
		expect( options.axis ).toBe( 'y' );

		// A drag puts the last row first.
		list.prepend( list.lastElementChild as Element );
		options.update();
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-2:up',
			'cbuild-kit-slots-1:down',
		] );
	} );

	it( 'works where jQuery has no sortable', () => {
		screen();
		const $ = ( () => ( {} ) ) as unknown as Query;
		expect( () => rows( document, undefined, $ ) ).not.toThrow();
	} );
} );

// The admin styling research's Should 5 (D-1065): a slot's heading shows its label and how many a build takes, and
// follows them as they are typed, as a DataForm card's summary follows its field.
describe( 'heading', () => {
	function slot( at: number ) {
		return document.getElementById(
			`cbuild-kit-slots-${ at }`
		) as HTMLElement;
	}
	function headed( at: number ) {
		const count = slot( at ).querySelector< HTMLElement >(
			'.cbuild-kit-slot__count'
		) as HTMLElement;
		return [
			slot( at ).querySelector( '.cbuild-kit-slot__name' )?.textContent,
			count.hidden ? null : count.textContent,
		];
	}
	function typed( at: number, name: string, value: string ) {
		const input = document.getElementById(
			`cbuild-kit-slots-${ at }-${ name }`
		) as HTMLInputElement;
		input.value = value;
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	it( 'writes the label and the units, in the words the page gives, as they are typed', () => {
		screen();
		headings( document );
		typed( 1, 'label', '  Hangers ' );
		typed( 1, 'units', ' 4 ' );
		expect( headed( 1 ) ).toEqual( [ 'Hangers', '4 per build' ] );
		expect( headed( 0 ) ).toEqual( [ 'Deck', '1 per build' ] );
	} );

	it( 'names a slot with its label emptied by its key, and hides the count with no units', () => {
		screen();
		headings( document );
		typed( 2, 'label', ' ' );
		typed( 2, 'units', '' );
		expect( headed( 2 ) ).toEqual( [ 'k2', null ] );
		typed( 2, 'units', '2' );
		expect( headed( 2 ) ).toEqual( [ 'k2', '2 per build' ] );
	} );

	// The 1.6.0 audit's S6-7: a string replace() read "$&" in what was typed as the match.
	it( 'writes the units in as they are typed', () => {
		screen();
		headings( document );
		typed( 1, 'units', '$&' );
		expect( headed( 1 ) ).toEqual( [ 'Trucks', '$& per build' ] );
	} );

	it( 'leaves the heading alone for typing elsewhere, and a row with no heading or fields', () => {
		const { list } = screen();
		headings( document );
		const brands = document.getElementById(
			'cbuild-kit-slots-0-sources-brands'
		) as HTMLElement;
		(
			slot( 0 ).querySelector( '.cbuild-kit-slot__name' ) as HTMLElement
		 ).textContent = 'Kept';
		brands.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( headed( 0 ) ).toEqual( [ 'Kept', '1 per build' ] );
		list.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		const bare = document.createElement( 'fieldset' );
		bare.className = 'cbuild-kit-row';
		expect( () => heading( bare, '%s per build' ) ).not.toThrow();
		// A heading with no fields to read is emptied, its count hidden with no words left in it.
		bare.innerHTML =
			'<summary><span class="cbuild-kit-slot__name">Old</span><span class="cbuild-kit-slot__count">2 per build</span></summary>';
		heading( bare, '%s per build' );
		expect(
			Array.from( bare.querySelectorAll< HTMLElement >( 'span' ) ).map(
				( span ) => [ span.textContent, span.hidden ]
			)
		).toEqual( [
			[ '', false ],
			[ '', true ],
		] );
	} );

	it( 'shows the units alone where the page gives no words for them', () => {
		const { list } = screen();
		delete list.dataset.cbuildPer;
		headings( document );
		typed( 0, 'units', '3' );
		expect( headed( 0 ) ).toEqual( [ 'Deck', '3' ] );
	} );
} );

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
function guide( kept: string[][], total = 4 ) {
	const drawn = ( at: number ) => {
		const [ shoe = '', from = '', to = '' ] = kept[ at ] ?? [];
		return `<fieldset id="cbuild-kit-settings-width_guide-rows-${ at }" class="cbuild-kit-group cbuild-kit-adds"${
			at > kept.length ? ' hidden' : ''
		}>
			<legend>Row ${ at + 1 }</legend>
			<input type="text" id="g${ at }-shoe" value="${ shoe }">
			<input type="text" id="g${ at }-from" value="${ from }">
			<input type="text" id="g${ at }-to" value="${ to }">
			<p><button type="button" data-cbuild-remove id="g${ at }-remove" hidden>Remove</button></p>
		</fieldset>`;
	};
	document.body.innerHTML = `<div id="cbuild_build">
		<div class="options_group" id="cbuild-kit-settings-width_guide">
			<div class="cbuild-kit-group">
				<input type="checkbox" id="cbuild-kit-settings-width_guide-shown" checked>
				<input type="checkbox" id="cbuild-kit-settings-width_guide-plugins" checked>
			</div>
			<div>${ Array.from( { length: total }, ( _, at ) => drawn( at ) ).join( '' ) }</div>
			<p><button type="button" data-cbuild-add data-cbuild-removed="%s removed. The rows after it moved up." data-cbuild-unticked="Use the builder's rows is now unticked, so the rows you type are saved." hidden>Add a row</button></p>
		</div>
	</div>`;
	return document.getElementById(
		'cbuild-kit-settings-width_guide'
	) as HTMLElement;
}

function shown() {
	return Array.from(
		document.querySelectorAll< HTMLElement >( '.cbuild-kit-adds' )
	)
		.filter( ( each ) => ! each.hidden )
		.map( ( each ) =>
			Array.from( each.querySelectorAll( 'input' ) )
				.map( ( input ) => input.value )
				.join( '|' )
		);
}

function plugins() {
	return (
		document.getElementById(
			'cbuild-kit-settings-width_guide-plugins'
		) as HTMLInputElement
	 ).checked;
}

function addButton() {
	return document.querySelector( '[data-cbuild-add]' ) as HTMLButtonElement;
}

describe( 'adds', () => {
	it( 'shows the buttons that wait for it, and leaves Add a row on while a row waits', () => {
		guide( [ [ 'EU 38', '7.75', '8' ] ] );
		adds( document );
		expect(
			Array.from(
				document.querySelectorAll< HTMLButtonElement >( 'button' )
			).map( ( each ) => each.hidden )
		).toEqual( [ false, false, false, false, false ] );
		expect( addButton().disabled ).toBe( false );
	} );

	it( 'adds a row by its button, from the keyboard as a click, and moves focus to its first field', () => {
		guide( [ [ 'EU 38', '7.75', '8' ] ] );
		adds( document );
		addButton().focus();
		addButton().click();
		expect( shown() ).toEqual( [ 'EU 38|7.75|8', '||', '||' ] );
		expect( focus()?.id ).toBe( 'g2-shoe' );
		expect( plugins() ).toBe( false );
	} );

	it( 'switches Add a row off once every row is shown, and adds nothing more', () => {
		const section = guide(
			[
				[ 'a', '7', '' ],
				[ 'b', '8', '' ],
			],
			4
		);
		adds( document );
		addButton().click();
		expect( addButton().disabled ).toBe( true );
		add( section );
		expect( shown() ).toHaveLength( 4 );
	} );

	it( 'removes a row: the rows after it move up, the last waits again empty, focus stays in its place, and it is said', () => {
		guide( [
			[ 'a', '7', '7.5' ],
			[ 'b', '7.5', '8' ],
			[ 'c', '8', '' ],
		] );
		const speak = vi.fn();
		adds( document, speak );
		addButton().click();
		expect( addButton().disabled ).toBe( true );
		( document.getElementById( 'g1-remove' ) as HTMLButtonElement ).click();
		expect( shown() ).toEqual( [ 'a|7|7.5', 'c|8|', '||' ] );
		expect( focus()?.id ).toBe( 'g1-shoe' );
		expect( speak ).toHaveBeenCalledWith(
			'Row 2 removed. The rows after it moved up.'
		);
		expect( addButton().disabled ).toBe( false );
		expect( plugins() ).toBe( false );
		addButton().click();
		expect( shown(), 'the row that waits again is empty' ).toEqual( [
			'a|7|7.5',
			'c|8|',
			'||',
			'||',
		] );
	} );

	it( 'moves focus to the row before when the last is removed, and to Add a row when none is left', () => {
		guide( [ [ 'a', '7', '' ] ], 2 );
		adds( document );
		( document.getElementById( 'g1-remove' ) as HTMLButtonElement ).click();
		expect( shown() ).toEqual( [ 'a|7|' ] );
		expect( focus()?.id ).toBe( 'g0-shoe' );
		( document.getElementById( 'g0-remove' ) as HTMLButtonElement ).click();
		expect( shown() ).toEqual( [] );
		expect( focus() ).toBe( addButton() );
	} );

	it( "unticks the builder's rows once a row is typed in, and not for the guide's other boxes", () => {
		guide( [ [ 'a', '7', '' ] ] );
		adds( document );
		const shownBox = document.getElementById(
			'cbuild-kit-settings-width_guide-shown'
		) as HTMLInputElement;
		shownBox.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( plugins() ).toBe( true );
		const shoe = document.getElementById( 'g0-shoe' ) as HTMLInputElement;
		shoe.value = 'EU 38';
		shoe.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( plugins() ).toBe( false );
	} );

	it( "says once that the builder's rows were unticked as a row is typed in (M12 audit)", () => {
		guide( [ [ 'a', '7', '' ] ] );
		const speak = vi.fn();
		adds( document, speak );
		const shoe = document.getElementById( 'g0-shoe' ) as HTMLInputElement;
		shoe.value = 'EU 38';
		shoe.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		shoe.value = 'EU 39';
		shoe.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( speak.mock.calls ).toEqual( [
			[
				"Use the builder's rows is now unticked, so the rows you type are saved.",
			],
		] );
		(
			document.getElementById(
				'cbuild-kit-settings-width_guide-plugins'
			) as HTMLInputElement
		 ).checked = true;
		shoe.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( speak ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'says nothing without words or a screen reader, and leaves other clicks alone', () => {
		const section = guide( [ [ 'a', '7', '' ] ] );
		delete addButton().dataset.cbuildRemoved;
		delete addButton().dataset.cbuildUnticked;
		const speak = vi.fn();
		adds( document, speak );
		( document.getElementById( 'g0-remove' ) as HTMLButtonElement ).click();
		expect( speak ).not.toHaveBeenCalled();
		section.querySelector( 'legend' )?.click();
		section.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		const shoe = document.getElementById( 'g0-shoe' ) as HTMLInputElement;
		shoe.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( speak ).not.toHaveBeenCalled();
		expect( plugins() ).toBe( false );
		expect( shown() ).toEqual( [ '||' ] );
	} );

	it( 'does nothing for a Remove outside a row or a section, or an Add with no section', () => {
		document.body.innerHTML = `<button data-cbuild-remove id="lost">Remove</button>
			<div class="cbuild-kit-adds"><button data-cbuild-remove id="alone">Remove</button></div>
			<button data-cbuild-add id="nowhere" hidden>Add a row</button>`;
		adds( document );
		expect(
			( document.getElementById( 'nowhere' ) as HTMLElement ).hidden
		).toBe( true );
		remove( document.getElementById( 'lost' ) as HTMLButtonElement );
		remove( document.getElementById( 'alone' ) as HTMLButtonElement );
		add( document.body );
		expect(
			( document.querySelector( '.cbuild-kit-adds' ) as HTMLElement )
				.hidden
		).toBe( false );
	} );
	it( 'says the row removed by its legend alone, and nothing for a row with no legend', () => {
		const section = guide( [
			[ 'a', '7', '' ],
			[ 'b', '8', '' ],
		] );
		section.querySelector( 'legend' )!.textContent = '\n\t\tRow 1\n\t';
		section.querySelectorAll( 'legend' )[ 1 ]!.remove();
		const speak = vi.fn();
		adds( document, speak );
		( document.getElementById( 'g1-remove' ) as HTMLButtonElement ).click();
		expect( speak ).not.toHaveBeenCalled();
		( document.getElementById( 'g0-remove' ) as HTMLButtonElement ).click();
		expect( speak.mock.calls ).toEqual( [
			[ 'Row 1 removed. The rows after it moved up.' ],
		] );
	} );

	// The 1.6.0 audit's S6-7: a string replace() read "$&" in the legend as the match.
	it( 'says the legend as it is', () => {
		const section = guide( [ [ 'a', '7', '' ] ] );
		section.querySelector( 'legend' )!.textContent = 'Row $&';
		const speak = vi.fn();
		adds( document, speak );
		( document.getElementById( 'g0-remove' ) as HTMLButtonElement ).click();
		expect( speak.mock.calls ).toEqual( [
			[ 'Row $& removed. The rows after it moved up.' ],
		] );
	} );

	it( 'empties a field the row after it does not have', () => {
		guide( [
			[ 'a', '7', '7.5' ],
			[ 'b', '8', '8.5' ],
		] );
		document.getElementById( 'g1-to' )!.remove();
		adds( document );
		( document.getElementById( 'g0-remove' ) as HTMLButtonElement ).click();
		expect( shown() ).toEqual( [ 'b|8|', '|' ] );
	} );

	it( 'adds and removes rows in a section with no Add a row or no box for the builder’s rows, and says nothing of the box', () => {
		const section = guide( [
			[ 'a', '7', '' ],
			[ 'b', '8', '' ],
		] );
		document
			.getElementById( 'cbuild-kit-settings-width_guide-plugins' )!
			.remove();
		const speak = vi.fn();
		adds( document, speak );
		const shoe = document.getElementById( 'g0-shoe' ) as HTMLInputElement;
		shoe.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( speak, 'no box was unticked' ).not.toHaveBeenCalled();
		addButton().remove();
		( document.getElementById( 'g1-remove' ) as HTMLButtonElement ).click();
		expect( shown() ).toEqual( [ 'a|7|', '||' ] );
		( document.getElementById( 'g0-remove' ) as HTMLButtonElement ).click();
		expect( shown() ).toEqual( [ '||' ] );
		( document.getElementById( 'g0-remove' ) as HTMLButtonElement ).click();
		expect( shown() ).toEqual( [] );
		expect( speak ).not.toHaveBeenCalled();
		expect( section.isConnected ).toBe( true );
	} );

	it( 'does nothing for a Remove in a row already hidden, with every row hidden', () => {
		const section = guide( [ [ 'a', '7', '' ] ] );
		section
			.querySelectorAll< HTMLElement >( '.cbuild-kit-adds' )
			.forEach( ( each ) => {
				each.hidden = true;
			} );
		expect( () =>
			remove(
				document.getElementById( 'g0-remove' ) as HTMLButtonElement
			)
		).not.toThrow();
		expect( shown() ).toEqual( [] );
	} );

	it( 'unticks the box as a row is typed in, in a section with no Add a row to give its words', () => {
		guide( [ [ 'a', '7', '' ] ] );
		const speak = vi.fn();
		adds( document, speak );
		addButton().remove();
		const errors: unknown[] = [];
		const heard = ( event: ErrorEvent ) => errors.push( event.error );
		window.addEventListener( 'error', heard );
		document
			.getElementById( 'g0-shoe' )!
			.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		window.removeEventListener( 'error', heard );
		expect( errors ).toEqual( [] );
		expect( plugins() ).toBe( false );
		expect( speak ).not.toHaveBeenCalled();
	} );

	it( 'shows a row with no field to focus', () => {
		const section = guide( [ [ 'a', '7', '' ] ] );
		section
			.querySelectorAll( '#cbuild-kit-settings-width_guide-rows-2 input' )
			.forEach( ( input ) => input.remove() );
		adds( document );
		addButton().click();
		expect( shown() ).toEqual( [ 'a|7|', '||', '' ] );
	} );

	it( 'leaves a click on text in the section alone', () => {
		const section = guide( [ [ 'a', '7', '' ] ] );
		adds( document );
		const words = section.querySelector( 'legend' )!.firstChild!;
		expect( () =>
			words.dispatchEvent( new MouseEvent( 'click', { bubbles: true } ) )
		).not.toThrow();
		expect( shown() ).toEqual( [ 'a|7|', '||' ] );
	} );
} );

// M17's second pass, ADMIN-9 (D-1637): the headings copied the rows' two selectors.
describe( 'the rows\u2019 selectors', () => {
	// ALL-L4-9: the headings hold no copy of either selector, only build-rows' own.
	it( 'are written once, in build-rows, for the headings too', () => {
		const source = readFileSync(
			path.resolve(
				__dirname,
				'../../assets/src/admin/build-headings.ts'
			),
			'utf8'
		);
		expect( source ).toMatch(
			/import \{[^}]*\bLIST\b[^}]*\bROW\b[^}]*\} from '\.\/build-rows';/
		);
		for ( const selector of [ LIST, ROW ] ) {
			expect( source ).not.toContain( selector );
		}
	} );
} );
