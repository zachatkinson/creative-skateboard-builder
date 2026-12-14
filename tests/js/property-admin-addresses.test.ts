/**
 * Properties of what the admin's scripts read from the page's address and from the descriptions the server printed
 * (build-link.ts, part-link.ts and form/printed.ts; M20 item 4, D-2120): an address of any text names one of the
 * screen's own fields or nothing, and opening it never throws; a description of any text is read as JSON or refused
 * with an error that names it.
 */
import fc from 'fast-check';
import { describe, expect, it, vi } from 'vitest';
import {
	field as buildField,
	find,
	open,
} from '../../assets/src/admin/build-link';
import { field as partField, named } from '../../assets/src/admin/part-link';
import { described } from '../../assets/src/admin/form/printed';

/** A fragment of any text, and ones shaped like the screens' own, so the generator reaches them often. */
const hash = fc.oneof(
	fc.string().map( ( text ) => `#${ text }` ),
	fc.string(),
	fc
		.tuple(
			fc.constantFrom(
				'#cbuild-kit',
				'#cbuild-kit-',
				'#cbuild-spec-',
				'#cbuild_variation_',
				'#cbuild_part_specs',
				'#cbuild_stock'
			),
			fc.stringMatching( /^[a-z0-9_-]{0,12}$/ ),
			fc.string( { maxLength: 3 } )
		)
		.map( ( parts ) => parts.join( '' ) )
);

describe( "an address's fragment, of any text", () => {
	it( "names one of the Build tab's own fields, as the fragment itself, or nothing", () => {
		fc.assert(
			fc.property( hash, ( text ) => {
				const id = buildField( text );
				expect(
					null === id ||
						( `#${ id }` === text &&
							/^cbuild-kit(-[a-z0-9_]+)+$/.test( id ) )
				).toBe( true );
			} )
		);
	} );

	it( "names one of the part's own fields, a variation's number or the panel, or nothing", () => {
		fc.assert(
			fc.property( hash, ( text ) => {
				const id = partField( text );
				expect(
					null === id ||
						( `#${ id }` === text &&
							/^cbuild-spec-[a-z]+(-[a-z]+)*$/.test( id ) )
				).toBe( true );
				const part = named( text );
				expect(
					null === part ||
						( 'panel' === part && '#cbuild_part_specs' === text ) ||
						( /^\d+$/.test( part ) &&
							`#cbuild_variation_${ part }` === text )
				).toBe( true );
			} )
		);
	} );

	// ALL-R-6 and ALL-R-7 (D-2964): the generator above gives a fragment a reader takes in fewer than one run in
	// three, and a reader that names nothing passes both properties above. Fragments of the screens' own shapes are
	// each named.
	it( "names every fragment of the Build tab's and the part's own shapes", () => {
		const words = ( letters: RegExp, most: number ) =>
			fc
				.array( fc.stringMatching( letters ), {
					minLength: 1,
					maxLength: most,
				} )
				.map( ( parts ) => parts.join( '-' ) );
		fc.assert(
			fc.property(
				words( /^[a-z0-9_]{1,8}$/, 4 ),
				words( /^[a-z]{1,8}$/, 3 ),
				fc.nat(),
				( kit, spec, variation ) => {
					expect( buildField( `#cbuild-kit-${ kit }` ) ).toBe(
						`cbuild-kit-${ kit }`
					);
					expect( partField( `#cbuild-spec-${ spec }` ) ).toBe(
						`cbuild-spec-${ spec }`
					);
					expect( named( `#cbuild_variation_${ variation }` ) ).toBe(
						String( variation )
					);
				}
			)
		);
		expect( named( '#cbuild_part_specs' ) ).toBe( 'panel' );
	} );

	// ALL-L4-7: the tab is opened and the field reached where the fragment names one on the page, and nothing moves
	// where it names none.
	it( 'opens the Build tab at it, or leaves the page, and never throws', () => {
		document.body.innerHTML =
			'<ul class="product_data_tabs wc-tabs"><li class="cbuild_build_options"><a href="#cbuild_build">Build</a></li></ul>' +
			'<div id="cbuild_build"><p id="cbuild-kit-slots"><input id="cbuild-kit-slots-0-units"></p></div>';
		const input = document.querySelector( 'input' )!;
		input.scrollIntoView = () => undefined;
		const clicked = vi.fn();
		document.querySelector( 'a' )!.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			clicked();
		} );
		const seen = { reached: 0, left: 0 };
		try {
			fc.assert(
				fc.property(
					fc.oneof(
						hash,
						fc.constantFrom(
							'#cbuild-kit-slots-0-units',
							'#cbuild-kit-slots-0-units-x',
							'#cbuild-kit-slots'
						)
					),
					( text ) => {
						clicked.mockClear();
						input.blur();
						expect( () => open( document, text ) ).not.toThrow();
						const id = buildField( text );
						const reached =
							null !== id && null !== find( document, id );
						seen[ reached ? 'reached' : 'left' ]++;
						expect( clicked ).toHaveBeenCalledTimes(
							reached ? 1 : 0
						);
						expect(
							input.ownerDocument.activeElement === input
						).toBe( reached );
					}
				)
			);
		} finally {
			document.body.innerHTML = '';
		}
		expect( seen.reached ).toBeGreaterThan( 0 );
		expect( seen.left ).toBeGreaterThan( 0 );
	} );
} );

describe( 'a description the server printed, of any text', () => {
	it( 'is read as its JSON, or refused with an error that names it', () => {
		fc.assert(
			fc.property(
				fc.oneof(
					fc.jsonValue().map( ( value ) => JSON.stringify( value ) ),
					fc.string()
				),
				( text ) => {
					const box = document.createElement( 'div' );
					const script = document.createElement( 'script' );
					script.className = 'cbuild-form__description';
					script.type = 'application/json';
					script.textContent = text;
					box.append( script );
					const read = ( reader: () => unknown ) => {
						try {
							return { value: reader() };
						} catch ( why ) {
							return { refused: ( why as Error ).message };
						}
					};
					// The description is the JSON, or refused in the words that name it where JSON can't read it.
					const json = read( () => JSON.parse( text ) );
					expect(
						read( () =>
							described(
								box,
								'.cbuild-form__description',
								'The form'
							)
						)
					).toEqual(
						'value' in json
							? json
							: {
									refused:
										'The form has no description the script can read.',
								}
					);
				}
			)
		);
	} );
} );
