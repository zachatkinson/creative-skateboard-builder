<?php
/**
 * A product saved in part: the message WordPress shows after the redirect says what was not saved.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\PartlySaved;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140). The filter mark() adds is WordPress's, proven by BuildTabSaveTest in wp-env.
 */
#[CoversClass( PartlySaved::class )]
final class PartlySavedTest extends TestCase {

	public function test_the_redirect_after_a_save_names_the_plugins_message(): void {
		self::assertSame( 'post.php?post=7&action=edit&message=71', PartlySaved::location( 'post.php?post=7&action=edit&message=1' ) );
		self::assertSame( 'post.php?post=7&action=edit', PartlySaved::location( 'post.php?post=7&action=edit' ), 'one with no message is left' );
		self::assertSame( 7, PartlySaved::location( 7 ), 'what is not an address is left' );
	}

	public function test_the_products_messages_gain_the_plugins_and_others_are_left(): void {
		self::assertSame(
			array(
				'post'    => array( 1 => 'Post updated.' ),
				'product' => array(
					1  => 'Product updated.',
					71 => 'Product updated, apart from what the notice above says was not saved.',
				),
			),
			PartlySaved::messages(
				array(
					'post'    => array( 1 => 'Post updated.' ),
					'product' => array( 1 => 'Product updated.' ),
				)
			)
		);
		self::assertSame( array( 'post' => array() ), PartlySaved::messages( array( 'post' => array() ) ), 'no product\'s messages' );
		self::assertSame( array( 'product' => 'x' ), PartlySaved::messages( array( 'product' => 'x' ) ) );
		self::assertSame( 'x', PartlySaved::messages( 'x' ) );
	}
}
