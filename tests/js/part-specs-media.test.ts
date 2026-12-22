/**
 * The product screen's script (D-083, D-086): the Layer image field and the Picture card, which open the media modal.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { layers, type Chosen, type Media } from '../../assets/src/admin/media';
import { focus } from './support/part-specs';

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

	// On pages of their own, which no earlier test has bound, so each one's own watch is the one that hears.
	it( 'shows the button of a variation that arrives later, and ignores other clicks', async () => {
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = '<div id="variable_product_options"></div>';
		const { media, opened } = modal( undefined );
		layers( page, media );
		page.getElementById( 'variable_product_options' )?.insertAdjacentHTML(
			'beforeend',
			markup()
		);
		await Promise.resolve();
		const button = page.querySelector< HTMLButtonElement >(
			'.cbuild-layer__choose'
		);
		expect( button?.hidden ).toBe( false );
		page.querySelector( 'input' )?.click();
		button?.setAttribute( 'data-cbuild-layer', 'nowhere' );
		button?.click();
		expect( opened ).not.toHaveBeenCalled();
	} );

	// F4-8 (D-3939): only a variation's fields arrive late, inside WooCommerce's variations box, so only it is
	// watched; a page without it, the Build tab, is not watched at all.
	it( 'watches only the variations box, and nothing on a page without one', async () => {
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = '<div id="elsewhere"></div>';
		layers( page, modal( undefined ).media );
		page.getElementById( 'elsewhere' )?.insertAdjacentHTML(
			'beforeend',
			markup()
		);
		await Promise.resolve();
		expect(
			page.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
				?.hidden
		).toBe( true );
		const boxed = document.implementation.createHTMLDocument( '' );
		boxed.body.innerHTML =
			'<div id="variable_product_options"></div><div id="elsewhere"></div>';
		layers( boxed, modal( undefined ).media );
		boxed
			.getElementById( 'elsewhere' )
			?.insertAdjacentHTML( 'beforeend', markup() );
		await Promise.resolve();
		expect(
			boxed.querySelector< HTMLButtonElement >( '.cbuild-layer__choose' )
				?.hidden
		).toBe( true );
	} );

	it( 'shows the button of a variation that arrives deep inside a row already on the page', async () => {
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML =
			'<div id="variable_product_options"><div id="variations"><div id="row"></div></div></div>';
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

	// On a page of its own with WooCommerce's variations box, where a variation's fields arrive (F4-8, D-3939).
	it( 'shows a Remove that arrives later, and leaves one that names no field, or a field with no preview or Choose', () => {
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = '<div id="variable_product_options"></div>';
		const box = page.getElementById( 'variable_product_options' )!;
		const here = < T extends HTMLElement >( selector: string ) =>
			page.querySelector< T >( selector ) as T;
		layers( page, media );
		box.innerHTML = markup();
		return Promise.resolve().then( () => {
			expect( here( '.cbuild-layer__remove' ).hidden ).toBe( false );
			here( 'figure' ).remove();
			here( '.cbuild-layer__choose' ).remove();
			here< HTMLButtonElement >( '.cbuild-layer__remove' ).click();
			expect(
				here< HTMLInputElement >( '#cbuild-spec-layer' ).value
			).toBe( '' );
			const stray = Object.assign( page.createElement( 'button' ), {
				className: 'cbuild-layer__remove',
			} );
			box.append( stray );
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
