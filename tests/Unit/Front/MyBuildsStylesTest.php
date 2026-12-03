<?php
/**
 * My builds' styles, in a stylesheet under Stylelint.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Support\Inline;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-87 (S6-28): My builds' list and compare rules were a PHP string on the account hooks, outside
 * Stylelint. They are a stylesheet in assets/src/inline/, which the build writes as one line, printed as before.
 */
final class MyBuildsStylesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_no_front_class_writes_its_styles_in_php(): void {
		$written = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src/Front', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 1 === preg_match( '/const (?:string )?STYLES\b/', (string) file_get_contents( (string) $file ) ) ) {
				$written[] = basename( (string) $file );
			}
		}
		self::assertSame( array(), $written );
	}

	public function test_my_builds_sheet_holds_the_list_and_the_compare(): void {
		$sheet = self::ROOT . 'assets/src/inline/' . Inline::MY_BUILDS_STYLES;
		self::assertFileExists( $sheet );
		$css = (string) file_get_contents( $sheet );
		foreach ( array( '.cbuild-my-builds__frame {', '.cbuild-my-builds__pick {', '.cbuild-compare__table caption {', '.cbuild-compare__lowest {' ) as $rule ) {
			self::assertStringContainsString( $rule, $css );
		}
	}
}
