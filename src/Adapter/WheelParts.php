<?php
/**
 * The parts among some that a kit takes as wheels.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartSlots;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooWheelPacks' rule for a pack's wheels (1.8.0): a part a kit's wheels slot takes. The shop's kits answer for every
 * part at once; kits that can't, a part at a time. WooWheelPacks first keeps the parts WordPress has published, so
 * the rule is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `WooWheelPacks::wheelParts()`.
 */
final class WheelParts {

	/**
	 * The parts a kit takes as wheels, in their order.
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $parts The parts, each published.
	 * @param Kits      $kits  The shop's kits.
	 * @return list<int>
	 */
	public static function of( array $parts, Kits $kits ): array {
		if ( array() === $parts ) {
			return array();
		}
		$each  = array_column( $kits->all(), 'kit' );
		$many  = self::many( $kits );
		$slots = null !== $many ? $many->slotsOfEach( $parts, ...$each ) : array_map( static fn( int $part ): array => $kits->slotsOf( $part, ...$each ), array_combine( $parts, $parts ) );
		return array_values( array_filter( $parts, static fn( int $part ): bool => in_array( SlotKey::WHEELS, $slots[ $part ] ?? array(), true ) ) );
	}

	/**
	 * The kits as they answer for many parts at once, where they can.
	 *
	 * @param Kits $kits The kits.
	 */
	private static function many( Kits $kits ): ?PartSlots {
		return $kits instanceof PartSlots ? $kits : null;
	}
}
