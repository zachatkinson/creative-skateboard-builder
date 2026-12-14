<?php
/**
 * A whole number as a field of the settings sends it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypedWhole;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's COH-P's P-6 (D-2985): one rule for the number fields of the graphics' and the printing's
 * settings, and no file of `src/` writes the pattern again.
 */
final class TypedWholeTest extends TestCase {

	public function test_one_to_five_digits_and_nothing_else_is_a_whole_number(): void {
		foreach ( array( '0', '7', '300', '99999', '00012' ) as $typed ) {
			self::assertTrue( TypedWhole::is( $typed ), $typed );
		}
		foreach ( array( '', ' ', '100000', '-1', '+1', '1.0', '1,000', ' 12', '12 ', "12\n", '1e3', 'twelve', '१२' ) as $typed ) {
			self::assertFalse( TypedWhole::is( $typed ), var_export( $typed, true ) );
		}
	}

	public function test_a_typed_number_is_read_only_within_its_range(): void {
		self::assertSame( 12, TypedWhole::within( '12', 1, 20 ) );
		self::assertSame( 12, TypedWhole::within( '00012', 1, 20 ), 'its value, not its digits' );
		self::assertSame( 1, TypedWhole::within( '1', 1, 20 ) );
		self::assertSame( 20, TypedWhole::within( '20', 1, 20 ) );
		self::assertNull( TypedWhole::within( '0', 1, 20 ) );
		self::assertNull( TypedWhole::within( '21', 1, 20 ) );
		self::assertNull( TypedWhole::within( '12.0', 1, 20 ), 'not a whole number, though a cast would read 12' );
		self::assertNull( TypedWhole::within( '', 0, 20 ), 'nothing typed is not 0' );
	}

	public function test_no_file_writes_the_pattern_of_its_own(): void {
		$src   = dirname( __DIR__, 4 ) . '/src/';
		$found = array();
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $src, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() && 'TypedWhole.php' !== $file->getFilename() && str_contains( (string) file_get_contents( $file->getPathname() ), '\d{1,5}' ) ) {
				$found[] = substr( $file->getPathname(), strlen( $src ) );
			}
		}
		self::assertSame( array(), $found );
	}
}
