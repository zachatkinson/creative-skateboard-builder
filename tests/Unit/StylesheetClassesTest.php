<?php
/**
 * The plugin's stylesheets name only classes the plugin prints.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's FRONT-4 (D-1637): D-1139 took the bar's board out of `bar.php`, and the stylesheets kept
 * `:not(.cbuild-board--bar)` on every stage board. A `cbuild-` class the builder's stylesheets name is written in a
 * template, a PHP class or a script, or is one of the modifiers below, which the code builds from a constant.
 */
final class StylesheetClassesTest extends TestCase {

	/**
	 * Modifiers written as a constant, two hyphens and a value.
	 */
	private const BUILT = array(
		'cbuild-board__layer--deck'    => 'LayerKey: ThemeClasses::CLASS_LAYER and the slot',
		'cbuild-board__layer--grip'    => 'LayerKey: ThemeClasses::CLASS_LAYER and the slot',
		'cbuild-board__layer--graphic' => 'LayerKey: ThemeClasses::CLASS_LAYER and LayerKey::GRAPHIC (FRT-307)',
		'cbuild-card--sold-out'        => 'PartCard: ThemeClasses::CLASS_CARD and "sold-out" (FRT-407)',
		'cbuild-card--chosen'          => 'PartCard: ThemeClasses::CLASS_CARD and "chosen" (FRT-407)',
		'cbuild-review__item--wrong'   => 'ReviewRows: ThemeClasses::CLASS_REVIEW_ITEM and "wrong"',
	);

	public function test_each_class_the_stylesheets_name_is_printed(): void {
		$named = array();
		// From 1.9.0 the admin's and the shop pages' inline stylesheets too (COH-D-17, D-2361).
		foreach ( array_merge( SourceCode::files( 'assets/src/builder', array( 'scss' ) ), SourceCode::files( 'assets/src/inline', array( 'css' ) ) ) as $sheet ) {
			// A name Sass finishes from a variable (`.cbuild-3d__#{$row}`) is not one.
			preg_match_all( '/\.(cbuild-[a-z0-9_-]++)(?!#\{)/', SourceCode::code( $sheet ), $found );
			$named = array_merge( $named, $found[1] );
		}
		self::assertNotSame( array(), $named );
		$code = '';
		// Read by SourceCode, a PHP file's comments left out: a class a comment names is not printed (ALL-K5-3).
		foreach ( array( array( 'templates', array( 'php' ) ), array( 'src', array( 'php' ) ), array( 'assets/src', array( 'ts', 'tsx' ) ) ) as $where ) {
			foreach ( SourceCode::files( ...$where ) as $file ) {
				$code .= SourceCode::code( $file );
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
}
