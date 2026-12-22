/**
 * tools/browser-php.mjs: who uses each PHP file, as the focused browser run reads it (D-1531).
 */
import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import {
	phpFiles,
	reach,
	servedBy,
	usersOf,
	// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
} from '../../tools/browser-php.mjs';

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
	// D-3688: a name in a comment or a docblock is no use of the class.
	it( 'does not count a class named only in a comment or a docblock as used', () => {
		const files = [ 'src/Front/Alpha.php', 'src/Front/Beta.php' ];
		const code: Record< string, string > = {
			'src/Front/Alpha.php':
				'<?php\n// Beta was here\n# Beta again\n/** From 1.0, `Beta::run()`. */\n/* Beta */\nclass Alpha { /** @see Beta */ }',
			'src/Front/Beta.php': '<?php class Beta {}',
		};
		const users = usersOf( files, ( file: string ) => code[ file ] );
		expect( [ ...users.get( 'src/Front/Beta.php' ) ] ).toEqual( [] );
	} );

	it( 'keeps a // inside a string from hiding the code after it', () => {
		const files = [ 'src/Front/Alpha.php', 'src/Front/Beta.php' ];
		const code: Record< string, string > = {
			'src/Front/Alpha.php':
				"<?php class Alpha { function a() { $u = 'http://x'; return new Beta(); } }",
			'src/Front/Beta.php': '<?php class Beta {}',
		};
		const users = usersOf( files, ( file: string ) => code[ file ] );
		expect( [ ...users.get( 'src/Front/Beta.php' ) ] ).toEqual( [
			'src/Front/Alpha.php',
		] );
	} );

	// D-3688: two classes with one short name are told apart by namespace and use lines.
	it( 'resolves a short name by the namespace and use lines, not by the name alone', () => {
		const ns = 'CreativeBranding\\SkateboardBuilder\\Admin';
		const files = [
			'src/Admin/Settings/Words.php',
			'src/Admin/PartSpecs/Words.php',
			'src/Admin/Settings/Form.php',
			'src/Admin/PartSpecs/Table.php',
			'src/Admin/PartSpecs/Other.php',
		];
		const code: Record< string, string > = {
			'src/Admin/Settings/Words.php': `<?php namespace ${ ns }\\Settings; class Words {}`,
			'src/Admin/PartSpecs/Words.php': `<?php namespace ${ ns }\\PartSpecs; class Words {}`,
			'src/Admin/Settings/Form.php': `<?php namespace ${ ns }\\Settings; class Form { function a() { return new Words(); } }`,
			'src/Admin/PartSpecs/Table.php': `<?php namespace ${ ns }\\PartSpecs; use ${ ns }\\Settings\\Words as W; class Table { function a() { return W::class; } }`,
			'src/Admin/PartSpecs/Other.php': '<?php class Other {}',
		};
		const users = usersOf( files, ( file: string ) => code[ file ] );
		expect(
			[ ...users.get( 'src/Admin/Settings/Words.php' ) ].sort()
		).toEqual( [
			'src/Admin/PartSpecs/Table.php',
			'src/Admin/Settings/Form.php',
		] );
		expect( [ ...users.get( 'src/Admin/PartSpecs/Words.php' ) ] ).toEqual(
			[]
		);
	} );
	// D-3688: a marker interface does not join the classes that implement it.
	it( 'does not make a class that implements an interface a user of it', () => {
		const files = [
			'src/Hookable.php',
			'src/Front/AHooks.php',
			'src/Front/BHooks.php',
		];
		const code: Record< string, string > = {
			'src/Hookable.php': '<?php interface Hookable {}',
			'src/Front/AHooks.php':
				'<?php use CreativeBranding\\SkateboardBuilder\\Hookable; class AHooks implements Hookable {}',
			'src/Front/BHooks.php':
				'<?php use CreativeBranding\\SkateboardBuilder\\Hookable; class BHooks implements Hookable {}',
		};
		const users = usersOf( files, ( file: string ) => code[ file ] );
		expect( [ ...users.get( 'src/Hookable.php' ) ] ).toEqual( [] );
		expect( [ ...users.get( 'src/Front/AHooks.php' ) ] ).toEqual( [
			'src/Hookable.php',
		] );
	} );
} );

// D-3688: on the real tree, a settings class used by the form alone reaches the settings spec and not the builder's.
// It reads every PHP file under src/, about a second alone; beside the handback's composer check it ran past Vitest's
// 5 s twice (21 Dec), so it takes the real-tree tests' 30 s, as lint-guards.test.ts does.
describe( 'reach, on the real tree', { timeout: 30_000 }, () => {
	it( "picks the settings spec for a settings class and none of the builder's", () => {
		const found = reach(
			[ 'src/Admin/Settings/ProblemWords.php' ],
			phpFiles(),
			( file: string ) => readFileSync( file, 'utf8' )
		);
		expect( found.has( 'tests/e2e/settings.spec.ts' ) ).toBe( true );
		for ( const spec of [ 'cart', '3d-page', 'builder-store-steps' ] ) {
			expect( found.has( `tests/e2e/${ spec }.spec.ts` ) ).toBe( false );
		}
		// It reads every PHP file of the real tree: about 4 s alone, past Vitest's 5 s under the whole suite's load.
	}, 30_000 );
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
