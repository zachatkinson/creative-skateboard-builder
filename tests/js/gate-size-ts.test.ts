/**
 * Gate 27 over the TypeScript (S5-1, D-1117): a module or class over 600 lines, or a function over 60, is refused.
 */
import { describe, expect, it } from 'vitest';
// @ts-expect-error The gate is a plain module of the tools.
import { files, over } from '../../tools/gate-size-ts.mjs';

/**
 * A body of so many lines.
 *
 * @param count How many lines.
 */
function body( count: number ): string {
	return Array.from(
		{ length: count },
		( _, at ) => `\tconst a${ at } = ${ at };`
	).join( '\n' );
}

describe( 'gate 27 over TypeScript', () => {
	it( 'passes a function of 60 lines, and refuses one of 61, an arrow and a method alike', () => {
		expect(
			over( 'a.ts', `function fits() {\n${ body( 58 ) }\n}\n` )
		).toEqual( [] );
		expect(
			over( 'a.ts', `function long() {\n${ body( 59 ) }\n}\n` )
		).toEqual( [ 'a.ts:1 long: 61 lines, over 60' ] );
		expect(
			over(
				'a.ts',
				`// A note.\nconst arrow = () => {\n${ body( 59 ) }\n};\n`
			)
		).toEqual( [ 'a.ts:2 arrow: 61 lines, over 60' ] );
		expect(
			over( 'a.ts', `class A {\n\tm() {\n${ body( 59 ) }\n\t}\n}\n` )
		).toEqual( [ 'a.ts:2 m: 61 lines, over 60' ] );
	} );

	it( 'refuses a module of 601 lines', () => {
		const lines = Array.from(
			{ length: 601 },
			( _, at ) => `export const a${ at } = ${ at };`
		).join( '\n' );
		expect( over( 'b.ts', `${ lines }\n` ) ).toEqual( [
			'b.ts: 601 lines, over 600',
		] );
		expect(
			over( 'b.ts', `${ lines.split( '\n' ).slice( 1 ).join( '\n' ) }\n` )
		).toEqual( [] );
	} );

	// D-1296: a stylesheet is held to the module's ceiling, 600 lines, with no allow list.
	it( 'refuses a stylesheet of 601 lines, and reads every one in assets/src', () => {
		const rules = Array.from(
			{ length: 601 },
			( _, at ) => `.a${ at } { color: red; }`
		).join( '\n' );
		expect( over( 'c.scss', `${ rules }\n` ) ).toEqual( [
			'c.scss: 601 lines, over 600',
		] );
		expect(
			over(
				'c.scss',
				`${ rules.split( '\n' ).slice( 1 ).join( '\n' ) }\n`
			)
		).toEqual( [] );
		expect( files( 'assets/src' ) ).toEqual(
			expect.arrayContaining( [
				expect.stringMatching( /builder[\\/]style\.scss$/ ),
			] )
		);
	} );

	// D-1573: a plain stylesheet is held to the same ceiling, and read where it lies.
	it( 'refuses a .css file of 601 lines, and reads the plain stylesheets in assets/src', () => {
		const rules = Array.from(
			{ length: 601 },
			( _, at ) => `.a${ at } { color: red; }`
		).join( '\n' );
		expect( over( 'c.css', `${ rules }\n` ) ).toEqual( [
			'c.css: 601 lines, over 600',
		] );
		expect( files( 'assets/src' ) ).toEqual(
			expect.arrayContaining( [ expect.stringMatching( /\.css$/ ) ] )
		);
	} );
} );
