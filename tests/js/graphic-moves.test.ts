/**
 * COH-C-2 (the 1.9.0 release audit; D-2354): the editor's moves are said once, in `MOVES`, and the controls the
 * server draws name only moves the store knows, each of which it takes.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { MOVES, keyed, named } from '../../assets/src/builder/graphic-keys';
import { TURNS, moved } from '../../assets/src/builder/graphic/place';

describe( "the editor's moves", () => {
	// #377 (D-3821): the controls are the two turns and Adjust's steppers; the 1° and 15° turns and the far moves are
	// the keys' alone.
	it( 'are each a move a control of graphic.php names or a key makes, and the controls name no other', () => {
		const template = readFileSync(
			join( __dirname, '../../templates/builder/graphic.php' ),
			'utf8'
		);
		const drawn = [ ...template.matchAll( /data-move="([^"]*)"/g ) ].map(
			( [ , move ] ) => move
		);
		expect( [ ...drawn ].sort() ).toEqual( [
			'down',
			'larger',
			'left',
			'left90',
			'right',
			'right90',
			'smaller',
			'up',
		] );
		const keys = [
			'ArrowUp',
			'ArrowDown',
			'ArrowLeft',
			'ArrowRight',
			'+',
			'-',
			'[',
			']',
			'{',
			'}',
		];
		const made = keys.map( ( key ) => keyed( key ) );
		expect( [ ...new Set( [ ...drawn, ...made ] ) ].sort() ).toEqual(
			[ ...MOVES ].sort()
		);
	} );

	// Shift is the chunk's (#377, D-3821): a move goes eight steps, a 1° turn 15°, and the rest as without it.
	it( 'with Shift, move eight steps and turn 15°', () => {
		expect( keyed( 'ArrowUp' ) ).toBe( 'up' );
		expect( keyed( '{' ) ).toBe( 'left15' );
		expect( keyed( '}' ) ).toBe( 'right15' );
		const place = { x: 0, y: 0, width: 100, height: 50, turn: 10 };
		const size = { width: 2, height: 1 };
		expect(
			( [ 'up', 'down', 'left', 'right' ] as const ).map( ( move ) => {
				const { x, y } = moved( place, move, size, true );
				return [ x, y ];
			} )
		).toEqual( [
			[ 0, -25400 ],
			[ 0, 25400 ],
			[ -25400, 0 ],
			[ 25400, 0 ],
		] );
		expect(
			(
				[
					'left1',
					'right1',
					'left15',
					'right15',
					'left90',
					'right90',
				] as const
			 ).map( ( turn ) => moved( place, turn, size, true ).turn )
		).toEqual( [ 355, 25, 355, 25, 280, 100 ] );
		expect( moved( place, 'larger', size, true ) ).toEqual(
			moved( place, 'larger', size )
		);
	} );

	it( 'are each named, and nothing else is', () => {
		for ( const move of MOVES ) {
			expect( named( move ) ).toBe( move );
		}
		for ( const other of [ 'turn', 'UP', '', undefined, 'left90 ' ] ) {
			expect( named( other ) ).toBeNull();
		}
	} );

	it( 'turn 90°, 1° or 15°, to the left or the right', () => {
		const place = { x: 0, y: 0, width: 100, height: 50, turn: 10 };
		const turns = (
			[
				'left90',
				'right90',
				'left1',
				'right1',
				'left15',
				'right15',
			] as const
		 ).map(
			( turn ) => moved( place, turn, { width: 2, height: 1 } ).turn
		);
		expect( turns ).toEqual( [ 280, 100, 9, 11, 355, 25 ] );
		expect( Object.keys( TURNS ) ).toEqual( [
			'left90',
			'right90',
			'left1',
			'right1',
			'left15',
			'right15',
		] );
	} );
} );
