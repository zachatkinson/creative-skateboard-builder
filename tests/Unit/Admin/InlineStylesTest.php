<?php
/**
 * The admin's styles, in stylesheets under Stylelint and printed inline through one helper.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\InlineStyles;
use PHPUnit\Framework\TestCase;

/**
 * L2-29 (S3-23, S6-28): no admin class writes CSS in a PHP string; each screen's rules are a stylesheet in
 * assets/src/inline/, which Stylelint reads and the build writes as one line. C-62: one helper registers, adds and
 * enqueues them, and the scrolling table's rule is written once.
 */
final class InlineStylesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_no_admin_class_writes_its_styles_in_php(): void {
		$written = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src/Admin', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
			$code = (string) file_get_contents( (string) $file );
			if ( 'src/Admin/InlineStyles.php' !== $name && str_contains( $code, 'wp_add_inline_style(' ) ) {
				$written[] = $name . ' adds its own';
			}
			// PartSpecsLayout keeps its constants for the previous release's panel, which reads them in the update's request.
			if ( 'src/Admin/PartSpecsLayout.php' !== $name && 1 === preg_match( '/const (?:string )?STYLES\b/', $code ) ) {
				$written[] = $name . ' holds STYLES';
			}
		}
		self::assertSame( array(), $written );
	}

	public function test_each_stylesheet_named_is_one_stylelint_reads_and_the_scroll_rule_is_written_once(): void {
		$sheets = ( new \ReflectionClass( InlineStyles::class ) )->getConstants();
		self::assertNotSame( array(), $sheets );
		$scroll = array();
		foreach ( $sheets as $sheet ) {
			self::assertIsString( $sheet );
			self::assertFileExists( self::ROOT . 'assets/src/inline/' . $sheet );
			if ( str_contains( (string) file_get_contents( self::ROOT . 'assets/src/inline/' . $sheet ), '.cbuild-scroll {' ) ) {
				$scroll[] = $sheet;
			}
		}
		self::assertSame( array( InlineStyles::SCROLL ), $scroll );
	}
}
