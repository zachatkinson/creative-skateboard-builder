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
 * `SavedBuildForms`, `GraphicForm` and `GraphicReviewActions`. `Support\PostedField` reads each: `GraphicReviewActions`'
 * order, item, decision and reason moved at wave 3's landing, and `SavedBuildForms`' action last, so none is left.
 */
final class PostedFieldTest extends TestCase {

	public function test_a_posted_key_or_number_is_read_in_one_place(): void {
		self::assertSame(
			array(),
			SourceCode::matching( '/(sanitize_key|absint)\(\s*(wp_unslash\(\s*)?\$_POST\[/' )
		);
	}

	/**
	 * Nor through `Posted::text()` with a key or a number made of it by hand: `GraphicFormAnswer` read its ask, kit and
	 * deck so, beside `GraphicForm`'s `PostedField` (the 1.14.0 audit's FRT-101, D-3980). It covers the two forms the
	 * plugin used; another sanitizer around `Posted::text()` is not read.
	 */
	public function test_a_posted_key_or_number_is_not_made_from_posted_text_by_hand(): void {
		self::assertSame( array(), SourceCode::matching( '/(sanitize_key|absint)\(\s*Posted::text\(/' ) );
	}

	/**
	 * Nor compared as it was sent: `GraphicReviewActions` read its Paid back box as `'1' === $_POST['paid']` (the
	 * 1.14.0 whole read's SRV-60, D-3980).
	 */
	public function test_a_posted_value_is_not_compared_as_it_was_sent(): void {
		self::assertSame( array(), SourceCode::matching( '/===\s*\$_POST\[|\$_POST\[[^\]]*\]\s*===/' ) );
	}
}
