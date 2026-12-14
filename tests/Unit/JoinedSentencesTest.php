<?php
/**
 * No translated words are joined to others with a space in PHP.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's ADMIN-5 and ADMIN-6 (D-1635), after D-1293: a translated sentence joined to another, or a
 * translated phrase joined to a value, with a space written in PHP, leaves a translator no way to reorder them, and
 * puts a space where a language writes none. Two sentences go through `ListWords::sentences()`, and a phrase with a
 * value is one pattern with a placeholder.
 */
final class JoinedSentencesTest extends TestCase {

	public function test_no_translation_is_joined_by_a_space_written_in_php(): void {
		$joined = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			// The files by SourceCode (the 1.11.0 release audit's ALL-K4-11), each read by its lines to name them.
			foreach ( SourceCode::files( $folder ) as $name ) {
				foreach ( (array) file( SourceCode::path( $name ) ) as $number => $line ) {
					$line = (string) $line;
					// A space added before a translation, or after one; or a phrase printed, then a value printed after it.
					$before = 1 === preg_match( "/' ' \\. (?:__|_n|_x|sprintf)\\(/", $line );
					$after  = 1 === preg_match( "/(?:__|_n|_x)\\([^;]*\\) \\. ' '/", $line );
					$echoed = 1 === preg_match( '/_e\\( \'[^\']*\', \'creative-skateboard-builder\' \\); \\?>\\s*<\\?php echo/', $line );
					// A list joined by a space (the 1.7.0 audit's UX-2, D-1794): only a class list, a data attribute's tokens
					// or SQL may be, and the domain's search words, which are no sentence; from 1.9.0 an `aria-describedby` list of
					// IDs, which Admin\Described puts together (D-2363).
					$listed = 1 === preg_match( "/implode\\( ' ',/", $line ) && 0 === preg_match( '/class|data-cbuild-|\\$wpdb|aria-describedby/i', $name . ' ' . $line ) && ! str_starts_with( $name, 'src/Domain/' );
					// A space echoed on its own between two printed translations (UX-3).
					$spaced = 1 === preg_match( "/^\\s*echo ' ';\\s*$/", $line );
					// A space written beside a sentence a Words class gives (the 1.11.0 audit's ALL-D-2, D-3402).
					$worded = 1 === preg_match( "/' ' \\. \\\\?[A-Za-z]+Words::|Words::\\w+\\([^;]*\\) \\. ' '/", $line );
					if ( $before || $after || $echoed || $listed || $spaced || $worded ) {
						$joined[] = $name . ':' . ( $number + 1 );
					}
				}
				// A list joined by a space whose separator stands on the line after `implode(` (the audit's ALL-F-8, D-3402).
				$text = (string) file_get_contents( SourceCode::path( $name ) );
				preg_match_all( "/implode\\(\\s*\\n\\s*' ',/", str_starts_with( $name, 'src/Domain/' ) ? '' : $text, $found, PREG_OFFSET_CAPTURE );
				foreach ( $found[0] as $at ) {
					$joined[] = $name . ':' . ( substr_count( substr( $text, 0, $at[1] ), "\n" ) + 1 );
				}
			}
		}
		self::assertSame( array(), $joined );
	}
}
