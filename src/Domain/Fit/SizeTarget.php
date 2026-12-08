<?php
/**
 * Where a slot's size is measured to another pick's.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

/**
 * A truck is chosen for the deck it goes under: its axle is measured to the deck's width. The closest part to swap in
 * and the size the picker starts from both read it here (the 1.9.0 release audit's COH-A17, D-2336), where each kept
 * its own copy.
 *
 * @since 1.9.0
 */
final class SizeTarget {

	/**
	 * Each slot whose size is measured to another pick's: that pick's slot and the spec read from it.
	 *
	 * @var array<string, array{string, SpecKey}>
	 */
	private const array TARGETS = array(
		SlotKey::TRUCKS => array( SlotKey::DECK, SpecKey::DeckWidth ),
	);

	/**
	 * The size a slot's parts are measured to from the build's other picks, or null where the slot is measured to none
	 * or the build has no such pick, or it gives no size.
	 *
	 * @since 1.9.0
	 *
	 * @param string $slot  The slot's key.
	 * @param Picks  $build The build.
	 */
	public static function of( string $slot, Picks $build ): ?Measure {
		$target = self::TARGETS[ $slot ] ?? null;
		return null === $target ? null : $build->part( $target[0] )?->specs->measure( $target[1] );
	}
}
