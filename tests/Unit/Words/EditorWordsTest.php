<?php
/**
 * EditorWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #294 (D-2731): the shopper is told the shop can't take the graphic, not to try again later.
 */
#[CoversClass( EditorWords::class )]
final class EditorWordsTest extends TestCase {

	public function test_the_shopper_is_not_told_to_try_again(): void {
		self::assertSame( 'This shop can\'t save uploaded images, so it can\'t take your own graphic. Choose another deck, or contact the shop.', EditorWords::refused() );
		self::assertStringNotContainsString( 'again', EditorWords::refused() );
	}

	public function test_the_types_not_saved_are_named(): void {
		self::assertStringContainsString( 'save a JPEG image,', EditorWords::says( array( GraphicType::Jpeg ) ) );
		self::assertStringContainsString( 'save a JPEG or PNG image,', EditorWords::says( array( GraphicType::Jpeg, GraphicType::Png ) ) );
	}
}
