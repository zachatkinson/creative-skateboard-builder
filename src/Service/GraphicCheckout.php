<?php
/**
 * Whether a build with the shopper's own graphic may go to the cart, and what its deck's line carries.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A3's checkout (D-2204, D-2205): the graphic placed on a kit's deck goes to the cart only on a deck that takes it,
 * sharp enough to print, with both confirmations; then the deck's own line carries it. The deck is the one sent,
 * read again through the build's own state, and the placement is the one the server kept.
 *
 * @since 1.10.0
 */
final class GraphicCheckout {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param BuildState  $states  Builds a kit's state.
	 * @param ArtPlacing  $placing Knows what is placed on a kit's deck.
	 * @param OwnGraphics $own     Finds the shopper's own graphic, to check a carted one again (D-2684).
	 */
	public function __construct( private BuildState $states, private ArtPlacing $placing, private OwnGraphics $own ) {}

	/**
	 * Whether the shopper's own graphic is placed on a kit's deck, so that its add is judged here.
	 *
	 * @since 1.10.0
	 *
	 * @param int          $kit   The kit product's ID.
	 * @param array<mixed> $picks The build's picks: slot key to part ID.
	 */
	public function holds( int $kit, array $picks ): bool {
		return $this->placing->holds( $kit, $picks );
	}

	/**
	 * Why the build can't go to the cart with its graphic, or null where it can.
	 *
	 * @since 1.10.0
	 *
	 * @param int  $kit    The kit product's ID.
	 * @param int  $deck   The deck sent.
	 * @param bool $proof  Whether the shopper confirmed they checked the proof.
	 * @param bool $rights Whether they confirmed they own the graphic or may print it.
	 */
	public function refusal( int $kit, int $deck, bool $proof, bool $rights ): ?OrderRefusal {
		return OrderRefusal::of( $this->placed( $kit, $deck )?->placed, $proof, $rights );
	}

	/**
	 * What the deck's line carries of the graphic on it, or null where none is placed on that deck.
	 *
	 * @since 1.10.0
	 *
	 * @param int $kit  The kit product's ID.
	 * @param int $deck The deck.
	 */
	public function line( int $kit, int $deck ): ?GraphicLine {
		$placed = $this->placed( $kit, $deck );
		return null === $placed ? null : GraphicLine::of( $kit, $deck, $placed->graphic->token, $placed->placed, $placed->size );
	}

	/**
	 * Whether a deck's cart line carries a graphic that is no longer the shopper's to order: deleted while the line
	 * waited in the cart, by the shopper, an upload that replaced it at the count or the retention, none of which an
	 * order holds yet (A4's audit, A-1, D-2684). False for a line that carries none.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $stored What the line carries under `GraphicLineKeys::CART`.
	 */
	public function gone( mixed $stored ): bool {
		$line = GraphicLine::read( $stored );
		return null !== $line && null === $this->own->find( $line->token );
	}

	/**
	 * The graphic as placed on a kit's deck, read through the kit's state with that deck alone. Its callers ask
	 * `holds()` first, so a build with no graphic builds no state here.
	 *
	 * @param int $kit  The kit product's ID.
	 * @param int $deck The deck.
	 */
	private function placed( int $kit, int $deck ): ?PlacedGraphic {
		try {
			$state = $this->states->of( $kit, array( SlotKey::DECK => $deck ) );
		} catch ( InvalidMoney ) {
			return null;
		}
		$placed = null === $state ? null : $this->placing->placedOn( $state );
		return null !== $placed && $placed->deck === $deck ? $placed : null;
	}
}
