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

	/**
	 * The inline stylesheets, each by its name.
	 *
	 * @return array<string, string>
	 */
	private static function sheets(): array {
		$sheets = array();
		foreach ( glob( self::ROOT . 'assets/src/inline/*.css' ) ?: array() as $file ) {
			// Their comments say what they style, an ID among it.
			$sheets[ basename( $file ) ] = (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( $file ) );
		}
		self::assertNotSame( array(), $sheets );
		return $sheets;
	}

	/**
	 * COH-D-22 (the 1.9.0 release audit; D-2353): no selector of an inline stylesheet names an element by its ID, as
	 * `#cbuild-file` or `[id="cbuild-file"]`, which Stylelint's `selector-max-id` doesn't see (STANDARDS.md: CSS).
	 */
	public function test_no_inline_stylesheet_selects_by_an_id(): void {
		$found = array();
		foreach ( self::sheets() as $name => $css ) {
			// Each selector: what comes before a rule's brace, past the last brace or semicolon.
			preg_match_all( '~(?:^|[{};])\s*([^{};]+)\{~', $css, $selectors );
			foreach ( $selectors[1] as $selector ) {
				if ( 1 === preg_match( '/\[\s*id\s*[|^$*~]?=|#[a-z_-]/i', $selector ) ) {
					$found[] = $name . ': ' . trim( $selector );
				}
			}
		}
		self::assertSame( array(), $found );
	}

	/**
	 * COH-D-26 (the 1.9.0 release audit; D-2353): the inline stylesheets are printed as they are, with no right-to-left
	 * copy made by rtlcss, so each keeps to logical properties: a margin or padding shorthand of four values has the
	 * same left as right, and no property names a side.
	 */
	public function test_no_inline_stylesheet_sets_a_side_by_its_physical_name(): void {
		$found = array();
		foreach ( self::sheets() as $name => $css ) {
			if ( preg_match_all( '~(?<![-\w])(?:margin|padding|border|inset)-(?:left|right)\b|(?<![-\w])(?:left|right)\s*:|(?:float|text-align|clear)\s*:\s*(?:left|right)\b~', $css, $sides ) ) {
				foreach ( $sides[0] as $side ) {
					$found[] = $name . ': ' . $side;
				}
			}
			preg_match_all( '~(?<![-\w])(margin|padding)[ \t]*:[ \t]*([^;\s]+)[ \t]+([^;\s]+)[ \t]+([^;\s]+)[ \t]+([^;\s]+)[ \t]*;~', $css, $shorthands, PREG_SET_ORDER );
			foreach ( $shorthands as $shorthand ) {
				if ( $shorthand[3] !== $shorthand[5] ) {
					$found[] = $name . ': ' . $shorthand[0];
				}
			}
		}
		self::assertSame( array(), $found );
	}
}
