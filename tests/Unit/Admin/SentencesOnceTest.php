<?php
/**
 * The admin's classes write each sentence once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-11 (D-3565): a field's note on the page with no script and its help in the admin kit
 * wrote the same sentence twice in one class (the assembly fee and returns notice, the motion field, the width guide's
 * last row, the clearance's low limit), as did the two whole-number problems. Lane Q's sweep found four more written in
 * two files: the check's result and its parts with no layer image (the CLI, Site Health and the check's template), a
 * dry run's changed parts (the CLI and the import's template), and a size too long (the spec writer's and the charts'
 * problems). A sentence the admin, the CLI or Site Health says in two places is written once and read in both.
 */
final class SentencesOnceTest extends TestCase {

	public function test_the_admin_writes_each_sentence_once(): void {
		$files = array();
		foreach ( array( 'src/Admin', 'src/Health', 'src/Cli', 'templates/admin' ) as $folder ) {
			$files = array_merge( $files, SourceCode::files( $folder ) );
		}
		$homes = array();
		foreach ( $files as $file ) {
			preg_match_all( "/\\b(?:__|_x|_n|esc_html__|esc_attr__|esc_html_x|esc_attr_x)\\(\\s*'((?:[^'\\\\]|\\\\.)+\\.)'/", SourceCode::code( $file ), $found );
			foreach ( $found[1] as $sentence ) {
				$homes[ $sentence ][] = $file;
			}
		}
		$twice = array();
		foreach ( $homes as $sentence => $in ) {
			if ( count( $in ) > 1 ) {
				$twice[] = implode( ', ', array_unique( $in ) ) . ': ' . $sentence;
			}
		}
		self::assertSame( array(), $twice );
	}
}
