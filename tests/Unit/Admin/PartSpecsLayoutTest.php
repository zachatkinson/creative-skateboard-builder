<?php
/**
 * The Part specs panel's look, kept only for the previous release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecsLayout;
use PHPUnit\Framework\TestCase;

/**
 * C-37: PartSpecsLayout was a methodless class carved out for the size gate. Each constant moves to what reads it, the
 * styles to their stylesheet (D-1313) and the pairs to SpecsForm. From 1.10.0 the class is empty, kept only because
 * 1.9.0's container lists it (D-2582).
 */
final class PartSpecsLayoutTest extends TestCase {

	public function test_nothing_of_this_release_reads_the_layout(): void {
		$readers = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'PartSpecsLayout.php' !== basename( (string) $file ) && str_contains( (string) file_get_contents( (string) $file ), 'PartSpecsLayout' ) ) {
				$readers[] = basename( (string) $file );
			}
		}
		self::assertSame( array(), $readers );
	}

	// D-2582: 1.9.0's code reads neither constant (reaches.json), so both go; 1.9.0's container still lists the class
	// (services.json), with no member, so it stays, empty.
	public function test_the_class_keeps_no_member(): void {
		$class = new \ReflectionClass( PartSpecsLayout::class );
		self::assertSame( array(), $class->getConstants() );
		self::assertSame( array(), $class->getMethods() );
	}
}
