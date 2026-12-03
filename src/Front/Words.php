<?php
/**
 * A length, or a range of them, as a person reads it (S3-8, D-1145).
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
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Front\Words\CardWords;
use CreativeBranding\SkateboardBuilder\Front\Words\FindingWords;
use CreativeBranding\SkateboardBuilder\Front\Words\GuideWords;
use CreativeBranding\SkateboardBuilder\Front\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Front\Words\NameWords;
use CreativeBranding\SkateboardBuilder\Front\Words\PriceWords;
use CreativeBranding\SkateboardBuilder\Front\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Front\Words\SwapWords;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A length, or a range of them, as a person reads it.
 *
 * The builder's other words are in `Front\Words\`, a piece a job (D-1145). Each method that moved keeps a delegate
 * here, marked `@api`, which says nothing of its own: the previous release's container builds this class with every
 * method it had (D-208), and the admin, the cart, Site Health, privacy and the state route call them until X-1.
 *
 * @since 0.4.0
 */
final class Words {

	/**
	 * The eighths of an inch, by their ten-thousandths.
	 */
	private const array EIGHTHS = array(
		1250 => '⅛',
		2500 => '¼',
		3750 => '⅜',
		5000 => '½',
		6250 => '⅝',
		7500 => '¾',
		8750 => '⅞',
	);

	/**
	 * A length as a person reads it: "8.25 in", "54 mm", or "1¼ in" where its kind is said in fractions and it is
	 * a whole number of eighths.
	 *
	 * @since 0.4.0
	 *
	 * @param Measure $measure  The length.
	 * @param bool    $fraction Whether its kind is said in fractions.
	 */
	public static function measure( Measure $measure, bool $fraction = false ): string {
		$whole  = intdiv( $measure->tenThousandths, 10000 );
		$rest   = $measure->tenThousandths % 10000;
		$eighth = self::EIGHTHS[ $rest ] ?? null;
		if ( $fraction && Unit::Inch === $measure->unit && null !== $eighth ) {
			// A numeral, not a sentence: the whole number and the fraction's sign stand together in every language, as 1¼.
			$number = 0 === $whole ? $eighth : number_format_i18n( $whole ) . $eighth;
		} else {
			$number = number_format_i18n( $measure->tenThousandths / 10000, strlen( rtrim( sprintf( '%04d', $rest ), '0' ) ) );
		}
		// Cowork's review, minor 13: the spec's and the shop's notation, the inch sign against the number, and a
		// no-break space before a unit's word, so that the number and its unit never wrap apart.
		if ( Unit::Inch === $measure->unit ) {
			/* translators: %s: a number of inches. The double prime is the inch sign; French writes "%s po", with a no-break space. */
			return sprintf( _x( '%s″', 'inches', 'creative-skateboard-builder' ), $number );
		}
		/* translators: %s: a number of millimetres. The space before mm is a no-break space, written as itself: make-pot copies an escape as written, and the msgid would never match (D-228). */
		return sprintf( _x( '%s mm', 'millimetres', 'creative-skateboard-builder' ), $number );
	}

	/**
	 * Sizes from one to another, one alone, or one and larger: "50 mm to 54 mm", "59 mm and larger" (#134).
	 *
	 * @since 1.3.0
	 *
	 * @param Span $span The sizes.
	 */
	public static function span( Span $span ): string {
		if ( null === $span->to ) {
			/* translators: %s: a size, such as 59 mm. */
			return sprintf( __( '%s and larger', 'creative-skateboard-builder' ), self::measure( $span->from ) );
		}
		return $span->from->equals( $span->to )
			? self::measure( $span->from )
			: self::between( self::measure( $span->from ), self::measure( $span->to ) );
	}

	/**
	 * A range of two sizes or numbers, as "7″ to 7.75″": the one pattern for every range the builder writes (S3-19,
	 * D-1295).
	 *
	 * @since 1.7.0
	 *
	 * @param string $from The smaller, as a person reads it.
	 * @param string $to   The larger.
	 */
	public static function between( string $from, string $to ): string {
		/* translators: 1: the smaller of a range, such as a deck width of 7″ or a US shoe size of 7. 2: the larger, such as 7.75″ or 8.5. */
		return sprintf( __( '%1$s to %2$s', 'creative-skateboard-builder' ), $from, $to );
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
