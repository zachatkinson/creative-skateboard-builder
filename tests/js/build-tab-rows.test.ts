/**
 * The Build tab's script (spec: Admin, The kit's Build tab): a slot's row moves by its buttons as well as by dragging (WCAG 2.5.7).
 */
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it, vi, onTestFinished } from 'vitest';
import {
	edges,
	fieldValue,
	LIST,
	move,
	ROW,
	rows,
	type Query,
} from '../../assets/src/admin/build-rows';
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
		const changes = vi.fn();
		document.addEventListener( 'change', changes );
		// The listener goes after the test, passed or not (TJS-29).
		onTestFinished( () =>
			document.removeEventListener( 'change', changes )
		);
		list.prepend( list.lastElementChild as Element );
		options.update();
		expect( disabled() ).toEqual( [
			'cbuild-kit-slots-2:up',
			'cbuild-kit-slots-1:down',
		] );
		// F4-1 (D-3935): a drag is a change of the form, so the page warns before it is left (D-609).
		expect( changes ).toHaveBeenCalledOnce();
		expect( changes.mock.calls[ 0 ]?.[ 0 ].target ).toBe( list );
	} );

	it( 'works where jQuery has no sortable', () => {
		screen();
		const $ = ( () => ( {} ) ) as unknown as Query;
		expect( () => rows( document, undefined, $ ) ).not.toThrow();
	} );
} );

// The admin styling research's Should 5 (D-1065): a slot's heading shows its label and how many a build takes, and
// follows them as they are typed, as a DataForm card's summary follows its field.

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

// F4-6 (D-3939): a row's field read once, for its name and its heading alike.
describe( "a row's field", () => {
	it( 'is what it holds, trimmed, or nothing where the row has no such field', () => {
		document.body.innerHTML =
			'<div id="row"><input id="a-label" value="  Deck  "></div>';
		const row = document.getElementById( 'row' )!;
		expect( fieldValue( row, 'input[id$="-label"]' ) ).toBe( 'Deck' );
		expect( fieldValue( row, 'input[id$="-units"]' ) ).toBe( '' );
		const headings = readFileSync(
			path.resolve(
				__dirname,
				'../../assets/src/admin/build-headings.ts'
			),
			'utf8'
		);
		expect( headings ).not.toContain( 'querySelector< HTMLInputElement >' );
	} );
} );
