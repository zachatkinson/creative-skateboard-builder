/**
 * The 3D view's materials (C-15, C-16): the texture asked for a part is read by name wherever the material is given
 * back or copied, and a copy leaves it on the material it came from.
 */
import { describe, expect, it } from 'vitest';
import { MeshStandardMaterial, Texture } from 'three';
import {
	asked,
	bare,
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
