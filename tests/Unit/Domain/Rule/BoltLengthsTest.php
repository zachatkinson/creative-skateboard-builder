<?php
/**
 * R4's two lengths for a riser, in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Rule;

use CreativeBranding\SkateboardBuilder\Domain\Rule\BoltLengths;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S1-3: the rule, the riser's clearance and the size picker read R4's sum from BoltLengths.
 */
final class BoltLengthsTest extends TestCase {

	private const SRC = __DIR__ . '/../../../../src/Domain/';

	public function test_the_shortest_bolt_is_seven_eighths_of_an_inch_plus_the_riser(): void {
		self::assertEquals( Parts::inches( '1 1/8' ), BoltLengths::shortest( Parts::inches( '1/4' ) ) );
		self::assertEquals( Parts::inches( '7/8' ), BoltLengths::shortest( Parts::inches( '0' ) ) );
	}

	public function test_the_usual_bolt_is_an_inch_plus_the_riser_or_an_inch_with_none(): void {
		self::assertEquals( Parts::inches( '1 1/4' ), BoltLengths::usual( Parts::inches( '1/4' ) ) );
		self::assertEquals( Parts::inches( '1' ), BoltLengths::usual( null ) );
	}

	public function test_the_rule_the_risers_clearance_and_the_size_ranking_ask_bolt_lengths(): void {
		$sums = array();
		foreach ( array( 'Rule/BoltLengthRule.php', 'Fit/RiserClearance.php', 'Fit/JudgedSize.php' ) as $file ) {
			$code = (string) file_get_contents( self::SRC . $file );
			if ( preg_match_all( '/(?:BoltLengthRule|self)::(?:SHORTEST|USUAL)\b/', $code, $found ) > 0 ) {
				$sums[] = $file . ': ' . implode( ', ', $found[0] );
			}
			if ( 1 !== preg_match( '/BoltLengths::(?:shortest|usual)\(/', $code ) ) {
				$sums[] = $file . ': no BoltLengths';
			}
		}
		self::assertSame( array(), $sums, 'S1-3: R4\'s sum is BoltLengths::shortest() and ::usual()' );
	}
}
