/**
 * The npm SBOM cut to what the zip ships (#206, D-1056). `cyclonedx-npm --omit dev` lists every production
 * dependency, the packages webpack leaves to WordPress among them; the build records the packages it bundled
 * (tools/bundled-packages.cjs), and only those stay. A bundled package nested under one that goes moves up to its
 * place, and the dependency graph keeps an edge to a bundled package reached through one that goes.
 * A bundled package the SBOM does not hold, or a build that recorded nothing, fails: the SBOM would be short.
 *
 * Usage: node tools/sbom-bundled.mjs <npm.cdx.json> <tmp/bundled>; rewrites the SBOM in place.
 */
import fs from 'node:fs';
import path from 'node:path';

const [ sbomFile, recordFolder ] = process.argv.slice( 2 );

/**
 * @param {string} message Why the SBOM cannot be cut.
 */
function fail( message ) {
	process.stderr.write( `${ message }\n` );
	process.exit( 1 );
}

const records = fs.existsSync( recordFolder )
	? fs
			.readdirSync( recordFolder )
			.filter( ( name ) => name.endsWith( '.json' ) )
	: [];
if ( 0 === records.length ) {
	fail(
		`The build recorded no bundled packages in ${ recordFolder }; run npm run build first.`
	);
}
const bundled = new Set(
	records.flatMap( ( name ) =>
		JSON.parse(
			fs.readFileSync( path.join( recordFolder, name ), 'utf8' )
		).packages.map( ( { name: id, version } ) => `${ id }@${ version }` )
	)
);

/**
 * @typedef {{ group?: string, name: string, version: string, 'bom-ref'?: string, components?: Component[] }} Component
 */

const sbom = JSON.parse( fs.readFileSync( sbomFile, 'utf8' ) );
/** @param {Component} component */
const id = ( component ) =>
	`${ component.group ? `${ component.group }/` : '' }${ component.name }@${
		component.version
	}`;
const found = new Set();
const kept = new Set();
let removed = 0;

/**
 * @param {Component[]} components A level of the SBOM's components.
 * @return {Component[]} The bundled ones, with those nested under a removed one in its place.
 */
function cut( components = [] ) {
	return components.flatMap( ( component ) => {
		const inner = cut( component.components );
		if ( ! bundled.has( id( component ) ) ) {
			removed++;
			return inner;
		}
		found.add( id( component ) );
		kept.add( component[ 'bom-ref' ] );
		const { components: nested, ...rest } = component;
		return [
			undefined === nested || 0 === inner.length
				? rest
				: { ...rest, components: inner },
		];
	} );
}
sbom.components = cut( sbom.components );

const missing = [ ...bundled ].filter( ( each ) => ! found.has( each ) );
if ( missing.length > 0 ) {
	fail(
		`The build bundled packages the npm SBOM does not hold (a dev dependency?): ${ missing
			.sort()
			.join( ', ' ) }.`
	);
}

const root = sbom.metadata?.component?.[ 'bom-ref' ];
const edges = new Map(
	( sbom.dependencies ?? [] ).map( ( entry ) => [
		entry.ref,
		entry.dependsOn ?? [],
	] )
);
/**
 * @param {string}      ref  A component's reference.
 * @param {Set<string>} seen The references already walked.
 * @return {string[]} The kept components it depends on, through removed ones.
 */
function reach( ref, seen ) {
	return ( edges.get( ref ) ?? [] ).flatMap( ( next ) => {
		if ( seen.has( next ) ) {
			return [];
		}
		seen.add( next );
		return kept.has( next ) ? [ next ] : reach( next, seen );
	} );
}
if ( undefined !== sbom.dependencies ) {
	sbom.dependencies = sbom.dependencies
		.filter( ( entry ) => kept.has( entry.ref ) || entry.ref === root )
		.map( ( entry ) => ( {
			...entry,
			dependsOn: [ ...new Set( reach( entry.ref, new Set() ) ) ].sort(),
		} ) );
}

fs.writeFileSync( sbomFile, `${ JSON.stringify( sbom, null, 2 ) }\n` );
process.stdout.write(
	`${ sbomFile }: ${ found.size } bundled package(s) kept, ${ removed } left to WordPress or unused taken out.\n`
);
