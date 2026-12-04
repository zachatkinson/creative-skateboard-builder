<?php
/**
 * The `layer_image` column of a page of the specs sheet, read for its rows together.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\NamedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartLayers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a page's `layer_image` cells ask of the parts' own Layer images (Cowork's 1.0.0 request; D-287), read for the
 * page together (the 1.6.0 audit's S2-4, D-1178): each part's own image, the images each new name names, and what the
 * picture needs of each part given a new image. A sheet of 2,000 new images is then a few queries for the names and
 * one read of the kits, not each once a row. `SpecImport::plan()` makes one a page and asks it of each row.
 *
 * @since 1.7.0
 */
final class LayerColumn {

	/**
	 * Each part's own layer image, and whether it is a variation, by part.
	 *
	 * @var array<int, array{own: int, variation: bool}>
	 */
	private array $owned = array();

	/**
	 * The images each new name names, by the name.
	 *
	 * @var array<string, list<int>>
	 */
	private array $images = array();

	/**
	 * What the picture needs of each part given a new image, by part.
	 *
	 * @var array<int, array{size: array{int, int}|null, cutOut: bool}>
	 */
	private array $needs = array();

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param LayerCheck       $check      Checks an image as the Layer image field does.
	 * @param PartLayers       $layers     The parts' own layer images, and the Media Library's by name.
	 * @param LayerNeeds|null  $layerNeeds What the picture needs of the page's parts, read together; without it,
	 *                                     `$check` is asked part by part (D-1352).
	 * @param NamedLayers|null $named     The images by the page's names, looked up together; without it, `$layers`
	 *                                    is asked name by name (D-1352).
	 */
	public function __construct( private LayerCheck $check, private PartLayers $layers, private ?LayerNeeds $layerNeeds = null, private ?NamedLayers $named = null ) {}

	/**
	 * The column of a page of rows, read for them together.
	 *
	 * @since 1.7.0
	 *
	 * @param array<int, int>    $parts Each row's part, 0 for none, by the row's place on the page.
	 * @param array<int, string> $cells Each row's cell, by the same place.
	 * @param list<int>          $read  The parts whose own images are read: every part the page names.
	 */
	public function page( array $parts, array $cells, array $read ): self {
		$page        = clone $this;
		$page->owned = $this->layers->owned( ...$read );
		$names       = array();
		$asked       = array();
		foreach ( $parts as $at => $part ) {
			$cell = trim( $cells[ $at ] ?? '' );
			if ( isset( $page->owned[ $part ] ) && '' !== $cell && ! $this->owns( $cell, $page->owned[ $part ]['own'] ) ) {
				$asked[ $part ] = $part;
				if ( ! ctype_digit( $cell ) ) {
					$names[ $cell ] = $cell;
				}
			}
		}
		$page->images = array() === $names ? array() : $this->imagesOf( array_values( $names ) );
		$page->needs  = array() === $asked ? array() : $this->needsOf( $asked );
		return $page;
	}

	/**
	 * The images each name names: from `NamedLayers` for the page together, or from `PartLayers` a name at a time, as
	 * 1.6.0's import asked, where the import was built without it (D-1352).
	 *
	 * @param list<string> $names Files' names.
	 * @return array<string, list<int>>
	 */
	private function imagesOf( array $names ): array {
		if ( null !== $this->named ) {
			return $this->named->allNamed( ...$names );
		}
		$images = array();
		foreach ( $names as $name ) {
			$images[ $name ] = $this->layers->named( $name );
		}
		return $images;
	}

	/**
	 * What the picture needs of each part: from `LayerNeeds` for the page together, or from `LayerCheck` a part at a
	 * time, as 1.6.0's import asked, where the import was built without it (D-1352).
	 *
	 * @param array<int, int> $parts The parts' IDs, by themselves.
	 * @return array<int, array{size: array{int, int}|null, cutOut: bool}>
	 */
	private function needsOf( array $parts ): array {
		if ( null !== $this->layerNeeds ) {
			return $this->layerNeeds->of( ...$parts );
		}
		$needs = array();
		foreach ( $parts as $part ) {
			$needs[ $part ] = array(
				'size'   => $this->check->size( $part ),
				'cutOut' => $this->check->cutOut( $part ),
			);
		}
		return $needs;
	}

	/**
	 * A part's own layer image, and whether it is a variation, or null for a part the layer images know nothing of.
	 *
	 * @since 1.7.0
	 *
	 * @param int $part The part's ID.
	 * @return array{own: int, variation: bool}|null
	 */
	public function own( int $part ): ?array {
		return $this->owned[ $part ] ?? null;
	}

	/**
	 * An image's file name as it was uploaded, as the change a row makes shows it.
	 *
	 * @since 1.7.0
	 *
	 * @param int $attachment The attachment's ID.
	 */
	public function fileName( int $attachment ): string {
		return $this->layers->fileName( $attachment );
	}

	/**
	 * What a cell asks of a part's own Layer image, and what is wrong with it. An empty cell leaves a product's as it
	 * is, and takes a variation's own away, so it takes its parent's (D-287).
	 *
	 * @since 1.7.0
	 *
	 * @param string $cell The cell.
	 * @param int    $part The part's ID.
	 * @return array{0: int, 1: list<array{key: string, code: string, text: string}>} The attachment's ID to set, 0 to
	 *         take the part's own away, or `SpecImport::KEEP_LAYER`; and the problems.
	 */
	public function asked( string $cell, int $part ): array {
		$owned = $this->owned[ $part ] ?? null;
		$cell  = trim( $cell );
		if ( null === $owned ) {
			return array( SpecImport::KEEP_LAYER, array() );
		}
		if ( '' === $cell ) {
			return array( $owned['variation'] && $owned['own'] > 0 ? 0 : SpecImport::KEEP_LAYER, array() );
		}
		// The part's own image, by its ID or the name an export writes, is no change: page() neither looked it up, so
		// another image with that name doesn't refuse the row, nor asked what the picture needs of it (the auditor's
		// 1.0.0 should-fix P1).
		$needs = $this->needs[ $part ] ?? null;
		if ( null === $needs ) {
			return array( SpecImport::KEEP_LAYER, array() );
		}
		[ $id, $wrong ] = LayerCheck::named( $cell, $this->layers, $this->images[ $cell ] ?? array() );
		if ( array() === $wrong ) {
			$wrong = $this->check->problems( $id, $needs['size'], $needs['cutOut'] );
		}
		if ( array() !== $wrong ) {
			return array(
				SpecImport::KEEP_LAYER,
				array_map(
					static fn( array $problem ): array => array(
						'key'  => SpecSheet::LAYER,
						'code' => $problem['code'],
						'text' => $problem['text'],
					),
					$wrong
				),
			);
		}
		return array( $id === $owned['own'] ? SpecImport::KEEP_LAYER : $id, array() );
	}

	/**
	 * Whether a cell names the part's own image, by its ID or the name an export writes.
	 *
	 * @param string $cell The cell, trimmed.
	 * @param int    $own  The part's own image, 0 for none.
	 */
	private function owns( string $cell, int $own ): bool {
		return $own > 0 && ( (string) $own === $cell || $this->layers->fileName( $own ) === $cell );
	}
}
