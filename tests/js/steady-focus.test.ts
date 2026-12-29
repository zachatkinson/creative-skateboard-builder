/**
 * A view on the same step keeps the control the shopper is on where it was (D-185), unless the view moved focus to an
 * element of its own: that focus's scroll stands, as the deck-alone panel's heading needs (D-4056).
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { steady } from '../../assets/src/builder/steady';
import { rooted } from '../../assets/src/builder/root';

/** The frames asked for, run by hand. */
let frames: FrameRequestCallback[] = [];

/** The builder: the step's picked radio, and the panel's heading. */
function builder(): HTMLElement {
	document.body.innerHTML =
		'<button id="outside">Outside</button>' +
		'<div class="cbuild"><div class="cbuild-step"><input type="radio" checked></div>' +
		'<h3 tabindex="-1">Your deck</h3></div>';
	const made = document.querySelector< HTMLElement >( '.cbuild' );
	rooted( made );
	return made as HTMLElement;
}

/** The step's picked radio, the control held: 100 px down before the view, 400 px after. */
function radio(): HTMLInputElement & { moves: () => void } {
	const picked = document.querySelector( 'input' ) as HTMLInputElement;
	let top = 100;
	picked.getBoundingClientRect = () => ( { top } ) as DOMRect;
	return Object.assign( picked, {
		moves: () => {
			top = 400;
		},
	} );
}

/** The frames run. */
function drawn(): void {
	const now = frames;
	frames = [];
	now.forEach( ( frame ) => frame( 0 ) );
}

describe( 'steady', () => {
	beforeEach( () => {
		frames = [];
		vi.spyOn( window, 'requestAnimationFrame' ).mockImplementation(
			( frame ) => frames.push( frame )
		);
		vi.spyOn( window, 'scrollBy' ).mockImplementation( () => undefined );
	} );

	afterEach( () => {
		vi.restoreAllMocks();
		rooted( null );
	} );

	it( 'leaves the scroll a focus the view moved made', () => {
		const made = builder();
		const picked = radio();
		steady( () => {
			picked.moves();
			made.querySelector< HTMLElement >( 'h3' )?.focus();
		} );
		drawn();
		expect( window.scrollBy ).not.toHaveBeenCalled();
	} );

	it( 'holds the control where the view left focus on the page', () => {
		builder();
		const picked = radio();
		steady( () => picked.moves() );
		drawn();
		expect( window.scrollBy ).toHaveBeenCalledWith( {
			top: 300,
			behavior: 'instant',
		} );
	} );

	it( 'holds it where focus stays outside the builder, or the view focuses the control held', () => {
		builder();
		const picked = radio();
		document.getElementById( 'outside' )?.focus();
		steady( () => picked.moves() );
		drawn();
		expect( window.scrollBy ).toHaveBeenCalledWith( {
			top: 300,
			behavior: 'instant',
		} );

		vi.mocked( window.scrollBy ).mockClear();
		builder();
		const again = radio();
		steady( () => {
			again.moves();
			again.focus();
		} );
		drawn();
		expect( window.scrollBy ).toHaveBeenCalledWith( {
			top: 300,
			behavior: 'instant',
		} );
	} );
} );
