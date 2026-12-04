<?php
/**
 * Order again's builds, put back whole or not at all.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\OrderAgain;
use PHPUnit\Framework\TestCase;

/**
 * D-137, D-1222 and the 1.7.0 release audit's COH-4: once WooCommerce has put back an order's lines, each part's line
 * is tied to its kit's by the past build both came from, a build that is not whole is taken out, and the shopper is
 * told of each once: a kit by its line, a build with no kit line without a name, and one refused already not again.
 */
final class OrderAgainTest extends TestCase {

	/**
	 * A kit's line put back from a past build, with a deck and trucks.
	 *
	 * @param string $again The past build.
	 * @return array{again: string, build: Build, slot: string}
	 */
	private static function kit( string $again ): array {
		return array(
			'again' => $again,
			'build' => new Build( 'new-' . $again, 77, array( 'deck' => 103, 'trucks' => 149 ), array( 'deck' => 1, 'trucks' => 1 ), false ),
			'slot'  => '',
		);
	}

	/**
	 * A part's line put back from a past build.
	 *
	 * @param string $again The past build.
	 * @param string $slot  Its slot.
	 * @return array{again: string, build: null, slot: string}
	 */
	private static function part( string $again, string $slot ): array {
		return array(
			'again' => $again,
			'build' => null,
			'slot'  => $slot,
		);
	}

	public function test_a_whole_build_is_tied_together_and_nothing_is_said(): void {
		$judged = ( new OrderAgain() )->whole(
			array(
				'k' => self::kit( 'a' ),
				'd' => self::part( 'a', 'deck' ),
				't' => self::part( 'a', 'trucks' ),
			)
		);
		self::assertSame( array(), $judged['dropped'] );
		self::assertSame( array(), $judged['named'] );
		self::assertFalse( $judged['unnamed'] );
		self::assertSame(
			array(
				'd' => 'k',
				't' => 'k',
			),
			$judged['parents']
		);
		self::assertSame( array( 'k' => array( 'd', 't' ) ), $judged['children'] );
	}

	public function test_a_build_with_a_line_left_out_is_taken_out_and_told_by_its_kit(): void {
		$judged = ( new OrderAgain() )->whole(
			array(
				'k'  => self::kit( 'a' ),
				'd'  => self::part( 'a', 'deck' ),
				'k2' => self::kit( 'b' ),
				'd2' => self::part( 'b', 'deck' ),
				't2' => self::part( 'b', 'trucks' ),
			)
		);
		self::assertEqualsCanonicalizing( array( 'k', 'd' ), $judged['dropped'] );
		self::assertSame( array( 'k' ), $judged['named'] );
		self::assertFalse( $judged['unnamed'], 'its part belongs to the kit told of' );
		self::assertSame(
			array(
				'd2' => 'k2',
				't2' => 'k2',
			),
			$judged['parents'],
			'the other build is kept and tied'
		);
		self::assertSame( array( 'k2' => array( 'd2', 't2' ) ), $judged['children'] );
	}

	public function test_parts_of_a_build_whose_kit_line_is_gone_are_taken_out_and_told_once_without_a_name(): void {
		$judged = ( new OrderAgain() )->whole(
			array(
				'd' => self::part( 'a', 'deck' ),
				't' => self::part( 'a', 'trucks' ),
			)
		);
		self::assertSame( array( 'd', 't' ), $judged['dropped'] );
		self::assertSame( array(), $judged['named'] );
		self::assertTrue( $judged['unnamed'] );
		self::assertSame( array(), $judged['parents'] );
	}

	public function test_a_build_refused_already_is_not_told_of_again(): void {
		$again = new OrderAgain();
		$again->refuse( 'a' );
		$judged = $again->whole(
			array(
				'd' => self::part( 'a', 'deck' ),
				't' => self::part( 'b', 'trucks' ),
			)
		);
		self::assertSame( array( 'd', 't' ), $judged['dropped'] );
		self::assertTrue( $judged['unnamed'], 'build b was not refused, so it is told of' );
		$again->refuse( 'b' );
		self::assertFalse( $again->whole( array( 't' => self::part( 'b', 'trucks' ) ) )['unnamed'] );
	}

	public function test_nothing_put_back_is_nothing_to_do(): void {
		self::assertSame(
			array(
				'dropped'  => array(),
				'named'    => array(),
				'unnamed'  => false,
				'parents'  => array(),
				'children' => array(),
			),
			( new OrderAgain() )->whole( array() )
		);
	}
}
