<?php
/**
 * The builder's words at the name 0.4.0 gave them (S3-8, D-1145, D-2001).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Words\CardWords;
use CreativeBranding\SkateboardBuilder\Words\FindingWords;
use CreativeBranding\SkateboardBuilder\Words\GuideWords;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\NameWords;
use CreativeBranding\SkateboardBuilder\Words\PriceWords;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Words\SwapWords;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The builder's words at the name 0.4.0 gave them.
 *
 * The words are in `Words\`, a piece a job (D-1145, D-2001); a length is `Words\MeasureWords`. Each method that moved
 * keeps a delegate here, marked `@api`, which says nothing of its own: the previous release's container builds this
 * class with every method it had (D-208), and the plugin's own code calls the pieces, which `WordsDelegatesTest` holds
 * (DIFF-4).
 *
 * @since 0.4.0
 *
 * @deprecated 1.8.0 Use the classes of `Words\` (SPEC-12, D-2001). Nothing of 1.8.0's calls it; it stays for 1.7.0's
 *             callers (`tests/Fixtures/previous-release/reaches.json`), and 1.11.0 removes it.
 */
final class Words {

	/**
	 * `Words\MeasureWords::measure()`, kept for the previous release's classes (reaches.json, D-2001).
	 *
	 * @api
	 *
	 * @since 0.4.0
	 *
	 * @param Measure $measure  The length.
	 * @param bool    $fraction Whether its kind is said in fractions.
	 */
	public static function measure( Measure $measure, bool $fraction = false ): string {
		return MeasureWords::measure( $measure, $fraction );
	}

	/**
	 * `Words\MeasureWords::span()`, kept for the previous release's classes (reaches.json, D-2001).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param Span $span The sizes.
	 */
	public static function span( Span $span ): string {
		return MeasureWords::span( $span );
	}

	/**
	 * `FindingWords::short()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.0.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function short( Finding $finding ): string {
		return FindingWords::short( $finding );
	}

	/**
	 * `FindingWords::riserLead()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.0.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function riserLead( Finding $finding ): string {
		return FindingWords::riserLead( $finding );
	}

	/**
	 * `FindingWords::finding()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.4.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function finding( Finding $finding ): string {
		return FindingWords::finding( $finding );
	}

	/**
	 * `FindingWords::hidden()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.4.0
	 *
	 * @param MessageCode $code  The reason.
	 * @param int         $count How many.
	 */
	public static function hidden( MessageCode $code, int $count ): string {
		return FindingWords::hidden( $code, $count );
	}

	/**
	 * `RefusalWords::refusal()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.5.0
	 *
	 * @param CartRefusal $refusal The refusal.
	 */
	public static function refusal( CartRefusal $refusal ): string {
		return RefusalWords::refusal( $refusal );
	}

	/**
	 * `RefusalWords::problem()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.4.0
	 *
	 * @param Problem $problem The problem.
	 * @param string  $label   The slot's label, or its key as sent where the kit has no such slot.
	 */
	public static function problem( Problem $problem, string $label ): string {
		return RefusalWords::problem( $problem, $label );
	}

	/**
	 * `RefusalWords::named()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.6.0
	 *
	 * @param Problem $problem The problem.
	 * @param string  $label   The slot's label, such as Wheels.
	 * @param string  $name    The part's name, or empty.
	 */
	public static function named( Problem $problem, string $label, string $name ): string {
		return RefusalWords::named( $problem, $label, $name );
	}

	/**
	 * `PriceWords::delta()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.6.0
	 *
	 * @param string $kind   Which: `more`, `less`, `free` or `included`. Anything else has no words.
	 * @param string $amount How much, without a sign, as the shop writes money.
	 */
	public static function delta( string $kind, string $amount ): string {
		return PriceWords::delta( $kind, $amount );
	}

	/**
	 * `PriceWords::change()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.0.0
	 *
	 * @param string $kind   `more`, `less`, `free` or `included`; any other kind says nothing.
	 * @param string $amount The change as an amount of money, without a sign.
	 */
	public static function change( string $kind, string $amount ): string {
		return PriceWords::change( $kind, $amount );
	}

	/**
	 * `CardWords::also()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.0.0
	 *
	 * @param list<string> $sizes The other sizes, as a person reads them, in order.
	 */
	public static function also( array $sizes ): string {
		return CardWords::also( $sizes );
	}

	/**
	 * `CardWords::only()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.1.0
	 *
	 * @param string $size The size, as a person reads it, or empty.
	 */
	public static function only( string $size ): string {
		return CardWords::only( $size );
	}

	/**
	 * `CardWords::pickedFor()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param list<string> $names The ready builds' names, as the shopper reads them on their tiles, in the kit's order.
	 */
	public static function pickedFor( array $names ): string {
		return CardWords::pickedFor( $names );
	}

	/**
	 * `CardWords::rating()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param float $average The average rating, 0 to 5, as WooCommerce keeps it.
	 * @param int   $count   How many reviews it is the average of.
	 */
	public static function rating( float $average, int $count ): string {
		return CardWords::rating( $average, $count );
	}

	/**
	 * `CardWords::score()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param float $average The average rating, 0 to 5, as WooCommerce keeps it.
	 * @param int   $count   How many reviews it is the average of.
	 */
	public static function score( float $average, int $count ): string {
		return CardWords::score( $average, $count );
	}

	/**
	 * `NameWords::boxed()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.6.0
	 *
	 * @param string $label The slot's label.
	 * @param string $brand The brand's name, or empty.
	 * @param string $size  The part's size as a person reads it, or empty.
	 */
	public static function boxed( string $label, string $brand, string $size ): string {
		return NameWords::boxed( $label, $brand, $size );
	}

	/**
	 * `NameWords::branded()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.7.0
	 *
	 * @param string $brand The brand's name, or empty.
	 * @param string $size  The part's size as a person reads it, or empty.
	 */
	public static function branded( string $brand, string $size ): string {
		return NameWords::branded( $brand, $size );
	}

	/**
	 * `ListWords::either()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.0.0
	 *
	 * @param list<string> $values The values, in order.
	 */
	public static function either( array $values ): string {
		return ListWords::either( $values );
	}

	/**
	 * `ListWords::joined()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param list<string> $items The items, in order.
	 */
	public static function joined( array $items ): string {
		return ListWords::joined( $items );
	}

	/**
	 * `NameWords::complete()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.7.0
	 *
	 * @param string       $width The deck's width as a person reads it, or empty.
	 * @param list<string> $parts The parts a complete is known by, each as branded() names it.
	 */
	public static function complete( string $width, array $parts ): string {
		return NameWords::complete( $width, $parts );
	}

	/**
	 * `NameWords::built()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.6.0
	 *
	 * @param list<array{0: string, 1: string}> $parts Each part's slot label and name, in step order.
	 */
	public static function built( array $parts ): string {
		return NameWords::built( $parts );
	}

	/**
	 * `SwapWords::swap()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param string $kind   `board`, `less` or `better`.
	 * @param string $name   The part it swaps in, for a slot's.
	 * @param int    $change The total's change in minor units: below 0 for less.
	 * @param string $amount The change with no sign, as the shop writes prices.
	 */
	public static function swap( string $kind, string $name, int $change, string $amount ): string {
		return SwapWords::swap( $kind, $name, $change, $amount );
	}

	/**
	 * `SwapWords::swapped()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param list<string> $labels The slots' labels.
	 */
	public static function swapped( array $labels ): string {
		return SwapWords::swapped( $labels );
	}

	/**
	 * `NameWords::inSentence()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 0.6.0
	 *
	 * @param string $label The slot's label, as the shop wrote it.
	 */
	public static function inSentence( string $label ): string {
		return NameWords::inSentence( $label );
	}

	/**
	 * `GuideWords::style()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param RidingStyle $style The style.
	 */
	public static function style( RidingStyle $style ): string {
		return GuideWords::style( $style );
	}

	/**
	 * `GuideWords::wheelsFor()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param RidingStyle $style The style.
	 * @param Span        $span  The sizes.
	 */
	public static function wheelsFor( RidingStyle $style, Span $span ): string {
		return GuideWords::wheelsFor( $style, $span );
	}

	/**
	 * `GuideWords::tier()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param Tier $tier The tier.
	 */
	public static function tier( Tier $tier ): string {
		return GuideWords::tier( $tier );
	}

	/**
	 * `GuideWords::tierLine()`, kept for the previous release's container (D-208) and the callers outside the builder's
	 * view until X-1 (D-1145).
	 *
	 * @api
	 *
	 * @since 1.3.0
	 *
	 * @param Tier $tier The tier.
	 */
	public static function tierLine( Tier $tier ): string {
		return GuideWords::tierLine( $tier );
	}
}
