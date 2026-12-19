#!/usr/bin/env node
/**
 * Which browser specs a change to one of the builder's piece partials needs (D-3746). A partial owns block classes
 * (tools/style-map.json, held by the Stylelint rule cbuild/block-scope); the specs that show a block are the ones
 * that name it, in their own text or in a support file that few specs share, so a spec that names `.cbuild-bar` is
 * the bar's. A shared partial, style.scss and a partial the map doesn't know print nothing: those run the whole set.
 *
 *   node tools/style-map.mjs specs <file>   the specs a stylesheet's change runs, one a line (nothing: run whole)
 *   node tools/style-map.mjs --list         each partial, its blocks and its spec count
 *   node tools/style-map.mjs --check        fails for a partial in neither list, a listed one that is no file, and a
 *                                           block no template or class in src/ names
 *
 * CBUILD_STYLE_MAP names another map, CBUILD_STYLE_DIR another folder of partials, for the self-tests.
 */
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { join, basename } from 'node:path';

const mapFile = process.env.CBUILD_STYLE_MAP ?? 'tools/style-map.json';
const dir = process.env.CBUILD_STYLE_DIR ?? 'assets/src/builder/style';
const map = JSON.parse( readFileSync( mapFile, 'utf8' ) );
const read = ( file ) => readFileSync( file, 'utf8' );
const files = ( folder, ext ) =>
	existsSync( folder )
		? readdirSync( folder, { recursive: true } )
				.map( String )
				.filter( ( f ) => f.endsWith( ext ) )
				.map( ( f ) => join( folder, f ) )
		: [];

/**
 * A block's class, whole: followed by neither a letter nor a hyphen and a letter (cbuild-card is not cbuild-cards).
 * @param {string} block A block class.
 */
const named = ( block ) =>
	new RegExp( `(?<![A-Za-z0-9_-])${ block }(?![A-Za-z0-9]|-[A-Za-z0-9])` );

const nameOf = ( file ) =>
	basename( file )
		.replace( /^_/, '' )
		.replace( /\.scss$/, '' );

function specsOf( blocks ) {
	const specs = files( 'tests/e2e', '.spec.ts' ).filter(
		( f ) =>
			! f.includes( '/' + 'visual' ) && ! f.endsWith( 'visual.spec.ts' )
	);
	const support = files( 'tests/e2e/support', '.ts' );
	const text = new Map(
		[ ...specs, ...support ].map( ( f ) => [ f, read( f ) ] )
	);
	// A support file most specs import (the fixture, axe, the looks) names a block for all of them, so it counts for none.
	const users = ( s ) =>
		specs.filter( ( f ) =>
			new RegExp( `from '\\./support/${ basename( s, '.ts' ) }'` ).test(
				text.get( f )
			)
		);
	const shared = new Set(
		support.filter( ( s ) => users( s ).length > specs.length / 4 )
	);
	return specs
		.filter( ( spec ) => {
			const own = [
				spec,
				...support.filter(
					( s ) => ! shared.has( s ) && users( s ).includes( spec )
				),
			];
			return own.some( ( f ) =>
				blocks.some( ( b ) => named( b ).test( text.get( f ) ) )
			);
		} )
		.sort();
}

function check() {
	const problems = [];
	const onDisk = files( dir, '.scss' ).map( nameOf );
	const listed = [ ...map.shared, ...Object.keys( map.partials ) ];
	for ( const name of onDisk ) {
		if ( ! listed.includes( name ) ) {
			problems.push(
				`${ dir }/_${ name }.scss is in neither the shared nor the partials list of ${ mapFile }`
			);
		}
	}
	for ( const name of listed ) {
		if ( ! onDisk.includes( name ) ) {
			problems.push(
				`${ mapFile } lists ${ name }, which is no partial in ${ dir }`
			);
		}
	}
	for ( const name of map.shared ) {
		if ( name in map.partials ) {
			problems.push( `${ name } is both shared and a piece's` );
		}
	}
	const code = [ ...files( 'templates', '.php' ), ...files( 'src', '.php' ) ]
		.map( read )
		.join( '\n' );
	for ( const [ name, blocks ] of Object.entries( map.partials ) ) {
		for ( const block of blocks ) {
			if (
				! new RegExp(
					`(?<![A-Za-z0-9_-])${ block }(?![A-Za-z0-9])`
				).test( code )
			) {
				problems.push(
					`${ name }'s block .${ block } is in no template or class of src/`
				);
			}
		}
	}
	return problems;
}

const [ , , command, file ] = process.argv;
if ( command === '--check' ) {
	const problems = check();
	problems.forEach( ( p ) => console.error( p ) );
	if ( problems.length === 0 ) {
		console.log(
			`Style map: ${ Object.keys( map.partials ).length } piece partials, ${ map.shared.length } shared, each block in a template.`
		);
	}
	process.exit( problems.length === 0 ? 0 : 1 );
} else if ( command === '--list' ) {
	for ( const [ name, blocks ] of Object.entries( map.partials ) ) {
		console.log(
			`${ name }\t${ specsOf( blocks ).length }\t${ blocks.join( ' ' ) }`
		);
	}
} else if ( command === 'specs' && file ) {
	const blocks = map.partials[ nameOf( file ) ];
	if ( blocks && basename( file ).startsWith( '_' ) ) {
		console.log( specsOf( blocks ).join( '\n' ) );
	}
} else {
	console.error(
		'Usage: node tools/style-map.mjs specs <file> | --list | --check'
	);
	process.exit( 2 );
}
