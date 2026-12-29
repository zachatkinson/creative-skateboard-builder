/**
 * The 3D view's materials (C-15, D-1383): makes each part's surface, in its texture once the image has arrived and in
 * its colour until then, or where it never does. The texture asked for is kept on the material, so whatever gives the
 * material back or copies it reads it through `asked()` and `bare()`, never by its key.
 */
import {
	DataTexture,
	type Material,
	Mesh,
	MeshStandardMaterial,
	type Object3D,
	RepeatWrapping,
	SRGBColorSpace,
	type Texture,
} from 'three';
import type { PartFinish } from '../../types/state';
import type { Laid } from './needs';
import type { Slot } from './scene';

/**
 * What a part asks for its textures: the texture at an address, handed to `use` once its image has arrived, or null
 * where there is none to draw. Where the image fails, `use` is never called. The image is drawn over `under`, the
 * part's colour, so its transparent pixels show the part, not the colour they store (F46, D-588).
 */
export interface Textures {
	load: (
		url: string | null | undefined,
		use: ( texture: Texture ) => void,
		under: string,
		laid?: Laid
	) => Texture | null;
}

/**
 * The colours of a part with no texture, and of the parts that never have one. A truck's is raw metal's, as the server
 * draws a raw truck (`Domain\Scene\PartColour::RAW`, which three-materials.test.ts holds it to; DOM-23).
 */
export const COLOURS = {
	maple: '#dcbf8f',
	grip: '#26272b',
	truck: '#b8bcc2',
	baseplate: '#c9ccd1',
	bushing: '#e0b04a',
	steel: '#8d9096',
	wheel: '#f4f1ea',
	bolt: '#2f3034',
	riser: '#1f2023',
	ply: [ '#e7cf9f', '#c9a26a' ],
} as const;

/**
 * A metal's finish, as the scene names it from the part's photo (D-1953): the generated type's, so a finish the server
 * adds fails FINISHES' check (DOM-24).
 */
type Finish = NonNullable< PartFinish >;

/**
 * How each finish is drawn (L1-8, D-1860): raw and gold as bright metal, black as a duller one, and a colour as paint
 * or anodising over metal, the least metal of the four.
 */
export const FINISHES = {
	raw: { roughness: 0.35, metalness: 0.8 },
	black: { roughness: 0.45, metalness: 0.6 },
	gold: { roughness: 0.3, metalness: 0.85 },
	colour: { roughness: 0.5, metalness: 0.3 },
} as const satisfies Record< Finish, { roughness: number; metalness: number } >;

/**
 * A metal part's material in the colour and finish its photo gave, or its usual colour, and the usual finish, where
 * the photo gave none or the scene is from before 1.8.0 (D-1953, D-1860).
 *
 * @param colour            The scene's colour, or none.
 * @param finish            The scene's finish, or none.
 * @param usual             The colour without one.
 * @param plainly           How the part is drawn without a finish.
 * @param plainly.roughness Its roughness.
 * @param plainly.metalness Its metalness.
 */
export function finished(
	colour: string | null | undefined,
	finish: Finish | null | undefined,
	usual: string,
	plainly: { roughness: number; metalness: number } = FINISHES.raw
): MeshStandardMaterial {
	const { roughness, metalness } = finish ? FINISHES[ finish ] : plainly;
	return material( null, colour ?? usual, roughness, metalness );
}

/**
 * The plies' stripes for the deck's edge: a band a ply, two maple tones in turn, one pixel wide and repeated along it.
 *
 * @param plies How many plies.
 */
export function stripes( plies: number ): DataTexture {
	const count = Math.max( 1, Math.round( plies ) );
	const data = new Uint8Array( count * 4 );
	for ( let at = 0; at < count; at++ ) {
		const tone = COLOURS.ply[ at % 2 ] ?? COLOURS.maple;
		data.set( [ ...rgb( tone ), 255 ], at * 4 );
	}
	const texture = new DataTexture( data, 1, count );
	texture.colorSpace = SRGBColorSpace;
	texture.wrapS = RepeatWrapping;
	texture.needsUpdate = true;
	return texture;
}

/**
 * A colour's red, green and blue, from `#rrggbb`.
 *
 * @param hex The colour.
 */
export function rgb( hex: string ): [ number, number, number ] {
	const channel = ( at: number ): number =>
		Number.parseInt( hex.slice( at, at + 2 ), 16 );
	return [ channel( 1 ), channel( 3 ), channel( 5 ) ];
}

/**
 * A wheel's urethane (D-2136): a little glossier than the deck, and lit by the room at less than its full strength, so a
 * near-white wheel stays under white where the room lights it most and shows its shading round the shoulder, where at
 * full strength it clipped to one flat white. The wheel's colour is still the server's.
 */
const URETHANE = { roughness: 0.42, light: 0.7 } as const;

/**
 * A wheel's urethane material in its colour, roughness and share of the room's light as URETHANE has them: one that
 * takes the wheel's photo once it arrives where textures are given, or a plain one in the colour where they are not.
 *
 * @param textures Where the photo comes from, or none for a plain colour.
 * @param url      The photo's address, or none.
 * @param colour   The wheel's colour, from the server.
 */
export function urethane(
	textures: Textures | null,
	url: string | null | undefined,
	colour: string
): MeshStandardMaterial {
	const made =
		null === textures
			? material( null, colour, URETHANE.roughness )
			: textured( textures, url, colour, URETHANE.roughness );
	made.envMapIntensity = URETHANE.light;
	return made;
}

/**
 * A material in a texture that is ready, or in the colour where there is none.
 *
 * @param texture   The part's texture, or null.
 * @param colour    The colour without one.
 * @param roughness How rough the surface is.
 * @param metalness How metal it is.
 */
export function material(
	texture: Texture | null,
	colour: string,
	roughness: number,
	metalness = 0
): MeshStandardMaterial {
	return new MeshStandardMaterial( {
		color: null === texture ? colour : 0xffffff,
		map: texture,
		roughness,
		metalness,
	} );
}

/**
 * A material in a part's colour, which takes the part's texture once its image arrives (F1): until then, and where it
 * fails, the colour shows, where a map with no image would draw black. The texture is kept on the material, so it is
 * given back with it whether or not its image came.
 *
 * @param textures  Where the texture comes from.
 * @param url       The texture's address, or none.
 * @param colour    The part's colour.
 * @param roughness How rough the surface is.
 * @param laid      Where the image lies on the part, the shopper's graphic on the deck's underside (D-2162).
 */
export function textured(
	textures: Textures,
	url: string | null | undefined,
	colour: string,
	roughness: number,
	laid?: Laid
): MeshStandardMaterial {
	const made = material( null, colour, roughness );
	made.userData.texture = textures.load(
		url,
		( arrived ) => {
			made.map = arrived;
			made.color.set( '#ffffff' );
			made.needsUpdate = true;
		},
		colour,
		// Only the deck's underside has a place for its image: every other texture is asked for as before.
		...( laid ? [ laid ] : [] )
	);
	return made;
}

/**
 * The texture asked for a material, whether or not its image has arrived; none where the part asked for none. It is
 * the material's map once its image has arrived, and until then waits on the material, not as its map (F1).
 *
 * @param of The material.
 */
export function asked( of: Material ): Texture | null | undefined {
	return of.userData.texture as Texture | null | undefined;
}

/**
 * A material's copy without the texture asked for it: three copies `userData` through JSON, and a texture kept there
 * would be drawn to a data URL for nothing. The material itself keeps it.
 *
 * @param of The material.
 */
export function bare( of: MeshStandardMaterial ): MeshStandardMaterial {
	const kept = of.userData;
	of.userData = {};
	const copy = of.clone();
	of.userData = kept;
	return copy;
}

/** A part whose texture was asked for and isn't drawn: its slot, and the texture, which may yet be refused. */
export interface Undrawn {
	slot: Slot;
	texture: Texture;
}

/**
 * The slot a mesh draws: its nearest group that names one (parts.ts).
 *
 * @param object The mesh.
 */
function slotOf( object: Object3D ): Slot {
	let at: Object3D | null = object;
	while ( at && ! at.userData.slot ) {
		at = at.parent;
	}
	return at?.userData.slot as Slot;
}

/**
 * Each mesh of the board whose texture was asked for and isn't drawn, so in its colour: the one walk both `waiting()`
 * and AR's `missing()` read (F1-2).
 *
 * @param board The 3D view's board group.
 */
export function undrawn( board: Object3D ): Undrawn[] {
	const found: Undrawn[] = [];
	board.traverse( ( object ) => {
		if ( ! ( object instanceof Mesh ) ) {
			return;
		}
		// Every part's mesh has one material (parts.ts).
		const drawn = object.material as MeshStandardMaterial;
		const texture = asked( drawn );
		if ( texture && ! drawn.map ) {
			found.push( { slot: slotOf( object ), texture } );
		}
	} );
	return found;
}

/**
 * Whether the board still waits on a picture: a part whose texture was asked for, isn't drawn yet, and wasn't refused
 * (F2, D-1852). Its arrival or its refusal tells the view of a change, so Quick Look exports once, with it, and the
 * stage's probe says the view is still only once none waits (TEST-2, D-3200).
 *
 * @param board The 3D view's board group.
 */
export function waiting( board: Object3D ): boolean {
	return undrawn( board ).some(
		( { texture } ) => true !== texture.userData.refused
	);
}
