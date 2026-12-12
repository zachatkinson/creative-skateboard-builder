<?php
/**
 * GraphicOwnerColumns.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\GraphicOwnerColumns;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-2741: a graphic's post keeps its owner's key as its title and the account as its author, 0 for a visitor, by one
 * rule that keeping a graphic and handing it over both write.
 */
#[CoversClass( GraphicOwnerColumns::class )]
final class GraphicOwnerColumnsTest extends TestCase {

	public function test_the_owners_key_is_the_title_and_the_account_the_author(): void {
		self::assertSame(
			array(
				'post_title'  => 'user:7',
				'post_author' => 7,
			),
			GraphicOwnerColumns::of( 'user:7' )
		);
		$session = GraphicOwner::session( 'secret' )->key;
		self::assertSame(
			array(
				'post_title'  => $session,
				'post_author' => 0,
			),
			GraphicOwnerColumns::of( $session ),
			'a visitor\'s'
		);
	}
}
