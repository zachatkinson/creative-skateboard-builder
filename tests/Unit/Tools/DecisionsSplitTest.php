<?php
/**
 * The decisions one file each (D-3780): tools/split-decisions.php's split of the single file and its proof of the round
 * trip, and gate 44's check and fix of the layout (tools/decisions-lib.php). tools/landing-selftest.sh merges two lanes'
 * decisions through git's driver; tools/decisions-kept-selftest.sh holds the kept check across the two layouts.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../tools/split-decisions.php';
require_once __DIR__ . '/../../../tools/merge-decisions.php';

/**
 * The split, its proof, and the layout's gate.
 */
final class DecisionsSplitTest extends TestCase {

	/**
	 * A single file of three decisions in two areas, D-2 left unused: D-3 has a subheading and a fence holding a `#`
	 * line, and its index line leaves the date off as the lines up to D-1828 do.
	 */
	private static function single(): string {
		return <<<'MD'
# Decisions

Every decision about Creative Skateboard Builder that the spec doesn't already make: numbered, dated, with its reason. Claude Code adds one, in this shape.

## Contents

- [One area](#one-area)
- [The decisions](#the-decisions)

## Index by area

Each decision is listed once. The entries themselves follow in [The decisions](#the-decisions).

### One area

- [D-001 · The first · 2026-11-09](#d-001--the-first--2026-11-09)
- [D-003 · The third](#d-003--the-third--2026-12-01)

### Another area

- [D-004 · The fourth, `cbuild[…]` · 2026-12-19](#d-004)

## The decisions

### D-001 · The first · 2026-11-09

Why it is.
**Status:** Accepted (Zach, 9 November 2026).

### D-003 · The third · 2026-12-01

#### The answer

```sh
# not a heading
```

**Status:** Superseded by D-004: it was put otherwise.

### D-004 · The fourth, `cbuild[…]` · 2026-12-19

No status line.

MD;
	}

	/**
	 * The split of the single file, D-1 released in 0.1.0 and the rest in the release being built.
	 *
	 * @return array<string, string>
	 */
	private static function split(): array {
		$tree = cbuild_split( self::single(), array( 1 => '0.1.0' ), '1.12.0' );
		self::assertIsArray( $tree, is_string( $tree ) ? $tree : '' );
		return $tree['files'];
	}

	/**
	 * The split tree's decisions folder, by file name.
	 *
	 * @param array<string, string> $files The split tree.
	 * @return array<string, string>
	 */
	private static function folder( array $files ): array {
		$folder = array();
		foreach ( $files as $path => $text ) {
			if ( str_starts_with( $path, 'decisions/' ) ) {
				$folder[ substr( $path, strlen( 'decisions/' ) ) ] = $text;
			}
		}
		return $folder;
	}

	public function test_each_decision_is_a_file_in_madrs_shape_with_its_text_word_for_word(): void {
		$files = self::split();
		self::assertSame( array( 'decisions/D-0001.md', 'decisions/D-0003.md', 'decisions/D-0004.md', 'decisions/README.md', 'DECISIONS.md' ), array_keys( $files ) );
		self::assertSame( "---\nstatus: accepted\ndate: 2026-11-09\nrelease: 0.1.0\narea: \"One area\"\n---\n\n# D-001 · The first · 2026-11-09\n\nWhy it is.\n**Status:** Accepted (Zach, 9 November 2026).\n", $files['decisions/D-0001.md'] );
		self::assertStringContainsString( "status: superseded by D-004\ndate: 2026-12-01\nrelease: 1.12.0\n", $files['decisions/D-0003.md'] );
		self::assertStringContainsString( "\n## The answer\n\n```sh\n# not a heading\n```\n", $files['decisions/D-0003.md'], 'The subheading moves up two levels with its title; the fence keeps its lines.' );
		self::assertStringStartsWith( "---\ndate: 2026-12-19\nrelease: 1.12.0\narea: \"Another area\"\n---\n", $files['decisions/D-0004.md'], 'No status line, no status.' );
	}

	public function test_the_index_keeps_its_head_and_areas_links_each_file_and_lists_the_numbers_not_given(): void {
		$index = self::split()['DECISIONS.md'];
		self::assertStringContainsString( 'Each is a file of its own, `docs/decisions/D-NNNN.md`', $index );
		self::assertStringContainsString( "- [One area](#one-area)\n- [Numbers not given](#numbers-not-given)\n- [By release](decisions/README.md)\n", $index );
		self::assertStringNotContainsString( '#the-decisions', $index );
		self::assertStringContainsString( "### One area\n\n- [D-001 · The first · 2026-11-09](decisions/D-0001.md)\n- [D-003 · The third · 2026-12-01](decisions/D-0003.md)\n\n### Another area\n\n- [D-004 · The fourth, `cbuild[…]` · 2026-12-19](decisions/D-0004.md)\n\n## Numbers not given\n", $index );
		self::assertStringEndsWith( "\n- D-2\n", $index );
		self::assertStringNotContainsString( '### D-', $index );
	}

	public function test_the_index_by_release_is_newest_first(): void {
		$readme = self::split()['decisions/README.md'];
		self::assertMatchesRegularExpression( '/## 1\.12\.0\n\n- \[D-003 [^\n]*\(D-0003\.md\)\n- \[D-004 [^\n]*\n\n## 0\.1\.0\n\n- \[D-001 /', $readme );
	}

	public function test_the_split_tree_passes_gate_44(): void {
		$files = self::split();
		self::assertSame( array(), cbuild_decisions_folder_faults( self::folder( $files ), $files['DECISIONS.md'] ) );
	}

	public function test_each_file_read_back_gives_its_entry_byte_for_byte(): void {
		$read  = cbuild_split_read( self::single() );
		$files = self::split();
		self::assertIsArray( $read );
		foreach ( $read['entries'] as $number => $entry ) {
			$back = cbuild_decision_parse( $files[ 'decisions/' . cbuild_decision_file( $number ) ] );
			self::assertIsArray( $back );
			self::assertSame( array( $entry['title'], $entry['body'] ), array( $back['title'], $back['body'] ) );
		}
	}

	/**
	 * A file changed, lost or doubled after the split, and what the proof says of it.
	 *
	 * @return iterable<string, array{0: callable(array<string, string>): array<string, string>, 1: string}>
	 */
	public static function broken_trees(): iterable {
		yield 'a word changed' => array( static fn( array $files ): array => array( 'decisions/D-0001.md' => str_replace( 'Why it is.', 'Why it was.', $files['decisions/D-0001.md'] ) ) + $files, 'D-1\'s file does not give back its heading and text as they were.' );
		yield 'a file lost' => array(
			static function ( array $files ): array {
				unset( $files['decisions/D-0004.md'] );
				return $files;
			},
			'3 entries, 3 index lines and 2 files.',
		);
		yield 'a decision in two files' => array( static fn( array $files ): array => $files + array( 'decisions/D-0009.md' => $files['decisions/D-0001.md'] ), 'D-1 is in two files.' );
		yield 'a file that is no decision' => array( static fn( array $files ): array => array( 'decisions/D-0003.md' => 'No front matter.' ) + $files, 'decisions/D-0003.md: it is not front matter' );
	}

	/**
	 * The proof fails on each broken tree, naming what broke.
	 *
	 * @param callable(array<string, string>): array<string, string> $break How the tree is broken.
	 * @param string                                                 $says  What the proof says.
	 */
	#[DataProvider( 'broken_trees' )]
	public function test_the_proof_fails_on_a_tree_that_does_not_give_the_file_back( callable $break, string $says ): void {
		$read = cbuild_split_read( self::single() );
		self::assertIsArray( $read );
		self::assertStringContainsString( $says, (string) cbuild_split_proof( $read, $break( self::split() ) ) );
	}

	/**
	 * A single file the split refuses, and why.
	 *
	 * @return iterable<string, array{0: string, 1: string}>
	 */
	public static function refused(): iterable {
		$single = self::single();
		yield 'split already' => array( "# Decisions\n\n## Index by area\n", 'is split already' );
		yield 'an index line that says more than its heading' => array( str_replace( '[D-003 · The third]', '[D-003 · The third, and more]', $single ), 'the index would lose words' );
		yield 'a heading with no index line' => array( str_replace( "- [D-004 · The fourth, `cbuild[…]` · 2026-12-19](#d-004)\n", '', $single ), 'are not the same decisions (D-4)' );
		yield 'an entry twice' => array( $single . "### D-004 · Again · 2026-12-19\n", 'D-4 has two entries.' );
		yield 'a heading above level 4 in an entry' => array( str_replace( 'No status line.', "No status line.\n\n## Loose", $single ), 'a heading above level 4' );
		yield 'text before the first entry' => array( str_replace( "## The decisions\n\n", "## The decisions\n\nStray.\n\n", $single ), 'holds "Stray." before its first entry' );
	}

	/**
	 * The split refuses each, and writes nothing.
	 *
	 * @param string $single The single file.
	 * @param string $says   Why it is refused.
	 */
	#[DataProvider( 'refused' )]
	public function test_the_split_refuses_a_file_it_cannot_give_back_whole( string $single, string $says ): void {
		$tree = cbuild_split( $single, array(), '1.12.0' );
		self::assertIsString( $tree );
		self::assertStringContainsString( $says, $tree );
	}

	/**
	 * A split tree changed as a lane might, and the fault gate 44 names.
	 *
	 * @return iterable<string, array{0: callable(array<string, string>): array<string, string>, 1: string}>
	 */
	public static function out_of_step(): iterable {
		$file = "---\ndate: 2026-12-20\nrelease: 1.12.0\narea: \"One area\"\n---\n\n# D-005 · The fifth · 2026-12-20\n\nWhy.\n";
		yield 'a file with no index lines' => array( static fn( array $f ): array => $f + array( 'D-0005.md' => $file ), 'docs/DECISIONS.md: D-5 has no index line.' );
		yield 'a number given twice, in a file not its own' => array( static fn( array $f ): array => $f + array( 'D-0006.md' => str_replace( 'D-005 ·', 'D-004 ·', $file ) ), 'docs/decisions/D-0006.md: its title is D-4, whose file is D-0004.md' );
		yield 'a number written short' => array( static fn( array $f ): array => $f + array( 'D-5.md' => $file ), 'only decisions, D-NNNN.md, and the README' );
		yield 'a date unlike the title\'s' => array( static fn( array $f ): array => $f + array( 'D-0005.md' => str_replace( 'date: 2026-12-20', 'date: 2026-12-21', $file ) ), 'its date is "2026-12-21" and its title says 2026-12-20.' );
		yield 'no release' => array( static fn( array $f ): array => $f + array( 'D-0005.md' => str_replace( "release: 1.12.0\n", '', $file ) ), 'its release is not a version' );
		yield 'an area the index lacks' => array( static fn( array $f ): array => $f + array( 'D-0005.md' => str_replace( 'One area', 'No area', $file ) ), 'its area, "No area", is none of the index' );
		yield 'a status MADR lacks' => array( static fn( array $f ): array => $f + array( 'D-0005.md' => str_replace( "---\ndate", "---\nstatus: maybe\ndate", $file ) ), 'its status, "maybe"' );
		yield 'an unknown key' => array( static fn( array $f ): array => $f + array( 'D-0005.md' => str_replace( "---\ndate", "---\nowner: Zach\ndate", $file ) ), 'its front matter holds "owner" unknown' );
		yield 'a second H1' => array( static fn( array $f ): array => $f + array( 'D-0005.md' => $file . "\n# Another\n" ), 'a heading of level 1' );
		yield 'a title renamed' => array( static fn( array $f ): array => array( 'D-0004.md' => str_replace( 'The fourth', 'The fourth, put otherwise', $f['D-0004.md'] ) ) + $f, 'its index lines are not the files\'' );
		yield 'a decision moved to another release' => array( static fn( array $f ): array => array( 'D-0004.md' => str_replace( 'release: 1.12.0', 'release: 1.13.0', $f['D-0004.md'] ) ) + $f, 'docs/decisions/README.md: it is not the index by release' );
		yield 'a file removed' => array(
			static function ( array $f ): array {
				unset( $f['D-0004.md'] );
				return $f;
			},
			'D-4 has an index line and no file',
		);
	}

	/**
	 * Gate 44 names the fault, and says how both indexes are written again.
	 *
	 * @param callable(array<string, string>): array<string, string> $change How the folder is changed.
	 * @param string                                                 $says   The fault.
	 */
	#[DataProvider( 'out_of_step' )]
	public function test_gate_44_names_a_folder_out_of_step( callable $change, string $says ): void {
		$files  = self::split();
		$faults = implode( "\n", cbuild_decisions_folder_faults( $change( self::folder( $files ) ), $files['DECISIONS.md'] ) );
		self::assertStringContainsString( $says, $faults );
	}

	public function test_a_number_left_out_must_be_listed_and_one_listed_must_not_be_given(): void {
		$files  = self::split();
		$folder = self::folder( $files );
		$index  = str_replace( "\n- D-2\n", "\n", $files['DECISIONS.md'] );
		self::assertSame( array( 'docs/DECISIONS.md: these numbers are given to no decision and not listed under `## Numbers not given`; list each, as a person decides they are left: D-2' ), cbuild_decisions_folder_faults( $folder, $index ) );
		$index = $files['DECISIONS.md'] . "- D-3 to D-4\n";
		self::assertSame( array( 'docs/DECISIONS.md: `## Numbers not given` lists D-3 to D-4, which a decision has; --fix takes it off.' ), cbuild_decisions_folder_faults( $folder, $index ) );
		self::assertContains( 'docs/DECISIONS.md: it has no `## Numbers not given`.', cbuild_decisions_folder_faults( $folder, str_replace( '## Numbers not given', '## Other numbers', $files['DECISIONS.md'] ) ) );
	}

	public function test_fix_writes_both_indexes_from_the_files_and_takes_a_given_number_off_the_list(): void {
		$files               = self::split();
		$folder              = self::folder( $files );
		$folder['D-0002.md'] = "---\ndate: 2026-12-20\nrelease: 1.13.0\narea: \"Another area\"\n---\n\n# D-002 · Given at last · 2026-12-20\n\nWhy.\n";
		$fixed               = cbuild_decisions_folder_fix( $folder, $files['DECISIONS.md'] );
		self::assertIsArray( $fixed );
		self::assertStringContainsString( "### Another area\n\n- [D-002 · Given at last · 2026-12-20](decisions/D-0002.md)\n- [D-004 ", $fixed['index'] );
		self::assertStringNotContainsString( '- D-2', $fixed['index'] );
		self::assertStringStartsWith( "# Decisions by release\n", $fixed['readme'] );
		self::assertStringContainsString( "## 1.13.0\n\n- [D-002 ", $fixed['readme'] );
		self::assertSame( array(), cbuild_decisions_folder_faults( array( 'README.md' => $fixed['readme'] ) + $folder, $fixed['index'] ) );
	}

	public function test_fix_leaves_a_number_left_out_for_a_person_and_refuses_a_file_out_of_shape(): void {
		$files  = self::split();
		$folder = self::folder( $files );
		$folder['D-0009.md'] = str_replace( array( 'D-004 ·', 'Another area' ), array( 'D-009 ·', 'Another area' ), $folder['D-0004.md'] );
		$fixed  = cbuild_decisions_folder_fix( $folder, $files['DECISIONS.md'] );
		self::assertIsArray( $fixed );
		self::assertStringEndsWith( "\n- D-2\n", $fixed['index'], 'D-5 to D-8 are not listed by the fix.' );
		$folder['D-0009.md'] = 'No front matter.';
		self::assertIsString( cbuild_decisions_folder_fix( $folder, $files['DECISIONS.md'] ) );
	}

	/**
	 * A status line and the status MADR's front matter takes from it.
	 *
	 * @return iterable<string, array{0: string, 1: string|null}>
	 */
	public static function statuses(): iterable {
		yield 'accepted' => array( '**Status:** Accepted (Zach, 9 November 2026).', 'accepted' );
		yield 'proposed' => array( '**Status:** Proposed: the owner decides.', 'proposed' );
		yield 'superseded' => array( '**Status:** Superseded by D-330 (#101): one row.', 'superseded by D-330' );
		yield 'replaced' => array( '**Status:** Replaced by D-12.', 'superseded by D-12' );
		yield 'narrowed' => array( '**Status:** Narrowed by D-2046: from a release before.', 'amended by D-2046' );
		yield 'a part superseded' => array( '**Status:** The links stand. The inline script is superseded by D-086.', 'amended by D-086' );
		yield 'none' => array( 'Why.', null );
	}

	/**
	 * The status read.
	 *
	 * @param string      $line   The text.
	 * @param string|null $status The front matter's status.
	 */
	#[DataProvider( 'statuses' )]
	public function test_the_status_is_read_from_the_status_line( string $line, ?string $status ): void {
		self::assertSame( $status, cbuild_decision_status( "\n" . $line ) );
	}

	public function test_the_driver_joins_two_lanes_numbers_not_given_as_sets(): void {
		self::assertSame( "- D-2 to D-489\n", cbuild_decision_not_given( "- D-2 to D-469\n", '', "- D-2 to D-489\n" ) );
		self::assertSame( "- D-2\n- D-5 to D-6\n", cbuild_decision_not_given( "- D-2\n- D-5 to D-6\n", "- D-2 to D-4\n", "- D-2 to D-4\n" ), 'A number our side gave stays off.' );
		self::assertNull( cbuild_decision_not_given( "- [D-2 · Two](D-0002.md)\n", '', "- D-3\n" ) );
		self::assertSame( "- D-2 to D-5\n", cbuild_decision_settle( "- D-2 to D-3\n", '', "- D-4 to D-5\n" ) );
	}
}
