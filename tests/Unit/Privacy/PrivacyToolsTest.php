<?php
/**
 * PrivacyTools: the plugin's tools on WordPress's lists.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Privacy\BoardForExport;
use CreativeBranding\SkateboardBuilder\Privacy\PrivacyTools;
use CreativeBranding\SkateboardBuilder\Service\BilledGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-507 and ADM-508. That WordPress lists each tool is the privacy tools' integration tests'.
 */
final class PrivacyToolsTest extends TestCase {

	public function test_a_tool_is_added_to_a_list_and_anything_else_is_left(): void {
		$callback = static fn(): array => array();
		self::assertSame(
			array(
				'theirs'       => array( 'x' ),
				'cbuild-tools' => array(
					'eraser_friendly_name' => 'Saved builds',
					'callback'             => $callback,
				),
			),
			PrivacyTools::added( array( 'theirs' => array( 'x' ) ), 'eraser', 'cbuild-tools', PrivacyTools::savedBuilds(), $callback )
		);
		self::assertSame( 'not a list', PrivacyTools::added( 'not a list', 'exporter', 'cbuild-tools', 'Saved builds', $callback ) );
	}

	public function test_the_saved_builds_tools_are_named_once_and_added_here(): void {
		self::assertSame( array( 'Privacy/PrivacyTools.php' ), SourceCode::holding( "__( 'Saved builds'" ) );
		self::assertSame( array( 'Privacy/PrivacyTools.php' ), SourceCode::holding( "__( 'Who ordered boards are for'" ) );
		self::assertSame( array( 'Privacy/PrivacyTools.php' ), SourceCode::holding( "_friendly_name'" ) );
	}

	// The 1.14.0 whole read's ADM-503: the board-for export and the graphics' each wrote WooCommerce's page of ten
	// orders, under the same words. The board-for export reads the graphics' page.
	public function test_the_exports_page_through_the_orders_by_one_size(): void {
		self::assertSame( array( 'Service/BilledGraphics.php' ), SourceCode::holding( 'PAGE = 10;' ) );
		self::assertSame( BilledGraphics::PAGE, BoardForExport::PAGE );
	}
}
