<?php
/**
 * The state route's answer: what the delivery filters say, and the lines other plugins add under the total.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Delivery: the two filters' answers, and other plugins' lines under the total.
 */
final class StateAnswerDeliveryTest extends TestCase {

	use StateAnswerFixture;

	public function test_delivery_says_what_the_two_filters_answer_and_nothing_where_none_does(): void {
		self::assertSame(
			array(
				'arrival' => '',
				'line'    => '',
			),
			$this->answer()['delivery']
		);

		$seen                           = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_arrival_estimate' => static function ( string $said, array $context ) use ( &$seen ): string {
				$seen = $context;
				return 'Arrives by Thu, Nov 19, <b>assembled</b>';
			},
			'cbuild_delivery_line'    => static fn(): string => 'Spend $41.00 more for free shipping to Ontario.',
		);
		$answer                         = $this->answer( array( SlotKey::DECK => 103 ), null, null, true );
		self::assertSame(
			array(
				'arrival' => 'Arrives by Thu, Nov 19, assembled',
				'line'    => 'Spend $41.00 more for free shipping to Ontario.',
			),
			$answer['delivery']
		);
		self::assertSame( self::KIT, $seen['kit'] );
		self::assertTrue( $seen['assembly'] );
		self::assertSame( $answer['total']['total']['amount'], $seen['total'] );
		self::assertSame( 2, $seen['decimals'] );
	}

	// #142: the filters' context also has the kit's assembly time in business days, for an assembled build, and the
	// parts the total counts with how many of each one build takes, so a plugin can give no date for a part on
	// backorder. A slot left empty is in neither.
	public function test_the_delivery_filters_are_given_the_assembly_time_and_each_part_with_its_quantity(): void {
		// Bolts sold in fours, so a build of eight takes two.
		$parts                       = Shop::parts();
		$parts[ SlotKey::HARDWARE ][0] = Shop::priced( Parts::of( array( 'bolt_length' => '1', 'set_size' => 4 ), 601 ), 200 );
		$this->kits->add( self::KIT, KitDocuments::kit( settings: array( 'schema_version' => 1, 'lead_days' => '2-4' ) ), $parts );
		$seen                           = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_arrival_estimate' => static function ( string $said, array $context ) use ( &$seen ): string {
				$seen['arrival'] = $context;
				return '';
			},
			'cbuild_delivery_line'    => static function ( string $said, array $context ) use ( &$seen ): string {
				$seen['line'] = $context;
				return '';
			},
		);
		$this->answer( Shop::COMPLETE, null, null, true );
		self::assertSame( $seen['arrival'], $seen['line'], 'the same for both' );
		self::assertSame( '2-4', $seen['line']['lead_days'] );
		self::assertSame( Shop::COMPLETE, $seen['line']['parts'] );
		self::assertSame( array_keys( Shop::COMPLETE ), array_keys( $seen['line']['quantities'] ), 'the risers left empty are in neither' );
		self::assertSame( 2, $seen['line']['quantities'][ SlotKey::HARDWARE ], 'two packs of four bolts' );
		self::assertSame( 1, $seen['line']['quantities'][ SlotKey::TRUCKS ], 'one pair of trucks' );
		self::assertSame( array( 'kit', 'assembly', 'lead_time', 'total', 'decimals', 'lead_days', 'parts', 'quantities', 'replace', 'graphic_lead_days' ), array_keys( $seen['line'] ), 'added after 1.1.0\'s keys, 1.4.0\'s after 1.2.0\'s, and 1.10.0\'s last' );
		self::assertSame( 0, $seen['line']['graphic_lead_days'], 'an answer with nothing that knows a graphic\'s days, as an earlier release\'s container makes' );
		self::assertSame( '', $seen['line']['replace'], 'no Edit build, and a Delivery with no cart' );

		$this->answer( Shop::COMPLETE, null, null, false );
		self::assertSame( '', $seen['line']['lead_days'], 'a build the shop does not assemble has none' );
		self::assertSame( Shop::COMPLETE, $seen['line']['parts'], 'and the same parts' );
	}

	public function test_other_plugins_lines_under_the_total_are_plain_text_and_six_at_most(): void {
		self::assertSame( array(), $this->answer()['notes'] );

		$seen                           = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_summary_notes' => static function ( array $notes, array $context ) use ( &$seen ): array {
				$seen = $context;
				return array( 'This build earns <strong>180</strong> points.', '', 7, ' ', 'Two.', 'Three.', 'Four.', 'Five.', 'Six.', 'Seven.' );
			},
		);
		$answer                         = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::DECK );
		self::assertSame( array( 'This build earns 180 points.', 'Two.', 'Three.', 'Four.', 'Five.', 'Six.' ), $answer['notes'] );
		self::assertSame( self::KIT, $seen['kit'] );
		self::assertSame( array_column( $answer['total']['lines'], 'part', 'slot' ), $seen['parts'] );
		self::assertSame( 103, $seen['parts'][ SlotKey::DECK ] );
		self::assertFalse( $seen['assembly'] );
		self::assertSame( $answer['total']['total']['amount'], $seen['total'] );
		self::assertSame( 2, $seen['decimals'] );

		$GLOBALS['cbuild_test_filters'] = array( 'cbuild_summary_notes' => static fn(): string => 'Not a list.' );
		self::assertSame( array(), $this->answer()['notes'] );
	}
}
