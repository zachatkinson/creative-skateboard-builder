<?php
/**
 * A box ticked on the part's panel, read one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Ticked;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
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
		// Every file of src/, read by SourceCode, where a hand list of three was (the 1.11.0 release audit's ALL-K3-12).
		self::assertSame( array( 'Admin/PartSpecs/GraphicBox.php', 'Admin/PartSpecs/InBuilderSave.php', 'Admin/PartSpecs/PackSave.php' ), SourceCode::holding( 'Ticked::sent(' ) );
		self::assertSame( array(), SourceCode::holding( "'1' === sanitize_text_field(" ) );
	}

	public function test_each_box_posts_what_it_reads(): void {
		$root = dirname( __DIR__, 4 );
		self::assertSame( array( 'Admin/PartSpecs/InBuilderFields.php', 'Admin/PartSpecs/PackForm.php' ), SourceCode::holding( "['checked'] ? Ticked::ON : ''" ) );
		// The page with no script writes the value out; GraphicBox's box is drawn through the same template, whose three
		// boxes are one partial (COH-D-13, D-2363).
		// The panel and its cards' partials (FRT-518).
		$template = implode( "\n", array_map( static fn( string $file ): string => (string) file_get_contents( $root . '/templates/admin/' . $file ), array( 'part-specs.php', 'part-layer.php', 'part-pack.php' ) ) );
		$row      = (string) file_get_contents( $root . '/templates/admin/checkbox-row.php' );
		self::assertSame( 0, substr_count( $template, 'type="checkbox"' ) );
		self::assertSame( 3, substr_count( $template, "require __DIR__ . '/checkbox-row.php';" ) );
		self::assertSame( 1, substr_count( $row, 'type="checkbox"' ) );
		self::assertSame( 1, preg_match_all( '#type="checkbox"(?:(?!/>).)*?value="' . Ticked::ON . '"#s', $row ) );
	}
}
