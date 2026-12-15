<?php
/**
 * A posted text field is read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-6 (D-3571): `SavedBuildForms` and `GraphicFormAnswer` each had the same private
 * `posted()`, and `GraphicReviewActions`, `NameKeyAction`, `ChartActions` and `SavedBuildForms`' UUID wrote the line
 * inline. Every posted text field is read through `Support\Posted::text()`.
 */
final class PostedTest extends TestCase {

	public function test_a_posted_text_field_is_read_in_one_place(): void {
		self::assertSame( array( 'Support/Posted.php' ), SourceCode::holding( 'sanitize_text_field( wp_unslash( $_POST[' ) );
	}
}
