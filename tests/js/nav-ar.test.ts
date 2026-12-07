/**
 * The navigator's picks and answers reach See it at real size (#257, D-2170): a pick holds Quick Look, and the end of
 * every wait, an answer or none, hands it the answer.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { setConfig } from './support/interactivity';
import { arAnswered, arPicked } from '../../assets/src/builder/ar-view';
import { NAME } from '../../assets/src/builder/name';
import { nav, picks, resetNav } from '../../assets/src/builder/nav';
import type { State } from '../../assets/src/builder/shape';

vi.mock( '../../assets/src/builder/ar-view', () => ( {
	arPicked: vi.fn(),
	arAnswered: vi.fn(),
} ) );

afterEach( () => {
	resetNav();
	vi.clearAllMocks();
} );

describe( 'the navigator and See it at real size (#257)', () => {
	it( 'holds Quick Look on a pick', () => {
		picks();
		expect( arPicked ).toHaveBeenCalledOnce();
		expect( arAnswered ).not.toHaveBeenCalled();
	} );

	it( 'hands Quick Look the answer when the wait ends, with or without one', () => {
		setConfig( NAME, { endpoint: 'https://shop.example/state' } );
		const state = { pending: false, drawing: false } as unknown as State;
		picks();
		nav( state ).drop();
		expect( arAnswered ).toHaveBeenCalledOnce();
		expect( state.pending ).toBe( false );
	} );
} );
