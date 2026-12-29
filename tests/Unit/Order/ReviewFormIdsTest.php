<?php
/**
 * The IDs of an order graphic's line and its decisions' forms, made once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\ReviewFormIds;
use CreativeBranding\SkateboardBuilder\Order\ReviewForms;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-508: the review box built each decision form's ID from the line's, and the forms' template
 * wrote it out again, two templates that had to agree. `ReviewFormIds` makes both, and neither template writes them.
 */
final class ReviewFormIdsTest extends TestCase {

	public function test_a_line_s_and_its_decisions_ids(): void {
		self::assertSame( 'cbuild-review-graphic-12', ReviewFormIds::line( 12 ) );
		self::assertSame( 'cbuild-review-graphic-12-' . ReviewForms::APPROVE, ReviewFormIds::form( 12, ReviewForms::APPROVE ) );
	}

	public function test_the_templates_make_no_id_of_their_own(): void {
		foreach ( array( 'templates/admin/order-graphic.php', 'templates/admin/order-graphic-forms.php' ) as $template ) {
			$code = SourceCode::code( $template );
			self::assertStringNotContainsString( "'cbuild-review-graphic-'", $code, $template );
			self::assertStringNotContainsString( "\$cbuild_id . '-' . ReviewForms::", $code, $template );
			self::assertStringContainsString( 'ReviewFormIds::form(', $code, $template );
		}
	}
}
