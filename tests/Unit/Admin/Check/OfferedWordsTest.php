<?php
/**
 * What the Catalogue check says after parts are offered in the builder again.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\OfferedWords;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S6-18: the sentence was made in `templates/admin/check.php`, and the Build box's list of problems
 * in `templates/admin/order-build.php`. Each is made by the code that draws the page, and the templates print it.
 */
final class OfferedWordsTest extends TestCase {

	public function test_the_sentence_says_how_many_were_offered_and_how_many_wait(): void {
		self::assertSame( '', OfferedWords::said( null, 0, 100 ), 'nothing offered in this request' );
		self::assertSame( 'None of the parts picked was kept out, so nothing changed.', OfferedWords::said( 0, 0, 100 ) );
		self::assertSame( '1 part is offered in the builder again.', OfferedWords::said( 1, 0, 100 ) );
		self::assertSame( '100 parts are offered in the builder again. 3 more parts picked were left for the next press: one press offers 100 at most.', OfferedWords::said( 100, 3, 100 ) );
		self::assertSame( '100 parts are offered in the builder again. 1 more part picked was left for the next press: one press offers 100 at most.', OfferedWords::said( 100, 1, 100 ) );
	}

	public function test_the_templates_print_what_they_are_given(): void {
		$check = (string) file_get_contents( __DIR__ . '/../../../../templates/admin/check.php' );
		self::assertStringNotContainsString( 'offered in the builder again.', $check );
		$order = (string) file_get_contents( __DIR__ . '/../../../../templates/admin/order-build.php' );
		self::assertStringNotContainsString( 'array_merge(', $order );
	}
}
