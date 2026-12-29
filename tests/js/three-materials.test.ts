/**
 * The 3D view's materials (C-15, C-16): the texture asked for a part is read by name wherever the material is given
 * back or copied, and a copy leaves it on the material it came from.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { MeshStandardMaterial, Texture } from 'three';
import {
	asked,
	bare,
	COLOURS,
	material,
	textured,
} from '../../assets/src/builder/three/materials';

describe( 'asked', () => {
	it( 'reads the texture asked for a part, before its image arrives and after', () => {
		const pending = new Texture();
		let arrive: ( texture: Texture ) => void = () => undefined;
		const made = textured(
			{
				load: ( _url, use ) => {
					arrive = use;
					return pending;
				},
			},
			'/graphic.png',
			'#102030',
			0.5
		);
		expect( asked( made ) ).toBe( pending );
		expect( made.map ).toBeNull();
		arrive( pending );
		expect( asked( made ) ).toBe( pending );
		expect( made.map ).toBe( pending );
	} );

	it( 'reads none for a part that asked for none', () => {
		expect( asked( material( null, '#102030', 0.5 ) ) ).toBeUndefined();
		const none = textured(
			{ load: () => null },
			undefined,
			'#102030',
			0.5
		);
		expect( asked( none ) ).toBeNull();
	} );
} );

describe( 'bare', () => {
	it( 'copies a material without the texture asked for it, and leaves the material its own', () => {
		const pending = new Texture();
		const made = textured(
			{ load: () => pending },
			'/graphic.png',
			'#102030',
			0.5
		);
		made.userData.slot = 'deck';
		const kept = made.userData;
		const copy = bare( made );
		expect( copy ).toBeInstanceOf( MeshStandardMaterial );
		expect( copy ).not.toBe( made );
		expect( copy.color.getHexString() ).toBe( '102030' );
		expect( copy.roughness ).toBe( 0.5 );
		expect( asked( copy ) ).toBeUndefined();
		expect( copy.userData ).toEqual( {} );
		expect( made.userData ).toBe( kept );
		expect( asked( made ) ).toBe( pending );
	} );
} );

// S5-8: the usual maple is written twice, as the flat board's fallback in the stylesheet and as the 3D view's colour,
// since a theme may set --cbuild-maple on .cbuild or above it (docs/HOOKS.md), which a default set on .cbuild would hide.
describe( 'the usual maple', () => {
	it( 'is the same colour in the flat board and in the 3D view', () => {
		// Every partial of the builder's stylesheet (D-1296).
		const style = readdirSync( 'assets/src/builder/style' )
			.map( ( name ) =>
				readFileSync( `assets/src/builder/style/${ name }`, 'utf8' )
			)
			.join( '\n' );
		const fallbacks = [
			...style.matchAll( /var\(--cbuild-maple,\s*(#[0-9a-f]{6})\)/gi ),
		].map( ( found ) => found[ 1 ] );
		expect( fallbacks.length ).toBeGreaterThan( 0 );
		expect( new Set( fallbacks ) ).toEqual( new Set( [ COLOURS.maple ] ) );
	} );
} );

it( "draws a truck with no colour of its own in raw metal's, the server's (DOM-23)", () => {
	const php = readFileSync( 'src/Domain/Scene/PartColour.php', 'utf8' );
	const raw = /const string RAW = '(#[0-9a-f]{6})';/.exec( php );
	expect( raw?.[ 1 ] ).toBe( COLOURS.truck );
} );
