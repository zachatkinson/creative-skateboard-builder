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
use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A3's checkout (D-2204, D-2205): the graphic placed on a kit's deck goes to the cart only on a deck that takes it,
 * sharp enough to print, with both confirmations; then the deck's own line carries it. The deck is the one the
 * build counts, read through the build's own state, once, and the placement is the one the server kept.
 *
 * @since 1.10.0
 */
final class GraphicCheckout {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param BuildState       $states  Builds a kit's state.
	 * @param ArtPlacing       $placing Knows what is placed on a kit's deck.
	 * @param PlaceableGraphic $mine Finds the shopper's own graphic, to check a carted one again (D-2684): one staff
	 *                               may read but did not upload is gone from their cart (from 1.13.0, SEC-3, D-3900).
	 * @param PlacedArts       $kept    What the visit keeps placed on each kit, asked before any state is built.
	 */
	public function __construct( private BuildState $states, private ArtPlacing $placing, private PlaceableGraphic $mine, private PlacedArts $kept ) {}

	/**
	 * The shopper's own graphic as placed on the deck a build counts, so that its add is judged here, or null where it
	 * holds none: none is kept for the kit, the graphic is gone or no longer the shopper's, the deck takes none, or the
	 * build can't be priced, which the build's own check refuses in its own words. The build is worked out once, here,
	 * and what is answered is handed to `refusal()` and `line()` (the release audit's PERF-5, D-3054).
	 *
	 * @since 1.10.0
	 *
	 * @param int          $kit   The kit product's ID.
	 * @param array<mixed> $picks The build's picks: slot key to part ID.
	 */
	public function placed( int $kit, array $picks ): ?PlacedGraphic {
		if ( null === $this->kept->of( $kit ) ) {
			return null;
		}
		try {
			// A form's IDs are text, each read as the cart reads it (`PostId`); what is no ID is no pick.
			$state = $this->states->of( $kit, array_map( PostId::of( ... ), $picks ) );
		} catch ( InvalidMoney ) {
			return null;
		}
		return null === $state ? null : $this->placing->placedOn( $state );
	}

	/**
	 * Why the build can't go to the cart with its graphic, or null where it can.
	 *
	 * @since 1.10.0
	 *
	 * @param PlacedGraphic $placed The graphic as placed on the deck the build counts.
	 * @param int           $deck   The deck sent.
	 * @param bool          $proof  Whether the shopper confirmed they checked the proof.
	 * @param bool          $rights Whether they confirmed they own the graphic or may print it.
	 * @param bool          $soft   From 1.11.0, whether they confirmed that a graphic that may print a little soft is to
	 *                              be printed as it is; read only in the soft band (#323, D-3171).
	 */
	public function refusal( PlacedGraphic $placed, int $deck, bool $proof, bool $rights, bool $soft = true ): ?OrderRefusal {
		return OrderRefusal::of( $placed->deck === $deck ? $placed->placed : null, $proof, $rights, $soft );
	}

	/**
	 * What the deck's line carries of the graphic on it.
	 *
	 * @since 1.10.0
	 *
	 * @param PlacedGraphic $placed The graphic as placed on the build's deck.
	 */
	public function line( PlacedGraphic $placed ): GraphicLine {
		return GraphicLine::of( $placed->kit, $placed->deck, $placed->graphic->token, $placed->placed, $placed->size );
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
		return null !== $line && null === $this->mine->of( $line->token );
	}
}
