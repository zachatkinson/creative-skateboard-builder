<?php
/**
 * A posted key or number is read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's W4-8 (D-3980): D-3571 gave the posted form's text one reader, `Posted::text()`, and its keys
 * and whole numbers were still written inline in `PostedAction`, `ImportActions` (two), `ChartActions`,
 * `SavedBuildForms`, `GraphicForm` and `GraphicReviewActions`. `Support\PostedField` reads each. The two files still
 * listed are other lanes' (`SavedBuildForms`' action, `GraphicReviewActions`' decision and reason) and come off the list
 * as they move to it.
 */
final class PostedFieldTest extends TestCase {

	public function test_a_posted_key_or_number_is_read_in_one_place(): void {
		self::assertSame(
			array( 'Front/SavedBuildForms.php', 'Order/GraphicReviewActions.php' ),
			SourceCode::matching( '/(sanitize_key|absint)\(\s*(wp_unslash\(\s*)?\$_POST\[/' )
		);
	}
}
