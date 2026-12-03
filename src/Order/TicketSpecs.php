<?php
/**
 * Which specs the assembly ticket shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chooses the specs a ticket shows for a slot's part, by slot and through the filter a workshop answers; the words
 * for them are WorkshopWords' (the cohesion review's C-97).
 *
 * @since 1.7.0
 */
final class TicketSpecs {

	/**
	 * The specs that matter at the bench, by slot (spec: Pricing, stock, assembly and returns, Assembly): deck width,
	 * truck size, wheel size, riser and bolt length. A truck's size is its axle's width, which is what the snapshot
	 * holds (D-219).
	 */
	private const array BY_SLOT = array(
		SlotKey::DECK     => array( SpecKey::DeckWidth ),
		SlotKey::TRUCKS   => array( SpecKey::AxleWidth ),
		SlotKey::WHEELS   => array( SpecKey::WheelDiameter ),
		SlotKey::RISERS   => array( SpecKey::RiserThickness ),
		SlotKey::HARDWARE => array( SpecKey::BoltLength ),
	);

	/**
	 * The specs a ticket shows for a slot's part, as spec keys.
	 *
	 * @since 1.7.0
	 *
	 * @param string $slot The slot's key.
	 * @param int    $kit  The kit product's ID.
	 * @return list<string>
	 */
	public static function of( string $slot, int $kit ): array {
		$specs = array_map( static fn( SpecKey $key ): string => $key->value, self::BY_SLOT[ $slot ] ?? array() );
		/**
		 * Filter which specs the assembly ticket shows for a slot's part. The ticket shows those the part was sold with,
		 * in this order, each with its name and unit; a key that is not a spec key is left out.
		 *
		 * @since 0.8.0
		 *
		 * @param list<string> $specs The spec keys, such as `deck_width`: by default deck width, the trucks' axle
		 *                            width, wheel diameter, riser thickness and bolt length, each for its own slot.
		 * @param string       $slot  The slot's key, such as `trucks`.
		 * @param int          $kit   The kit product's ID.
		 */
		$said = apply_filters( 'cbuild_ticket_specs', $specs, $slot, $kit );
		return array_values( array_unique( array_filter( is_array( $said ) ? $said : array(), 'is_string' ) ) );
	}
}
