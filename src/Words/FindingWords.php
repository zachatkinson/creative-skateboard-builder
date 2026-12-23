<?php
/**
 * What the fit rules found, as words (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the fit rules found, as words.
 *
 * A finding's sentence, a card's short label for it, the risers step's reason, and how many parts a reason hides.
 *
 * The domain speaks in codes (spec: French and other languages); here each becomes a sentence in the language the
 * request is answered in. A sentence names the parts by what they are ("the deck", "the trucks") and never as "this
 * part", so it reads the same whichever of them is the option on show. Every sentence is whole: a value takes a
 * numbered place in it, and none is built from pieces.
 *
 * @since 1.8.0 Replaces `Front\Words\FindingWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class FindingWords {

	/**
	 * The values written as fractions, the way skaters say them (spec: Numbers and units): bolts and risers.
	 */
	private const array FRACTIONS = array( 'bolt_length', 'shortest', 'usual', 'riser_thickness', 'riser' );

	/**
	 * What a rule found, as a card's short label where it has one, or empty: wheels over the trucks' limit say the
	 * riser they need before the pick (spec: Risers, "Before the pick").
	 *
	 * @since 1.0.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function short( Finding $finding ): string {
		if ( MessageCode::WheelNeedsRiser !== $finding->code ) {
			return '';
		}
		/* translators: %s: a riser's thickness, such as ⅛″. */
		return sprintf( __( 'Needs %s risers with your trucks', 'creative-skateboard-builder' ), self::value( $finding, 'riser' ) );
	}

	/**
	 * A riser card's short label for R3's finding, or empty: a riser too thin for the wheels says so, and what they need.
	 * The wheels' own label names the riser they need, which on a riser's card reads as if it named a different riser
	 * (W6 of the M24 walkthrough, D-4107).
	 *
	 * @since 1.14.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function riserShort( Finding $finding ): string {
		if ( MessageCode::WheelNeedsRiser !== $finding->code ) {
			return '';
		}
		/* translators: %s: the riser's thickness the wheels need, such as ¼″. */
		return sprintf( __( 'Too thin for your wheels, which need %s', 'creative-skateboard-builder' ), self::value( $finding, 'riser' ) );
	}

	/**
	 * Why the risers step appeared, from R3's finding on the wheels picked (spec: Risers, "It opens on the riser that
	 * clears them, with the reason"), or empty for any other finding.
	 *
	 * @since 1.0.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function riserLead( Finding $finding ): string {
		if ( MessageCode::WheelNeedsRiser !== $finding->code ) {
			return '';
		}
		/* translators: 1: the wheels' diameter, such as 56 mm. 2: a riser's thickness, such as ½″. */
		return sprintf( __( 'Your %1$s wheels need %2$s risers with these trucks.', 'creative-skateboard-builder' ), self::value( $finding, 'wheel_diameter' ), self::value( $finding, 'riser' ) );
	}

	/**
	 * One of a finding's values, as words: a measure with its unit, a spec by its name, a choice by its label.
	 *
	 * @param Finding $finding The finding.
	 * @param string  $name    The value's name.
	 */
	private static function value( Finding $finding, string $name ): string {
		$value = $finding->values[ $name ] ?? '';
		if ( $value instanceof Measure ) {
			return MeasureWords::measure( $value, in_array( $name, self::FRACTIONS, true ) );
		}
		$spec = 'spec' === $name ? SpecKey::tryFrom( $value ) : null;
		return null === $spec ? SpecWords::choice( $value ) : SpecWords::spec( $spec );
	}

	/**
	 * What a rule found, as a sentence.
	 *
	 * @since 0.4.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function finding( Finding $finding ): string {
		return match ( $finding->code ) {
			/* translators: %s: a spec's name, such as Deck width. */
			MessageCode::SpecMissing => sprintf( __( '%s is not filled in for this part, so its fit cannot be checked.', 'creative-skateboard-builder' ), self::value( $finding, 'spec' ) ),
			MessageCode::DeckBelowRange, MessageCode::DeckAboveRange, MessageCode::AxleNarrower, MessageCode::AxleWider, MessageCode::PatternMismatch, MessageCode::PatternAssumed => self::trucks( $finding ),
			MessageCode::WheelNeedsRiser, MessageCode::WheelNoRiser, MessageCode::RiserNotInStock, MessageCode::RiserNoBolts, MessageCode::RiserNoSlot, MessageCode::LimitFromClass => self::wheels( $finding ),
			MessageCode::BoltsTooShort, MessageCode::BoltsTooLong, MessageCode::RiserBoltsShort => self::bolts( $finding ),
			MessageCode::BoreMismatch, MessageCode::AxleAssumed, MessageCode::SpacersBuiltIn, MessageCode::BearingsIncluded => self::bearings( $finding ),
			MessageCode::GripTooNarrow, MessageCode::GripTooShort, MessageCode::LengthUnchecked => self::grip( $finding ),
		};
	}

	/**
	 * How the trucks meet the deck: its width, the axle and the hole pattern.
	 *
	 * @param Finding $finding The finding.
	 */
	private static function trucks( Finding $finding ): string {
		$v = static fn( string $name ): string => self::value( $finding, $name );
		switch ( $finding->code ) {
			case MessageCode::DeckBelowRange:
			case MessageCode::DeckAboveRange:
				if ( self::has( $finding, 'deck_min' ) && self::has( $finding, 'deck_max' ) ) {
					/* translators: 1: the narrowest deck the trucks take. 2: the widest. 3: the deck's width. */
					return sprintf( __( 'The trucks are made for decks from %1$s to %2$s wide. The deck is %3$s.', 'creative-skateboard-builder' ), $v( 'deck_min' ), $v( 'deck_max' ), $v( 'deck_width' ) );
				}
				if ( self::has( $finding, 'deck_min' ) ) {
					/* translators: 1: the narrowest deck the trucks take. 2: the deck's width. */
					return sprintf( __( 'The trucks are made for decks %1$s wide and over. The deck is %2$s.', 'creative-skateboard-builder' ), $v( 'deck_min' ), $v( 'deck_width' ) );
				}
				/* translators: 1: the widest deck the trucks take. 2: the deck's width. */
				return sprintf( __( 'The trucks are made for decks up to %1$s wide. The deck is %2$s.', 'creative-skateboard-builder' ), $v( 'deck_max' ), $v( 'deck_width' ) );
			case MessageCode::AxleNarrower:
				/* translators: 1: the axle's width. 2: how much narrower it is. 3: the deck's width. */
				return sprintf( __( 'The trucks\' axle is %1$s, which is %2$s narrower than the %3$s deck.', 'creative-skateboard-builder' ), $v( 'axle_width' ), $v( 'gap' ), $v( 'deck_width' ) );
			case MessageCode::AxleWider:
				/* translators: 1: the axle's width. 2: how much wider it is. 3: the deck's width. */
				return sprintf( __( 'The trucks\' axle is %1$s, which is %2$s wider than the %3$s deck.', 'creative-skateboard-builder' ), $v( 'axle_width' ), $v( 'gap' ), $v( 'deck_width' ) );
			case MessageCode::PatternMismatch:
				/* translators: 1: the deck's hole pattern, such as New school. 2: the baseplate's. */
				return sprintf( __( 'The deck\'s hole pattern is %1$s and the trucks\' baseplate is %2$s.', 'creative-skateboard-builder' ), $v( 'hole_pattern' ), $v( 'baseplate' ) );
			default:
				/* translators: %s: a hole pattern, such as New school. */
				return sprintf( __( 'The deck gives no hole pattern, so the usual one is taken: %s.', 'creative-skateboard-builder' ), $v( 'hole_pattern' ) );
		}
	}

	/**
	 * Whether the wheels clear the trucks, and the risers that make the room.
	 *
	 * @param Finding $finding The finding.
	 */
	private static function wheels( Finding $finding ): string {
		$v = static fn( string $name ): string => self::value( $finding, $name );
		switch ( $finding->code ) {
			case MessageCode::WheelNeedsRiser:
				/* translators: 1: the wheels' diameter. 2: how far over the trucks' limit they are. 3: the limit. 4: a riser's thickness. */
				return sprintf( __( 'Wheels of %1$s are %2$s over what the trucks clear, which is %3$s. A riser of %4$s or thicker makes the room.', 'creative-skateboard-builder' ), $v( 'wheel_diameter' ), $v( 'over' ), $v( 'limit' ), $v( 'riser' ) );
			case MessageCode::WheelNoRiser:
				/* translators: 1: the wheels' diameter. 2: how far over the trucks' limit they are. 3: the limit. */
				return sprintf( __( 'Wheels of %1$s are %2$s over what the trucks clear, which is %3$s. That is more than a riser makes up for.', 'creative-skateboard-builder' ), $v( 'wheel_diameter' ), $v( 'over' ), $v( 'limit' ) );
			case MessageCode::RiserNotInStock:
				// The kit's risers that would clear the wheels may be sold out, or in stock with fewer than the build
				// takes: "none" was wrong for the second (the 1.10.0 audit's ALL-B-6, D-3025).
				/* translators: %s: a riser's thickness. */
				return sprintf( __( 'Needs %s risers, and not enough are in stock.', 'creative-skateboard-builder' ), $v( 'riser' ) );
			case MessageCode::RiserNoBolts:
				/* translators: %s: a riser's thickness. */
				return sprintf( __( 'Needs %s risers, and no bolts here are long enough for them.', 'creative-skateboard-builder' ), $v( 'riser' ) );
			case MessageCode::RiserNoSlot:
				/* translators: %s: a riser's thickness. */
				return sprintf( __( 'Needs %s risers, and this kit has none.', 'creative-skateboard-builder' ), $v( 'riser' ) );
			default:
				/* translators: 1: the trucks' height, such as Low. 2: a wheel diameter. */
				return sprintf( __( 'The trucks give no largest wheel, so the usual one for their height (%1$s) is taken: %2$s.', 'creative-skateboard-builder' ), $v( 'height_class' ), $v( 'limit' ) );
		}
	}

	/**
	 * Whether the bolts are the length the risers and the deck need.
	 *
	 * @param Finding $finding The finding.
	 */
	private static function bolts( Finding $finding ): string {
		$v = static fn( string $name ): string => self::value( $finding, $name );
		switch ( $finding->code ) {
			case MessageCode::BoltsTooShort:
				if ( self::has( $finding, 'riser_thickness' ) ) {
					/* translators: 1: the bolts' length. 2: a riser's thickness. 3: the shortest bolts that reach. */
					return sprintf( __( 'Bolts of %1$s are too short with a %2$s riser. Use %3$s or longer.', 'creative-skateboard-builder' ), $v( 'bolt_length' ), $v( 'riser_thickness' ), $v( 'shortest' ) );
				}
				/* translators: 1: the bolts' length. 2: the shortest bolts that reach. */
				return sprintf( __( 'Bolts of %1$s are too short. Use %2$s or longer.', 'creative-skateboard-builder' ), $v( 'bolt_length' ), $v( 'shortest' ) );
			case MessageCode::BoltsTooLong:
				if ( self::has( $finding, 'riser_thickness' ) ) {
					/* translators: 1: the bolts' length. 2: a riser's thickness. 3: the usual length. */
					return sprintf( __( 'Bolts of %1$s are longer than a %2$s riser needs. The usual length is %3$s.', 'creative-skateboard-builder' ), $v( 'bolt_length' ), $v( 'riser_thickness' ), $v( 'usual' ) );
				}
				/* translators: 1: the bolts' length. 2: the usual length. */
				return sprintf( __( 'Bolts of %1$s are longer than a board with no riser needs. The usual length is %2$s.', 'creative-skateboard-builder' ), $v( 'bolt_length' ), $v( 'usual' ) );
			default:
				/* translators: 1: a riser's thickness. 2: the shortest bolts that reach through it. */
				return sprintf( __( 'No bolts here are long enough for a %1$s riser. It takes %2$s or longer.', 'creative-skateboard-builder' ), $v( 'riser_thickness' ), $v( 'shortest' ) );
		}
	}

	/**
	 * How the bearings meet the axle and the wheels.
	 *
	 * @param Finding $finding The finding.
	 */
	private static function bearings( Finding $finding ): string {
		$v = static fn( string $name ): string => self::value( $finding, $name );
		switch ( $finding->code ) {
			case MessageCode::BoreMismatch:
				/* translators: 1: the bearings' bore. 2: the axle's diameter. */
				return sprintf( __( 'The bearings\' bore is %1$s and the trucks\' axle is %2$s.', 'creative-skateboard-builder' ), $v( 'bearing_bore' ), $v( 'axle_diameter' ) );
			case MessageCode::AxleAssumed:
				/* translators: %s: an axle's diameter. */
				return sprintf( __( 'The trucks give no axle size, so the usual one is taken: %s.', 'creative-skateboard-builder' ), $v( 'axle_diameter' ) );
			case MessageCode::SpacersBuiltIn:
				return __( 'The bearings have spacers built in, so they take no others.', 'creative-skateboard-builder' );
			default:
				return __( 'The wheels come with their bearings, so they take no others.', 'creative-skateboard-builder' );
		}
	}

	/**
	 * Whether the grip covers the deck.
	 *
	 * @param Finding $finding The finding.
	 */
	private static function grip( Finding $finding ): string {
		$v = static fn( string $name ): string => self::value( $finding, $name );
		switch ( $finding->code ) {
			case MessageCode::GripTooNarrow:
				/* translators: 1: the grip's width. 2: the deck's width. */
				return sprintf( __( 'The grip is %1$s wide and the deck is %2$s.', 'creative-skateboard-builder' ), $v( 'grip_width' ), $v( 'deck_width' ) );
			case MessageCode::GripTooShort:
				/* translators: 1: the grip's length. 2: the deck's length. */
				return sprintf( __( 'The grip is %1$s long and the deck is %2$s.', 'creative-skateboard-builder' ), $v( 'grip_length' ), $v( 'deck_length' ) );
			default:
				return __( 'The deck gives no length, so the grip\'s length is not checked.', 'creative-skateboard-builder' );
		}
	}

	/**
	 * Whether a finding has a length by this name, and more than nothing of it.
	 *
	 * @param Finding $finding The finding.
	 * @param string  $name    The value's name.
	 */
	private static function has( Finding $finding, string $name ): bool {
		$value = $finding->values[ $name ] ?? null;
		return $value instanceof Measure && $value->tenThousandths > 0;
	}

	/**
	 * How many parts a slot hides for one reason, as a sentence: "9 parts hidden: the trucks would be too narrow for
	 * the deck."
	 *
	 * @since 0.4.0
	 *
	 * @param MessageCode $code  The reason.
	 * @param int         $count How many.
	 */
	public static function hidden( MessageCode $code, int $count ): string {
		$number = PlainNumber::of( $count );
		switch ( $code ) {
			case MessageCode::SpecMissing:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: a spec its fit is checked by is not filled in.', '%s parts hidden: a spec their fit is checked by is not filled in.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::DeckBelowRange:
			case MessageCode::DeckAboveRange:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the trucks are made for another width of deck.', '%s parts hidden: the trucks are made for another width of deck.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::AxleNarrower:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the trucks would be too narrow for the deck.', '%s parts hidden: the trucks would be too narrow for the deck.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::AxleWider:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the trucks would be too wide for the deck.', '%s parts hidden: the trucks would be too wide for the deck.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::PatternMismatch:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the mounting holes would not line up.', '%s parts hidden: the mounting holes would not line up.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::BoltsTooShort:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the bolts would be too short.', '%s parts hidden: the bolts would be too short.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::RiserNotInStock:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the risers it needs are not in stock.', '%s parts hidden: the risers they need are not in stock.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::RiserNoBolts:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: no bolts here are long enough for the risers it needs.', '%s parts hidden: no bolts here are long enough for the risers they need.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::RiserNoSlot:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: it needs risers, and this kit has none.', '%s parts hidden: they need risers, and this kit has none.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::RiserBoltsShort:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: no bolts here are long enough for it.', '%s parts hidden: no bolts here are long enough for them.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::BoreMismatch:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the bearings would not fit the axle.', '%s parts hidden: the bearings would not fit the axle.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::SpacersBuiltIn:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the bearings have spacers built in.', '%s parts hidden: the bearings have spacers built in.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::BearingsIncluded:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the wheels come with their bearings.', '%s parts hidden: the wheels come with their bearings.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::GripTooNarrow:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the grip would be narrower than the deck.', '%s parts hidden: the grip would be narrower than the deck.', $count, 'creative-skateboard-builder' ), $number );
			case MessageCode::GripTooShort:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: the grip would be shorter than the deck.', '%s parts hidden: the grip would be shorter than the deck.', $count, 'creative-skateboard-builder' ), $number );
			default:
				/* translators: %s: a number of parts. */
				return sprintf( _n( '%s part hidden: it does not fit the rest of the build.', '%s parts hidden: they do not fit the rest of the build.', $count, 'creative-skateboard-builder' ), $number );
		}
	}
}
