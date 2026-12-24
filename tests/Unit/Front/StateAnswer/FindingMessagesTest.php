<?php
/**
 * A finding as the answer carries it, and as its docblock says.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Source;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\FindingMessages;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The 1.9.0 release audit's COH-B3-11 (D-2340): `of()`'s return shape left out the short sentence each message
 * carries, so a reader typed by it would not know the key.
 */
final class FindingMessagesTest extends TestCase {

	public function test_each_message_holds_the_keys_its_docblock_names(): void {
		$message = FindingMessages::of( array( new Finding( RuleId::R1, Severity::Block, MessageCode::SpecMissing, Source::Maker, array( 'deck' ), array( 'spec' => 'axle_width' ) ) ) )[0];
		self::assertSame( 1, preg_match( '/@return list<array\{([^}]*)\}>/', (string) ( new ReflectionMethod( FindingMessages::class, 'of' ) )->getDocComment(), $shape ) );
		$named = array_map( static fn( string $pair ): string => trim( explode( ':', $pair )[0] ), explode( ',', $shape[1] ) );
		self::assertSame( array_keys( $message ), $named );
	}

	public function test_a_riser_card_s_short_label_is_its_own_only_for_r3_s_riser_finding(): void {
		// W6 (D-4107): a finding other than R3's riser one has no short label on a riser's card either.
		$missing = new Finding( RuleId::R1, Severity::Block, MessageCode::SpecMissing, Source::Maker, array( 'risers' ), array( 'spec' => 'riser_thickness' ) );
		self::assertSame( '', FindingMessages::of( array( $missing ), 'risers' )[0]['short'] );
		// And R3's, should it come with no riser's thickness, says nothing rather than a sentence with a gap in it.
		$bare = new Finding( RuleId::R3, Severity::Warn, MessageCode::WheelNeedsRiser, Source::Maker, array( 'risers' ), array() );
		self::assertSame( '', FindingMessages::of( array( $bare ), 'risers' )[0]['short'] );
	}
}
