<?php
/**
 * What a shopper is told of their own graphic on an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\DeckLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use WC_Order;
use WC_Order_Item;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck's order line carries the graphic (D-2205), but its keys are private, so the order received page, My
 * account's view-order and the emails read only "Deck: …" (the 1.10.0 walkthrough's D-2). Here the line says it, as
 * the cart's line did: that it is the shopper's own graphic, where the shop's review stands, the returns notice
 * (D-2202) and the days it adds; and an email's notes say those days after the assembly time (D-2817). From 1.11.0
 * the line's days are those its checkout promised and kept on it, the shop's setting only for an order placed before
 * (`PromisedDays`, D-3424).
 *
 * @since 1.10.0
 */
final class GraphicLineSaid {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): PrintTerms $terms The shop's printing settings, for the days a one-off deck adds.
	 */
	public function __construct( private Closure $terms ) {}

	/**
	 * A deck's line that carries a graphic lists it to the shopper, under "Your own graphic", after the line's own
	 * meta. The order screen asks for every key, the plugin's underscored ones too (D-181), and is given none more:
	 * staff read the graphic in the Your own graphic box and the Build box (D-2818).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $listed The line's meta, as WooCommerce formatted it, by meta ID.
	 * @param mixed $item   The order's line.
	 * @return mixed
	 */
	public function meta( mixed $listed, mixed $item ): mixed {
		$review = BuildGraphic::review( $item );
		if ( null === $review || ! is_array( $listed ) ) {
			return $listed;
		}
		$keys = array_map( static fn( mixed $meta ): string => is_object( $meta ) && isset( $meta->key ) ? Cast::str( $meta->key ) : '', $listed );
		if ( in_array( Options::ORDER_ROLE, $keys, true ) ) {
			return $listed;
		}
		// Whether the order is paid: an approved deck on one not paid goes to print once it is (D-3291).
		$order = $item instanceof WC_Order_Item ? $item->get_order() : false;
		// A refused deck of an assembled board: the board waits for it, as the refusal email says (the 1.12.0 walkthrough, D-3732).
		$waits                           = ReviewState::Refused === $review->state && $order instanceof WC_Order && $item instanceof WC_Order_Item && RefusedDeckBuild::ofOrder( $order, $item->get_id() )['assembled'];
		$said                            = ProofWords::ordered( $review->state, $review->refunded, $this->days( $item ), $review->byHand, PaidBackLine::of( $item ) instanceof PaidBack, ! $order instanceof WC_Order || $order->is_paid(), $waits );
		$listed[ GraphicLineKeys::LINE ] = (object) array(
			'key'           => ProofWords::own(),
			'value'         => $said,
			'display_key'   => ProofWords::own(),
			// Not esc_html(): its `&#039;` is an entity WooCommerce's plain-text clean-up drops, and the plain-text email read
			// "cant" (class-wc-email.php:216, :914; walkthrough N4, D-3134). wp_kses() with no tags allowed keeps the text
			// safe and its apostrophes as they are, as EmailPicture writes a plain-text email's build.
			'display_value' => wpautop( wp_kses( $said, array() ) ),
		);
		return $listed;
	}

	/**
	 * The sentence that says the days a build's own graphic adds, by the build's ID, for each build of the order whose
	 * deck is to be printed with one; none where the shop's one-off decks add no days.
	 *
	 * @since 1.10.0
	 * @api Nothing of this release calls it: from 1.11.0 an email says the days once, on the deck's line (#351, D-3253).
	 *      1.10.0's `CustomerOrderHooks::notes()` does, and a request that began on 1.10.0 still runs it (D-208). It
	 *      goes in 2.0.0, with the other removals.
	 *
	 * @param mixed $order The order.
	 * @return array<string, string>
	 */
	public function leads( mixed $order ): array {
		$builds = $order instanceof WC_Order ? BuildGraphic::printing( $order ) : array();
		return array() === $builds ? array() : array_fill_keys( $builds, ProofWords::lead( $this->days() ) );
	}

	/**
	 * The days a one-off deck adds: those the line's checkout promised, or the shop's setting as it is now where the
	 * line keeps none, as an order placed before 1.11.0 does, and for `leads()` (the 1.11.0 audit's ALL-F-2, D-3424).
	 *
	 * @param mixed $item The deck's order line, or null for none.
	 */
	private function days( mixed $item = null ): int {
		$kept = $item instanceof WC_Order_Item ? $item->get_meta( DeckLineKeys::LEAD_DAYS, true ) : '';
		return PromisedDays::of( $kept, ( $this->terms )()->settings()->leadDays() );
	}
}
