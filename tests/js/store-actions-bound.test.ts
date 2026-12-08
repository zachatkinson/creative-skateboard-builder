/**
 * COH-C-4 (the 1.9.0 release audit; D-2357): every action of the builder's store is one a template binds. An action
 * no directive names is code the page never runs as an action; what the script itself calls is a function.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { stores } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';
import '../../assets/src/builder/view';

/** Where the builder's templates are. */
const TEMPLATES = join( __dirname, '../../templates/builder' );

describe( "the builder's store's actions", () => {
	it( 'are each bound by a template', () => {
		const bound = new Set(
			readdirSync( TEMPLATES ).flatMap( ( file ) =>
				[
					...readFileSync( join( TEMPLATES, file ), 'utf8' ).matchAll(
						/actions\.([A-Za-z0-9_]+)/g
					),
				].map( ( [ , name ] ) => name )
			)
		);
		const { actions } = stores.get( NAME )!.definition as {
			actions: Record< string, unknown >;
		};
		expect(
			Object.keys( actions ).filter( ( name ) => ! bound.has( name ) )
		).toEqual( [] );
	} );
} );
