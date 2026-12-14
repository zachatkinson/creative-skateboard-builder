/**
 * "Build a complete with this deck" follows the variation chosen (assets/src/inline/start-follow.ts, S7-5): through
 * WooCommerce's jQuery events, the button's address becomes the variation's where the server gave one, and its own
 * where not. jQuery is a double here, with the few calls the script makes.
 */
import { afterEach, expect, it, vi } from 'vitest';

type Heard = ( event: unknown, found?: { variation_id: number } ) => void;

/**
 * A jQuery double: what it was readied with, the events each form listened to, and the links it found.
 */
function double() {
	const heard: Record< string, Heard > = {};
	const forms: string[] = [];
	const wrap = ( what: string | HTMLElement ) => ( {
		on( events: string, each: Heard ) {
			forms.push( String( what ) );
			heard[ events ] = each;
			return this;
		},
		each( each: ( this: HTMLElement ) => void ) {
			document
				.querySelectorAll< HTMLElement >( String( what ) )
				.forEach( ( element ) => each.call( element ) );
			return this;
		},
		data( key: string ) {
			const element = what as HTMLElement;
			const raw = element.dataset[ key ] ?? undefined;
			return 'cbuildStarts' === key && raw ? JSON.parse( raw ) : raw;
		},
		attr( name: string, value: string ) {
			( what as HTMLElement ).setAttribute( name, value );
			return this;
		},
	} );
	function jQuery( what: unknown ) {
		if ( 'function' === typeof what ) {
			what( jQuery );
			return undefined;
		}
		return wrap( what as string | HTMLElement );
	}
	return { jQuery, heard, forms };
}

/**
 * Run the script once, as WooCommerce's variation script is followed by it.
 */
async function run(): Promise< void > {
	vi.resetModules();
	await import( '../../assets/src/inline/start-follow' );
}

afterEach( () => {
	vi.unstubAllGlobals();
	document.body.innerHTML = '';
} );

it( 'sends the button to the variation chosen, to its own where the variation is not one of its, and back on a reset', async () => {
	document.body.innerHTML =
		'<form class="variations_form"></form>' +
		`<a class="cbuild-start__link" href="/own" data-cbuild-start="/own" data-cbuild-starts='{"12":"/twelve"}'>Build</a>` +
		'<a class="cbuild-start__link" href="/plain">Plain</a>';
	const { jQuery, heard, forms } = double();
	vi.stubGlobal( 'jQuery', jQuery );
	await run();
	expect( forms ).toEqual( [ '.variations_form' ] );
	const [ link, plain ] = Array.from(
		document.querySelectorAll( '.cbuild-start__link' )
	) as [ Element, Element ];
	const changed = heard[ 'found_variation reset_data' ]!;
	changed( {}, { variation_id: 12 } );
	expect( link.getAttribute( 'href' ) ).toBe( '/twelve' );
	expect( plain.getAttribute( 'href' ) ).toBe( '/plain' );
	changed( {}, { variation_id: 13 } );
	expect( link.getAttribute( 'href' ) ).toBe( '/own' );
	changed( {}, { variation_id: 12 } );
	changed( {} );
	expect( link.getAttribute( 'href' ) ).toBe( '/own' );
} );

it( 'keeps its own address where it carries no variations', async () => {
	document.body.innerHTML =
		'<a class="cbuild-start__link" href="/own" data-cbuild-start="/own" data-cbuild-starts="">Build</a>';
	const { jQuery, heard } = double();
	vi.stubGlobal( 'jQuery', jQuery );
	await run();
	heard[ 'found_variation reset_data' ]!( {}, { variation_id: 12 } );
	expect(
		document.querySelector( '.cbuild-start__link' )!.getAttribute( 'href' )
	).toBe( '/own' );
} );

it( 'does nothing on a page with no jQuery', async () => {
	document.body.innerHTML =
		'<a class="cbuild-start__link" href="/own" data-cbuild-start="/own" data-cbuild-starts="">Build</a>';
	const before = document.body.innerHTML;
	vi.stubGlobal( 'jQuery', undefined );
	await run();
	// ALL-L5-2: the link is left as the server drew it, not only nothing thrown.
	expect( document.body.innerHTML ).toBe( before );
} );
