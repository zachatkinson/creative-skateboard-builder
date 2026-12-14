<?php
/**
 * The readme's changelog stays inside the length WordPress.org's readme parser keeps.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;

/**
 * D-2940: WordPress.org's readme parser keeps a changelog's first 5,000 words and Plugin Check warns past them
 * (`readme_parser_warnings_trimmed_section_changelog`), which fails `npm run plugin-check`. 1.10.0's lines took the
 * section from 4,897 words to 5,209, and only CI's Plugin Check said so, a push later. The section is held to 4,500
 * here, counted as the words between spaces, so a release's lines fail a unit test with room still left; the
 * releases that no longer fit are in CHANGELOG.md, which the zip carries.
 */
final class ReadmeChangelogLengthTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	/** The parser's limit is 5,000; the margin is a release's lines and the parser's own way of counting. */
	private const WORDS = 4500;

	public function test_the_changelog_section_is_inside_the_parsers_length_with_room_for_a_release(): void {
		$readme = (string) file_get_contents( self::ROOT . 'readme.txt' );
		self::assertSame( 1, preg_match( '/^== Changelog ==\s*$(.*?)(?=^== |\z)/ms', $readme, $section ), 'readme.txt has a == Changelog == section' );
		$words = preg_split( '/\s+/', trim( $section[1] ), -1, PREG_SPLIT_NO_EMPTY );
		self::assertIsArray( $words );
		self::assertLessThanOrEqual( self::WORDS, count( $words ), 'the words of == Changelog ==; move the oldest releases\' lines out, CHANGELOG.md keeps them' );
	}

	public function test_the_changelog_says_where_the_earlier_releases_are(): void {
		$readme = (string) file_get_contents( self::ROOT . 'readme.txt' );
		self::assertSame( 1, preg_match( '/^== Changelog ==\s*$(.*?)(?=^== |\z)/ms', $readme, $section ) );
		self::assertStringContainsString( 'CHANGELOG.md', (string) strrchr( rtrim( $section[1] ), "\n" ), 'the section\'s last line names the file that keeps the rest' );
	}
}
