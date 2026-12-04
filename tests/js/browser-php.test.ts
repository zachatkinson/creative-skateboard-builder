/**
 * tools/browser-php.mjs: who uses each PHP file, as the focused browser run reads it (D-1531).
 */
import { describe, expect, it } from 'vitest';
// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
import { usersOf } from '../../tools/browser-php.mjs';

describe( 'usersOf', () => {
	it( 'counts a sibling named by its short name as a user of it', () => {
		const files = [ 'src/Front/Alpha.php', 'src/Front/Beta.php' ];
		const code: Record< string, string > = {
			'src/Front/Alpha.php':
				'<?php class Alpha { function a() { return new Beta(); } }',
			'src/Front/Beta.php': '<?php class Beta {}',
		};
		const users = usersOf( files, ( file: string ) => code[ file ] );
		expect( [ ...users.get( 'src/Front/Beta.php' ) ] ).toEqual( [
			'src/Front/Alpha.php',
		] );
	} );

	it( 'reads a file name as itself, not as a pattern (CodeQL, #218)', () => {
		const files = [ 'src/Front/Alpha.php', 'src/Front/B.ta.php' ];
		const code: Record< string, string > = {
			'src/Front/Alpha.php':
				'<?php class Alpha { function a() { return Beta::class; } }',
			'src/Front/B.ta.php': '<?php class Bta {}',
		};
		const users = usersOf( files, ( file: string ) => code[ file ] );
		expect( [ ...users.get( 'src/Front/B.ta.php' ) ] ).toEqual( [] );
	} );
} );
