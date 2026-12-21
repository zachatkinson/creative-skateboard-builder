<?php
/**
 * SheetMark.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SheetMark;
use CreativeBranding\SkateboardBuilder\Service\SheetReader;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSpecs;
use PHPUnit\Framework\TestCase;

/**
 * W6-4 of the 1.13.0 whole read (D-3920): the screen's download and `wp cbuild specs export` write one mark before the
 * sheet, and the import takes that same mark off a sheet sent back.
 */
final class SheetMarkTest extends TestCase {

	public function test_a_sheet_is_written_after_utf8s_byte_order_mark(): void {
		self::assertSame( "\xEF\xBB\xBFid,deck_width\n", SheetMark::on( "id,deck_width\n" ) );
	}

	public function test_a_marked_sheet_is_read_as_the_sheet_without_it(): void {
		$parts = new InMemoryPartSpecs();
		$parts->add( 7, 'DK-7750', array(), 0, '', 'Katie 7.75' );
		$reader = new SheetReader( $parts, new FakeClock() );
		$plain  = $reader->read( "id,deck_width\n7,8.25\n", SpecSheet::ID, '.', 3 );
		$marked = $reader->read( SheetMark::on( "id,deck_width\n7,8.25\n" ), SpecSheet::ID, '.', 3 );
		self::assertInstanceOf( ImportState::class, $plain );
		self::assertInstanceOf( ImportState::class, $marked );
		self::assertSame( array( $plain->key, $plain->total, $plain->found ), array( $marked->key, $marked->total, $marked->found ) );
		self::assertSame( 1, $marked->total );
	}
}
