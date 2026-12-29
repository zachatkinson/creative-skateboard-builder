<?php
/**
 * CardNames: the panel's server-drawn cards are titled once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\CardNames;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-313. That the page with no script shows them is the part panel's integration tests'.
 */
final class CardNamesTest extends TestCase {

	public function test_the_cards_titles(): void {
		self::assertSame( array( 'Picture', 'Wheel pack' ), array( CardNames::picture(), CardNames::pack() ) );
	}

	public function test_the_template_writes_none_of_the_descriptions_titles(): void {
		// The panel and its cards' partials (FRT-518).
		$template = implode( "\n", array_map( SourceCode::code( ... ), array( 'templates/admin/part-specs.php', 'templates/admin/part-layer.php', 'templates/admin/part-pack.php' ) ) );
		foreach ( array( "'Picture'", "'Wheel pack'", "'Layer image'" ) as $title ) {
			self::assertStringNotContainsString( $title, $template );
		}
	}
}
