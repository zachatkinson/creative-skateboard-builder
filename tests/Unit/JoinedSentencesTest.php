<?php
/**
 * No translated words are joined to others with a space in PHP.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's ADMIN-5 and ADMIN-6 (D-1635), after D-1293: a translated sentence joined to another, or a
 * translated phrase joined to a value, with a space written in PHP, leaves a translator no way to reorder them, and
 * puts a space where a language writes none. Two sentences go through `ListWords::sentences()`, and a phrase with a
 * value is one pattern with a placeholder.
 */
final class JoinedSentencesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	public function test_no_translation_is_joined_by_a_space_written_in_php(): void {
		$joined = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
				if ( ! str_ends_with( $name, '.php' ) ) {
					continue;
				}
				foreach ( (array) file( (string) $file ) as $number => $line ) {
					$line = (string) $line;
					// A space added before a translation, or after one; or a phrase printed, then a value printed after it.
					$before = 1 === preg_match( "/' ' \\. (?:__|_n|_x|sprintf)\\(/", $line );
					$after  = 1 === preg_match( "/(?:__|_n|_x)\\([^;]*\\) \\. ' '/", $line );
					$echoed = 1 === preg_match( '/_e\\( \'[^\']*\', \'creative-skateboard-builder\' \\); \\?>\\s*<\\?php echo/', $line );
					if ( $before || $after || $echoed ) {
						$joined[] = $name . ':' . ( $number + 1 );
					}
				}
			}
		}
		self::assertSame( array(), $joined );
	}
}
