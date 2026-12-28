<?php
/**
 * PrivacyTools: the plugin's tools on WordPress's lists.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Privacy\PrivacyTools;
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
		// Lane A's BoardFor* files are left for its own wave.
		$added = array_values( array_filter( SourceCode::holding( "_friendly_name'" ), static fn( string $file ): bool => ! str_contains( $file, 'BoardFor' ) ) );
		self::assertSame( array( 'Privacy/PrivacyTools.php' ), $added );
	}
}
