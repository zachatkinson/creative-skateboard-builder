/**
 * The 3D view's script that does not load (F8, D-481): the board stays, the server's message says why, and the
 * failure is told as `load`. The chunk is a module that throws as it is imported, as one the network drops does.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement, stores } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';
import { reset } from '../../assets/src/builder/reset';
import '../../assets/src/builder/view';
import { scene } from './support/scene';

vi.mock( '../../assets/src/builder/three/index', () => {
	throw new Error( 'The chunk did not load.' );
} );

interface Defined {
	state: {
		view: Record< string, unknown >;
		status: string;
		three: {
			open: boolean;
			loading: boolean;
			failed: boolean;
			playing: boolean;
		};
	};
	actions: { three: () => Promise< void > };
	callbacks: { init: () => void };
}

const { state, actions, callbacks } = stores.get( NAME )!.definition as Defined;

beforeEach( () => {
	reset();
	state.three = {
		open: false,
		loading: false,
		failed: false,
		playing: false,
	};
	state.status = '';
	state.view = { kit: 7, step: { slot: 'deck' }, scene: scene() };
} );

afterEach( () => {
	document.body.innerHTML = '';
	vi.restoreAllMocks();
} );

describe( 'a 3D view whose script does not load', () => {
	it( 'goes back to the board with the server’s message, and says it failed to load', async () => {
		const warned = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => undefined );
		document.body.innerHTML = `
			<div class="cbuild">
				<p class="cbuild__status"></p>
				<div class="cbuild-3d__stage"><canvas class="cbuild-3d__canvas"></canvas></div>
				<p class="cbuild-3d__failed">The 3D view can’t be shown here.</p>
			</div>`;
		setElement(
			document.querySelector< HTMLElement >( '.cbuild__status' )
		);
		callbacks.init();
		const told: unknown[] = [];
		document
			.querySelector( '.cbuild' )!
			.addEventListener( 'cbuild:3d-failed', ( event ) =>
				told.push( ( event as CustomEvent ).detail )
			);
		await actions.three();
		expect( state.three ).toEqual( {
			open: false,
			loading: false,
			failed: true,
			playing: false,
		} );
		expect( state.status ).toBe( 'The 3D view can’t be shown here.' );
		expect( told ).toEqual( [ { kit: 7, reason: 'load' } ] );
		expect( warned.mock.calls[ 0 ]![ 0 ] ).toBe(
			'The 3D view stopped (load).'
		);
	} );
} );
