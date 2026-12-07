<?php
/**
 * The textures on the 3D view's scene.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\SceneView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerArt;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use CreativeBranding\SkateboardBuilder\Front\SceneView;
use CreativeBranding\SkateboardBuilder\Port\BushingColours;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartColours;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts each drawn part's texture on the scene, and the wheels' face from their photo: a part `cbuild_composed_layer`
 * answers other than `as_is` for the 3D view has none, so the view draws its colour (D-475). Split from
 * `SceneView::of()` to keep each step under the complexity limit (D-1302).
 *
 * @phpstan-import-type Shape from SceneContract
 *
 * @since 1.7.0
 */
final readonly class SceneTextures {

	/**
	 * The rendition's type a texture is: WebP, which every browser with WebGL 2 decodes into a texture.
	 */
	private const string TYPE = 'image/webp';

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param ComposedLayers       $layers  Another plugin's answer for each part's layer, by use.
	 * @param WheelFaces|null      $faces   The wheels' faces, or none, and the wheels have none.
	 * @param array<int, LayerArt> $art     The drawn parts' layer images, by part ID.
	 * @param int                  $kit     The kit product's ID.
	 * @param PartColours|null     $colours The parts' colours from their photos, or none (from 1.8.0, D-1953).
	 * @param WheelPackFaces|null  $packs   A wheel pack's four faces, or none (from 1.8.0, D-1954).
	 * @param BushingColours|null  $bushings The trucks' bushings' colour, or none (from 1.8.0, D-2011).
	 */
	public function __construct( private ComposedLayers $layers, private ?WheelFaces $faces, private array $art, private int $kit, private ?PartColours $colours = null, private ?WheelPackFaces $packs = null, private ?BushingColours $bushings = null ) {}

	/**
	 * The scene with its textures, and the wheels' face and tread colour where their photo gives them.
	 *
	 * @since 1.7.0
	 *
	 * @param Shape               $scene   The scene in the contract's shape, its textures empty.
	 * @param array<string, Part> $counted The part the build counts in each slot.
	 * @return array<string, mixed>
	 */
	public function onto( array $scene, array $counted ): array {
		$grip                     = $this->texture( $counted[ SlotKey::GRIP ] ?? null, SlotKey::GRIP );
		$scene['deck']['texture'] = array(
			'top'    => $grip,
			'bottom' => $this->texture( $counted[ SlotKey::DECK ] ?? null, SlotKey::DECK ),
		);
		if ( null !== $scene['wheels'] ) {
			$scene['wheels'] = $this->wheels( $scene['wheels'], $counted[ SlotKey::WHEELS ] ?? null );
		}
		if ( null !== $scene['grip'] ) {
			$scene['grip']['texture'] = $grip;
		}
		return $this->coloured( $scene );
	}

	/**
	 * The scene with the hanger, the bolts' heads and the bearings in the colours their photos show, and the
	 * baseplate raw metal (L3-3, L3-4, D-1953), and the bushings in the colour the trucks' spec names (D-2011). A part
	 * whose photo or spec gives none keeps none, and the view draws its usual colour; `cbuild_scene`, after this, may
	 * give its own.
	 *
	 * @param array<string, mixed> $scene The scene, its textures on.
	 * @return array<string, mixed>
	 */
	private function coloured( array $scene ): array {
		$parts = array();
		foreach ( array( 'trucks', 'bolts', 'bearings' ) as $key ) {
			$part = $scene[ $key ] ?? null;
			if ( is_array( $part ) && is_int( $part['part'] ?? null ) ) {
				$parts[] = $part['part'];
			}
		}
		// Their photos' kept readings in one query (PERF-1, D-2038).
		$this->colours?->prime( $parts );
		foreach ( array( 'trucks', 'bolts', 'bearings' ) as $key ) {
			$part = $scene[ $key ] ?? null;
			if ( is_array( $part ) && is_int( $part['part'] ?? null ) ) {
				$scene[ $key ] = array_merge( $part, $this->colours?->of( $part['part'] ) ?? array() );
			}
		}
		if ( is_array( $scene['trucks'] ?? null ) && is_array( $scene['trucks']['baseplate'] ?? null ) ) {
			$scene['trucks']['baseplate']['color'] = PartColour::RAW;
		}
		if ( null !== $this->bushings && is_array( $scene['trucks'] ?? null ) && is_int( $scene['trucks']['part'] ?? null ) ) {
			$scene['trucks']['bushings'] = $this->bushings->of( $scene['trucks']['part'] );
		}
		return $scene;
	}

	/**
	 * The wheels with their face and tread colour from their photo. The domain gives no colour; `cbuild_scene`, after
	 * this, may give its own, and a texture. From 1.9.0 the wheels have no texture of the plugin's, so a wheel with no
	 * face is drawn plain, in its tread's colour where its photo gives a face and the view's wheel colour where not,
	 * never with the flat picture's side view wrapped round it (#266, D-2196).
	 *
	 * @param array<string, mixed> $wheels The scene's wheels.
	 * @param Part|null            $part   The wheels counted, or none.
	 * @return array<string, mixed>
	 */
	private function wheels( array $wheels, ?Part $part ): array {
		$wheels['texture'] = null;
		// The photo is the wheel's picture too: held back with its layer where `cbuild_composed_layer` says so.
		$shown          = null !== $part && ( null !== $this->faces || null !== $this->packs ) && ComposedLayers::AS_IS === $this->layers->answer( $part->id, SlotKey::WHEELS, $this->kit, SceneView::USE );
		$face           = $shown ? $this->face( $part ) : null;
		$wheels['face'] = null === $face ? null : array(
			'url'  => $face['url'],
			'x'    => $face['x'],
			'y'    => $face['y'],
			'size' => $face['size'],
		);
		if ( null !== $face ) {
			$wheels['color'] = $face['tread'];
		}
		// A pack's four faces, one a wheel, from 1.8.0 (L3-5, D-1954): each listed wheel one this kit takes (D-2193).
		$wheels['faces'] = $shown && null !== $this->packs ? $this->packs->faces( $part->id, $this->kit ) : array();
		return $wheels;
	}

	/**
	 * A part's texture's address, or null where the part is not drawn or another plugin answered other than `as_is`.
	 *
	 * @param Part|null $part The part counted in the slot, or none.
	 * @param string    $slot The slot's key.
	 */
	private function texture( ?Part $part, string $slot ): ?string {
		$drawn = null === $part ? null : ( $this->art[ $part->id ] ?? null );
		if ( null === $part || null === $drawn || ComposedLayers::AS_IS !== $this->layers->answer( $part->id, $slot, $this->kit, SceneView::USE ) ) {
			return null;
		}
		$made = $drawn->sources[ self::TYPE ] ?? array();
		// The largest WebP rendition made, two pixels to the millimetre where the image has them, or the image's own
		// file before its renditions are made.
		return array() === $made ? $drawn->url : $made[ count( $made ) - 1 ]['url'];
	}

	/**
	 * The wheels' outer face, from their photo.
	 *
	 * @param Part $wheels The wheels counted.
	 * @return array{url: string, x: int, y: int, size: int, tread: string}|null
	 */
	private function face( Part $wheels ): ?array {
		$face = $this->faces?->of( $wheels->id );
		// A refused photo gives the view no face: the wheel is drawn plain, in the view's wheel colour (D-2196).
		return isset( $face['url'], $face['x'], $face['y'], $face['size'], $face['tread'] ) ? $face : null;
	}
}
