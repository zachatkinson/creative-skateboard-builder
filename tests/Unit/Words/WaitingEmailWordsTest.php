<?php
/**
 * The subject and heading of the shop's email of graphics to approve.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\GraphicEmailWords;
use CreativeBranding\SkateboardBuilder\Words\WaitingEmailWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.12.0 review, #389 (D-3846).
 */
#[CoversClass( WaitingEmailWords::class )]
final class WaitingEmailWordsTest extends TestCase {

	public function test_two_or_more_are_counted_and_one_keeps_its_words(): void {
		self::assertSame( '[{site_title}]: 2 graphics to approve on order #{order_number}', WaitingEmailWords::subject( 2 ) );
		self::assertSame( '3 graphics to approve', WaitingEmailWords::heading( 3 ) );
		self::assertSame( '2 graphics to approve', WaitingEmailWords::heading( 2 ) );
		self::assertSame( '[{site_title}]: 3 graphics to approve on order #{order_number}', WaitingEmailWords::subject( 3 ) );
		self::assertSame( GraphicEmailWords::subject( 'cbuild_graphic_waiting' ), WaitingEmailWords::subject( 1 ) );
		self::assertSame( GraphicEmailWords::heading( 'cbuild_graphic_waiting' ), WaitingEmailWords::heading( 1 ) );
		self::assertSame( 'A graphic to approve', WaitingEmailWords::heading( 1 ) );
	}
}
