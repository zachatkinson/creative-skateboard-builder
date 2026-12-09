<?php
/**
 * Where a shopper's own graphic is offered.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a kit's Your own graphic switch is on, and whether a deck's Part specs take a graphic (spec: Your own
 * graphic, Which decks): the editor is offered only where both are.
 *
 * @since 1.9.0
 */
interface GraphicDecks {

	/**
	 * Whether the kit's switch is on.
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function offered( int $kit ): bool;

	/**
	 * Whether a deck takes a graphic.
	 *
	 * @since 1.9.0
	 *
	 * @param int $part The deck's part ID.
	 */
	public function takes( int $part ): bool;

	/**
	 * Which of these decks take a graphic, each variation by its product: a step's cards are marked by one call, with
	 * the kit asked once, not a question for each card (D-2451).
	 *
	 * @since 1.9.0
	 *
	 * @param int ...$decks The decks' part IDs.
	 * @return list<int> Those that take one, in the order given.
	 */
	public function taking( int ...$decks ): array;
}
