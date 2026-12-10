<?php
/**
 * DirectTests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\DirectTests;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #294's lane audit, 3 (D-2733): one home for adding a direct Site Health test, which four classes each wrote.
 */
#[CoversClass( DirectTests::class )]
final class DirectTestsTest extends TestCase {

	public function test_a_test_is_added_after_the_direct_ones_and_the_rest_is_kept(): void {
		$call  = array( $this, 'test_a_test_is_added_after_the_direct_ones_and_the_rest_is_kept' );
		$tests = DirectTests::add( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ), 'async' => array( 'a' => 1 ) ), 'ours', 'Ours', $call );
		self::assertSame(
			array(
				'direct' => array(
					'theirs' => array( 'label' => 'x' ),
					'ours'   => array(
						'label' => 'Ours',
						'test'  => $call,
					),
				),
				'async'  => array( 'a' => 1 ),
			),
			$tests
		);
	}

	public function test_no_direct_list_is_started_and_what_is_not_a_list_of_tests_is_left_alone(): void {
		$call = array( $this, 'test_no_direct_list_is_started_and_what_is_not_a_list_of_tests_is_left_alone' );
		self::assertSame( array( 'direct' => array( 'ours' => array( 'label' => 'Ours', 'test' => $call ) ) ), DirectTests::add( array(), 'ours', 'Ours', $call ) );
		self::assertSame( array( 'direct' => array( 'ours' => array( 'label' => 'Ours', 'test' => $call ) ) ), DirectTests::add( array( 'direct' => 'not a list' ), 'ours', 'Ours', $call ) );
		self::assertSame( 'not tests', DirectTests::add( 'not tests', 'ours', 'Ours', $call ) );
	}
}
