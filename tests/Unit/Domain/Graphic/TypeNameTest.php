<?php
/**
 * TypeName.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypeName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #294's lane audit, 2 (D-2733): a type's format name, the same in every language, has one home, which the shop's
 * types and the editor's words both read (`TypeNamesTest`).
 */
#[CoversClass( TypeName::class )]
final class TypeNameTest extends TestCase {

	public function test_each_type_names_its_format(): void {
		self::assertSame( 'JPEG', TypeName::of( GraphicType::Jpeg ) );
		self::assertSame( 'PNG', TypeName::of( GraphicType::Png ) );
		self::assertCount( 2, GraphicType::cases(), 'each type named' );
	}
}
