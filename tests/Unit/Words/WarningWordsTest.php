<?php
/**
 * What the review and the cart say of a warning on a part of the build.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Source;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\WarningWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's DOM-3 and FRT-401 (D-4117): the review's row and the cart's kit line each wrote the warning's
 * words and its risers link, and both took the wheels' label on the risers. One class says both, by the slot the
 * warning lands on. It covers the words and the link's rule; where a warning lands is `KitLineFitsTest`'s and
 * `ReviewWarningTest`'s.
 */
#[CoversClass( WarningWords::class )]
final class WarningWordsTest extends TestCase {

	private static function needsRiser(): Finding {
		return new Finding( RuleId::R3, Severity::Warn, MessageCode::WheelNeedsRiser, Source::Kit, array( SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::RISERS ), array( 'riser' => Measure::inches( 2500 ) ) );
	}

	public function test_a_warning_says_the_card_s_words_for_the_slot_it_lands_on(): void {
		self::assertSame( "Needs \u{00BC}\u{2033} risers with your trucks", WarningWords::said( self::needsRiser(), SlotKey::WHEELS ) );
		self::assertSame( "Too thin for your wheels, which need \u{00BC}\u{2033}", WarningWords::said( self::needsRiser(), SlotKey::RISERS ) );
		$long = new Finding( RuleId::R5, Severity::Warn, MessageCode::BoltsTooLong, Source::Kit, array( SlotKey::HARDWARE ), array() );
		self::assertNotSame( '', WarningWords::said( $long, SlotKey::HARDWARE ), 'no short label: the sentence' );
	}

	public function test_only_r3_s_warning_on_a_kit_with_risers_asks_for_them(): void {
		$with    = KitDocuments::kit( KitDocuments::slotsIn( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS, SlotKey::RISERS ) )->slots;
		$without = KitDocuments::kit( KitDocuments::slotsIn( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS ) )->slots;
		self::assertTrue( WarningWords::asksRisers( self::needsRiser(), $with ) );
		self::assertFalse( WarningWords::asksRisers( self::needsRiser(), $without ) );
		self::assertFalse( WarningWords::asksRisers( new Finding( RuleId::R5, Severity::Warn, MessageCode::BoltsTooLong, Source::Kit, array( SlotKey::HARDWARE ), array() ), $with ) );
		self::assertSame( 'Choose risers', WarningWords::chooseRisers() );
	}

	public function test_the_review_and_the_cart_say_a_warning_only_through_it(): void {
		self::assertSame( array(), array_values( array_intersect( SourceCode::matching( "/FindingWords::short\\(|'Choose risers'/" ), array( 'Front/BuilderView/ReviewRows.php', 'Cart/KitLineFits.php' ) ) ) );
	}
}
