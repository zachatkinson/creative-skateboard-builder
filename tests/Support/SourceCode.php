<?php
/**
 * The plugin's source, read as code alone, for the tests that hold a rule over every file.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * Each PHP file under `src/` whose code, its comments left out, matches a pattern: a comment may name what the code
 * may not hold. One reader for the tests that asked it in their own loops (OneCartReadTest, StaticStateTest).
 */
final class SourceCode {

	private const SRC = __DIR__ . '/../../src/';

	/**
	 * A file's code without its comments.
	 *
	 * @param string $path The file.
	 */
	public static function of( string $path ): string {
		$code = '';
		foreach ( \PhpToken::tokenize( (string) file_get_contents( $path ) ) as $token ) {
			$code .= $token->is( array( T_COMMENT, T_DOC_COMMENT ) ) ? '' : $token->text;
		}
		return $code;
	}

	/**
	 * The files under `src/` whose code matches, by their paths from `src/`, sorted.
	 *
	 * @param string $pattern A regular expression.
	 * @return list<string>
	 */
	public static function matching( string $pattern ): array {
		$found = array();
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::SRC, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() && 1 === preg_match( $pattern, self::of( $file->getPathname() ) ) ) {
				$found[] = substr( $file->getPathname(), strlen( self::SRC ) );
			}
		}
		sort( $found );
		return $found;
	}
}
