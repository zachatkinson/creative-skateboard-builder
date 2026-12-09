<?php
/**
 * Where the 3D view may open, each place on the switch that offers it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\PlaceButtons;
use PHPUnit\Framework\TestCase;

/**
 * #260 (D-2173): each place is offered while its button is on. From 1.10.0 the close up is a list whose On is `1` or
 * the shop's default (D-2543); a caller that names no values, as 1.9.0's does, gets 1.9.0's `true`.
 */
final class PlaceButtonsTest extends TestCase {

	public function test_the_close_up_is_offered_on_the_values_given_and_on_true_where_none_are(): void {
		self::assertSame( array( 'true' ), PlaceButtons::when()['graphic']['view_graphic'] ?? null, 'as 1.9.0 calls it' );
		self::assertSame( array( '1', 'shop' ), PlaceButtons::when( array( '1', 'shop' ) )['graphic']['view_graphic'] ?? null );
		self::assertSame( array( 'true' ), PlaceButtons::when( array( '1' ) )['top']['view_top'] ?? null, 'Top is a box still' );
	}
}
