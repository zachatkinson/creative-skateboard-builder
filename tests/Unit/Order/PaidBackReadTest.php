<?php
/**
 * A line's mark as paid back is read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's A-5 (D-3550): `Order\PaidBackLine` and `Adapter\WooPaidBackLines` each read the stored mark
 * with their own `get_meta()`, and the review box's view asked whether a line is owed twice a line.
 */
final class PaidBackReadTest extends TestCase {

	public function test_the_stored_mark_is_read_in_deck_line_keys_alone(): void {
		$read = array();
		foreach ( SourceCode::files() as $file ) {
			if ( str_contains( SourceCode::code( $file ), 'get_meta( DeckLineKeys::PAID_BACK' ) || str_contains( SourceCode::code( $file ), 'get_meta( self::PAID_BACK' ) ) {
				$read[] = $file;
			}
		}
		self::assertSame( array( 'src/Support/DeckLineKeys.php' ), $read );
	}

	public function test_the_box_asks_whether_a_line_is_owed_once(): void {
		self::assertSame( 1, substr_count( SourceCode::code( 'src/Order/GraphicReviewView.php' ), 'PaidBack::owed(' ) );
	}
}
