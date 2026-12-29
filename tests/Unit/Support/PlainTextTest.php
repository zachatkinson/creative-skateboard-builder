<?php
/**
 * Names WordPress and WooCommerce write as markup, made plain in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\PlainText;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 audit's ALL-E10 (D-2984) made `PlainText` the home; the 1.14.0 whole read's SRV-13 found a term's name,
 * an attribute's label and a place's name still decoded beside it, without HTML5's entities or the tags stripped.
 */
final class PlainTextTest extends TestCase {

	public function test_tags_stripped_and_html5_entities_written_out(): void {
		self::assertSame( "Côte d'Ivoire", PlainText::of( '<span>C&ocirc;te d&apos;Ivoire</span>' ) );
	}

	public function test_no_name_or_label_is_decoded_beside_it(): void {
		self::assertSame( array(), SourceCode::matching( '/html_entity_decode\(\s*(\$term->name|is_string\(\s*\$named|Cast::str\(\s*\$name\s*\))/' ) );
	}
}
