/**
 * The build step for what the plugin prints inline (L1-15, S3-10, S6-28): each script and stylesheet in
 * assets/src/inline/ is written to build/inline/<file>.php, a PHP file that returns it as one line with no comments,
 * which `Support\Inline::text()` reads. So the script is TypeScript under ESLint, tsc, Vitest and StrykerJS, and the
 * stylesheet CSS under Stylelint, while the page still gets them inline, with no file to ask for (D-377).
 *
 * - **A script** (`.ts`) ends in `export {};`, so its tests import it as a module, and holds no other import or
 *   export. TypeScript takes its types out and the build drops that line, and wraps it in a function called at once, so
 *   its names stay its own on the page as they are its module's in its tests; nothing else is changed, so the code that
 *   runs is the code tested. It must hold no "less than" sign once built: a block
 *   theme passes the template's markup through WordPress's texturizer, which takes a "<" and a later ">" in a script
 *   for a tag and turns the script's "&&" into entities (#133, D-377). The build fails on one.
 * - **A stylesheet** (`.css`) loses its comments and the spaces a browser does not need: none around braces, semicolons
 *   and commas, none after a colon, and no semicolon before a closing brace. A space before a colon stays, as a
 *   selector's descendant needs it. A quoted string is kept as written (D-3363).
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const ts = require( 'typescript' );

const SOURCE = path.resolve( __dirname, '../assets/src/inline' );

/**
 * A script's TypeScript as the one line the page prints.
 *
 * @param {string} source The TypeScript.
 * @param {string} file   Its name, for the error.
 * @return {string} The script.
 */
function script( source, file ) {
	const { outputText } = ts.transpileModule( source, {
		fileName: file,
		compilerOptions: {
			target: ts.ScriptTarget.ES2020,
			module: ts.ModuleKind.ESNext,
			removeComments: true,
			alwaysStrict: false,
		},
	} );
	const line = outputText
		.split( '\n' )
		.map( ( each ) => each.trim() )
		.filter( ( each ) => '' !== each && 'export {};' !== each )
		.join( ' ' );
	if ( /(^|[;}] )(import|export)\b/.test( line ) ) {
		throw new Error(
			`${ file } imports or exports once built: a script printed inline is one file, its only export the empty one its tests import it by.`
		);
	}
	if ( line.includes( '<' ) ) {
		throw new Error(
			`${ file } holds a "<" once built, which a block theme's texturizer takes for a tag: write the comparison with Math.min() or Math.max().`
		);
	}
	// In a function of its own, so its names stay its own on the page: in its tests it is a module, as private.
	return `(function () { ${ line } })();`;
}

/**
 * A stylesheet as the one line the page prints.
 *
 * @param {string} source The CSS.
 * @return {string} The stylesheet.
 */
function style( source ) {
	// A quoted string is a value, kept as written; a comment goes; the rest is squeezed (ALL-I2-15, D-3363). The
	// comments go first, so the text either side of one is squeezed as one.
	const pieces = source
		.split(
			/(\/\*[\s\S]*?\*\/|"(?:\\[\s\S]|[^"\\])*"|'(?:\\[\s\S]|[^'\\])*')/
		)
		.filter( ( piece ) => ! piece.startsWith( '/*' ) )
		.join( '\0' )
		.split( /(\0(?:"(?:\\[\s\S]|[^"\\])*"|'(?:\\[\s\S]|[^'\\])*')\0)/ );
	return pieces
		.map( ( piece, at ) =>
			0 === at % 2
				? piece
						.replaceAll( '\0', '' )
						.replace( /\s+/g, ' ' )
						.replace( /\s*([{};,])\s*/g, '$1' )
						.replace( /:\s+/g, ':' )
				: piece.slice( 1, -1 )
		)
		.join( '' )
		.replace( /;}/g, '}' )
		.trim();
}

/**
 * The PHP file that returns the text.
 *
 * @param {string} text The script or stylesheet.
 * @param {string} file Its source's name.
 * @return {string} The PHP.
 */
function php( text, file ) {
	const quoted = text.replace( /\\/g, '\\\\' ).replace( /'/g, "\\'" );
	return `<?php\n// Built from assets/src/inline/${ file } by tools/inline-assets.cjs.\ndefined( 'ABSPATH' ) || exit;\nreturn '${ quoted }';\n`;
}

/**
 * The text a source file is printed as.
 *
 * @param {string} file   The file's name in assets/src/inline/.
 * @param {string} source Its contents.
 * @return {string} The text.
 */
function built( file, source ) {
	return file.endsWith( '.css' ) ? style( source ) : script( source, file );
}

class Inline {
	/**
	 * @param {string} [folder] The sources' folder; assets/src/inline/ unless a test names another.
	 */
	constructor( folder = SOURCE ) {
		this.folder = folder;
	}

	/**
	 * @param {import('webpack').Compiler} compiler The compiler.
	 */
	apply( compiler ) {
		const { Compilation, sources } = compiler.webpack;
		compiler.hooks.thisCompilation.tap(
			'cbuild-inline',
			( compilation ) => {
				compilation.hooks.processAssets.tap(
					{
						name: 'cbuild-inline',
						stage: Compilation.PROCESS_ASSETS_STAGE_ADDITIONAL,
					},
					() => {
						const files = fs.existsSync( this.folder )
							? fs
									.readdirSync( this.folder )
									.filter(
										( file ) =>
											/\.(ts|css)$/.test( file ) &&
											! file.endsWith( '.d.ts' )
									)
							: [];
						compilation.contextDependencies.add( this.folder );
						for ( const file of files ) {
							const from = path.join( this.folder, file );
							compilation.fileDependencies.add( from );
							try {
								compilation.emitAsset(
									`inline/${ file }.php`,
									new sources.RawSource(
										php(
											built(
												file,
												fs.readFileSync( from, 'utf8' )
											),
											file
										)
									)
								);
							} catch ( error ) {
								compilation.errors.push(
									new compiler.webpack.WebpackError(
										/** @type {Error} */ ( error ).message
									)
								);
							}
						}
					}
				);
			}
		);
	}
}

module.exports = { Inline, script, style, php, built };
