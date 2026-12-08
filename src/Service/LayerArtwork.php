<?php
/**
 * The art each drawn part has.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerArt;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\LayerRenditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For each part a layout draws, its layer image and the renditions its index job made of it at the size its slot draws
 * it (D-194, D-195). Nothing is made here: a part whose renditions are not made yet is drawn from its master. A part
 * with no layer image, or one no longer in the Media Library, has no art, and the picture shows its labelled photo.
 *
 * @since 0.7.0
 */
final class LayerArtwork {

	/**
	 * Constructor.
	 *
	 * @since 0.7.0
	 *
	 * @param LayerImages     $layers     The parts' layer images.
	 * @param LayerRenditions $renditions What is made of them.
	 */
	public function __construct( private LayerImages $layers, private LayerRenditions $renditions ) {}

	/**
	 * The art of the parts a layout draws.
	 *
	 * @since 0.7.0
	 *
	 * @param Layout              $layout The layout.
	 * @param array<string, Part> $parts  The parts it was laid out from, by slot.
	 * @return array<int, LayerArt> By part ID, in the order the layout first draws each.
	 */
	public function of( Layout $layout, array $parts ): array {
		$art = array();
		// The underside's layers, then the top's: the grip and the hardware are drawn on the top alone (#46).
		$every = array( ...$layout->layers, ...$layout->top );
		$drawn = array_keys( array_flip( array_map( static fn( $layer ): int => $layer->part, $every ) ) );
		$found = array() === $drawn ? array() : $this->layers->attachments( ...$drawn );
		foreach ( $every as $layer ) {
			$part = $parts[ $layer->slot ] ?? null;
			// A layer of a part not handed in for its slot is not drawn; a part with two layers is read once.
			if ( null === $part || $part->id !== $layer->part || array_key_exists( $layer->part, $art ) ) {
				continue;
			}
			$art[ $layer->part ] = $this->art( $layer->slot, $part, $found[ $part->id ] ?? null );
		}
		return array_filter( $art );
	}

	/**
	 * The art of each deck, as a board with that deck alone would draw it: in one look-up, for the deck step's cards
	 * (D-308).
	 *
	 * @since 1.1.0
	 *
	 * @param array<int, Part> $decks The decks, in any order and by any key.
	 * @return array<int, LayerArt> By part ID, those with a layer image alone.
	 */
	public function decks( array $decks ): array {
		$found = array() === $decks ? array() : $this->layers->attachments( ...array_map( static fn( Part $deck ): int => $deck->id, $decks ) );
		$art   = array();
		foreach ( $decks as $deck ) {
			$drawn = $this->art( SlotKey::DECK, $deck, $found[ $deck->id ] ?? null );
			if ( null !== $drawn ) {
				$art[ $deck->id ] = $drawn;
			}
		}
		return $art;
	}

	/**
	 * A part's layer art in its slot, with the sizes it is drawn at, or null where it has no layer image or the image
	 * does not read (the 1.9.0 release audit's COH-A14, D-2336: built here once for a board's layers and the decks).
	 *
	 * @param string   $slot       The slot it is drawn in.
	 * @param Part     $part       The part.
	 * @param int|null $attachment Its layer image's attachment, or null for none.
	 */
	private function art( string $slot, Part $part, ?int $attachment ): ?LayerArt {
		$image = null === $attachment ? null : $this->layers->image( $attachment );
		if ( null === $attachment || null === $image ) {
			return null;
		}
		return new LayerArt(
			$attachment,
			$image['url'],
			$image['width'],
			$image['height'],
			$this->renditions->sources( $attachment, Renditions::drawn( $slot, $part->specs, $image['width'], $image['height'] ) )
		);
	}
}
