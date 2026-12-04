<?php
/**
 * Each deck drawn alone.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws each deck a step lists alone, for its card (D-308, S3-8).
 *
 * @since 1.7.0
 */
final class DeckBoards {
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
	 * The board each deck would draw alone, by its ID: the picture's layout and renderer, the deck its one layer
	 * (D-308). A deck's layer is the board's whole length, so its size in the picture is the same whatever else is
	 * picked, and the browser chooses the same file for it.
	 *
	 * @since 1.7.0
	 *
	 * @param State        $state   The build.
	 * @param list<Option> $options The decks the step lists.
	 * @return array<int, array{width: int, height: int, layers: list<array<string, mixed>>}>
	 */
	public function of( State $state, array $options ): array {
		if ( null === $this->artwork ) {
			return array();
		}
		$decks = array();
		foreach ( $options as $option ) {
			$decks[ $option->part->id ] = $option->part;
		}
		$boards = array();
		foreach ( $this->artwork->decks( $decks ) as $id => $art ) {
			$layout        = Layout::of( Picks::none()->with( SlotKey::DECK, $decks[ $id ] ), $state->kit->picture );
			$drawn         = $this->renderer->render( $layout, array( $id => $art ) );
			$boards[ $id ] = array(
				'width'  => $drawn['width'],
				'height' => $drawn['height'],
				'layers' => $drawn['layers'],
			);
		}
		return $boards;
	}
}
