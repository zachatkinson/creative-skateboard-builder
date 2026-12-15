<?php
/**
 * Which decisions the review box offers on a graphic's line.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\ReviewForms;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-D-3 (D-3410): `order-graphic-forms.php` picked a line's forms from `decided`, `printable` and
 * `owed`, and `order-graphic.php` showed its buttons from the same three tests written again. A button whose `form`
 * names no form submits nothing, so both read one list.
 */
final class ReviewFormsTest extends TestCase {

	public function test_each_state_offers_its_decisions(): void {
		self::assertSame( array( 'approve', 'refuse' ), ReviewForms::of( false, false, false ), 'waiting' );
		self::assertSame( array( 'again' ), ReviewForms::of( true, true, false ), 'approved' );
		self::assertSame( array(), ReviewForms::of( true, false, false ), 'refused and refunded' );
		self::assertSame( array( 'paid_back' ), ReviewForms::of( true, false, true ), 'refused and owed by hand' );
	}

	public function test_both_templates_read_the_lines_list(): void {
		$root = dirname( __DIR__, 3 ) . '/templates/admin/';
		self::assertStringContainsString( "\$cbuild_line['forms']", (string) file_get_contents( $root . 'order-graphic-forms.php' ) );
		$box = (string) file_get_contents( $root . 'order-graphic.php' );
		foreach ( array( 'approve', 'again' ) as $form ) {
			self::assertStringContainsString( "in_array( '" . $form . "', \$cbuild_forms, true )", $box, $form );
		}
		// The mark's name has one home from the 1.11.0 release audit's A-8 (D-3548), which the template reads.
		self::assertStringContainsString( 'in_array( \\CreativeBranding\\SkateboardBuilder\\Order\\ReviewForms::PAID_BACK, $cbuild_forms, true )', $box, 'paid_back' );
		self::assertStringNotContainsString( "! \$cbuild_line['decided'] ) :", $box );
	}
}
