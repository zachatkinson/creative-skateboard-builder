<?php
/**
 * The parts table's keep rules for a part's look and card.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeepRules;
use PHPUnit\Framework\TestCase;

/**
 * D-289's rules, out of the repository that stores the rows (the 1.6.0 audit's S2-9, D-1822): a kept look or card is
 * believed for an hour, and a card outlasts a rewrite of the part's facts only while its price and stock are the same.
 * `KeptLooksTest` holds them in the table.
 */
final class KeepRulesTest extends TestCase {

	public function test_a_kept_look_or_card_is_believed_for_an_hour_and_no_longer(): void {
		$until = KeepRules::until( 1_800_000_000 );
		self::assertSame( 1_800_003_600, $until );
		self::assertTrue( KeepRules::believed( $until, 1_800_003_599 ) );
		self::assertFalse( KeepRules::believed( $until, 1_800_003_600 ), 'its hour is over' );
		self::assertFalse( KeepRules::believed( 0, 1_800_000_000 ), 'none kept' );
	}

	public function test_a_card_outlasts_a_rewrite_only_while_its_price_and_stock_are_the_same(): void {
		self::assertTrue( KeepRules::cardKept( array( 6000, true, null ), array( 6000, true, null ) ) );
		self::assertTrue( KeepRules::cardKept( array( 6000, true, 4 ), array( 6000, true, 4 ) ) );
		self::assertFalse( KeepRules::cardKept( array( 6000, true, null ), array( 5500, true, null ) ), 'the price moved' );
		self::assertFalse( KeepRules::cardKept( array( 6000, true, null ), array( 6000, false, null ) ), 'it sold out' );
		self::assertFalse( KeepRules::cardKept( array( 6000, true, 4 ), array( 6000, true, 3 ) ), 'the stock moved' );
		self::assertFalse( KeepRules::cardKept( array( 6000, true, null ), array( 6000, true, 0 ) ), 'the stock is managed now' );
		self::assertFalse( KeepRules::cardKept( array( 6000, true, 0 ), array( 6000, true, null ) ), 'the stock is no longer managed' );
	}

	public function test_the_repository_only_stores(): void {
		$source = (string) file_get_contents( dirname( __DIR__, 4 ) . '/src/Repository/PartFactsRepository.php' );
		foreach ( array( 'HOUR_IN_SECONDS', 'KEPT_FOR', 'function same(', '<= $now' ) as $rule ) {
			self::assertStringNotContainsString( $rule, $source, 'PartFactsRepository decides ' . $rule );
		}
	}
}
