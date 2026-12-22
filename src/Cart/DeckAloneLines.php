<?php
/**
 * The decks bought alone with the shopper's graphic that this request has judged.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What `DeckAloneHooks` judged of a deck added alone, kept for this request so that artwork required
 * (`ArtRequiredHooks`) lets that deck through and its line carries the graphic (#374, D-3810).
 *
 * @since 1.13.0
 */
final class DeckAloneLines {

	/**
	 * The graphic each deck judged carries, by its product's or variation's ID.
	 *
	 * @var array<int, GraphicLine>
	 */
	private array $lines = array();

	/**
	 * Keep the line a deck added alone carries.
	 *
	 * @since 1.13.0
	 *
	 * @param int         $part The deck's product or variation ID.
	 * @param GraphicLine $line What its line carries of the graphic on it.
	 */
	public function keep( int $part, GraphicLine $line ): void {
		$this->lines[ $part ] = $line;
	}

	/**
	 * The line a deck added alone carries, or null where none was judged to go.
	 *
	 * @since 1.13.0
	 *
	 * @param int $part The deck's product or variation ID.
	 */
	public function of( int $part ): ?GraphicLine {
		return $this->lines[ $part ] ?? null;
	}
}
