<?php
/**
 * No class keeps state in a static property.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * docs/STANDARDS.md, PHP: "no static state outside the bootstrap and the container". The 1.10.0 audit's COH-P P-11
 * found what a request had read of the graphics' records kept in static properties of `Adapter\GraphicPosts`, shared by
 * the store and the folder, and the folder's listing for a batch in one of its own (D-3020): a value the next test, or
 * the next job of a queue's run, met as the last one left it.
 */
final class StaticStateTest extends TestCase {

	private const SRC = __DIR__ . '/../../src/';

	/**
	 * The files that may: the bootstrap, which holds whether it booted and the container, and the title's guard for
	 * 1.6.0's static callers, which 1.9.0's container still lists and which goes in 1.11.0 (D-1799, D-2584).
	 */
	private const MAY = array( 'Front/PageTitle.php', 'Plugin.php' );

	public function test_no_class_but_the_bootstrap_keeps_a_static_property(): void {
		$found = array();
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::SRC, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() ) {
				continue;
			}
			// Code alone: a comment may name one.
			$code = '';
			foreach ( \PhpToken::tokenize( (string) file_get_contents( $file->getPathname() ) ) as $token ) {
				$code .= $token->is( array( T_COMMENT, T_DOC_COMMENT ) ) ? '' : $token->text;
			}
			// A property declared static, with or without its type, and a static variable of a function.
			if ( 1 === preg_match( '/\bstatic\s+(?:\??[\w\\\\|]+\s+)?\$\w+\s*(?:=|;)/', $code ) ) {
				$found[] = substr( $file->getPathname(), strlen( self::SRC ) );
			}
		}
		sort( $found );
		self::assertSame( self::MAY, $found );
	}
}
