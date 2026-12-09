/**
 * The admin kit's lists (docs/ADMIN-KIT.md): a list's rows as DataForm's data holds them, the moves the table makes,
 * and what the form posts for them. The server's own controls for a list are its no-script form; while the kit is
 * mounted they are turned off and the kit posts the rows as they stand, each under the list's name, its place and the
 * column's name, so the server reads the same names either way.
 */
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import {
	rowsOf,
	type ListDescription,
} from '../../assets/src/admin/form/describe';
import { laidOut } from '../../assets/src/admin/form/list-layout';
import { post, release } from '../../assets/src/admin/form/list-post';
import {
	measured,
	reversed,
	spanned,
} from '../../assets/src/admin/form/list-range';
import {
	added,
	cell,
	clashes,
	moved,
	placed,
	removed,
	replaced,
	restored,
	shown,
} from '../../assets/src/admin/form/rows';

const list: ListDescription = {
	id: 'guide',
	name: 'cbuild[guide]',
	label: 'Width guide',
	type: 'rows',
	value: '',
	max: 3,
	ordered: true,
	columns: [
		{
			id: 'size',
			name: '[size]',
			label: 'Shoe size',
			type: 'text',
			value: '',
		},
		{
			id: 'from',
			name: '[widths][from]',
			label: 'From',
			type: 'number',
			value: '',
		},
		{
			id: 'kept',
			name: '[kept]',
			label: 'Kept',
			type: 'boolean',
			value: '',
		},
	],
	rows: [
		{ size: '8', from: '8.25', kept: '1' },
		{ size: '10', from: 'wide', kept: '' },
	],
	words: {
		add: 'Add a row',
		edit: 'Edit the row',
		empty: 'None yet.',
		full: 'Full.',
	},
};

const a = { size: 'a' };
const b = { size: 'b' };
const c = { size: 'c' };

describe( "a list's rows", () => {
	it( 'are typed by their columns, as single fields are', () => {
		expect( rowsOf( list ) ).toEqual( [
			{ size: '8', from: 8.25, kept: true },
			{ size: '10', from: 'wide', kept: false },
		] );
	} );

	it( 'move up and down, and stay where they are at either end', () => {
		expect( moved( [ a, b, c ], 1, -1 ) ).toEqual( [ b, a, c ] );
		expect( moved( [ a, b, c ], 1, 1 ) ).toEqual( [ a, c, b ] );
		expect( moved( [ a, b, c ], 0, -1 ) ).toEqual( [ a, b, c ] );
		expect( moved( [ a, b, c ], 2, 1 ) ).toEqual( [ a, b, c ] );
	} );

	it( 'are removed, and restored to the place they left', () => {
		const rows = [ a, b, c ];
		expect( removed( rows, 1 ) ).toEqual( [ a, c ] );
		expect( restored( removed( rows, 1 ), b, 1 ) ).toEqual( rows );
		expect( restored( [ a ], c, 5 ) ).toEqual( [ a, c ] );
		expect( rows ).toEqual( [ a, b, c ] );
	} );

	it( 'are added at the end up to the limit, and replaced in place', () => {
		expect( added( [ a ], b, 3 ) ).toEqual( [ a, b ] );
		expect( added( [ a, b, c ], { size: 'd' }, 3 ) ).toEqual( [ a, b, c ] );
		expect( replaced( [ a, b ], 1, c ) ).toEqual( [ a, c ] );
	} );
} );

describe( 'where a moved row now is (#203)', () => {
	it( "puts the row, its place and how many in the server's words, in the order the words give them", () => {
		expect( placed( '%1$s is now slot %2$d of %3$d.', 'Deck', 2, 7 ) ).toBe(
			'Deck is now slot 2 of 7.'
		);
		expect(
			placed( 'Place %2$d of %3$d: %1$s. %1$s.', 'Deck', 1, 3 )
		).toBe( 'Place 1 of 3: Deck. Deck.' );
	} );

	// ALL-F2-4 (D-2424): the place and the count in the page's language, as the tables write their numbers.
	it( "writes the place and the count as the page's language writes numbers", () => {
		document.documentElement.lang = 'ar-EG';
		try {
			expect(
				placed( '%1$s is now slot %2$d of %3$d.', 'Deck', 2, 12 )
			).toBe( 'Deck is now slot ٢ of ١٢.' );
		} finally {
			document.documentElement.lang = '';
		}
	} );

	// From 1.9.0 the words are filled as every caller fills the server's words, filled() (COH-C-7, D-2359): a mark
	// reads the word its number or its turn gives, as sprintf() reads it, and one with none is left alone.
	it( 'puts the words in as they are, by the mark that asks, and leaves a mark with none alone', () => {
		expect( placed( '%1$s is now %2$d of %3$d.', "$& $1 $'", 1, 2 ) ).toBe(
			"$& $1 $' is now 1 of 2."
		);
		expect( placed( '%s %2$s %3$d %4$d 100%', 'Deck', 1, 2 ) ).toBe(
			'Deck 1 2 %4$d 100%'
		);
	} );

	it( "names a row by its column's words: a choice's label, or the value as it is", () => {
		const column = {
			id: 'slot',
			name: '[slot]',
			label: 'Slot',
			type: 'text',
			value: '',
			elements: [ { value: 'deck', label: 'Deck' } ],
		};
		const { elements: _, ...plain } = column;
		expect( cell( { slot: 'deck' }, column ) ).toBe( 'Deck' );
		expect( cell( { slot: 'grip' }, column ) ).toBe( 'grip' );
		expect( cell( {}, plain ) ).toBe( '' );
		expect( cell( { slot: 8 }, column ) ).toBe( '8' );
	} );
} );

describe( 'what a list posts', () => {
	let server: HTMLElement;
	const posted = () =>
		Array.from(
			new FormData( document.querySelector( 'form' )! ).entries()
		).filter( ( [ name ] ) => name.startsWith( 'cbuild[guide]' ) );

	beforeEach( () => {
		document.body.innerHTML = `<form><div class="cbuild-form__server"><input name="cbuild[guide][0][size]" value="8"><input name="cbuild[guide][0][widths][from]" value="8.25"><input name="cbuild[guide][1][size]" value=""><input name="cbuild[guidebook]" value="kept"></div></form>`;
		server = document.querySelector( '.cbuild-form__server' )!;
	} );
	afterEach( () => {
		document.body.innerHTML = '';
	} );

	it( "turns the server's own controls off and posts each row as it stands, in order", () => {
		post( server, list, [
			{ size: '10', from: 9, kept: true },
			{ size: '8', from: '', kept: false },
		] );
		expect( posted() ).toEqual( [
			[ 'cbuild[guide][0][size]', '10' ],
			[ 'cbuild[guide][0][widths][from]', '9' ],
			[ 'cbuild[guide][0][kept]', '1' ],
			[ 'cbuild[guide][1][size]', '8' ],
			[ 'cbuild[guide][1][widths][from]', '' ],
		] );
		expect(
			server.querySelector< HTMLInputElement >(
				'[name="cbuild[guidebook]"]'
			)!.disabled
		).toBe( false );
	} );

	it( 'posts the rows again in place of the last, with a change WooCommerce hears', () => {
		let changes = 0;
		document.body.addEventListener( 'change', () => changes++ );
		post( server, list, [ { size: '10', from: 9, kept: true } ] );
		post( server, list, [] );
		expect( posted() ).toEqual( [] );
		expect( changes ).toBe( 2 );
	} );

	it( 'announces a change from an input, where WooCommerce listens for one, and only when asked', () => {
		const from: Array< EventTarget | null > = [];
		document.body.addEventListener( 'change', ( event ) =>
			from.push( event.target )
		);
		post( server, list, [ { size: '10', from: 9, kept: true } ], false );
		expect( from ).toEqual( [] );
		post( server, list, [ { size: '10', from: 9, kept: true } ] );
		post( server, list, [] );
		expect( from ).toHaveLength( 2 );
		expect(
			from.every(
				( target ) =>
					target instanceof HTMLInputElement &&
					target.name.startsWith( 'cbuild[guide][' )
			)
		).toBe( true );
	} );

	it( "announces it from a control the page loaded with, as WooCommerce's settings bind theirs (D-608)", () => {
		// WooCommerce's settings.js binds `change` to each input on the page as it loads, not to the form.
		let heard = 0;
		server
			.querySelectorAll( 'input' )
			.forEach( ( input ) =>
				input.addEventListener( 'change', () => heard++ )
			);
		post( server, list, [ { size: '10', from: 9, kept: true } ] );
		expect( heard ).toBe( 1 );
	} );

	it( "gives the server's controls back as they were", () => {
		post( server, list, [ { size: '10', from: 9, kept: true } ] );
		release( server, list );
		expect( posted() ).toEqual( [
			[ 'cbuild[guide][0][size]', '8' ],
			[ 'cbuild[guide][0][widths][from]', '8.25' ],
			[ 'cbuild[guide][1][size]', '' ],
		] );
	} );
} );

describe( "a row's columns shown by another, and rows kept apart (D-608)", () => {
	const columns = [
		{
			id: 'attribute',
			name: '[attribute]',
			label: 'Attribute',
			type: 'text',
			value: '',
		},
		{ id: 'spec', name: '[spec]', label: 'Spec', type: 'text', value: '' },
		{
			id: 'unit',
			name: '[unit]',
			label: 'Unit',
			type: 'text',
			value: '',
			visibleWhen: { spec: [ 'width', 'length' ] },
		},
	];

	it( 'keeps a column while its condition holds, and empties it once it does not', () => {
		expect(
			shown(
				{ attribute: 'pa_width', spec: 'width', unit: 'mm' },
				columns
			)
		).toEqual( {
			attribute: 'pa_width',
			spec: 'width',
			unit: 'mm',
		} );
		expect(
			shown(
				{ attribute: 'pa_shape', spec: 'shape', unit: 'mm' },
				columns
			)
		).toEqual( {
			attribute: 'pa_shape',
			spec: 'shape',
			unit: '',
		} );
		const check = [
			{
				...columns[ 0 ],
				id: 'on',
				type: 'boolean',
				visibleWhen: { spec: [ 'width' ] },
			},
		];
		expect( shown( { spec: 'shape', on: true }, check as never ) ).toEqual(
			{ spec: 'shape', on: false }
		);
	} );

	// COH-C-6 (the 1.9.0 release audit; D-2358): a column shown by two others is kept while both hold, as DataForm
	// shows it (describe.ts), and emptied once either does not.
	it( 'empties a column once any of its conditions stops holding, not the first alone', () => {
		const both = [
			{
				...columns[ 0 ],
				id: 'unit',
				visibleWhen: { spec: [ 'width' ], attribute: [ 'pa_width' ] },
			},
		];
		expect(
			shown(
				{ attribute: 'pa_width', spec: 'width', unit: 'mm' },
				both as never
			)
		).toEqual( { attribute: 'pa_width', spec: 'width', unit: 'mm' } );
		expect(
			shown(
				{ attribute: 'pa_length', spec: 'width', unit: 'mm' },
				both as never
			)
		).toEqual( { attribute: 'pa_length', spec: 'width', unit: '' } );
	} );

	it( "finds a row whose kept-apart columns are another row's, never the row being edited", () => {
		const rows = [
			{ attribute: 'pa_width', spec: 'width', unit: 'mm' },
			{ attribute: 'pa_shape', spec: 'shape', unit: '' },
		];
		const apart = [ 'attribute', 'spec' ];
		expect(
			clashes(
				rows,
				{ attribute: 'pa_width', spec: 'width', unit: 'in' },
				null,
				apart
			)
		).toBe( true );
		expect(
			clashes(
				rows,
				{ attribute: 'pa_width', spec: 'width', unit: 'in' },
				0,
				apart
			)
		).toBe( false );
		expect(
			clashes(
				rows,
				{ attribute: 'pa_width', spec: 'width', unit: 'in' },
				1,
				apart
			)
		).toBe( true );
		expect(
			clashes(
				rows,
				{ attribute: 'pa_width', spec: 'length', unit: 'mm' },
				null,
				apart
			)
		).toBe( false );
		expect(
			clashes( rows, { attribute: 'pa_width', spec: 'width' }, null, [] )
		).toBe( false );
	} );
} );

describe( 'a range of two columns, and columns carried (D-640)', () => {
	const chart: ListDescription = {
		id: 'sizes',
		name: 'cbuild_rows',
		label: 'Sizes',
		type: 'rows',
		value: '',
		max: 100,
		ordered: false,
		columns: [
			{
				id: 'size',
				name: '[size]',
				label: 'Size',
				type: 'text',
				value: '',
			},
			{
				id: 'deck_min',
				name: '[specs][deck_min]',
				label: 'Narrowest deck',
				type: 'text',
				value: '',
			},
			{
				id: 'deck_max',
				name: '[specs][deck_max]',
				label: 'Widest deck',
				type: 'text',
				value: '',
			},
			{
				id: 'set_size',
				name: '[specs][set_size]',
				label: 'Set',
				type: 'text',
				value: '',
			},
		],
		rows: [],
		carried: [ 'set_size' ],
		range: {
			id: 'deck_range',
			label: 'Deck range',
			from: 'deck_min',
			to: 'deck_max',
			message: 'The narrowest deck is wider than the widest deck.',
			words: { both: '%1$s to %2$s', from: 'From %s', to: 'Up to %s' },
			separator: ',',
		},
		words: {
			add: 'Add a size',
			edit: 'Edit the size',
			empty: '',
			full: '',
		},
	};
	const range = chart.range as NonNullable< ListDescription[ 'range' ] >;

	it( "reads a decimal in the shop's separator, a fraction and a mixed number, and nothing else", () => {
		expect( measured( '8,5', ',' ) ).toBe( 8.5 );
		expect( measured( ' 8 ', ',' ) ).toBe( 8 );
		expect( measured( '8 1/4', ',' ) ).toBe( 8.25 );
		expect( measured( '8-3/8', ',' ) ).toBe( 8.375 );
		expect( measured( '7/8', '.' ) ).toBe( 0.875 );
		expect( measured( '8.5', '.' ) ).toBe( 8.5 );
		for ( const unread of [
			'8.5',
			'',
			'wide',
			'8 1/0',
			'216mm',
			'-8',
			'8,',
			8,
		] ) {
			expect( measured( unread, ',' ) ).toBeNull();
		}
	} );

	it( 'is reversed only where both ends read and the first is over the second', () => {
		expect(
			reversed( { deck_min: '8,6', deck_max: '8 3/8' }, range )
		).toBe( true );
		expect(
			reversed( { deck_min: '8,375', deck_max: '8,375' }, range )
		).toBe( false );
		expect( reversed( { deck_min: '8', deck_max: '8,5' }, range ) ).toBe(
			false
		);
		expect( reversed( { deck_min: '9', deck_max: '' }, range ) ).toBe(
			false
		);
		// The server names what it cannot read.
		expect( reversed( { deck_min: 'wide', deck_max: '8' }, range ) ).toBe(
			false
		);
	} );

	it( 'says both ends, or the one there is, in the words it was given', () => {
		expect( spanned( { deck_min: '8', deck_max: '8,5' }, range ) ).toBe(
			'8 to 8,5'
		);
		expect( spanned( { deck_min: '8', deck_max: '' }, range ) ).toBe(
			'From 8'
		);
		expect( spanned( { deck_min: ' ', deck_max: '9' }, range ) ).toBe(
			'Up to 9'
		);
		expect( spanned( { deck_min: '', deck_max: '' }, range ) ).toBe( '' );
	} );

	it( 'is one column of the table and one field of the modal where its first column was, and a carried column is in neither', () => {
		expect( laidOut( chart ) ).toEqual( {
			table: [ 'size', 'deck_range' ],
			modal: [
				'size',
				{
					id: 'deck_range',
					label: 'Deck range',
					layout: { type: 'row', alignment: 'start' },
					children: [ 'deck_min', 'deck_max' ],
				},
			],
		} );
		const { carried, range: ends, ...plain } = chart;
		void carried;
		void ends;
		expect( laidOut( plain ) ).toEqual( {
			table: [ 'size', 'deck_min', 'deck_max', 'set_size' ],
			modal: [ 'size', 'deck_min', 'deck_max', 'set_size' ],
		} );
	} );

	it( 'posts a carried column with its row where it holds a value, and none where it holds none', () => {
		document.body.innerHTML = '<div id="server"></div>';
		const server = document.getElementById( 'server' ) as HTMLElement;
		post(
			server,
			chart,
			[
				{ size: '149', deck_min: '8', deck_max: '8,5', set_size: '2' },
				{ size: '159', deck_min: '', deck_max: '', set_size: '' },
			],
			false
		);
		const posted = Array.from(
			server.querySelectorAll< HTMLInputElement >( 'input' )
		).map( ( input ) => [ input.name, input.value ] );
		expect( posted ).toEqual( [
			[ 'cbuild_rows[0][size]', '149' ],
			[ 'cbuild_rows[0][specs][deck_min]', '8' ],
			[ 'cbuild_rows[0][specs][deck_max]', '8,5' ],
			[ 'cbuild_rows[0][specs][set_size]', '2' ],
			[ 'cbuild_rows[1][size]', '159' ],
			[ 'cbuild_rows[1][specs][deck_min]', '' ],
			[ 'cbuild_rows[1][specs][deck_max]', '' ],
		] );
	} );
} );

describe( 'what a list posts, to the letter', () => {
	let server: HTMLElement;
	beforeEach( () => {
		document.body.innerHTML =
			'<form><div id="server"><input name="cbuild[guide][0][size]" value="8"><input name="cbuild[guide][1][size]" value="" disabled></div></form>';
		server = document.getElementById( 'server' )!;
	} );
	afterEach( () => {
		document.body.innerHTML = '';
	} );

	it( "marks the server's controls it turned off and the hidden inputs it posts, and takes the last post's away", () => {
		post( server, list, [ { size: '10', from: 9, kept: false } ] );
		post( server, list, [ { size: '12', from: 9, kept: false } ] );
		const inputs = Array.from(
			server.querySelectorAll< HTMLInputElement >( 'input' )
		);
		expect(
			inputs.map( ( input ) => [
				input.name,
				input.type,
				input.value,
				input.disabled,
				input.getAttribute( 'data-cbuild-off' ),
				input.getAttribute( 'data-cbuild-posted' ),
			] )
		).toEqual( [
			[ 'cbuild[guide][0][size]', 'text', '8', true, '', null ],
			[ 'cbuild[guide][1][size]', 'text', '', true, null, null ],
			[ 'cbuild[guide][0][size]', 'hidden', '12', false, null, '' ],
			[
				'cbuild[guide][0][widths][from]',
				'hidden',
				'9',
				false,
				null,
				'',
			],
		] );
		expect( server.textContent ).toBe( '' );
	} );

	it( 'gives back only the controls it turned off, leaving one the server drew turned off as it was', () => {
		post( server, list, [ { size: '10', from: 9, kept: true } ] );
		release( server, list );
		const inputs = Array.from(
			server.querySelectorAll< HTMLInputElement >( 'input' )
		);
		expect(
			inputs.map( ( input ) => [
				input.disabled,
				input.hasAttribute( 'data-cbuild-off' ),
			] )
		).toEqual( [
			[ false, false ],
			[ true, false ],
		] );
	} );

	it( 'posts a column a row lacks as empty', () => {
		post( server, list, [ { from: 9 } ], false );
		expect(
			Array.from(
				server.querySelectorAll< HTMLInputElement >( '[type=hidden]' ),
				( input ) => [ input.name, input.value ]
			)
		).toEqual( [
			[ 'cbuild[guide][0][size]', '' ],
			[ 'cbuild[guide][0][widths][from]', '9' ],
		] );
	} );

	it( 'says a change from the last input it posted, where the server drew no control for the list', () => {
		const bare = document.createElement( 'div' );
		document.body.append( bare );
		const from: Array< EventTarget | null > = [];
		bare.addEventListener( 'change', ( event ) =>
			from.push( event.target )
		);
		post( bare, list, [ { size: '10', from: 9, kept: false } ] );
		expect( from ).toEqual( [ bare.lastElementChild ] );
		post( bare, list, [] );
		expect( from[ 1 ] ).toBe( bare );
	} );
} );

describe( 'a range and a carried column, to the letter', () => {
	const range = {
		id: 'deck_range',
		label: 'Deck range',
		from: 'deck_min',
		to: 'deck_max',
		message: 'No.',
		words: { both: '%1$s to %2$s', from: 'From %s', to: 'Up to %s' },
		separator: '.',
	};

	it( 'reads a fraction or mixed number whole, of any number of digits, and nothing around it', () => {
		expect( measured( '10 1/4', '.' ) ).toBe( 10.25 );
		expect( measured( '15/16', '.' ) ).toBe( 0.9375 );
		expect( measured( '1/16', '.' ) ).toBe( 0.0625 );
		expect( measured( 'x7/8', '.' ) ).toBeNull();
		expect( measured( '7/8x', '.' ) ).toBeNull();
		expect( measured( undefined, '.' ) ).toBeNull();
	} );

	it( 'is not reversed where its second end is not read', () => {
		expect( reversed( { deck_min: '9', deck_max: 'wide' }, range ) ).toBe(
			false
		);
		expect( reversed( { deck_min: '9' }, range ) ).toBe( false );
	} );

	it( 'says nothing of ends a row lacks, and reads each end without its spaces', () => {
		expect( spanned( {}, range ) ).toBe( '' );
		expect( spanned( { deck_max: '9' }, range ) ).toBe( 'Up to 9' );
		expect( spanned( { deck_min: '8' }, range ) ).toBe( 'From 8' );
		expect( spanned( { deck_min: '8', deck_max: ' 9 ' }, range ) ).toBe(
			'8 to 9'
		);
	} );

	// The 1.6.0 audit's S6-7: a string replace() read "$&" in a value as the match, and the second end's mark in the
	// first end's value was filled in turn.
	it( 'puts each end in as it is', () => {
		expect( spanned( { deck_min: '$&', deck_max: '%2$s' }, range ) ).toBe(
			'$& to %2$s'
		);
		expect( spanned( { deck_min: "$'" }, range ) ).toBe( "From $'" );
		expect( spanned( { deck_max: '$$' }, range ) ).toBe( 'Up to $$' );
	} );

	it( 'posts no carried column a row lacks', () => {
		document.body.innerHTML = '<div id="server"></div>';
		const server = document.getElementById( 'server' )!;
		post(
			server,
			{
				...list,
				columns: [ list.columns[ 0 ]! ],
				carried: [ 'size' ],
			},
			[ {} ],
			false
		);
		expect( server.childNodes ).toHaveLength( 0 );
		document.body.innerHTML = '';
	} );
} );
