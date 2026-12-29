/**
 * The view the editor asks for again (#405, #418, D-4094): what the editor said or placed while it was on its way, and
 * an upload chosen since, are the shopper's later choices, written on the view before it is shown. What the editor
 * did not change since is the server's.
 */
import { describe, expect, it } from 'vitest';
import { navigator } from './support/nav-mock';
import type { Art } from '../../assets/src/builder/graphic/client';
import type { Move } from '../../assets/src/builder/navigate';
import type { State } from '../../assets/src/builder/shape';
import {
	again,
	art,
	editor,
	layer,
	resetEditor,
	state,
} from './support/graphic-editor';

resetEditor();

/**
 * The view asked again, as the navigator was handed it.
 */
function asked(): Move & Required< Pick< Move, 'kept' > > {
	expect( navigator.go ).toHaveBeenCalledTimes( 1 );
	const move = navigator.go.mock.calls[ 0 ]?.[ 0 ] as Move;
	// TJS-14: a view asked with no `kept` would make each case below a no-op that passes.
	expect( move.kept ).toBeTypeOf( 'function' );
	return move as Move & Required< Pick< Move, 'kept' > >;
}

/**
 * A placement as the server answers it.
 *
 * @param at Where it is: x, y, width and turn.
 */
function placement( at: string ): Art {
	return { ...art( at ), band: 'sharp', edges: [] };
}

/**
 * The view the server answers with: the store's view as it was asked, the server's words and placement in it.
 *
 * @param shown Whether the view shows the editor.
 */
function answered( shown = true ): State[ 'view' ] {
	const view = state().view;
	const graphic = editor( { view } as State );
	graphic.shown = shown;
	graphic.said = 'the server’s';
	graphic.art = placement( '5,5,100000,0' );
	return view;
}

describe( 'the view asked again', () => {
	it( 'asks at the address it has, replacing the entry, and forgets the answer asked ahead', () => {
		const shop = state();
		again( shop );
		expect( navigator.forget ).toHaveBeenCalled();
		const move = asked();
		expect( move.history ).toBe( 'replace' );
		expect( String( new URLSearchParams( [ ...move.fields ] ) ) ).toBe(
			'cbuild%5Bdeck%5D=9&cbuild%5Bstep%5D=deck'
		);
		expect( move.fallback() ).toBeUndefined();
	} );

	it( 'keeps what the editor said since it was asked, and the server’s words where it said nothing new', () => {
		const shop = state();
		editor( shop ).said = 'before';
		again( shop );
		const same = answered();
		asked().kept( same );
		expect( editor( { view: same } as State ).said ).toBe( 'the server’s' );
		editor( shop ).said = 'refused';
		const late = answered();
		asked().kept( late );
		expect( editor( { view: late } as State ).said ).toBe( 'refused' );
	} );

	it( 'keeps a placement the server kept since, a copy drawn in the picture, and the server’s where none was', () => {
		const shop = state();
		again( shop );
		const same = answered();
		asked().kept( same );
		expect( editor( { view: same } as State ).art.at ).toBe(
			'5,5,100000,0'
		);
		expect( layer( { view: same } as State )?.src ).toBe( '' );
		const placed = placement( '10,20,300000,90' );
		placed.src = '/graphic.png';
		placed.styles.deck = 'inner';
		editor( shop ).art = placed;
		const late = answered();
		asked().kept( late );
		const kept = editor( { view: late } as State ).art;
		expect( kept ).toEqual( placed );
		expect( kept, 'a copy, not the store’s own' ).not.toBe( placed );
		expect( layer( { view: late } as State ) ).toMatchObject( {
			src: '/graphic.png',
			inner: 'inner',
		} );
	} );

	it( 'keeps an upload chosen since while it is on its way, and nothing of one that is not', () => {
		const shop = state();
		again( shop );
		const graphic = editor( shop );
		graphic.sending = 'Uploading your image.';
		graphic.progress = 50;
		graphic.chosen = 'deck.png';
		graphic.thumb = 'blob:deck';
		const idle = answered();
		asked().kept( idle );
		expect( editor( { view: idle } as State ) ).toMatchObject( {
			sending: '',
			progress: 0,
			chosen: '',
			thumb: '',
		} );
		shop.graphicSending = true;
		const busy = answered();
		asked().kept( busy );
		expect( editor( { view: busy } as State ) ).toMatchObject( {
			sending: 'Uploading your image.',
			progress: 50,
			chosen: 'deck.png',
			thumb: 'blob:deck',
		} );
	} );

	it( 'writes nothing on a view that hides the editor, or where the page shows none', () => {
		const shop = state();
		again( shop );
		editor( shop ).said = 'refused';
		const hidden = answered( false );
		asked().kept( hidden );
		expect( editor( { view: hidden } as State ).said ).toBe(
			'the server’s'
		);
		const none = answered();
		delete ( none as { graphic?: unknown } ).graphic;
		asked().kept( none );
		expect( none ).not.toHaveProperty( 'graphic' );
		delete ( shop.view as { graphic?: unknown } ).graphic;
		const after = answered();
		asked().kept( after );
		expect( editor( { view: after } as State ).said ).toBe(
			'the server’s'
		);
	} );
} );
