<?php
/**
 * What a shopper is told of their own graphic on an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck's order line carries the graphic (D-2205), but its keys are private, so the order received page, My
 * account's view-order and the emails read only "Deck: …" (the 1.10.0 walkthrough's D-2). Here the line says it, as
 * the cart's line did: that it is the shopper's own graphic, where the shop's review stands, the returns notice
 * (D-2202) and the days it adds; and an email's notes say those days after the assembly time (D-2817). The days are
 * the shop's setting as it is when the order is read, as the Graphic approved email reads it (D-2510).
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
		$said                            = ProofWords::ordered( $review->state, $review->refunded, $this->days(), $review->byHand );
		$listed[ GraphicLineKeys::LINE ] = (object) array(
			'key'           => ProofWords::own(),
			'value'         => $said,
			'display_key'   => ProofWords::own(),
			'display_value' => wpautop( esc_html( $said ) ),
		);
		return $listed;
	}

	/**
	 * The sentence that says the days a build's own graphic adds, by the build's ID, for each build of the order whose
	 * deck is to be printed with one; none where the shop's one-off decks add no days.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order.
	 * @return array<string, string>
	 */
	public function leads( mixed $order ): array {
		$builds = $order instanceof WC_Order ? BuildGraphic::printing( $order ) : array();
		return array() === $builds ? array() : array_fill_keys( $builds, ProofWords::lead( $this->days() ) );
	}

	/**
	 * The days a one-off deck adds, as the shop has them now.
	 */
	private function days(): int {
		return ( $this->terms )()->settings()->leadDays();
	}
}
