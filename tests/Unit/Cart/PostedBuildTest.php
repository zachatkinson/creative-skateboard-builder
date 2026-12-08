<?php
/**
 * The add-to-cart form's build, read once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\PostedBuild;
use PHPUnit\Framework\TestCase;

/**
 * COH-9 (D-2288): `CartHooks` and `GraphicCartHooks` read the form's build here.
 */
final class PostedBuildTest extends TestCase {

	protected function tearDown(): void {
		$_POST = array();
	}

	public function test_the_forms_build_is_read_cleaned_and_none_where_none_is_sent(): void {
		$_POST = array();
		self::assertNull( PostedBuild::sent() );
		self::assertSame( array(), PostedBuild::picks() );
		$_POST = array(
			'cbuild' => array(
				'picks' => array(
					'deck'   => ' 12 ',
					'wheels' => "4<b>\n",
				),
			),
		);
		self::assertSame(
			array(
				'picks' => array(
					'deck'   => '12',
					'wheels' => '4',
				),
			),
			PostedBuild::sent()
		);
		self::assertSame( array( 'deck' => '12', 'wheels' => '4' ), PostedBuild::picks() );
		$_POST = array( 'cbuild' => array( 'picks' => 'no list' ) );
		self::assertSame( array(), PostedBuild::picks(), 'picks that are no list are none' );
	}
}
