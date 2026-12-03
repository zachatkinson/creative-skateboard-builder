<?php
/**
 * A maker's chart's sizes as the admin kit's list.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\SizesField;
use CreativeBranding\SkateboardBuilder\Front\Words;
use PHPUnit\Framework\TestCase;

/**
 * X-1 (D-1295): the deck range's column says its two ends in the builder's one range pattern, written in `Words` alone.
 */
final class SizesFieldTest extends TestCase {

	public function test_the_deck_range_is_said_in_the_one_range_pattern_written_in_words_alone(): void {
		$field = SizesField::of( array() )['field']->toArray();
		self::assertSame( Words::between( '%1$s', '%2$s' ), $field['range']['words']['both'] ?? null );
		$root    = dirname( __DIR__, 4 ) . '/';
		$written = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				if ( str_contains( (string) file_get_contents( (string) $file ), "'%1\$s to %2\$s'" ) ) {
					$written[] = substr( (string) $file, strlen( $root ) );
				}
			}
		}
		self::assertSame( array( 'src/Front/Words.php' ), $written, 'the range pattern is written once' );
	}
}
