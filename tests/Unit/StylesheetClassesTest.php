<?php
/**
 * The plugin's stylesheets name only classes the plugin prints.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's FRONT-4 (D-1637): D-1139 took the bar's board out of `bar.php`, and the stylesheets kept
 * `:not(.cbuild-board--bar)` on every stage board. A `cbuild-` class the builder's stylesheets name is written in a
 * template, a PHP class or a script, or is one of the modifiers below, which the code builds from a constant.
 */
final class StylesheetClassesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	/**
	 * Modifiers written as a constant, two hyphens and a value.
	 */
	private const BUILT = array(
		'cbuild-board__layer--deck'  => 'BoardPicture: ThemeClasses::CLASS_LAYER and the slot',
		'cbuild-board__layer--grip'  => 'BoardPicture: ThemeClasses::CLASS_LAYER and the slot',
		'cbuild-review__item--wrong' => 'ReviewRows: ThemeClasses::CLASS_REVIEW_ITEM and "wrong"',
	);

	public function test_each_class_the_stylesheets_name_is_printed(): void {
		$named = array();
		// From 1.9.0 the admin's and the shop pages' inline stylesheets too (COH-D-17, D-2361).
		foreach ( array_merge( self::files( 'assets/src/builder', '.scss' ), self::files( 'assets/src/inline', '.css' ) ) as $sheet ) {
			// A name Sass finishes from a variable (`.cbuild-3d__#{$row}`) is not one.
			preg_match_all( '/\.(cbuild-[a-z0-9_-]++)(?!#\{)/', (string) file_get_contents( $sheet ), $found );
			$named = array_merge( $named, $found[1] );
		}
		self::assertNotSame( array(), $named );
		$code = '';
		foreach ( array( array( 'templates', '.php' ), array( 'src', '.php' ), array( 'assets/src', '.ts' ), array( 'assets/src', '.tsx' ) ) as $where ) {
			foreach ( self::files( ...$where ) as $file ) {
				$code .= (string) file_get_contents( $file );
			}
		}
		// The Interactivity API's class directive names the class after two hyphens: data-wp-class--cbuild-bar--started.
		$code      = str_replace( 'data-wp-class--', 'data-wp-class ', $code );
		$unprinted = array();
		foreach ( array_unique( $named ) as $class ) {
			if ( ! isset( self::BUILT[ $class ] ) && 1 !== preg_match( '/(?<![a-z0-9_-])' . preg_quote( $class, '/' ) . '(?![a-z0-9_-])/', $code ) ) {
				$unprinted[] = $class;
			}
		}
		self::assertSame( array(), $unprinted );
	}

	/**
	 * The files under a folder with an ending.
	 *
	 * @return list<string>
	 */
	private static function files( string $folder, string $ending ): array {
		$files = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( str_ends_with( (string) $file, $ending ) ) {
				$files[] = (string) $file;
			}
		}
		return $files;
	}
}
