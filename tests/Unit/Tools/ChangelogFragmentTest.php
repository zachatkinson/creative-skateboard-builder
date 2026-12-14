<?php
/**
 * A changelog fragment is text: no control byte gets into the release's entry.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 3 ) . '/tools/changelog.php';

/**
 * `composer changelog:check` (D-464). A fragment written through a shell's `printf` lost `\U` to a NUL byte, and the
 * check read it as text, so the assembled CHANGELOG.md would have been a binary file to every grep-based gate (the
 * 1.7.0 release audit's DOCS-1, D-1706).
 */
#[Group( 'tools' )]
final class ChangelogFragmentTest extends TestCase {

	public function test_a_fragment_holding_a_control_byte_is_refused_with_its_line(): void {
		$read = cbuild_changelog_fragment( "### Changed\n\n- `Service\0serRateLimit::wait()` counts a user.\n" );
		self::assertSame( 'line 3: a control byte (0x00); a fragment is text', $read );
	}

	public function test_a_tab_is_not_a_control_byte_here(): void {
		self::assertSame( array( 'Fixed' => "- One.\n\t- Two." ), cbuild_changelog_fragment( "### Fixed\n\n- One.\n\t- Two.\n" ) );
	}

	public function test_every_committed_fragment_reads(): void {
		// None is committed between a release's assembly and the next milestone's first fragment, so the test holds the
		// list of fragments that do not read, which is empty either way.
		$unread = array();
		foreach ( glob( dirname( __DIR__, 3 ) . '/changelog.d/*.md' ) ?: array() as $file ) {
			$read = cbuild_changelog_fragment( (string) file_get_contents( $file ) );
			if ( ! is_array( $read ) ) {
				$unread[ basename( $file ) ] = $read;
			}
		}
		self::assertSame( array(), $unread );
	}
}
