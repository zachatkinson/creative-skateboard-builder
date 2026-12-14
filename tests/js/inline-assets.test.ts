/**
 * The build step for what the plugin prints inline (tools/inline-assets.cjs, L1-15): a script and a stylesheet each
 * written as one line with no comments, in a PHP file that returns it, and a script with a "less than" sign refused.
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
// eslint-disable-next-line import/no-extraneous-dependencies -- webpack comes with @wordpress/scripts, which builds this tree.
import type { Configuration, Stats, WebpackPluginInstance } from 'webpack';
import { afterEach, expect, it } from 'vitest';

const require = createRequire( import.meta.url );
// Read through require, as webpack.config.js reads it.
// eslint-disable-next-line import/no-extraneous-dependencies -- webpack comes with @wordpress/scripts, which builds this tree.
const webpack = require( 'webpack' ) as (
	options: Configuration,
	done: ( error: Error | null, stats?: Stats ) => void
) => void;
const { Inline, script, style, php, built } =
	require( '../../tools/inline-assets.cjs' ) as {
		Inline: new ( folder?: string ) => WebpackPluginInstance;
		script: ( source: string, file: string ) => string;
		style: ( source: string ) => string;
		php: ( text: string, file: string ) => string;
		built: ( file: string, source: string ) => string;
	};

it( 'writes a script as one line in a function of its own, its types and comments out and its code as written', () => {
	expect(
		script(
			'/** A note. */\nfunction twice( a: number ): number {\n\t// Another.\n\tconst b: string = String( a );\n\tif ( b ) {\n\t\tvoid b;\n\t}\n\treturn 2 * a;\n}\ntwice( 1 );\n',
			'x.ts'
		)
	).toBe(
		'(function () { function twice(a) { const b = String(a); if (b) { void b; } return 2 * a; } twice(1); })();'
	);
} );

it( "refuses a script with a less-than sign once built, and lets one with a type's through", () => {
	expect( () => script( 'void ( 1 < 2 );', 'x.ts' ) ).toThrow(
		'x.ts holds a "<" once built'
	);
	expect( script( 'const a: Array< number > = [];', 'x.ts' ) ).toBe(
		'(function () { const a = []; })();'
	);
} );

it( 'drops the empty export its tests import it by, and refuses any other import or export', () => {
	expect( script( 'void 1;\nexport {};\n', 'x.ts' ) ).toBe(
		'(function () { void 1; })();'
	);
	expect( () => script( "import a from 'a';\nvoid a;", 'x.ts' ) ).toThrow(
		'x.ts imports or exports once built'
	);
	expect( () => script( 'void 1;\nexport const a = 1;', 'x.ts' ) ).toThrow(
		'x.ts imports or exports once built'
	);
} );

it( 'writes a stylesheet as one line with no comments and no spaces a browser does not need', () => {
	expect(
		style(
			'/* A note. */\n.a .b:hover,\n.c {\n\tcolor: red;\n\tbox-shadow: inset 0 0 0 2px var( --x );\n}\n\n:where(.d) {\n\tbackground: color-mix(in srgb, red 12%, transparent);\n}\n'
		)
	).toBe(
		'.a .b:hover,.c{color:red;box-shadow:inset 0 0 0 2px var( --x )}:where(.d){background:color-mix(in srgb,red 12%,transparent)}'
	);
	expect( style( '.a :hover { color : red ; }' ) ).toBe(
		'.a :hover{color :red}'
	);
} );

// ALL-I2-15 (D-3363): what is quoted is a value, kept as written: a comment's marks, a run of spaces or a comma's
// space inside a string are the string's.
it( 'leaves a quoted string in a stylesheet as written', () => {
	expect(
		style(
			'.a::before {\n\tcontent: "/* not a comment */ ,  x";\n\tfont-family: \'A ; B\', serif;\n}\n'
		)
	).toBe(
		'.a::before{content:"/* not a comment */ ,  x";font-family:\'A ; B\',serif}'
	);
	expect( style( '.a { content: "a \\" b  c"; }' ) ).toBe(
		'.a{content:"a \\" b  c"}'
	);
} );

it( 'writes the PHP that returns the text, quoted, behind the direct-access guard', () => {
	expect( php( "a\\b'c", 'x.ts' ) ).toBe(
		"<?php\n// Built from assets/src/inline/x.ts by tools/inline-assets.cjs.\ndefined( 'ABSPATH' ) || exit;\nreturn 'a\\\\b\\'c';\n"
	);
} );

it( "builds the start button's stylesheet as the rules it printed before", () => {
	expect(
		built(
			'start.css',
			fs.readFileSync(
				path.resolve( __dirname, '../../assets/src/inline/start.css' ),
				'utf8'
			)
		)
	).toBe(
		'.cbuild-start{padding-inline:0}:where(.cbuild-start__link){display:inline-block}.cbuild-start .cbuild-start__link.cbuild-start__link--words{color:var(--cbuild-start-words)}.cbuild-start .cbuild-start__link.cbuild-start__link--outline{background:transparent;color:var(--cbuild-start-ink);border-color:var(--cbuild-start-ink)}.cbuild-start .cbuild-start__link.cbuild-start__link--outline:not(:focus){box-shadow:inset 0 0 0 2px var(--cbuild-start-ink)}.cbuild-start .cbuild-start__link.cbuild-start__link--outline:not(:focus):hover{background:color-mix(in srgb,var(--cbuild-start-ink) 12%,transparent)}'
	);
} );

it( 'builds every script in assets/src/inline with no less-than sign', () => {
	const folder = path.resolve( __dirname, '../../assets/src/inline' );
	const files = fs
		.readdirSync( folder )
		.filter( ( each ) => each.endsWith( '.ts' ) );
	// An empty folder, or a filter that matches nothing, would check nothing (ALL-L-8).
	expect( files.length ).toBeGreaterThan( 0 );
	for ( const file of files ) {
		expect(
			built( file, fs.readFileSync( path.join( folder, file ), 'utf8' ) )
		).not.toContain( '<' );
	}
} );

/**
 * The temporary folders a test made, removed after it, passed or not (ALL-L4-1).
 */
const made: string[] = [];

afterEach( () => {
	made.splice( 0 ).forEach( ( folder ) =>
		fs.rmSync( folder, { recursive: true, force: true } )
	);
} );

/**
 * Build an empty entry with the step reading a folder of sources.
 *
 * @param folder  The build's folder.
 * @param sources The sources' folder.
 */
function compile( folder: string, sources: string ): Promise< Stats > {
	fs.writeFileSync( path.join( folder, 'entry.js' ), '' );
	return new Promise( ( resolve, reject ) =>
		webpack(
			{
				mode: 'production',
				context: folder,
				entry: './entry.js',
				output: { path: path.join( folder, 'out' ) },
				plugins: [ new Inline( sources ) ],
			},
			( error, done ) =>
				error || ! done ? reject( error ) : resolve( done )
		)
	);
}

it( 'emits each source as build/inline/<file>.php in a build, and fails the build on a refused script', async () => {
	const folder = fs.mkdtempSync( path.join( os.tmpdir(), 'cbuild-inline-' ) );
	made.push( folder );
	const sources = path.join( folder, 'src' );
	const out = path.join( folder, 'out', 'inline' );
	fs.mkdirSync( sources );
	fs.writeFileSync( path.join( sources, 'a.ts' ), 'void 1;' );
	fs.writeFileSync( path.join( sources, 'b.css' ), '.b { x: y; }' );
	fs.writeFileSync( path.join( sources, 'c.d.ts' ), 'declare const c: 1;' );
	fs.writeFileSync( path.join( sources, 'd.txt' ), 'no' );
	const first = await compile( folder, sources );
	expect( first.hasErrors() ).toBe( false );
	expect( fs.readdirSync( out ).sort() ).toEqual( [
		'a.ts.php',
		'b.css.php',
	] );
	expect(
		fs.readFileSync( path.join( out, 'b.css.php' ), 'utf8' )
	).toContain( "return '.b{x:y}';" );
	fs.writeFileSync( path.join( sources, 'a.ts' ), 'void ( 1 < 2 );' );
	const refused = await compile( folder, sources );
	expect( refused.toJson().errors?.[ 0 ]?.message ).toContain(
		'a.ts holds a "<" once built'
	);
}, 30000 );

it( 'emits nothing where there is no folder of sources', async () => {
	const folder = fs.mkdtempSync( path.join( os.tmpdir(), 'cbuild-inline-' ) );
	made.push( folder );
	const empty = await compile( folder, path.join( folder, 'none' ) );
	expect( empty.hasErrors() ).toBe( false );
	expect( fs.existsSync( path.join( folder, 'out', 'inline' ) ) ).toBe(
		false
	);
}, 30000 );
