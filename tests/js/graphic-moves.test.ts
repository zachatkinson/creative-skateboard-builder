/**
 * COH-C-2 (the 1.9.0 release audit; D-2354): the editor's moves are said once, in `MOVES`, and the controls the
 * server draws name only moves the store knows, each of which it takes.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { MOVES, TURNS, named } from '../../assets/src/builder/graphic/keys';
import { moved } from '../../assets/src/builder/graphic/place';

describe( "the editor's moves", () => {
	it( 'are each a move a control of graphic.php names, and the controls name no other', () => {
		const template = readFileSync(
			join( __dirname, '../../templates/builder/graphic.php' ),
			'utf8'
		);
		const drawn = [ ...template.matchAll( /data-move="([^"]*)"/g ) ].map(
			( [ , move ] ) => move
		);
		expect( [ ...drawn ].sort() ).toEqual( [ ...MOVES ].sort() );
	} );

	it( 'are each named, and nothing else is', () => {
		for ( const move of MOVES ) {
			expect( named( move ) ).toBe( move );
		}
		for ( const other of [ 'turn', 'UP', '', undefined, 'left90 ' ] ) {
			expect( named( other ) ).toBeNull();
		}
	} );

	it( 'turn 90° or 1°, to the left or the right', () => {
		const place = { x: 0, y: 0, width: 100, height: 50, turn: 10 };
		const turns = (
			[ 'left90', 'right90', 'left1', 'right1' ] as const
		 ).map(
			( turn ) => moved( place, turn, { width: 2, height: 1 } ).turn
		);
		expect( turns ).toEqual( [ 280, 100, 9, 11 ] );
		expect( Object.keys( TURNS ) ).toEqual( [
			'left90',
			'right90',
			'left1',
			'right1',
		] );
	} );
} );
