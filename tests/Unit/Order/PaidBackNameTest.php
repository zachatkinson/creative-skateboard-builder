<?php
/**
 * The mark's decision is named in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\ReviewForms;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's A-8 (D-3548): `'paid_back'`, the mark's form, button value and notice code, was written in
 * five places across the review box, its actions, its forms and its template. `ReviewForms::PAID_BACK` is its one home.
 */
final class PaidBackNameTest extends TestCase {

	public function test_the_marks_name_is_written_in_review_forms_alone(): void {
		$written = array();
		foreach ( array_merge( SourceCode::files(), SourceCode::files( 'templates' ) ) as $file ) {
			if ( str_contains( SourceCode::code( $file ), "'" . ReviewForms::PAID_BACK . "'" ) ) {
				$written[] = $file;
			}
		}
		self::assertSame( array( 'src/Order/ReviewForms.php' ), $written );
	}
}
