<?php
/**
 * Whether the site keeps any shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Install\GraphicsKept;
use CreativeBranding\SkateboardBuilder\Port\UnreadGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's W5-5: the read `GraphicPurgeOwed` and `PrintFilesOwed` each wrote, in one home.
 */
final class GraphicsKeptTest extends TestCase {

	public function test_a_site_with_no_record_keeps_none(): void {
		self::assertFalse( GraphicsKept::any( new InMemoryGraphics() ) );
	}

	public function test_one_record_read_is_enough_to_know(): void {
		$graphics               = new InMemoryGraphics();
		$graphics->records['a'] = new Graphic( 'a', 'user:1', GraphicType::Png, 1, 1, 1, new DateTimeImmutable( '@0' ), 0 );
		self::assertTrue( GraphicsKept::any( $graphics ) );
		self::assertSame( array( array( 0, 1 ) ), $graphics->pageAsks );
	}

	public function test_a_record_that_cant_be_read_is_one_kept_too(): void {
		$graphics            = new InMemoryGraphics();
		$graphics->unread[3] = new UnreadGraphic( 3, null, 0 );
		self::assertTrue( GraphicsKept::any( $graphics ) );
	}
}
