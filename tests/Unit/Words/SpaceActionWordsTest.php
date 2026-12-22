<?php
/**
 * Site Health's action line for the disk's free space.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\SpaceActionWords;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's W5-9 (D-3913): the words give plain text and Site Health escapes it, as for the count's and
 * the editors' lines; 1.12.0's escaped line stays for the requests that began on it.
 */
final class SpaceActionWordsTest extends TestCase {

	public function test_the_line_is_plain_text_for_the_sink_to_escape(): void {
		self::assertSame( 'Free some space on the host, ask your host for more, or lower Free space to keep in WooCommerce > Settings > Builder, Shoppers\' own graphics.', SpaceActionWords::action() );
	}

	public function test_the_kept_line_is_the_same_words_escaped(): void {
		self::assertSame( esc_html( SpaceActionWords::action() ), SpaceWords::actions() );
	}
}
