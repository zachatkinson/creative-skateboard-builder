/**
 * The editor's moves and keys (spec: The editor (A2)): drawn at once as the server writes them, sent as numbers.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { keyed, named } from '../../assets/src/builder/graphic/keys';
import {
	SCALE,
	STEP,
	decimal,
	framed,
	moved,
	sized,
	styles,
	written,
} from '../../assets/src/builder/graphic/place';

const PLACE = { x: 1000, y: -2000, width: 215900, height: 812800, turn: 0 };
const PIXELS = { width: 2550, height: 9600 };

describe( 'a move', () => {
	it( 'moves by 1/8 in, nose up, and leaves the rest', () => {
		expect( STEP ).toBe( 3175 );
		expect( moved( PLACE, 'up', PIXELS ) ).toEqual( {
			...PLACE,
			y: -5175,
		} );
		expect( moved( PLACE, 'down', PIXELS ) ).toEqual( {
			...PLACE,
			y: 1175,
		} );
		expect( moved( PLACE, 'left', PIXELS ) ).toEqual( {
			...PLACE,
			x: -2175,
		} );
		expect( moved( PLACE, 'right', PIXELS ) ).toEqual( {
			...PLACE,
			x: 4175,
		} );
	} );

	it( 'scales by its own shape and keeps its middle', () => {
		expect( SCALE ).toBe( 1.05 );
		expect( moved( PLACE, 'larger', PIXELS ) ).toEqual( {
			...PLACE,
			width: 226695,
			height: 853440,
		} );
		expect( moved( PLACE, 'smaller', PIXELS ) ).toEqual( {
			...PLACE,
			width: 205619,
			height: 774095,
		} );
		expect( sized( PLACE, 0.2, PIXELS ) ).toEqual( {
			...PLACE,
			width: 1,
			height: 4,
		} );
		expect( sized( PLACE, 100.5, PIXELS ).width ).toBe( 101 );
	} );

	it( 'turns in 90° turns and 1° steps, within one circle', () => {
		expect( moved( PLACE, 'right90', PIXELS ).turn ).toBe( 90 );
		expect( moved( PLACE, 'left90', PIXELS ).turn ).toBe( 270 );
		expect( moved( PLACE, 'right1', PIXELS ).turn ).toBe( 1 );
		expect( moved( PLACE, 'left1', PIXELS ).turn ).toBe( 359 );
		expect( moved( { ...PLACE, turn: 359 }, 'right1', PIXELS ).turn ).toBe(
			0
		);
		expect( moved( { ...PLACE, turn: 300 }, 'right90', PIXELS ) ).toEqual( {
			...PLACE,
			turn: 30,
		} );
	} );
} );

describe( 'what is sent and drawn', () => {
	it( 'is sent as four whole numbers', () => {
		expect( written( PLACE ) ).toBe( '1000,-2000,215900,0' );
		expect( written( { ...PLACE, x: 1.6, y: -0.4 } ) ).toBe(
			'2,0,215900,0'
		);
	} );

	it( 'writes a share as the server does, to four places', () => {
		expect( decimal( 50 ) ).toBe( '50' );
		expect( decimal( 12.34 ) ).toBe( '12.34' );
		expect( decimal( 1 / 3 ) ).toBe( '0.3333' );
		expect( decimal( 100 ) ).toBe( '100' );
		expect( decimal( 0 ) ).toBe( '0' );
		expect( decimal( 10.5 ) ).toBe( '10.5' );
	} );

	it( 'draws the graphic in the frame and in the bleed, turned', () => {
		const shown = styles(
			{ width: 247650, height: 844550 },
			{ width: 222250, height: 819150 },
			{ x: 0, y: 0, width: 215900, height: 812800, turn: 90 }
		);
		expect( shown.outside ).toBe(
			'--cbuild-layer-x:6.4103%;--cbuild-layer-y:1.8797%;--cbuild-layer-width:87.1795%;--cbuild-layer-height:96.2406%;rotate:90deg'
		);
		expect( shown.art ).toBe(
			'--cbuild-layer-x:1.4286%;--cbuild-layer-y:0.3876%;--cbuild-layer-width:97.1429%;--cbuild-layer-height:99.2248%;rotate:90deg'
		);
		expect(
			styles( { width: 0, height: 0 }, { width: 0, height: 0 }, PLACE )
				.art
		).toContain( '--cbuild-layer-width:21590000%' );
	} );

	it( "reads the frame from the editor's box", () => {
		expect( framed( '-123825 -422275 247650 844550' ) ).toEqual( {
			width: 247650,
			height: 844550,
		} );
		expect( framed( '' ) ).toEqual( { width: 0, height: 0 } );
	} );
} );

describe( 'the keys and the controls', () => {
	it( 'takes the arrows, plus and minus, and the brackets', () => {
		expect( keyed( 'ArrowUp' ) ).toBe( 'up' );
		expect( keyed( 'ArrowDown' ) ).toBe( 'down' );
		expect( keyed( 'ArrowLeft' ) ).toBe( 'left' );
		expect( keyed( 'ArrowRight' ) ).toBe( 'right' );
		expect( keyed( '+' ) ).toBe( 'larger' );
		expect( keyed( '=' ) ).toBe( 'larger' );
		expect( keyed( '-' ) ).toBe( 'smaller' );
		expect( keyed( '[' ) ).toBe( 'left1' );
		expect( keyed( ']' ) ).toBe( 'right1' );
		expect( keyed( 'Tab' ) ).toBeNull();
		expect( keyed( 'toString' ) ).toBeNull();
	} );

	it( 'takes the moves a control names, and no other', () => {
		for ( const move of [
			'up',
			'down',
			'left',
			'right',
			'larger',
			'smaller',
			'left90',
			'right90',
			'left1',
			'right1',
		] ) {
			expect( named( move ) ).toBe( move );
		}
		expect( named( 'fit' ) ).toBeNull();
		expect( named( undefined ) ).toBeNull();
	} );
} );

// COH-T-4 (D-3106): the server's styles for each placement, written by ArtViewTest from `Front\BuilderView\ArtView`,
// so the script's move, drawn before the server answers, is the server's to the character.
describe( 'a move drawn before the answer', () => {
	const cases = JSON.parse(
		readFileSync( join( __dirname, '../Fixtures/art-styles.json' ), 'utf8' )
	) as Record<
		string,
		{
			box: string;
			bleed: { width: number; height: number };
			place: {
				x: number;
				y: number;
				width: number;
				height: number;
				turn: number;
			};
			outside: string;
			art: string;
		}
	>;

	it( 'is drawn with the styles the server answers it with', () => {
		expect( Object.keys( cases ).length ).toBeGreaterThan( 3 );
		for ( const [ name, given ] of Object.entries( cases ) ) {
			expect( {
				name,
				...styles( framed( given.box ), given.bleed, given.place ),
			} ).toEqual( { name, outside: given.outside, art: given.art } );
		}
	} );
} );
