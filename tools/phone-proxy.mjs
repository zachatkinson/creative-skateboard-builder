// The phones' HTTPS proxy (D-915, D-1036), started by tools/phone.sh, never in CI. Node's own https and http, so no
// package is added. It listens on one LAN address, never a wildcard, and:
// - serves tests/ar-proof/ at /ar-proof/, and three from node_modules at /ar-proof/three/, for device pass 1;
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

const server = https.createServer(
	{ cert: readFileSync( args.cert ), key: readFileSync( args.key ) },
	( request, response ) => {
		const { pathname } = new URL( request.url, args.origin );
		const local = file( pathname );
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
		const forward = http.request(
			{
				host: target.hostname,
				port: target.port,
				method: request.method,
				path: request.url,
				headers: {
					...request.headers,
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
		request.pipe( forward );
	}
);
server.listen( Number( args.port ), args.bind, () => {
	const { address, port } = server.address();
	console.log(
		`phone-proxy: listening on ${ address }:${ port }, forwarding to ${ target.origin }.`
	);
} );
