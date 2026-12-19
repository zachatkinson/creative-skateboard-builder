<?php
/**
 * No class keeps state in a static property.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * docs/STANDARDS.md, PHP: "no static state outside the bootstrap and the container". The 1.10.0 audit's COH-P P-11
 * found what a request had read of the graphics' records kept in static properties of `Adapter\GraphicPosts`, shared by
 * the store and the folder, and the folder's listing for a batch in one of its own (D-3020): a value the next test, or
 * the next job of a queue's run, met as the last one left it.
 */
final class StaticStateTest extends TestCase {

	/**
	 * The files that may: the bootstrap, which holds whether it booted and the container, and the title's guard for
	 * 1.6.0's static callers, which 1.11.0's container still lists and which goes in 1.13.0 (D-1799, D-3686).
	 */
	private const MAY = array( 'Front/PageTitle.php', 'Plugin.php' );

	public function test_no_class_but_the_bootstrap_keeps_a_static_property(): void {
		// A property declared static, with or without its type, and a static variable of a function.
		self::assertSame( self::MAY, SourceCode::matching( '/\bstatic\s+(?:\??[\w\\\\|]+\s+)?\$\w+\s*(?:=|;)/' ) );
	}
}
