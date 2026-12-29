<?php
/**
 * BoxLeft: a save that leaves a box as it is.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\BoxLeft;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-310.
 */
final class BoxLeftTest extends TestCase {

	public function test_a_box_is_left_only_where_its_form_was_not_sent_and_it_sent_nothing(): void {
		self::assertTrue( BoxLeft::of( false, null ) );
		self::assertFalse( BoxLeft::of( true, null ), 'on its form, not ticked: unticked' );
		self::assertFalse( BoxLeft::of( false, '1' ), 'sent: read' );
		self::assertFalse( BoxLeft::of( false, '' ) );
	}

	public function test_both_boxes_read_it(): void {
		self::assertSame( array( 'Admin/PartSpecs/GraphicBox.php', 'Admin/PartSpecs/InBuilderSave.php' ), SourceCode::holding( 'BoxLeft::of(' ) );
	}
}
