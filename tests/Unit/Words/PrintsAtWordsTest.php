<?php
/**
 * What the review box says a line's graphic prints at.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\PrintsAtWords;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-D-7 (D-3409), after #348 (D-3256): what it prints at once approved, what it would print at
 * while it waits, and nothing once refused, as nothing prints. `order-graphic.php` chose the sentence itself.
 */
final class PrintsAtWordsTest extends TestCase {

	public function test_an_approved_graphic_prints_a_waiting_one_would_and_a_refused_one_says_nothing(): void {
		self::assertSame( 'Prints at 1,200 DPI at its placed size.', PrintsAtWords::of( true, true, 1200 ) );
		self::assertSame( 'Would print at 300 DPI at its placed size, once approved.', PrintsAtWords::of( false, false, 300 ) );
		self::assertSame( '', PrintsAtWords::of( false, true, 300 ), 'refused' );
	}

	// The 1.11.0 release audit's A-6 (D-3554): in the soft band staff are told the shopper confirmed it, after the
	// resolution, as the view words it, where the template added it itself (D-3293).
	public function test_a_soft_graphic_says_the_shopper_confirmed_it_after_its_resolution(): void {
		$confirmed = 'The shopper confirmed it may print a little soft, and wants it printed as it is.';
		self::assertSame( 'Would print at 199 DPI at its placed size, once approved. ' . $confirmed, PrintsAtWords::of( false, false, 199, true ) );
		self::assertSame( 'Prints at 126 DPI at its placed size. ' . $confirmed, PrintsAtWords::of( true, true, 126, true ) );
		self::assertSame( '', PrintsAtWords::of( false, true, 126, true ), 'refused: nothing prints' );
		self::assertSame( 'Prints at 300 DPI at its placed size.', PrintsAtWords::of( true, true, 300 ), 'sharp' );
	}

	// The after-fixes review's N-5 (D-3624): the template's fallback, for a line the previous release's view drew
	// without `prints` (D-1611), asked without the line's soft band, so it would word a soft graphic as a sharp one. Every
	// call passes the line's band.
	public function test_every_call_says_whether_the_line_prints_soft(): void {
		$calls = array();
		foreach ( array_merge( SourceCode::files(), SourceCode::files( 'templates' ) ) as $file ) {
			preg_match_all( '/PrintsAtWords::of\(((?:[^()]|\((?:[^()]|\([^()]*\))*\))*)\)/', SourceCode::code( $file ), $found );
			foreach ( $found[1] as $arguments ) {
				$calls[ $file ][] = str_contains( $arguments, 'soft' );
			}
		}
		self::assertSame(
			array(
				'src/Order/GraphicReviewView.php'   => array( true ),
				'templates/admin/order-graphic.php' => array( true ),
			),
			$calls
		);
	}

	public function test_the_box_template_words_none_of_it_itself(): void {
		self::assertStringNotContainsString( 'may print a little soft', SourceCode::code( 'templates/admin/order-graphic.php' ) );
	}
}
