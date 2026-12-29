<?php
/**
 * An order's notes, as an integration test reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * The notes on an order for staff or for the shopper, in the order WooCommerce lists them: one reader where
 * `GraphicReviewFixture` and `PrintFileTest` each wrote it (the 1.14.0 whole read's TINT-23).
 */
final class OrderNotes {

	/**
	 * The notes' words.
	 *
	 * @param int  $order    The order's ID.
	 * @param bool $customer Whether the shopper's notes, or staff's.
	 * @return list<string>
	 */
	public static function of( int $order, bool $customer ): array {
		$notes = wc_get_order_notes( array( 'order_id' => $order ) );
		return array_values( array_map( static fn( object $note ): string => (string) $note->content, array_filter( $notes, static fn( object $note ): bool => $customer === (bool) $note->customer_note ) ) );
	}
}
