/**
 * The WooCommerce version the weekly canary tests (tools/wp-env-canary.sh; docs/AUDIT.md: Compatibility): the newest
 * pre-release when it is newer than the newest release, else the newest release.
 *
 *   node tools/wc-pick.mjs <file>   prints the version from plugin_information's answer in the file (stdin without one)
 */
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const SHAPE = /^\d+\.\d+\.\d+(-[a-z]+\.?\d*)?$/i;

/**
 * SemVer's order for the shape above: major, minor and patch as numbers, then a version with no pre-release above one
 * with it, and pre-releases by their name, then their number. The canary's inline comparison read the missing
 * pre-release of 11.4.0 as Number( '' ), 0, and ranked 11.4.0-rc.2 above 11.4.0, so it kept testing the release
 * candidate after the release shipped (the 1.9.0 audit's ALL-H2-8, D-2325).
 *
 * @param {string} a A version.
 * @param {string} b Another.
 * @return {number} Below 0 when a comes first, above 0 when b does, 0 when they are the same.
 */
export function compare( a, b ) {
	const [ coreA, preA = '' ] = a.split( '-' );
	const [ coreB, preB = '' ] = b.split( '-' );
	const na = coreA.split( '.' ).map( Number );
	const nb = coreB.split( '.' ).map( Number );
	for ( let i = 0; i < 3; i++ ) {
		if ( na[ i ] !== nb[ i ] ) {
			return na[ i ] - nb[ i ];
		}
	}
	if ( preA === preB ) {
		return 0;
	}
	if ( '' === preA || '' === preB ) {
		return '' === preA ? 1 : -1;
	}
	const [ , nameA, numA = '0' ] = /^([a-z]+)\.?(\d*)$/i.exec( preA ) ?? [];
	const [ , nameB, numB = '0' ] = /^([a-z]+)\.?(\d*)$/i.exec( preB ) ?? [];
	if ( nameA !== nameB ) {
		return nameA < nameB ? -1 : 1;
	}
	return Number( numA || 0 ) - Number( numB || 0 );
}

/**
 * The version to test: the newest pre-release when it is newer than the newest release, else the newest release.
 *
 * @param {string[]} versions The versions WordPress.org lists.
 * @return {string|undefined} The version.
 */
export function pick( versions ) {
	const v = versions.filter( ( x ) => SHAPE.test( x ) );
	const pre = v.filter( ( x ) => x.includes( '-' ) ).sort( compare );
	const rel = v.filter( ( x ) => ! x.includes( '-' ) ).sort( compare );
	return pre.length && compare( pre.at( -1 ), rel.at( -1 ) ) > 0
		? pre.at( -1 )
		: rel.at( -1 );
}

if ( import.meta.url === pathToFileURL( process.argv[ 1 ] ?? '' ).href ) {
	const info = JSON.parse( readFileSync( process.argv[ 2 ] ?? 0, 'utf8' ) );
	console.log( pick( Object.keys( info.versions ) ) );
}
