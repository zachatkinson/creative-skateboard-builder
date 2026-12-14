<?php
/**
 * EditorRefused.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.9.0 review, #294: where no image editor of the site can save the graphic's type, the refusal carries its
 * own code, which the edge puts into words that don't ask the shopper to try again (D-2731).
 */
final class EditorRefusedTest extends TestCase {

	public function test_the_refusal_carries_its_own_code(): void {
		$refused = EditorRefused::now();
		self::assertSame( 'cbuild_graphic_no_editor', EditorRefused::CODE );
		self::assertSame( EditorRefused::CODE, $refused->getMessage() );
		self::assertNotSame( $refused, EditorRefused::now(), 'each refusal is its own' );
	}
}
