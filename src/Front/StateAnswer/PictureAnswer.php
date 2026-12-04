<?php
/**
 * What is in the box, and the board.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\Words\NameWords;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries what is in the box, each part the total counts labelled, and the board drawn from those parts (spec: The
 * picture; S3-8).
 *
 * @since 1.7.0
 */
final class PictureAnswer {
	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param LayerArtwork|null $artwork  The drawn parts' layer images, or none from an earlier release's container (D-208).
	 * @param PageRenderer      $renderer Draws the layout for the page.
	 */
	public function __construct( private ?LayerArtwork $artwork, private PageRenderer $renderer ) {}

	/**
	 * What is in the box: each part the total counts, labelled with its slot, its brand and its size, with its photo,
	 * and the build in one sentence. From 0.7.0 the board as well: the layout of the parts counted, with the kit's
	 * picture settings, drawn for the page from the parts with a layer image, each of which the box then leaves out
	 * (spec: The picture; D-195). From 0.8.0 the board's top too, from the same layout (#46).
	 *
	 * @since 1.7.0
	 *
	 * @param State                                                                                                                                                                                                                                                                                                                                          $state   The build's state.
	 * @param array<string, Part>                                                                                                                                                                                                                                                                                                                            $counted The part each slot counts, by slot.
	 * @param array<string, string>                                                                                                                                                                                                                                                                                                                          $labels  The slots' labels.
	 * @param array<string, string>                                                                                                                                                                                                                                                                                                                          $brands  Brands' names, by slug.
	 * @param array<int, array{name: string, url: string, price: string, stock: string, stock_class: string, image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, rating?: array{average: float, count: int}|null}> $cards The cards.
	 * @return array{items: list<array<string, mixed>>, description: string, width: int, height: int, layers: list<array<string, mixed>>, top: list<array<string, mixed>>}
	 */
	public function of( State $state, array $counted, array $labels, array $brands, array $cards ): array {
		$picks = Picks::none();
		foreach ( $counted as $slot => $part ) {
			$picks = $picks->with( $slot, $part );
		}
		$layout = Layout::of( $picks, $state->kit->picture );
		$board  = $this->renderer->render( $layout, null === $this->artwork ? array() : $this->artwork->of( $layout, $counted ) );
		// A part either side draws: the grip and the hardware are drawn on the top alone (#46).
		$drawn = array_column( $board['top'], 'part', 'slot' ) + array_column( $board['layers'], 'part', 'slot' );
		$items = array();
		$names = array();
		foreach ( $state->quote->lines as $line ) {
			$part    = $counted[ $line->slot ];
			$name    = $cards[ $line->part ]['name'] ?? '';
			$size    = SizeWords::size( $line->slot, $part )['text'] ?? '';
			$items[] = array(
				'slot'  => $line->slot,
				'part'  => $line->part,
				'label' => NameWords::boxed( $labels[ $line->slot ], $brands[ $part->brand ] ?? '', $size ),
				'size'  => $size,
				'name'  => $name,
				'image' => $cards[ $line->part ]['image'] ?? null,
				'photo' => $cards[ $line->part ]['photo'] ?? false,
				'large' => $cards[ $line->part ]['large'] ?? null,
				'drawn' => ( $drawn[ $line->slot ] ?? null ) === $line->part,
			);
			if ( '' !== $name ) {
				$names[] = array( $labels[ $line->slot ], $name );
			}
		}
		return array(
			'items'       => $items,
			'description' => NameWords::built( $names ),
			'width'       => $board['width'],
			'height'      => $board['height'],
			'layers'      => $board['layers'],
			'top'         => $board['top'],
		);
	}
}
