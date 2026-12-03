/**
 * The builder's events (C-30): one tell() dispatches each `cbuild:*` event, bubbling, from the builder's element or
 * the one handed.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { rooted } from '../../assets/src/builder/root';
import { tell } from '../../assets/src/builder/tell';

afterEach( () => {
	rooted( null );
	document.body.innerHTML = '';
} );

describe( 'tell', () => {
	it( 'dispatches the named event from the builder, bubbling, with what happened', () => {
		const builder = document.createElement( 'div' );
		document.body.append( builder );
		rooted( builder );
		const heard = vi.fn();
		document.addEventListener( 'cbuild:pick', heard );
		tell( 'cbuild:pick', { kit: 7, slot: 'deck', part: 12 } );
		document.removeEventListener( 'cbuild:pick', heard );
		expect( heard ).toHaveBeenCalledTimes( 1 );
		const event = heard.mock.calls[ 0 ]![ 0 ] as CustomEvent;
		expect( event.type ).toBe( 'cbuild:pick' );
		expect( event.target ).toBe( builder );
		expect( event.bubbles ).toBe( true );
		expect( event.detail ).toEqual( { kit: 7, slot: 'deck', part: 12 } );
	} );

	it( 'dispatches from the element handed, and from nothing where there is none', () => {
		const other = document.createElement( 'section' );
		document.body.append( other );
		const heard = vi.fn();
		document.addEventListener( 'cbuild:rendered', heard );
		tell( 'cbuild:rendered', { kit: 7 }, other );
		tell( 'cbuild:rendered', { kit: 7 } );
		tell( 'cbuild:rendered', { kit: 7 }, null );
		document.removeEventListener( 'cbuild:rendered', heard );
		expect( heard ).toHaveBeenCalledTimes( 1 );
		expect( ( heard.mock.calls[ 0 ]![ 0 ] as Event ).target ).toBe( other );
	} );
} );
