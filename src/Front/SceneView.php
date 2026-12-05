<?php
/**
 * The 3D view's scene, for the builder's view.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Scene;
use CreativeBranding\SkateboardBuilder\Front\SceneView\SceneContract;
use CreativeBranding\SkateboardBuilder\Front\SceneView\SceneTextures;
use CreativeBranding\SkateboardBuilder\Port\BushingColours;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartColours;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The board in three dimensions for the 3D view (1.4.0, #139, D-470): the domain's scene of the build's picks, with each
 * drawn part's texture, through `cbuild_scene`. Every size is the domain's; the edge adds the textures alone. A texture
 * is the plugin's own rendition of the part's layer image, asked of `cbuild_composed_layer` with the use `3d`: a part
 * answered other than `as_is` has none, so the view draws its colour, and no sharp texture shows what the answer hid
 * (D-475).
 *
 * @since 1.4.0
 */
final class SceneView {

	/**
	 * The 3D view's use, for `cbuild_composed_layer`.
	 *
	 * @since 1.4.0
	 */
	public const string USE = '3d';

	/**
	 * Constructor.
	 *
	 * @since 1.4.0
	 *
	 * @param LayerArtwork   $artwork The drawn parts' layer images.
	 * @param ComposedLayers $layers  Another plugin's answer for each part's layer, by use.
	 */
	public function __construct( private LayerArtwork $artwork, private ComposedLayers $layers ) {}

	/**
	 * The wheels' faces, from their photos (M15). Without them the wheels have none.
	 *
	 * @var WheelFaces|null
	 */
	private ?WheelFaces $faces = null;

	/**
	 * The parts' colours, from their photos (L3-4). Without them the parts have none.
	 *
	 * @var PartColours|null
	 */
	private ?PartColours $colours = null;

	/**
	 * This view, with the hanger, the bearings and the bolts in the colours their photos show (L3-3, D-1953).
	 *
	 * @since 1.8.0
	 *
	 * @param PartColours $colours The parts' colours.
	 */
	public function withColours( PartColours $colours ): self {
		$view          = clone $this;
		$view->colours = $colours;
		return $view;
	}

	/**
	 * A wheel pack's four faces (L3-5). Without them a pack's wheels take its own face.
	 *
	 * @var WheelPackFaces|null
	 */
	private ?WheelPackFaces $packs = null;

	/**
	 * This view, with a wheel pack's four faces, one a wheel (L3-5, D-1954).
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPackFaces $packs The packs' faces.
	 */
	public function withPacks( WheelPackFaces $packs ): self {
		$view        = clone $this;
		$view->packs = $packs;
		return $view;
	}

	/**
	 * The trucks' bushings' colour, from their spec (D-2011). Without it the bushings have none.
	 *
	 * @var BushingColours|null
	 */
	private ?BushingColours $bushings = null;

	/**
	 * This view, with the trucks' bushings in the colour their `bushing_colour` spec names (D-2011).
	 *
	 * @since 1.8.0
	 *
	 * @param BushingColours $bushings The bushings' colours.
	 */
	public function withBushings( BushingColours $bushings ): self {
		$view           = clone $this;
		$view->bushings = $bushings;
		return $view;
	}

	/**
	 * This view, with the wheels' faces read from their photos.
	 *
	 * @since 1.5.0
	 *
	 * @param WheelFaces $faces The wheels' faces.
	 */
	public function withFaces( WheelFaces $faces ): self {
		$view        = clone $this;
		$view->faces = $faces;
		return $view;
	}

	/**
	 * The scene of a build, or null where the kit's 3D view is off or no deck with a width is picked.
	 *
	 * @since 1.4.0
	 *
	 * @param State $state The build's state.
	 * @return array<string, mixed>|null The shape `schema/state.json` gives `view.scene`.
	 */
	public function of( State $state ): ?array {
		if ( ! $state->kit->settings->view3d ) {
			return null;
		}
		$counted = $state->counted();
		$picks   = Picks::none();
		foreach ( $counted as $slot => $part ) {
			$picks = $picks->with( $slot, $part );
		}
		$shape = Scene::of( $picks, $state->kit->picture );
		if ( null === $shape ) {
			return null;
		}
		$art   = $this->artwork->of( Layout::of( $picks, $state->kit->picture ), $counted );
		$scene = ( new SceneTextures( $this->layers, $this->faces, $art, $state->id, $this->colours, $this->packs, $this->bushings ) )->onto( SceneContract::of( $shape ), $counted );
		/**
		 * Filters the 3D view's scene of a build: every part's size and place, in whole micrometres from the trucks'
		 * midpoint on the deck's top face, and its textures. It answers after the domain, so a plugin may change a
		 * texture or a part's color; an answer that is no scene with a deck is passed over, and the domain's is kept.
		 *
		 * @since 1.4.0
		 *
		 * @param array<string, mixed> $scene The scene, as `schema/state.json` gives `view.scene`.
		 * @param int                  $kit   The kit product's ID.
		 * @param array<string, int>   $parts The parts it was measured from, slot key to part ID.
		 */
		$said = apply_filters( 'cbuild_scene', $scene, $state->id, array_map( static fn( $part ): int => $part->id, $counted ) );
		return is_array( $said ) && is_array( $said['deck'] ?? null ) ? self::theirTexture( $scene, $said ) : $scene;
	}

	/**
	 * The scene a plugin answered, with no photo's face over a wheel texture of the plugin's own: where it changed the
	 * wheels' texture and left the face as the domain read it, the texture is drawn (M15's audit, D-806).
	 *
	 * @param array<string, mixed> $ours   The scene before the filter.
	 * @param array<mixed>         $theirs The scene it answered.
	 * @return array<mixed>
	 */
	private static function theirTexture( array $ours, array $theirs ): array {
		$before = is_array( $ours['wheels'] ?? null ) ? $ours['wheels'] : array();
		$after  = $theirs['wheels'] ?? null;
		if ( is_array( $after ) && ( $after['face'] ?? null ) === ( $before['face'] ?? null ) && ( $after['faces'] ?? null ) === ( $before['faces'] ?? null ) && ( $after['texture'] ?? null ) !== ( $before['texture'] ?? null ) ) {
			// A pack's faces too, from 1.8.0 (D-1954), as its one face.
			$after['face']    = null;
			$after['faces']   = array();
			$theirs['wheels'] = $after;
		}
		return $theirs;
	}
}
