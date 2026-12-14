<?php
/**
 * Whether the user may edit a part, asked once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-14 (D-2339): the panel's save and the check's Offer each asked whether the user may
 * edit a part's owner; a change to one (a variation's own post, say) would have let the other drift.
 */
final class PartEditingTest extends TestCase {

	public function test_a_parts_editing_is_asked_in_one_place(): void {
		// Read by SourceCode, comments left out, in any spacing or quotes (the 1.11.0 release audit's ALL-K2-26).
		self::assertSame( array( 'Admin/Check/PartEditing.php' ), SourceCode::matching( '/current_user_can\(\s*[\'"]edit_post[\'"]\s*,\s*Owners::of\(/' ) );
	}
}
