<?php
/**
 * A box ticked on the part's panel, read one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Ticked;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-7 (D-2348): the "not offered", "takes a graphic" and "mixed pack" boxes were each
 * read from the post by the same test written three times.
 */
final class TickedTest extends TestCase {

	public function test_a_box_is_ticked_by_its_value_alone(): void {
		self::assertTrue( Ticked::sent( Ticked::ON ) );
		self::assertTrue( Ticked::sent( ' 1 ' ), 'as sanitize_text_field() leaves it' );
		self::assertFalse( Ticked::sent( '0' ) );
		self::assertFalse( Ticked::sent( '' ) );
		self::assertFalse( Ticked::sent( null ) );
		self::assertFalse( Ticked::sent( array( '1' ) ) );
	}

	public function test_each_box_is_read_by_it(): void {
		$root = dirname( __DIR__, 4 ) . '/src/Admin/PartSpecs/';
		foreach ( array( 'PackSave.php', 'GraphicBox.php', 'InBuilderSave.php' ) as $file ) {
			$code = (string) file_get_contents( $root . $file );
			self::assertStringContainsString( 'Ticked::sent(', $code, $file );
			self::assertStringNotContainsString( "'1' === sanitize_text_field(", $code, $file );
		}
	}

	public function test_each_box_posts_what_it_reads(): void {
		$root = dirname( __DIR__, 4 );
		foreach ( array( 'InBuilderFields.php', 'PackForm.php' ) as $file ) {
			self::assertStringContainsString( "['checked'] ? Ticked::ON : ''", (string) file_get_contents( $root . '/src/Admin/PartSpecs/' . $file ), $file );
		}
		// The page with no script writes the value out; GraphicBox's box is drawn through the same template, whose three
		// boxes are one partial (COH-D-13, D-2363).
		$template = (string) file_get_contents( $root . '/templates/admin/part-specs.php' );
		$row      = (string) file_get_contents( $root . '/templates/admin/checkbox-row.php' );
		self::assertSame( 0, substr_count( $template, 'type="checkbox"' ) );
		self::assertSame( 3, substr_count( $template, "require __DIR__ . '/checkbox-row.php';" ) );
		self::assertSame( 1, substr_count( $row, 'type="checkbox"' ) );
		self::assertSame( 1, preg_match_all( '#type="checkbox"(?:(?!/>).)*?value="' . Ticked::ON . '"#s', $row ) );
	}
}
