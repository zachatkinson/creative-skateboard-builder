<?php
/**
 * The plugin's source, read as code alone, for the tests that hold a rule over every file.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One reader for the tests that hold a rule over every file of a folder, where each walked the folder in a loop of its
 * own with edges of its own: raw text in some, tokens in others, four folders deep in one (the 1.11.0 release audit's
 * ALL-K5-3). A PHP file is read as its code, its comments left out, so a comment may name what the code may not hold;
 * any other file as it is.
 */
final class SourceCode {

	private const ROOT = __DIR__ . '/../../';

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
	 * A file of the plugin, by its path from the plugin's root, as code: a PHP file without its comments, any other as
	 * it is.
	 *
	 * @param string $file The path from the root, such as `src/Front/Builder.php`.
	 */
	public static function code( string $file ): string {
		return str_ends_with( $file, '.php' ) ? self::of( self::path( $file ) ) : (string) file_get_contents( self::path( $file ) );
	}

	/**
	 * A file's path on disk, from its path from the plugin's root.
	 *
	 * @param string $file The path from the root.
	 */
	public static function path( string $file ): string {
		return self::ROOT . $file;
	}

	/**
	 * Every file under a folder, at any depth, with one of the extensions, by its path from the plugin's root, sorted.
	 *
	 * @param string       $folder     The folder, from the root.
	 * @param list<string> $extensions The extensions, without their dots.
	 * @return list<string>
	 */
	public static function files( string $folder = 'src', array $extensions = array( 'php' ) ): array {
		$found = array();
		if ( ! is_dir( self::ROOT . $folder ) ) {
			return $found;
		}
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( $file instanceof \SplFileInfo && $file->isFile() && in_array( $file->getExtension(), $extensions, true ) ) {
				$found[] = substr( $file->getPathname(), strlen( self::ROOT ) );
			}
		}
		sort( $found );
		return $found;
	}

	/**
	 * The PHP files under `src/` whose code matches, by their paths from `src/`, sorted.
	 *
	 * @param string $pattern A regular expression.
	 * @return list<string>
	 */
	public static function matching( string $pattern ): array {
		return self::fromSrc( array_filter( self::files(), static fn( string $file ): bool => 1 === preg_match( $pattern, self::code( $file ) ) ) );
	}

	/**
	 * The PHP files under `src/` whose code holds a text, by their paths from `src/`, sorted.
	 *
	 * @param string $literal The text.
	 * @return list<string>
	 */
	public static function holding( string $literal ): array {
		return self::fromSrc( array_filter( self::files(), static fn( string $file ): bool => str_contains( self::code( $file ), $literal ) ) );
	}

	/**
	 * Paths from the root as paths from `src/`.
	 *
	 * @param array<int, string> $files The paths from the root.
	 * @return list<string>
	 */
	private static function fromSrc( array $files ): array {
		return array_values( array_map( static fn( string $file ): string => substr( $file, strlen( 'src/' ) ), $files ) );
	}

	/**
	 * The sentences a file of the plugin gives through `__()`, `_e()`, `esc_html__()` and the like, as written.
	 *
	 * @param string $file The path from the root.
	 * @return list<string>
	 */
	public static function sentences( string $file ): array {
		preg_match_all( "/\\b(?:__|_e|_n|_x|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", (string) file_get_contents( self::path( $file ) ), $said );
		return $said[1];
	}
}
