<?php
/**
 * A deck that takes the shopper's graphic goes to the cart only with it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Artwork required (#373, Zach's calls of 20 Dec, D-3808): a deck that takes the shopper's own graphic, in a kit whose
 * Your own graphic switch is on, is sold only with the shopper's artwork on it. A complete on such a deck goes to the
 * cart only with a graphic placed, and the deck added on its own, from its page's form, a crafted post or the Store
 * API, goes only with the graphic placed on it for a kit that offers it, judged as a complete's is (#374, D-3810). A
 * shop that sells plain blanks lists them without the tick.
 *
 * @since 1.13.0
 */
final class ArtRequired {

	/**
	 * The rule.
	 *
	 * @since 1.13.0
	 *
	 * @param Kits         $kits  The kits.
	 * @param GraphicDecks $decks Which kits offer a graphic and which decks take one.
	 */
	public function __construct( private Kits $kits, private GraphicDecks $decks ) {}

	/**
	 * The kits that list each part as a deck, as this request found them: a shop's list asks up to four times a product,
	 * and each read every kit (ROT-S-5). Whether a kit offers a graphic is asked each time, as its switch is.
	 *
	 * @var array<int, list<int>>
	 */
	private array $listing = array();

	/**
	 * Whether a complete of the kit on the deck asks for the shopper's artwork.
	 *
	 * @since 1.13.0
	 *
	 * @param int $kit  The kit's ID.
	 * @param int $deck The deck picked, or 0.
	 */
	public function asked( int $kit, int $deck ): bool {
		return $this->decks->offered( $kit ) && $this->decks->takes( $deck );
	}

	/**
	 * Whether the product, a deck or a deck's variation, is refused added on its own: it takes a graphic, and a kit
	 * that offers one lists it as a deck.
	 *
	 * @since 1.13.0
	 *
	 * @param int $part The product's or variation's ID.
	 */
	public function bare( int $part ): bool {
		return array() !== $this->kits( $part );
	}

	/**
	 * The kits that sell the deck only with artwork: each offers a graphic and lists the deck, which takes one, as a
	 * deck. None for any other product.
	 *
	 * @since 1.13.0
	 *
	 * @param int $part The product's or variation's ID.
	 * @return list<int>
	 */
	public function kits( int $part ): array {
		if ( ! $this->decks->takes( $part ) ) {
			return array();
		}
		if ( ! isset( $this->listing[ $part ] ) ) {
			$this->listing[ $part ] = array();
			foreach ( $this->kits->all() as $kit => $listed ) {
				if ( in_array( SlotKey::DECK, $this->kits->slotsOf( $part, $listed['kit'] ), true ) ) {
					$this->listing[ $part ][] = $kit;
				}
			}
		}
		return array_values( array_filter( $this->listing[ $part ], $this->decks->offered( ... ) ) );
	}
}
