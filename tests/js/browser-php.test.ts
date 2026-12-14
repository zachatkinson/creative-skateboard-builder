/**
 * tools/browser-php.mjs: who uses each PHP file, as the focused browser run reads it (D-1531).
 */
import { describe, expect, it } from 'vitest';
// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
import { servedBy, usersOf } from '../../tools/browser-php.mjs';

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

// D-3516: the Mixed pack's tests moved out of part-specs.spec.ts are still picked for a change to the pack's save,
// whose name names neither spec; a layer's own folder picks no family.
describe( 'servedBy', () => {
	const specs = {
		all: [
			'tests/e2e/3d-visual.spec.ts',
			'tests/e2e/admin-kit.spec.ts',
			'tests/e2e/part-specs-mixed-pack.spec.ts',
			'tests/e2e/part-specs.spec.ts',
		],
		builder: [],
		cart: [],
	};

	it( "picks the specs split from a folder's spec with it", () => {
		expect(
			servedBy( 'src/Admin/PartSpecs/PackSave.php', '<?php', specs ).map(
				( [ spec ]: [ string, string ] ) => spec
			)
		).toEqual( [
			'tests/e2e/part-specs.spec.ts',
			'tests/e2e/part-specs-mixed-pack.spec.ts',
		] );
	} );

	it( "picks no family for a layer's own folder", () => {
		expect( servedBy( 'src/Admin/PackWords.php', '<?php', specs ) ).toEqual(
			[]
		);
	} );
} );
