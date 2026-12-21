/**
 * The editor's chunk (spec: The editor (A2)): what it says about the resolution and the safe area, politely and at most once a second.
 */
import { describe, expect, it, vi } from 'vitest';
import './support/nav-mock';
import { SAYING } from '../../assets/src/builder/graphic/said';
import {
	answer,
	art,
	frame,
	hush,
	resetEditor,
	say,
	sent,
	state,
} from './support/graphic-editor';

resetEditor();

describe( 'what the editor says', () => {
	it( 'says the resolution alone where the graphic is inside the safe area', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'300 DPI at print size. It will print sharp.'
		);
	} );

	it( "says the server's sentences as it sends them, not joined by the script (U-1, D-3545)", async () => {
		const shop = state();
		// A language may put two sentences together with another space, or none: the server's pattern decides.
		sent.mockResolvedValue(
			answer( 200, {
				...art( '0,0,203200,0', 'Première phrase.' ),
				safe: 'Deuxième phrase.',
				bare: 'Troisième phrase.',
				spoken: 'Première phrase.\u00a0Deuxième phrase.\u00a0Troisième phrase.',
			} )
		);
		await frame( shop, 'fit' );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'Première phrase.\u00a0Deuxième phrase.\u00a0Troisième phrase.'
		);
	} );

	it( 'says the edges the graphic leaves blank after the safe area (#343, D-3181)', async () => {
		const shop = state();
		sent.mockResolvedValue(
			answer( 200, {
				...art( '0,0,203200,0' ),
				safe: 'Part of your graphic is outside the safe area at the nose.',
				bare: 'The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.',
				// As ArtView puts the three together (D-3545): the script says it, and joins nothing itself.
				spoken: '300 DPI at print size. It will print sharp. Part of your graphic is outside the safe area at the nose. The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.',
			} )
		);
		await frame( shop, 'fit' );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'300 DPI at print size. It will print sharp. Part of your graphic is outside the safe area at the nose. The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.'
		);
	} );

	it( 'says the resolution and the safe area, at most once a second, the last of them', async () => {
		const shop = state();
		sent.mockResolvedValue(
			answer( 200, {
				...art(
					'0,0,222250,0',
					'296 DPI at print size. It may print soft.'
				),
				safe: 'Part of your graphic is outside the safe area at the nose.',
				spoken: '296 DPI at print size. It may print soft. Part of your graphic is outside the safe area at the nose.',
			} )
		);
		await frame( shop, 'fill' );
		expect(
			JSON.parse( String( sent.mock.calls[ 0 ]?.[ 1 ]?.body ) )
		).toEqual( {
			kit: 7,
			deck: 9,
			frame: 'fill',
		} );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'296 DPI at print size. It may print soft. Part of your graphic is outside the safe area at the nose.'
		);
		let sets = 0;
		let value = shop.graphicSaid;
		Object.defineProperty( shop, 'graphicSaid', {
			get: () => value,
			set: ( words: string ) => {
				sets++;
				value = words;
			},
		} );
		say( shop, 'one' );
		say( shop, 'two' );
		await vi.advanceTimersByTimeAsync( SAYING - 1 );
		expect( shop.graphicSaid ).toContain( '296 DPI' );
		await vi.advanceTimersByTimeAsync( 1 );
		expect( shop.graphicSaid ).toBe( 'two' );
		expect( sets, 'said once, not once for each' ).toBe( 1 );
	} );
} );

// F2-17 (D-3946): what waits to be said is left unsaid by hush(): anything, or only the words given.
describe( 'what waits to be said', () => {
	it( 'is left unsaid by a hush of anything, or of those words, and said past a hush of others', async () => {
		const outcomes: string[] = [];
		for ( const hushed of [ undefined, 'waiting', 'other' ] ) {
			const shop = state();
			// Said now, so what comes next waits its second.
			say( shop, 'first' );
			await vi.advanceTimersByTimeAsync( 0 );
			say( shop, 'waiting' );
			hush( hushed );
			await vi.advanceTimersByTimeAsync( SAYING );
			outcomes.push( shop.graphicSaid );
			await vi.advanceTimersByTimeAsync( 2 * SAYING );
		}
		expect( outcomes ).toEqual( [ 'first', 'first', 'waiting' ] );
	} );
} );
