<?php
/**
 * The templates' labels, each named on the line it opens.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * M22's landing of m22-i18n spread the import's `<label for="cbuild-file">` over lines, its text after a newline and
 * tabs. A screen reader trims it, but the label's own text then begins with that whitespace, and the browser tests'
 * `getByLabel( /^CSV file/ )` found no field: CI run 50476095633 failed admin-tables.spec.ts:149 and :552 and
 * import.spec.ts:91 on every engine. A label that names a control by `for` holds its words on the line it opens; one
 * that wraps its control (`<label class="…">` around an input) may run over lines.
 */
final class LabelTextTest extends TestCase {

	public function test_a_label_that_names_its_control_by_for_holds_its_words_on_the_line_it_opens(): void {
		$spread = array();
		foreach ( SourceCode::files( 'templates' ) as $file ) {
			foreach ( (array) file( SourceCode::path( $file ) ) as $at => $line ) {
				if ( 1 === preg_match( '/<label\b[^>]*\sfor="[^"]*"[^>]*>\s*$/', (string) $line ) ) {
					$spread[] = $file . ':' . ( $at + 1 );
				}
			}
		}
		self::assertSame( array(), $spread, 'A `<label for>` writes its words on the line it opens: built above it into a variable, as check.php does, not spread over lines.' );
	}
}
