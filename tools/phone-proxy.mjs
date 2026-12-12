// The phones' HTTPS proxy (D-915, D-1036), started by tools/phone.sh, never in CI. Node's own https and http, so no
// package is added. It listens on one LAN address, never a wildcard, and:
// - serves tests/ar-proof/ at /ar-proof/, and three from node_modules at /ar-proof/three/, for device pass 1;
// - refuses wp-admin, wp-login.php, xmlrpc.php and a REST write outside the shopper's namespaces, named by the path,
//   the query or a form's body: anyone on the Wi-Fi reaches it during a device pass, and wp-env's admin is
//   admin/password (the 1.9.0 audit's ALL-H2-4, D-2326; the 1.10.0 audit's ALL-N-2, D-2862);
// - forwards every other request to the lane's browser site, with the phone's host and the token header that
//   tests/e2e/mu-plugins/cbuild-e2e-phone.php checks before it gives WordPress the proxy's origin as its address.
//
//   node tools/phone-proxy.mjs --bind <LAN address> --port 8920 --target http://localhost:<lane port>
//     --cert <file> --key <file> --token <file> --origin https://<name>.local:8920
import { createReadStream, existsSync, readFileSync, statSync } from 'node:fs';
import http from 'node:http';
import https from 'node:https';
import { extname, join, normalize, resolve, sep } from 'node:path';

const args = {};
for ( let i = 2; i < process.argv.length; i += 2 ) {
	args[ process.argv[ i ].replace( /^--/, '' ) ] = process.argv[ i + 1 ];
}
for ( const name of [
	'bind',
	'port',
	'target',
	'cert',
	'key',
	'token',
	'origin',
] ) {
	if ( ! args[ name ] ) {
		console.error( `phone-proxy: --${ name } is missing.` );
		process.exit( 2 );
	}
}
// A wildcard would put the dev site on every network the Mac joins (D-915).
if ( [ '0.0.0.0', '::', '' ].includes( args.bind ) ) {
	console.error(
		`phone-proxy: refusing to listen on ${ args.bind || 'every address' }: give the Mac's LAN address.`
	);
	process.exit( 2 );
}

const root = resolve( '.' );
const served = [
	[ '/ar-proof/three/', resolve( root, 'node_modules/three' ) ],
	[ '/ar-proof/', resolve( root, 'tests/ar-proof' ) ],
];
const types = {
	'.html': 'text/html; charset=utf-8',
	'.js': 'text/javascript; charset=utf-8',
	'.mjs': 'text/javascript; charset=utf-8',
	'.css': 'text/css; charset=utf-8',
	'.json': 'application/json',
	'.png': 'image/png',
	'.usdz': 'model/vnd.usdz+zip',
};
const token = readFileSync( args.token, 'utf8' ).trim();
const target = new URL( args.target );

// A file under one of the served folders, or null: a path that climbs out of its folder is refused.
const file = ( pathname ) => {
	for ( const [ prefix, folder ] of served ) {
		if ( ! pathname.startsWith( prefix ) ) {
			continue;
		}
		const rest =
			decodeURIComponent( pathname.slice( prefix.length ) ) ||
			'index.html';
		const path = normalize( join( folder, rest ) );
		if ( path !== folder && ! path.startsWith( folder + sep ) ) {
			return null;
		}
		return existsSync( path ) && statSync( path ).isFile() ? path : null;
	}
	return undefined;
};

// The shop's back office, by any spelling: decoded, lower-cased, with doubled slashes folded and a leading /index.php
// taken off. new URL() has already folded ../ and %2e%2e. Apache runs wp-login.php and xmlrpc.php with a path after
// them too (PATH_INFO), so each ends at a slash or the path's end (the 1.10.0 audit's ALL-N-2, D-2862).
const OFFICE = /^\/(?:wp-admin|wp-login\.php|xmlrpc\.php)(?:\/|$)/;
// The REST namespaces a shopper's page writes to: WooCommerce's Store API (the cart and checkout) and the builder's.
const SHOPPER = /^\/(?:wc\/store|cbuild\/v1)(?:\/|$)/;
const READS = [ 'GET', 'HEAD', 'OPTIONS' ];
// The most of a form's body the proxy holds to read it: above the largest graphic a shopper's form sends.
const HELD = 64 * 1024 * 1024;

// The path as WordPress reads it. Throws on an encoding that cannot be decoded.
const spelt = ( url ) => {
	const path = decodeURIComponent( url.pathname )
		.toLowerCase()
		.replace( /\/{2,}/g, '/' );
	return path.replace( /^\/index\.php(?=\/|$)/, '' ) || '/';
};

// The REST route a path or query names, or null: /wp-json/, /index.php/wp-json/ and ?rest_route=.
const route = ( path, url ) =>
	path.startsWith( '/wp-json/' )
		? path.slice( '/wp-json'.length )
		: url.searchParams.get( 'rest_route' );

// The REST route a form's body names, or null. WordPress takes rest_route from $_POST as from the query, and PHP
// fills $_POST from these two types alone, reading a space, a dot or an open bracket in a name as _. A multipart
// body that names it at all answers a route no shopper's namespace holds.
const posted = ( body, type ) => {
	if ( /^application\/x-www-form-urlencoded/i.test( type ) ) {
		for ( const [ name, value ] of new URLSearchParams(
			body.toString( 'latin1' )
		) ) {
			if (
				'rest_route' ===
				name.trimStart().replace( /[ .[]/g, '_' ).split( '[' )[ 0 ]
			) {
				return value;
			}
		}
		return null;
	}
	if ( /^multipart\/form-data/i.test( type ) ) {
		return /name\s*=\s*["']?\s*rest[_ .[]route/i.test(
			body.toString( 'latin1' )
		)
			? '/'
			: null;
	}
	return null;
};

// Whether a request to this REST route is a write outside the shopper's namespaces.
const writes = ( request, url, rest ) => {
	const method = (
		url.searchParams.get( '_method' ) ||
		request.headers[ 'x-http-method-override' ] ||
		request.method ||
		'GET'
	).toUpperCase();
	return ! READS.includes( method ) && ! SHOPPER.test( rest.toLowerCase() );
};

// Whether the request is one the phones' proxy refuses by its address alone.
const refused = ( request, url ) => {
	let path;
	try {
		path = spelt( url );
	} catch {
		return true;
	}
	if ( OFFICE.test( path ) ) {
		return true;
	}
	const rest = route( path, url );
	return null !== rest && undefined !== rest && writes( request, url, rest );
};

// Whether the request's body is read before it is forwarded: a POST whose address names no REST route may name one
// in its form.
const held = ( request, url ) => {
	const rest = route( spelt( url ), url );
	return 'POST' === request.method && ( null === rest || undefined === rest );
};

// The request's body, or null when it is larger than the proxy holds.
const body = ( request ) =>
	new Promise( ( done, failed ) => {
		const chunks = [];
		let size = 0;
		request.on( 'data', ( chunk ) => {
			size += chunk.length;
			if ( size > HELD ) {
				request.destroy();
				done( null );
				return;
			}
			chunks.push( chunk );
		} );
		request.on( 'end', () => done( Buffer.concat( chunks ) ) );
		request.on( 'error', failed );
	} );

const forbid = ( response ) =>
	response
		.writeHead( 403, { 'content-type': 'text/plain' } )
		.end( "The phones' proxy serves the shop's front end alone." );

const server = https.createServer(
	{ cert: readFileSync( args.cert ), key: readFileSync( args.key ) },
	async ( request, response ) => {
		// Leading slashes folded first: new URL() reads //wp-admin/ as a host. What is checked is what is forwarded.
		const url = new URL( request.url.replace( /^\/+/, '/' ), args.origin );
		if ( refused( request, url ) ) {
			forbid( response );
			return;
		}
		const local = file( url.pathname );
		if ( local === null ) {
			response
				.writeHead( 404, { 'content-type': 'text/plain' } )
				.end( 'Not found.' );
			return;
		}
		if ( local ) {
			response.writeHead( 200, {
				'content-type':
					types[ extname( local ) ] || 'application/octet-stream',
				'cache-control': 'no-store',
			} );
			createReadStream( local ).pipe( response );
			return;
		}
		// A form's body is read whole before any of it is sent on, so one that names a REST route is never forwarded.
		let form = null;
		if ( held( request, url ) ) {
			form = await body( request ).catch( () => null );
			if ( null === form ) {
				response
					.writeHead( 413, { 'content-type': 'text/plain' } )
					.end( "The phones' proxy holds no body this large." );
				return;
			}
			const rest = posted(
				form,
				request.headers[ 'content-type' ] || ''
			);
			if ( null !== rest && writes( request, url, rest ) ) {
				forbid( response );
				return;
			}
		}
		const sent = { ...request.headers };
		if ( form ) {
			delete sent[ 'transfer-encoding' ];
			sent[ 'content-length' ] = String( form.length );
		}
		const forward = http.request(
			{
				host: target.hostname,
				port: target.port,
				method: request.method,
				path: url.pathname + url.search,
				headers: {
					...sent,
					// The phone's own host: WordPress's canonical redirect sends a request whose host is not home's to home.
					host: new URL( args.origin ).host,
					'x-cbuild-phone': token,
					'x-cbuild-phone-origin': args.origin,
					'x-forwarded-proto': 'https',
				},
			},
			( answer ) => {
				response.writeHead( answer.statusCode, answer.headers );
				answer.pipe( response );
			}
		);
		forward.on( 'error', ( error ) => {
			response
				.writeHead( 502, { 'content-type': 'text/plain' } )
				.end( `The lane's site did not answer: ${ error.message }` );
		} );
		if ( form ) {
			forward.end( form );
			return;
		}
		request.pipe( forward );
	}
);
server.listen( Number( args.port ), args.bind, () => {
	const { address, port } = server.address();
	console.log(
		`phone-proxy: listening on ${ address }:${ port }, forwarding to ${ target.origin }.`
	);
} );
