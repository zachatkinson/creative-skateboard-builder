/**
 * Gate 27 over the plugin's TypeScript (S5-1, D-1117) and its stylesheets, .scss and .css (D-1296, D-1573), in npm run check: no module, class
 * or stylesheet in assets/src over 600 lines, and no function, method or arrow function over 60, counted from its
 * keyword to its closing brace as tools/gate-size.php counts PHP. Tests and type declarations are left out. Neither
 * has an allow list: since 1.7.0 none is over, and none may be (memory: no size exceptions).
 *
 * Run: node tools/gate-size-ts.mjs
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import ts from 'typescript';

/** The most lines a module or a class may have. */
export const MODULE = 600;

/** The most lines a function may have. */
export const FUNCTION = 60;

/**
 * Every TypeScript file and stylesheet under a folder, but tests and type declarations.
 *
 * @param {string} dir The folder.
 * @return {string[]} Their paths.
 */
export function files( dir ) {
	return readdirSync( dir ).flatMap( ( entry ) => {
		const path = join( dir, entry );
		if ( statSync( path ).isDirectory() ) {
			return files( path );
		}
		return ( /\.tsx?$/.test( entry ) &&
			! /\.(test|d)\.tsx?$/.test( entry ) ) ||
			/\.s?css$/.test( entry )
			? [ path ]
			: [];
	} );
}

/**
 * What a function is called, for the report.
 *
 * @param {ts.Node} node The function.
 * @return {string} Its name, its variable's or property's, or `(anonymous)`.
 */
function named( node ) {
	const name = node.name ?? node.parent?.name;
	return name ? name.getText() : '(anonymous)';
}

/**
 * Each module, class and function in a file over its ceiling, as "<path>[:<line> <name>]: <lines> lines, over <n>".
 *
 * @param {string} path The file's path, for the report.
 * @param {string} text Its code.
 * @return {string[]} What is over.
 */
export function over( path, text ) {
	const lines = text.replace( /\n$/, '' ).split( '\n' ).length;
	if ( /\.s?css$/.test( path ) ) {
		// A stylesheet has no functions to measure: its length alone.
		return lines > MODULE
			? [ `${ path }: ${ lines } lines, over ${ MODULE }` ]
			: [];
	}
	const source = ts.createSourceFile(
		path,
		text,
		ts.ScriptTarget.Latest,
		true
	);
	const found = [];
	if ( lines > MODULE ) {
		found.push( `${ path }: ${ lines } lines, over ${ MODULE }` );
	}
	const line = ( at ) => source.getLineAndCharacterOfPosition( at ).line;
	const visit = ( node ) => {
		const isClass =
			ts.isClassDeclaration( node ) || ts.isClassExpression( node );
		const isFunction =
			( ts.isFunctionDeclaration( node ) ||
				ts.isMethodDeclaration( node ) ||
				ts.isConstructorDeclaration( node ) ||
				ts.isGetAccessorDeclaration( node ) ||
				ts.isSetAccessorDeclaration( node ) ||
				ts.isFunctionExpression( node ) ||
				ts.isArrowFunction( node ) ) &&
			undefined !== node.body;
		if ( isClass || isFunction ) {
			const start = line( node.getStart( source ) );
			const size = line( node.getEnd() ) - start + 1;
			const most = isClass ? MODULE : FUNCTION;
			if ( size > most ) {
				found.push(
					`${ path }:${ start + 1 } ${ named( node ) }: ${ size } lines, over ${ most }`
				);
			}
		}
		ts.forEachChild( node, visit );
	};
	visit( source );
	return found;
}

if ( process.argv[ 1 ] === fileURLToPath( import.meta.url ) ) {
	const found = files( 'assets/src' ).flatMap( ( path ) =>
		over( path.split( '\\' ).join( '/' ), readFileSync( path, 'utf8' ) )
	);
	if ( found.length > 0 ) {
		console.log(
			'Gate 27: TypeScript or a stylesheet over its ceiling; split it to one job a piece (S5-1, D-1117, D-1296):'
		);
		console.log( found.join( '\n' ) );
		process.exit( 1 );
	}
	console.log(
		'Size: no TypeScript module, class or function, and no stylesheet, over its ceiling.'
	);
}
