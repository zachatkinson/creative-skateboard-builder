<?php
/**
 * A note that something goes in a release is not left behind once that release is out.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's DOCS-4 and UPD-4 (D-2015): notes in `src/` said a member "goes in 1.8.0" or "1.8.0
 * removes it" while 1.8.0 kept it for 1.9.0. A note that names a release at or below the plugin's version, as one in
 * which something goes, is either done or wrong: the member is removed, or the note names the release it now waits
 * for. The plugin's code, templates and scripts are read; the history (the changelog, the decisions) is not.
 */
final class RemovalNotesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	/**
	 * A release named as the one in which something goes: "goes in 1.8.0", "go in 1.8.0", "1.8.0 removes it" or "1.8.0
	 * moves them"; or the release after which it goes: "goes once the previous release is 1.7.0", due in any release
	 * after 1.7.0 (the 1.8.0 release audit's COH-6), or "goes when the fixture moves to 1.7.0", the previous release's
	 * fixture, which is the same (the 1.9.0 release audit's ALL-C-2, with JS-4); or the release that narrows a type:
	 * "until 1.9.0 narrows it" (the 1.9.0 release audit's JS-4 and DOCS-12, D-2311).
	 */
	private const PATTERN = '/\bgo(?:es)?\s+in\s+(\d+\.\d+\.\d+)\b|\b(\d+\.\d+\.\d+)\s+(?:removes|moves)\s+(?:it|this|these|them)\b|\bgo(?:es)?\s+(?:once\s+the\s+previous\s+release\s+is|when\s+the\s+fixture\s+moves\s+to)\s+(\d+\.\d+\.\d+)\b|\buntil\s+(\d+\.\d+\.\d+)\s+narrows\b/i';

	/**
	 * The releases a text names as ones in which something goes, at or below the version.
	 *
	 * @param string $text    The text.
	 * @param string $version The plugin's version.
	 * @return list<string>
	 */
	private static function due( string $text, string $version ): array {
		// A note wrapped over a docblock's or a comment's lines reads as one line.
		$text = (string) preg_replace( '/\n\s*(?:\*|\/\/)\s*/', ' ', $text );
		preg_match_all( self::PATTERN, $text, $found, PREG_SET_ORDER );
		$due = array();
		foreach ( $found as $match ) {
			$after = (string) ( $match[3] ?? '' );
			if ( '' !== $after ) {
				if ( version_compare( $after, $version, '<' ) ) {
					$due[] = $after;
				}
				continue;
			}
			$release = (string) ( $match[4] ?? '' );
			if ( '' === $release ) {
				$release = '' !== $match[1] ? $match[1] : (string) ( $match[2] ?? '' );
			}
			if ( version_compare( $release, $version, '<=' ) ) {
				$due[] = $release;
			}
		}
		return $due;
	}

	/**
	 * @return array<string, array{string, string, list<string>}>
	 */
	public static function notes(): array {
		return array(
			'goes in this release'         => array( 'It goes in 1.8.0.', '1.8.0', array( '1.8.0' ) ),
			'go in an earlier release'     => array( 'They go in 1.7.0.', '1.8.0', array( '1.7.0' ) ),
			'removes it in this release'   => array( '1.6.0 can still run them (D-208). 1.8.0 removes it.', '1.8.0', array( '1.8.0' ) ),
			'removes these, wrapped'       => array( "(S1-17, D-1633), and 1.8.0\n\t *      removes these.", '1.8.0', array( '1.8.0' ) ),
			'moves them in this release'   => array( 'this class asks them; 1.8.0 moves them here.', '1.8.0', array( '1.8.0' ) ),
			'goes in, capitalised'         => array( '`Rows` holds it. Goes in 1.8.0.', '1.8.0', array( '1.8.0' ) ),
			'goes in the next release'     => array( 'It goes in 1.9.0 (D-1838).', '1.8.0', array() ),
			'removes it in a later release' => array( '1.9.0 removes it.', '1.8.0', array() ),
			'a release that drops columns' => array( '1.8.0 drops them, the contract half.', '1.8.0', array() ),
			'a past name'                  => array( '`Front\Words\` until 1.8.0 (D-2001).', '1.8.0', array() ),
			'goes after a release that is out' => array( "the class goes once the previous\n\t *      release is 1.7.0.", '1.8.0', array( '1.7.0' ) ),
			'goes after this release'      => array( 'It goes once the previous release is 1.8.0.', '1.8.0', array() ),
			'goes with a fixture out'      => array( "It goes when the fixture moves to 1.7.0\n\t *      (C-85).", '1.9.0', array( '1.7.0' ) ),
			'goes with the next fixture'   => array( 'It goes when the fixture moves to 1.9.0, in 1.10.0.', '1.9.0', array() ),
			'narrowed in this release'     => array( "1.6.0's count and null, as 1.7.0's template declared them, until\n\t// 1.9.0 narrows it: either says nothing.", '1.9.0', array( '1.9.0' ) ),
			'narrowed in a later release'  => array( 'until 1.10.0 narrows it.', '1.9.0', array() ),
		);
	}

	/**
	 * @param string       $text    The text.
	 * @param string       $version The plugin's version.
	 * @param list<string> $due     What is found due.
	 */
	#[DataProvider( 'notes' )]
	public function test_a_note_is_due_when_its_release_is_out( string $text, string $version, array $due ): void {
		self::assertSame( $due, self::due( $text, $version ) );
	}

	/**
	 * The 1.9.0 release audit's COH-D-11, with JS-4 (D-2311): the admin templates kept fallbacks for 1.6.0's and 1.7.0's
	 * screens ("a request that began on 1.7.0 sets no $pack", "1.6.0's SpecTablesScreen gives `read_on` alone") while
	 * the previous release, the only one whose code can include this release's templates (D-208), is 1.8.0. A template's
	 * note that keeps a fallback for a request begun on, or a class of, a release before the fixture's is due: the
	 * fallback goes with it.
	 */
	public function test_no_template_keeps_a_fallback_for_a_release_before_the_previous_one(): void {
		$reaches = json_decode( (string) file_get_contents( self::ROOT . 'tests/Fixtures/previous-release/reaches.json' ), true );
		self::assertIsArray( $reaches );
		self::assertIsString( $reaches['release'] );
		$stale = array();
		// The files by SourceCode (the 1.11.0 release audit's ALL-K4-11), each read whole: the notes are comments.
		foreach ( SourceCode::files( 'templates' ) as $file ) {
			$text = (string) preg_replace( '/\n\s*(?:\*|\/\/)\s*/', ' ', (string) file_get_contents( SourceCode::path( $file ) ) );
			// The 1.13.0 whole read's F7-2: also "unset by 1.9.0's caller", "1.9.0's page draws it", "a row 1.9.0 passes",
			// "1.9.0's template declared" and "a cache kept from 1.7.0".
			preg_match_all( "/\\b(?:began|begun) on (\\d+\\.\\d+\\.\\d+)\\b|\\b(\\d+\\.\\d+\\.\\d+)'s (?:[A-Z]\\w+|classes|caller|page|template|view|screen) (?:gives|passes|sets|drew|draws|declared)\\b|\\b(?:unset by|kept from|a row|where) (\\d+\\.\\d+\\.\\d+)\\b/", $text, $found, PREG_SET_ORDER );
			foreach ( $found as $match ) {
				$release = implode( '', array_slice( $match, 1 ) );
				if ( version_compare( $release, $reaches['release'], '<' ) ) {
					$stale[] = $file . ': ' . $release;
				}
			}
		}
		self::assertSame( array(), $stale, 'A template keeps a fallback for a release no update starts from: remove it with its note.' );
	}

	public function test_no_note_in_the_code_names_a_release_that_is_out_as_one_in_which_something_goes(): void {
		self::assertSame( 1, preg_match( "/define\\( 'CBUILD_VERSION', '([0-9.]+)' \\);/", (string) file_get_contents( self::ROOT . 'creative-skateboard-builder.php' ), $version ) );
		$files = array( 'creative-skateboard-builder.php', 'uninstall.php' );
		foreach ( array( 'src', 'templates', 'assets/src' ) as $folder ) {
			$files = array_merge( $files, SourceCode::files( $folder, array( 'php', 'ts', 'tsx', 'scss', 'css', 'json' ) ) );
		}
		self::assertGreaterThan( 500, count( $files ) );
		$stale = array();
		foreach ( $files as $path ) {
			foreach ( self::due( (string) file_get_contents( self::ROOT . $path ), $version[1] ) as $release ) {
				$stale[] = $path . ': ' . $release;
			}
		}
		self::assertSame( array(), $stale, 'A note names a release that is out as the one in which something goes: remove it, or name the release it now waits for.' );
	}
}
