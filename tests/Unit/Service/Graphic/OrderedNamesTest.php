<?php
/**
 * OrderedNames.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\OrderedNames;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\TestCase;

/**
 * A4's lane audit, F5 (D-2707): as an order takes a graphic, its files are named by its stem and its record keeps it;
 * where the key is not the folder's, or a port is 1.9.0's, nothing is renamed or kept.
 */
final class OrderedNamesTest extends TestCase {

	private const string TOKEN = '0123456789abcdef0123456789abcdef';

	public function test_the_record_keeps_the_stem_the_folder_renames_to(): void {
		$graphics = new InMemoryGraphics();
		( new OrderedNames( $graphics, $graphics ) )->taken( self::TOKEN );
		self::assertSame( array( self::TOKEN => (string) $graphics->stem( self::TOKEN ) ), $graphics->kept );
		self::assertSame( $graphics->kept, $graphics->renamed );
	}

	// The lane audit of A4's fixes, should-fix 1 (D-2714): a file is renamed only to a stem its record keeps.
	public function test_nothing_is_renamed_where_the_record_cannot_keep_the_stem(): void {
		$graphics        = new InMemoryGraphics();
		$graphics->keeps = false;
		( new OrderedNames( $graphics, $graphics ) )->taken( self::TOKEN );
		self::assertSame( array(), $graphics->renamed );
	}

	public function test_nothing_is_kept_where_the_key_is_not_the_folders(): void {
		$graphics          = new InMemoryGraphics();
		$graphics->keyHeld = false;
		( new OrderedNames( $graphics, $graphics ) )->taken( self::TOKEN );
		self::assertSame( array(), $graphics->kept );
		self::assertSame( array(), $graphics->renamed );
	}

	public function test_nothing_is_asked_of_ports_of_1_9_0s(): void {
		$graphics = new InMemoryGraphics();
		( new OrderedNames( $this->createStub( GraphicStore::class ), $graphics ) )->taken( self::TOKEN );
		( new OrderedNames( $graphics, $this->createStub( GraphicFiles::class ) ) )->taken( self::TOKEN );
		self::assertSame( array(), $graphics->kept );
		self::assertSame( array(), $graphics->renamed );
	}
}
