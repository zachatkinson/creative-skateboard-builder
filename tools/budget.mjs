/**
 * The asset budgets (docs/AUDIT.md: Performance): the builder's script under 15 kB and its styles under 10 kB,
 * compressed with Brotli as the shop's server would send them. Every .js and .css under build/ is measured; the
 * builder's own bundle is build/builder/view.js and its styles build/builder/style-index.css (D-159). The
 * admin's script, build/admin/part-specs.js, is held to the same budget (D-086).
 *
 * From 1.4.0 the 3D view's chunk, build/builder/three.js, which the builder loads only when the shopper presses View
 * in 3D, has a line of its own (#139): 200 kB, compressed with gzip at level 9, as three.js's own size is measured
 * and as Zach approved it. Its Brotli size is printed beside it. Every other budget is as it was.
 *
 * From 1.6.0 AR's chunk, build/builder/ar.js, which the 3D chunk loads only where the device can show the board in the
 * room, is held with the 3D chunk to that line, the two together (D-908).
 *
 * From 1.5.0 M15's admin screens, each its own entry, have a line of their own (Zach approved it on 26 November,
 * D-553): 170 kB with Brotli at quality 11. A screen holds the admin kit with DataForm, about 104 kB, and DataViews'
 * table where it lists rows, 161.7 kB in the spike, rounded up. They load on the plugin's own admin screens only, never
 * on the shop's pages. The Build tab, rebuilt on the kit in 1.5.0, takes the screens' line, on a kit's product screen
 * alone (D-609). Part specs' kit is an entry of its own, build/admin/part-specs-form.js, with the screens' line; its
 * script, which loads it once the panel is opened, keeps the 15 kB (D-621). DataViews' stylesheet, 8.5 kB, fits the
 * stylesheets' 10 kB.
 *
 * From 1.13.0 the builder's styles, build/builder/style-index.css and its right-to-left copy, have 10,512 B (D-3805),
 * and its script, build/builder/view.js, 15,584 B, Zach's call on 20 Dec (D-3827, D-3829): M23's lanes took the
 * styles to 10,390 B and the script to 15,456 B on the merged tree; each line is that and about 1 %, rounded up to
 * 16 B. In 1.14.0 the styles kept 10,512 B (D-4105): the 10,520 B Zach allowed for #406 (D-4093) was not needed once
 * #408 took 13 B away. Then W3 of the M24 walkthrough, the stage at 200 % text, took them to 10,520 B, by Zach's call
 * on 23 Dec (D-4108), and the release audit's dead rules, taken out, brought them back under 10,512 B, the line again
 * (D-4121). In 1.15.0 the script has 15,620 B, Zach's call on 29 Dec (D-4233): the sizing chart's own history entry
 * and its answer brought into view (#425, #426) took it to 15,611 B. Then 15,640 B, Zach's call on 30 Dec (D-4269):
 * the graphic editor's selector given one home. Every other stylesheet keeps 10 kB, and every other script 15 kB.
 *
 * DataViews' parts that no screen draws as it loads are chunks of their own, loaded once drawn (tools/admin-chunks.cjs,
 * D-680): the date controls, the layouts but the table, and a filter's search. Each is held to the screens' line on
 * its own, as a part of the screen that loads it.
 *
 * The code every screen holds is one script they share, build/admin/kit.js (D-681), so the line still holds what a
 * screen's page downloads as it loads: the shared script and the screen's own, each compressed as the server sends it,
 * added together. Each is held to the line on its own as well. What a page would download with every part it can load
 * later added is printed after, measured and not held to the line: each part loads only once a screen draws it.
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { createRequire } from 'node:module';
import { join, extname } from 'node:path';
import { brotliCompressSync, constants, gzipSync } from 'node:zlib';

const {
	SCREENS: ENTRIES,
	KIT,
	LATER,
} = createRequire( import.meta.url )( './admin-chunks.cjs' );

const BUDGETS = { '.js': 15 * 1024, '.css': 10 * 1024 };

/** The builder's styles' and script's lines from 1.13.0 (D-3805, D-3829), the styles' kept in 1.14.0 (D-4121). */
const BUILDER = {
	...Object.fromEntries(
		[ 'style-index.css', 'style-index-rtl.css' ].map( ( file ) => [
			join( 'build', 'builder', file ),
			10512,
		] )
	),
	[ join( 'build', 'builder', 'view.js' ) ]: 15640,
};

/** The screens' line (D-553). */
const SCREEN = 170 * 1024;

const script = ( chunk ) => join( 'build', `${ chunk }.js` );

/** The parts a screen loads once it draws them, each once (D-680). */
const PARTS = [ ...new Set( Object.values( LATER ) ) ].map( script );

/** M15's admin screens, the script they share and the parts loaded later, each with the screens' line, by path. */
const SCREENS = Object.fromEntries(
	[ ...ENTRIES.map( script ), script( KIT ), ...PARTS ].map( ( file ) => [
		file,
		SCREEN,
	] )
);

/** The chunks with a gzip budget of their own, by path. */
const THREE = join( 'build', 'builder', 'three.js' );

/**
 * From 1.9.0 the editor of the shopper's own graphic, build/builder/graphic.js, which the builder loads at the editor's
 * first use, has a line of its own (Module A, A2, D-2157): 5 kB compressed with Brotli at quality 11.
 */
const EDITOR = join( 'build', 'builder', 'graphic.js' );
const CHUNKS = { [ THREE ]: 200 * 1024 };

/** AR's chunk, measured with the 3D chunk rather than alone (D-908). */
const AR = join( 'build', 'builder', 'ar.js' );

function walk( dir, out = [] ) {
	let entries = [];
	try {
		entries = readdirSync( dir );
	} catch {
		return out;
	}
	for ( const entry of entries ) {
		const path = join( dir, entry );
		if ( statSync( path ).isDirectory() ) {
			walk( path, out );
		} else if (
			BUDGETS[ extname( path ) ] &&
			! /\.(map|asset\.php)$/.test( path )
		) {
			out.push( path );
		}
	}
	return out;
}

const files = walk( 'build' );
if ( files.length === 0 ) {
	console.log(
		'Budgets: build/ has no script or stylesheet yet; nothing to measure.'
	);
	process.exit( 0 );
}
let failed = false;
const sizes = {};
for ( const file of files ) {
	const brotli = brotliCompressSync( readFileSync( file ), {
		params: { [ constants.BROTLI_PARAM_QUALITY ]: 11 },
	} ).length;
	sizes[ file ] = brotli;
	if ( AR === file ) {
		continue;
	}
	if ( undefined !== CHUNKS[ file ] ) {
		const gzip = gzipSync( readFileSync( file ), { level: 9 } ).length;
		const chunk = CHUNKS[ file ];
		const fits = gzip <= chunk;
		failed ||= ! fits;
		console.log(
			`${ fits ? 'ok  ' : 'OVER' } ${ file }: ${ gzip } B gzipped (budget ${ chunk } B), ${ brotli } B with Brotli`
		);
		continue;
	}
	const size = brotli;
	const budget =
		EDITOR === file
			? 5 * 1024
			: ( SCREENS[ file ] ??
				BUILDER[ file ] ??
				BUDGETS[ extname( file ) ] );
	const ok = size <= budget;
	failed ||= ! ok;
	console.log(
		`${ ok ? 'ok  ' : 'OVER' } ${ file }: ${ size } B compressed (budget ${ budget } B)`
	);
}
// AR's chunk with the 3D chunk it loads from, to the 3D line (D-908).
if ( files.includes( AR ) && files.includes( THREE ) ) {
	const together = [ THREE, AR ].reduce(
		( sum, file ) =>
			sum + gzipSync( readFileSync( file ), { level: 9 } ).length,
		0
	);
	const fits = together <= CHUNKS[ THREE ];
	failed ||= ! fits;
	console.log(
		`${ fits ? 'ok  ' : 'OVER' } ${ THREE } with ${ AR }: ${ together } B gzipped (budget ${ CHUNKS[ THREE ] } B)`
	);
}
// Each screen's page as it loads: the script the screens share and its own (D-681).
const kit = sizes[ script( KIT ) ];
const later = PARTS.reduce( ( sum, file ) => sum + ( sizes[ file ] ?? 0 ), 0 );
for ( const file of ENTRIES.map( script ) ) {
	if ( undefined === sizes[ file ] ) {
		continue;
	}
	if ( undefined === kit ) {
		failed = true;
		console.log(
			`OVER ${ file }: the script the screens share, ${ script(
				KIT
			) }, was not built`
		);
		continue;
	}
	const page = kit + sizes[ file ];
	const ok = page <= SCREEN;
	failed ||= ! ok;
	console.log(
		`${ ok ? 'ok  ' : 'OVER' } ${ file } with ${ script(
			KIT
		) }: ${ page } B as the page loads (budget ${ SCREEN } B); ${
			page + later
		} B with every part it can load later, not held`
	);
}
process.exit( failed ? 1 : 0 );
