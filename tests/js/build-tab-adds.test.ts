/**
 * The Build tab's script (spec: Admin, The kit's Build tab): adding a slot's row.
 */
import { describe, expect, it, vi } from 'vitest';
import { add, adds, remove } from '../../assets/src/admin/build-adds';
import { cleanScreen, focus } from './support/build-tab';

vi.mock(
	'../../assets/src/admin/form/draw',
	async () => ( await import( './support/build-tab-kit' ) ).draw
);

cleanScreen();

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
