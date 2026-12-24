<?php
/**
 * The stage's height, written once in the builder's styles.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-807 and FRT-808: the stage's height, `var(--cbuild-stage-height, 34svh)` (D-284), was written
 * five times in three partials, and the scroll padding must follow the stage's fallback; and W3's difference, 12rem
 * less the larger of that height and how much wider than tall the screen is (D-4108), twice in one rule, once for
 * where the stage sticks and once for its least height. Each is a Sass variable, written once. Static: it reads the
 * partials, not the built sheet, which is the same.
 */
final class StageStylesTest extends TestCase {

	public function test_the_stage_s_height_and_w3_s_difference_are_each_written_once(): void {
		$styles = '';
		foreach ( SourceCode::files( 'assets/src/builder/style', array( 'scss' ) ) as $file ) {
			$styles .= SourceCode::code( $file );
		}
		self::assertSame( 1, substr_count( $styles, '34svh' ), 'the stage\'s height' );
		self::assertSame( 1, substr_count( SourceCode::code( 'assets/src/builder/style/_frame.scss' ), '12rem - max(' ), 'W3\'s difference' );
	}
}
