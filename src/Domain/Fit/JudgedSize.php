<?php
/**
 * Ranks a look's sizes the engine has judged.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Rule\BoltLengths;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

use const PHP_INT_MAX;

/**
 * `SizePicker`'s ranking, apart from its judging (the 1.14.0 rotation's ROT-D-2, D-4128): the size the build asks of a
 * slot, and of options the engine has already judged, the one the build takes, as `SizePicker` describes. A shelf has
 * the step's own judgement, so it asks the target once a step and ranks each look's options with no rule run again.
 *
 * @since 1.14.0
 */
final readonly class JudgedSize {

	/**
	 * What the build asks of a slot.
	 *
	 * @var Asking
	 */
	private Asking $asking;

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param FitEngine $engine The engine, for what the build asks of the risers.
	 */
	public function __construct( FitEngine $engine ) {
		$this->asking = new Asking( $engine );
	}

	/**
	 * The option of a look's the build takes, of options the engine has judged already, as `SizePicker::pick()` ranks them: for a
	 * step's shelf, which has the step's own judgement, so its cards judge no part again (the 1.14.0 rotation's
	 * ROT-D-2, D-4128).
	 *
	 * @since 1.14.0
	 *
	 * @param string       $slot    The slot's key.
	 * @param list<Option> $options The look's parts the engine offers, as it judged them for the step.
	 * @param Measure|null $wanted  As `SizePicker::pick()`'s.
	 * @param Measure|null $target  The size the slot's parts are measured to, from `target()`.
	 */
	public function among( string $slot, array $options, ?Measure $wanted, ?Measure $target ): ?Option {
		$spec   = SlotSize::spec( $slot );
		$picked = null;
		$best   = array();
		foreach ( $options as $option ) {
			$has = null === $spec ? null : $option->part->specs->measure( $spec );
			if ( SlotKey::DECK === $slot && ( null === $has || null === $wanted || ! $has->equals( $wanted ) ) ) {
				continue;
			}
			$rank = array(
				! $option->available(),
				SlotKey::RISERS === $slot && null !== $has && null !== $target && $has->lessThan( $target ),
				SizeGap::of( $has, $target ),
				SlotKey::HARDWARE === $slot && null !== $has && null !== $target && $has->lessThan( $target ),
				self::length( $has ),
				self::length( $option->part->specs->measure( SpecKey::GripLength ) ),
			);
			if ( null === $picked || ( $rank <=> $best ) < 0 ) {
				$picked = $option;
				$best   = $rank;
			}
		}
		return $picked;
	}

	/**
	 * The size a slot's parts are measured to, or null where the smallest is wanted. Asked once a step by a shelf,
	 * whose risers would otherwise ask the build's findings once a look (ROT-D-2).
	 *
	 * @since 1.14.0
	 *
	 * @param Kit          $kit    The kit.
	 * @param string       $slot   The slot's key.
	 * @param Picks        $build  The build so far.
	 * @param Measure|null $wanted The size wanted, if any.
	 */
	public function target( Kit $kit, string $slot, Picks $build, ?Measure $wanted ): ?Measure {
		$riser = $build->part( SlotKey::RISERS )?->specs->measure( SpecKey::RiserThickness );
		return match ( $slot ) {
			SlotKey::TRUCKS   => SizeTarget::of( SlotKey::TRUCKS, $build ),
			SlotKey::RISERS   => Asking::size( $this->asking->findings( $kit, $slot, $build ) )[0] ?? null,
			SlotKey::HARDWARE => BoltLengths::usual( $riser ),
			SlotKey::GRIP     => null,
			default           => $wanted,
		};
	}

	/**
	 * A length in ten-thousandths of an inch, to rank the smaller first; the longest when it is unknown.
	 *
	 * @param Measure|null $length The length.
	 */
	private static function length( ?Measure $length ): int {
		return null === $length ? PHP_INT_MAX : $length->to( Unit::Inch )->tenThousandths;
	}
}
