<?php
/**
 * GraphicBody.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Rest\GraphicBody;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Audit #18 (D-2235): a read's answer names the graphic and holds none of its bytes, and as JSON it is nothing, so
 * neither the owner's key nor the file is ever written out.
 */
#[CoversClass( GraphicBody::class )]
final class GraphicBodyTest extends TestCase {

	public function test_it_names_the_graphic_and_is_nothing_as_json(): void {
		$graphic = new Graphic( str_repeat( 'a', 32 ), 'user:1', GraphicType::Png, 10, 10, 5, new DateTimeImmutable( '@1800000000' ), 0 );
		$body    = new GraphicBody( $graphic );
		self::assertSame( $graphic, $body->graphic );
		self::assertNull( $body->jsonSerialize() );
		self::assertSame( '{"answer":null}', json_encode( array( 'answer' => $body ) ) );
	}
}
