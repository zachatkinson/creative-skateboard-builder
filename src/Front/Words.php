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
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Words\CardWords;
use CreativeBranding\SkateboardBuilder\Words\FindingWords;
use CreativeBranding\SkateboardBuilder\Words\GuideWords;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The builder's words at the name 0.4.0 gave them.
 *
 * The words are in `Words\`, a piece a job (D-1145, D-2001); a length is `Words\MeasureWords`. A method the previous
 * release's container lists for this class keeps a delegate here, marked `@api`, which says nothing of its own (D-208),
 * and the plugin's own code calls the pieces, which `WordsDelegatesTest` holds (DIFF-4, D-2583).
 *
 * @since 0.4.0
 *
 * @deprecated 1.8.0 Use the classes of `Words\` (SPEC-12, D-2001). Nothing of 1.9.0's or of this release's calls it
 *             (`tests/Fixtures/previous-release/reaches.json`), but 1.9.0's container lists it with nine methods, by
 *             the names its code calls on other classes (`services.json`), so those nine stay and the rest went in
 *             1.10.0 (D-2583). It goes in 1.11.0 if the previous release's services list no longer names it.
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
}
