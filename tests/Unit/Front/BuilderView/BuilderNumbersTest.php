<?php
/**
 * The numbers in the builder's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChipsView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShowMore;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use PHPUnit\Framework\TestCase;

/**
 * I18N-3 (the 1.12.0 release audit, D-3742): the store writes the state route's words with `textContent`, so a French
 * shelf of 1 200 parts must carry the no-break space, not WordPress's `&nbsp;` entity.
 */
final class BuilderNumbersTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_thousands'] );
	}

	public function test_how_many_are_shown_of_how_many_match_has_no_entity(): void {
		self::assertSame( "1\u{A0}200 of 1\u{A0}200 parts shown", ShowMore::more( array( 'matching' => 1200 ), 1200 )['count'] );
		$link = new BuildLink( array(), null, SlotKey::WHEELS );
		self::assertSame( "Showing 24 of 1\u{A0}200", ShowMore::page( array( 'matching' => 1200, 'more' => 1176 ), 24, $link )['count'] );
	}

	public function test_a_chips_count_has_no_entity(): void {
		$shelf  = array( 'chips' => array( array( 'name' => 'brand', 'label' => 'Brand', 'chips' => array( array( 'value' => 'venture', 'label' => 'Venture', 'count' => 1200, 'selected' => false ) ) ) ) );
		$inputs = ChipsView::chips( $shelf, 'trucks' )[0]['inputs'];
		self::assertSame( array( "1\u{A0}200" ), array_column( $inputs, 'count' ) );
		self::assertSame( array( "Venture, 1\u{A0}200 parts" ), array_column( $inputs, 'said' ) );
	}

	public function test_no_builder_word_asks_wordpress_for_a_number_directly(): void {
		foreach ( (array) glob( __DIR__ . '/../../../../src/Front/BuilderView/*.php' ) as $file ) {
			self::assertStringNotContainsString( 'number_format_i18n(', (string) file_get_contents( (string) $file ), basename( (string) $file ) );
		}
	}
}
