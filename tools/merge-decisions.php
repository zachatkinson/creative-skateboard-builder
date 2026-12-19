<?php
/**
 * Git's merge driver for docs/DECISIONS.md (D-462), registered by `composer hooks`:
 *
 *     merge.decisions.driver = php tools/merge-decisions.php %O %A %B
 *
 * Lanes add decisions at the end of the file and index lines at the end of the index, each from its own range of
 * numbers, so two lanes' additions always meet at the same place and git calls it a conflict. This runs git's own
 * three-way merge, then settles each conflict whose two sides only add: entries (`### D-…`) or index lines (`[D-…`)
 * are kept from both sides and put in number order. A conflict that changes a line the base had, or two sides adding
 * the same number, is left marked for a person, and the driver fails as git's own merge would. Two different entries,
 * or index lines, that share a number are never joined, wherever they meet: where git's own merge would join them with
 * no conflict, as two entries added in different places, the driver fails all the same, and for each says why on
 * standard error (#314, D-2788).
 *
 * Once the decisions are one file each (D-3780), git calls it on the two indexes the files write, docs/DECISIONS.md and
 * docs/decisions/README.md: two lanes' index lines meet as before and are settled the same way, and two lanes' changes
 * to the `## Numbers not given` list are settled as sets of numbers. Anything else is left for a person, who takes
 * either side and runs `php tools/gate-decisions.php --fix docs/decisions`, which writes both indexes from the files.
 *
 * Usage: php tools/merge-decisions.php <base> <ours> <theirs>. The result is written to <ours>.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- A git driver run by git, outside WordPress.

require_once __DIR__ . '/decisions-lib.php';

/**
 * The number a block starts with: an entry's `### D-462` or an index line's `[D-462`, else null.
 *
 * @param string $block The block's first line.
 */
function cbuild_decision_number( string $block ): ?int {
	return 1 === preg_match( '/^(?:### D-|.*?\[D-)(\d+)/', $block, $found ) ? (int) $found[1] : null;
}

/**
 * The side's text cut into blocks: entries for `### D-` text, else one block per non-blank line. Null where text comes
 * before the side's first entry, as where it adds to the entry above: that is a change, not an addition alone, and is
 * left for a person (the 1.9.0 audit's ALL-H2-1, D-2318; an empty list dropped that side's entries).
 *
 * @param string $text A conflict's side.
 * @return list<string>|null
 */
function cbuild_decision_blocks( string $text ): ?array {
	if ( str_contains( $text, '### D-' ) ) {
		$parts = preg_split( '/^(?=### D-)/m', $text ) ?: array();
		$head  = trim( (string) array_shift( $parts ) );
		if ( '' !== $head ) {
			return null;
		}
		return array_map( static fn( string $part ): string => rtrim( $part ) . "\n", $parts );
	}
	return array_values(
		array_map(
			static fn( string $line ): string => $line . "\n",
			array_filter( explode( "\n", $text ), static fn( string $line ): bool => '' !== trim( $line ) )
		)
	);
}

/**
 * One conflict settled, or null where it isn't additions alone.
 *
 * @param string       $ours    Our side.
 * @param string       $base    The base's side (diff3).
 * @param string       $theirs  Their side.
 * @param list<string> $reasons Why a conflict is left, added to.
 */
function cbuild_decision_settle( string $ours, string $base, string $theirs, array &$reasons = array() ): ?string {
	$numbers = cbuild_decision_not_given( $ours, $base, $theirs );
	if ( null !== $numbers ) {
		return $numbers;
	}
	if ( '' !== trim( $base ) ) {
		return null;
	}
	$mine   = cbuild_decision_blocks( $ours );
	$others = cbuild_decision_blocks( $theirs );
	if ( null === $mine || null === $others ) {
		return null;
	}
	$blocks  = array_merge( $mine, $others );
	$entries = str_contains( $ours . $theirs, '### D-' );
	$numbers = array();
	foreach ( $blocks as $block ) {
		$number = cbuild_decision_number( $block );
		if ( null === $number ) {
			return null;
		}
		if ( isset( $numbers[ $number ] ) ) {
			$reasons[] = cbuild_decision_twice( $number, array( $numbers[ $number ], $block ) );
			return null;
		}
		$numbers[ $number ] = $block;
	}
	if ( array() === $numbers ) {
		return null;
	}
	ksort( $numbers );
	if ( ! $entries ) {
		return implode( '', $numbers );
	}
	// The blank line between entries comes at a side's start or its end, as git's diff lines it up, and cutting the
	// sides into entries drops it: put it back where it was, or a settled entry runs on from the one above it, or the
	// entry after them from the last settled one.
	$lead  = str_starts_with( $ours, "\n" ) || str_starts_with( $theirs, "\n" ) ? "\n" : '';
	$trail = str_ends_with( $ours, "\n\n" ) || str_ends_with( $theirs, "\n\n" ) ? "\n" : '';
	return $lead . implode( "\n", $numbers ) . $trail;
}

/**
 * A conflict in the index's `## Numbers not given` list (D-3780), whose sides are each lines of `- D-n` or
 * `- D-n to D-m` alone, settled as sets of numbers: those both sides keep, and those either adds; a number one side
 * takes off, as a lane that gave it, stays off. Null where a side holds any other line.
 *
 * @param string $ours   Our side.
 * @param string $base   The base's side (diff3).
 * @param string $theirs Their side.
 */
function cbuild_decision_not_given( string $ours, string $base, string $theirs ): ?string {
	$sets = array();
	foreach ( array( $ours, $base, $theirs ) as $side ) {
		$set = array();
		foreach ( explode( "\n", $side ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			if ( 1 !== preg_match( '/^- D-(\d+)(?: to D-(\d+))?$/', $line, $found ) ) {
				return null;
			}
			$set += array_fill_keys( range( (int) $found[1], isset( $found[2] ) ? (int) $found[2] : (int) $found[1] ), true );
		}
		$sets[] = $set;
	}
	[ $mine, $was, $others ] = $sets;
	if ( array() === $mine && array() === $others ) {
		return null;
	}
	$kept    = array_intersect_key( $mine, $others ) + array_diff_key( $mine, $was ) + array_diff_key( $others, $was );
	$lines = cbuild_decisions_ranges( array_keys( $kept ) );
	return array() === $lines ? '' : implode( "\n", $lines ) . "\n";
}

/**
 * Why two blocks that share a number are not joined.
 *
 * @param int          $number The number.
 * @param list<string> $blocks The blocks, entries or index lines, each from its first line.
 */
function cbuild_decision_twice( int $number, array $blocks ): string {
	$firsts = array_values( array_unique( array_map( static fn( string $block ): string => trim( strtok( $block, "\n" ) ?: '' ), $blocks ) ) );
	$kind   = str_starts_with( $firsts[0] ?? '', '### ' ) ? 'entries' : 'index lines';
	if ( 1 === count( array_unique( array_map( 'trim', $blocks ) ) ) ) {
		return sprintf( 'D-%d is added on both sides, the same %s twice: keep one.', $number, $kind );
	}
	return sprintf( 'D-%d is two different %s, "%s": a number is never given twice. Give the lane\'s the next number in its block.', $number, $kind, implode( '" and "', $firsts ) );
}

/**
 * Each number the merged text gives to two headings or two index lines that the base did not, outside what is left
 * marked: git's own merge joins two additions in different places with no conflict.
 *
 * @param string $merged The merged text.
 * @param string $base   The base's text.
 * @return list<string> Why, for each.
 */
function cbuild_decision_twice_in( string $merged, string $base ): array {
	$lines = static function ( string $text ): array {
		$text  = (string) preg_replace( '/^<<<<<<< .*?^>>>>>>> [^\n]*\n/sm', '', $text );
		$found = array();
		foreach ( explode( "\n", $text ) as $line ) {
			$number = 1 === preg_match( '/^(### D-|- \[D-)(\d+)\b/', $line, $match ) ? (int) $match[2] : null;
			if ( null !== $number ) {
				$found[ $match[1] . $number ][] = $line . "\n";
			}
		}
		return $found;
	};
	$before  = $lines( $base );
	$reasons = array();
	foreach ( $lines( $merged ) as $key => $found ) {
		if ( count( $found ) > 1 && count( $before[ $key ] ?? array() ) < 2 ) {
			$reasons[] = cbuild_decision_twice( (int) preg_replace( '/\D/', '', $key ), $found );
		}
	}
	return $reasons;
}

/**
 * The merged text with each additions-only conflict settled.
 *
 * @param string       $merged  git merge-file's output, in diff3 style.
 * @param list<string> $reasons Why a conflict is left, added to.
 * @return array{0: string, 1: int} The text, and how many conflicts are left.
 */
function cbuild_decision_merge( string $merged, array &$reasons = array() ): array {
	$left    = 0;
	$pattern = '/^<<<<<<< [^\n]*\n(.*?)^\|\|\|\|\|\|\| [^\n]*\n(.*?)^=======\n(.*?)^>>>>>>> [^\n]*\n/sm';
	$text    = preg_replace_callback(
		$pattern,
		static function ( array $found ) use ( &$left, &$reasons ): string {
			$settled = cbuild_decision_settle( $found[1], $found[2], $found[3], $reasons );
			if ( null === $settled ) {
				++$left;
				return $found[0];
			}
			return $settled;
		},
		$merged
	);
	return array( (string) $text, $left );
}

// Run only as git's driver, not when tests/Unit/Tools/MergeDriversTest.php includes the functions.
if ( 'merge-decisions.php' === basename( (string) ( $argv[0] ?? '' ) ) ) {
	if ( 4 !== $argc ) {
		fwrite( STDERR, "Usage: php tools/merge-decisions.php <base> <ours> <theirs>\n" );
		exit( 2 );
	}
	[ , $cbuild_base, $cbuild_ours, $cbuild_theirs ] = $argv;
	$cbuild_command                                   = sprintf(
		'git merge-file -p --diff3 -L ours -L base -L theirs %s %s %s',
		escapeshellarg( $cbuild_ours ),
		escapeshellarg( $cbuild_base ),
		escapeshellarg( $cbuild_theirs )
	);
	$cbuild_merged = shell_exec( $cbuild_command ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- A git driver.
	if ( ! is_string( $cbuild_merged ) ) {
		exit( 2 );
	}
	$cbuild_reasons                = array();
	[ $cbuild_text, $cbuild_left ] = cbuild_decision_merge( $cbuild_merged, $cbuild_reasons );
	$cbuild_twice                  = cbuild_decision_twice_in( $cbuild_text, (string) file_get_contents( $cbuild_base ) );
	file_put_contents( $cbuild_ours, $cbuild_text );
	foreach ( array_unique( array_merge( $cbuild_reasons, $cbuild_twice ) ) as $cbuild_reason ) {
		fwrite( STDERR, 'merge-decisions: ' . $cbuild_reason . "\n" );
	}
	exit( $cbuild_left > 0 || array() !== $cbuild_twice ? 1 : 0 );
}
