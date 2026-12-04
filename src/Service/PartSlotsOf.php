<?php
/**
 * Whether kits can answer for many parts at once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartSlots;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kits as `Port\PartSlots` where they are one, so a service that holds `Kits`, as 1.6.0's container built it,
 * asks for a batch where it can and a part at a time where it cannot (D-1774).
 *
 * @since 1.7.0
 */
final class PartSlotsOf {

	/**
	 * The kits as `PartSlots`, or null.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits $kits The kits.
	 */
	public static function kits( Kits $kits ): ?PartSlots {
		return $kits instanceof PartSlots ? $kits : null;
	}

	/**
	 * The keys of the slots, in these kits, that take each part: in one go where the kits can, else a part at a time.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits       $kits  The kits.
	 * @param array<int> $parts Products' and variations' IDs, by any keys: only the IDs are read.
	 * @param list<Kit>  $every The kits read.
	 * @return array<int, list<string>> By part, every part asked for.
	 */
	public static function each( Kits $kits, array $parts, array $every ): array {
		$slots = self::kits( $kits );
		if ( null !== $slots ) {
			return $slots->slotsOfEach( $parts, ...$every );
		}
		$each = array();
		foreach ( $parts as $part ) {
			$each[ $part ] = $kits->slotsOf( $part, ...$every );
		}
		return $each;
	}

	/**
	 * The first slot of each kit that may start with a product, by the kit's ID, in the kits' order: a kit a visitor
	 * may see, whose Show "Build a complete with this deck" is on, whose first slot's sources take the product. Only
	 * each kit's first slot is tried, the kits are asked whether they are public in one read, and the product is loaded
	 * once (PERF-8, D-1776).
	 *
	 * @since 1.7.0
	 *
	 * @param PartSlots                                 $slots   The kits, as they answer for many.
	 * @param array<int, array{name: string, kit: Kit}> $kits    Every kit, as `Kits::all()` reads them.
	 * @param int                                       $product The product's ID.
	 * @return array<int, Slot>
	 */
	public static function starting( PartSlots $slots, array $kits, int $product ): array {
		$firsts = array();
		foreach ( $kits as $kit => $listed ) {
			$slot = $listed['kit']->slots->all()[0] ?? null;
			if ( null !== $slot && $listed['kit']->settings->startButton ) {
				$firsts[ $kit ] = $slot;
			}
		}
		if ( array() === $firsts ) {
			return array();
		}
		$firsts   = array_intersect_key( $firsts, array_flip( $slots->publicOf( ...array_keys( $firsts ) ) ) );
		$taken    = $slots->takenBy( $product, ...array_map( static fn( Slot $slot ): SlotSources => $slot->sources, array_values( $firsts ) ) );
		$starting = array();
		foreach ( array_keys( $firsts ) as $at => $kit ) {
			if ( $taken[ $at ] ?? false ) {
				$starting[ $kit ] = $firsts[ $kit ];
			}
		}
		return $starting;
	}
}
