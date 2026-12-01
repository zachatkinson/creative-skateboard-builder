/**
 * The npm packages webpack bundles into build/, recorded by the build itself, so the npm SBOM lists what the zip
 * ships (#206, D-1056). A package webpack leaves to WordPress (React, `@wordpress/components`, moment and the rest
 * that `@wordpress/dependency-extraction-webpack-plugin` makes externals) has no module in any chunk, and so is not
 * recorded; a package added to `dependencies` and imported is recorded with no edit here.
 *
 * Each configuration writes tmp/bundled/<label>.json once its build is done: every package with a module in a chunk
 * webpack emitted, by the name and version of its package.json. tools/build-assets.sh empties the folder before a
 * build, and tools/sbom.sh keeps only these packages in the SBOM (tools/sbom-bundled.mjs).
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );

const RECORD = path.resolve( __dirname, '../tmp/bundled' );
const NODE_MODULES = `${ path.sep }node_modules${ path.sep }`;

/**
 * The folder of the package a file belongs to: the name after the last node_modules, with its scope.
 *
 * @param {string} file A module's file.
 * @return {string|null} The package's folder, or null for the plugin's own source.
 */
function packageFolder( file ) {
	const at = file.lastIndexOf( NODE_MODULES );
	if ( at < 0 ) {
		return null;
	}
	const base = at + NODE_MODULES.length;
	const parts = file.slice( base ).split( path.sep );
	const depth = parts[ 0 ].startsWith( '@' ) ? 2 : 1;
	return file.slice( 0, base ) + parts.slice( 0, depth ).join( path.sep );
}

/**
 * A module and, for a module webpack concatenated, each module it holds.
 *
 * @param {import('webpack').Module} module A module of a chunk.
 * @return {import('webpack').Module[]} The modules.
 */
function modulesOf( module ) {
	const inner = /** @type {{ modules?: import('webpack').Module[] }} */ (
		module
	).modules;
	return Array.isArray( inner ) ? inner.flatMap( modulesOf ) : [ module ];
}

class Bundled {
	/**
	 * @param {string} label The configuration's name in tmp/bundled/.
	 */
	constructor( label ) {
		this.label = label;
	}

	/**
	 * @param {import('webpack').Compiler} compiler The compiler.
	 */
	apply( compiler ) {
		compiler.hooks.done.tap( 'cbuild-bundled', ( stats ) => {
			const { chunks, chunkGraph } = stats.compilation;
			const folders = new Set();
			for ( const chunk of chunks ) {
				for ( const module of chunkGraph.getChunkModulesIterable(
					chunk
				) ) {
					for ( const each of modulesOf( module ) ) {
						const file = /** @type {{ resource?: string }} */ (
							each
						).resource;
						const folder =
							'string' === typeof file
								? packageFolder( file.split( '?' )[ 0 ] )
								: null;
						if ( null !== folder ) {
							folders.add( folder );
						}
					}
				}
			}
			const packages = new Map();
			for ( const folder of folders ) {
				const { name, version } = JSON.parse(
					fs.readFileSync(
						path.join( folder, 'package.json' ),
						'utf8'
					)
				);
				packages.set( `${ name }@${ version }`, { name, version } );
			}
			fs.mkdirSync( RECORD, { recursive: true } );
			fs.writeFileSync(
				path.join( RECORD, `${ this.label }.json` ),
				JSON.stringify(
					{
						packages: [ ...packages.keys() ]
							.sort()
							.map( ( key ) => packages.get( key ) ),
					},
					null,
					'\t'
				) + '\n'
			);
		} );
	}
}

module.exports = { Bundled, packageFolder };
