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

	// ALL-I2-14 (D-3364): an adapter is reached through any interface it implements, not a port's alone: a change to
	// the manifest's HTTP source maps to the specs that reach ManifestSource.
	it( 'counts an interface outside src/Port as the user of each class that implements it', () => {
		const files = [
			'src/Updates/ManifestSource.php',
			'src/Updates/HttpManifestSource.php',
			'src/Install/Migrations/Migration.php',
			'src/Install/Migrations/AddColumn.php',
			'src/Port/Clock.php',
			'src/Adapter/SystemClock.php',
		];
		const code: Record< string, string > = {
			'src/Updates/ManifestSource.php':
				'<?php interface ManifestSource { function read(); }',
			'src/Updates/HttpManifestSource.php':
				'<?php final class HttpManifestSource implements ManifestSource { function read() {} }',
			'src/Install/Migrations/Migration.php':
				'<?php interface Migration {}',
			'src/Install/Migrations/AddColumn.php':
				'<?php use X\\Migration; final class AddColumn implements \\Countable, Migration {}',
			'src/Port/Clock.php': '<?php interface Clock {}',
			'src/Adapter/SystemClock.php':
				'<?php final class SystemClock implements Clock {}',
		};
		const users = usersOf( files, ( file: string ) => code[ file ] );
		expect( [
			...users.get( 'src/Updates/HttpManifestSource.php' ),
		] ).toEqual( [ 'src/Updates/ManifestSource.php' ] );
		expect( [
			...users.get( 'src/Install/Migrations/AddColumn.php' ),
		] ).toEqual( [ 'src/Install/Migrations/Migration.php' ] );
		expect( [ ...users.get( 'src/Adapter/SystemClock.php' ) ] ).toEqual( [
			'src/Port/Clock.php',
		] );
	} );
} );
