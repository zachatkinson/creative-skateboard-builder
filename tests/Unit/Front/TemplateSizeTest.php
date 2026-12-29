<?php
/**
 * The builder's templates, each a piece small enough to read.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-502: `templates/builder/step.php` was 312 lines, three times the next, holding the who-for,
 * the width, the search, the chips, the filters and the cards, and no decision kept it whole (D-1085 makes size a
 * should-fix by default). The width question and the tools are pieces of their own; no builder template is over 200
 * lines. It covers the builder's templates; the admin's are not held to it.
 */
final class TemplateSizeTest extends TestCase {

	/**
	 * The most lines a builder template holds.
	 */
	private const int MOST = 200;

	public function test_no_builder_template_is_over_two_hundred_lines(): void {
		$over = array();
		foreach ( SourceCode::files( 'templates/builder' ) as $file ) {
			$lines = count( file( SourceCode::path( $file ) ) ?: array() );
			if ( $lines > self::MOST ) {
				$over[ $file ] = $lines;
			}
		}
		self::assertSame( array(), $over );
	}
}
