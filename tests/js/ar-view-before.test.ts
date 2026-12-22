/**
 * The store's side of See it at real size before AR's opening is in (D-3940): the opening is in the 3D view's chunk,
 * so until the view has opened there is no AR, and each of the store's notices and presses does nothing.
 */
import { describe, expect, it } from 'vitest';
import {
	arAnswered,
	arAtRest,
	arChanged,
	arPicked,
	exitAr,
	offerAgain,
	pressAr,
	turnAr,
	unreal,
} from '../../assets/src/builder/ar-view';
import type { State } from '../../assets/src/builder/shape';

describe( 'See it at real size before the 3D view has opened', () => {
	it( 'hears every notice and press and does nothing, as there is no AR yet', async () => {
		const state = { ar: { ...arAtRest(), ready: true } } as State;
		expect( () => {
			arChanged();
			arPicked();
			arAnswered();
			offerAgain( state );
			turnAr( 1 );
			exitAr();
		} ).not.toThrow();
		await expect( pressAr( state ) ).resolves.toBeUndefined();
		unreal( state );
		expect( state.ar ).toEqual( arAtRest() );
	} );
} );
