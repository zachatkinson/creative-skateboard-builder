<?php
/**
 * The parts among some that a kit takes as wheels.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\EveryKit;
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
		return array() === $parts ? array() : self::taken( $parts, $kits, ...EveryKit::of( $kits ) );
	}

	/**
	 * A pack's published listed wheels, kept where the kit named takes each as wheels: all where no kit is named or no
	 * kits are given to ask, none where the kit named is no kit now (D-2077, D-2193).
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $wheels The published wheels.
	 * @param int       $kit    The kit's product ID, or 0 for none.
	 * @param Kits|null $kits   The shop's kits, or none.
	 * @return list<int>
	 */
	public static function ofKit( array $wheels, int $kit, ?Kits $kits ): array {
		if ( 0 === $kit || null === $kits || array() === $wheels ) {
			return $wheels;
		}
		$held = $kits->kit( $kit );
		return null === $held ? array() : self::taken( $wheels, $kits, $held );
	}

	/**
	 * The parts some kits take as wheels, in their order: the 3D view asks of its own kit alone (D-2077, D-2193).
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $parts The parts, each published.
	 * @param Kits      $kits  The shop's kits, which answer.
	 * @param Kit       ...$each The kits asked about.
	 * @return list<int>
	 */
	public static function taken( array $parts, Kits $kits, Kit ...$each ): array {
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
