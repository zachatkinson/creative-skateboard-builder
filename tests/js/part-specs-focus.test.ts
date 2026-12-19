/**
 * The product screen's script (D-083, D-086): where focus goes once the address has opened its target, and that it stays in view.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { open } from '../../assets/src/admin/part-link';
import { settle } from '../../assets/src/admin/settle';
import {
	focus,
	jQuery,
	recordScrolling,
	screen,
	scrolled,
	variation,
} from './support/part-specs';

recordScrolling();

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
