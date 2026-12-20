<?php
/**
 * docs/DECISIONS.md held in step (#314): gate 44's check of one file, and the handback's check that no decision on the
 * wave base is lost.
 *
 *     php tools/gate-decisions.php <decisions.md>
 *
 * Prints one line for each fault, as `<file>:<line>: <what>`, and nothing for a file in step (D-2786): each `### D-n`
 * heading's number is used once; each heading has exactly one index line (`- [D-n …`) and each index line one heading;
 * the headings are in number order through the file, and the index lines in number order within each area, an area
 * ending at the next heading of any level.
 *
 *     php tools/gate-decisions.php --fix <decisions.md>
 *
 * Puts the file in step in place, by moving entries and index lines and writing the missing index lines, and says how
 * many of each (D-2789). It refuses a number given twice and an index line with no heading, which are a person's.
 *
 *     php tools/gate-decisions.php --kept <wave base's file> <HEAD's file> [<merge base's file>]
 *
 * Prints one line for each heading on the wave base that is not at HEAD with the same text (D-2787). A decision is
 * amended by a new one, never renumbered, renamed or removed. A heading the wave base gained after the merge base, and
 * HEAD does not have yet, is not lost: the lane has not merged it. One HEAD has under the same number with other text is
 * refused all the same, as the two would meet at the landing as one number given twice.
 *
 *     php tools/gate-decisions.php docs/decisions
 *     php tools/gate-decisions.php --fix docs/decisions
 *
 * The same for the decisions split one file a decision (D-3780; tools/decisions-lib.php has the layout): each file a
 * decision in its shape, whose name is its number; docs/DECISIONS.md's index lines and docs/decisions/README.md exactly
 * as the files write them, which gives each decision one index line in each, in number order; and every number up to
 * the highest given either a decision or listed under docs/DECISIONS.md's `## Numbers not given`. --fix writes both
 * indexes from the files and takes a number a decision now has off that list. A number neither given nor listed is
 * for a person to list.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

require_once __DIR__ . '/decisions-lib.php';

/**
 * A file's headings or index lines: each one's number, its line and its text.
 *
 * @param string $text The file's text.
 * @return array{headings: list<array{number: int, line: int, text: string}>, index: list<array{number: int, line: int, text: string, area: int}>}
 */
function cbuild_decisions_read( string $text ): array {
	$headings = array();
	$index    = array();
	$area     = 0;
	foreach ( explode( "\n", $text ) as $at => $line ) {
		if ( 1 === preg_match( '/^### D-(\d+)\b/', $line, $found ) ) {
			$headings[] = array(
				'number' => (int) $found[1],
				'line'   => $at + 1,
				'text'   => rtrim( substr( $line, 4 ) ),
			);
			continue;
		}
		if ( str_starts_with( $line, '#' ) ) {
			++$area;
			continue;
		}
		if ( 1 === preg_match( '/^- \[D-(\d+)\b/', $line, $found ) ) {
			$index[] = array(
				'number' => (int) $found[1],
				'line'   => $at + 1,
				'text'   => $line,
				'area'   => $area,
			);
		}
	}
	return array(
		'headings' => $headings,
		'index'    => $index,
	);
}

/**
 * The faults of one file, as `<line>: <what>`.
 *
 * @param string $text The file's text.
 * @return list<string>
 */
function cbuild_decisions_faults( string $text ): array {
	$read   = cbuild_decisions_read( $text );
	$faults = array();
	$seen   = array();
	$listed = array();
	foreach ( $read['index'] as $entry ) {
		$listed[ $entry['number'] ][] = $entry['line'];
	}
	$previous = null;
	foreach ( $read['headings'] as $heading ) {
		$number = $heading['number'];
		if ( isset( $seen[ $number ] ) ) {
			$faults[ $heading['line'] ] = sprintf( 'D-%d has a second heading; the first is at line %d. Give one a new number.', $number, $seen[ $number ] );
		} else {
			$seen[ $number ] = $heading['line'];
			if ( ! isset( $listed[ $number ] ) ) {
				$faults[ $heading['line'] ] = sprintf( 'D-%d has no index line.', $number );
			}
		}
		if ( null !== $previous && $number < $previous ) {
			$faults[ $heading['line'] ] = ( $faults[ $heading['line'] ] ?? '' ) . sprintf( '%sD-%d comes after D-%d: the headings are in number order.', isset( $faults[ $heading['line'] ] ) ? ' ' : '', $number, $previous );
		}
		$previous = $number;
	}
	$previous = null;
	$area     = null;
	$first    = array();
	foreach ( $read['index'] as $entry ) {
		$number = $entry['number'];
		$what   = array();
		if ( isset( $first[ $number ] ) ) {
			$what[] = sprintf( 'D-%d has a second index line; the first is at line %d.', $number, $first[ $number ] );
		} else {
			$first[ $number ] = $entry['line'];
		}
		if ( ! isset( $seen[ $number ] ) ) {
			$what[] = sprintf( 'D-%d has an index line and no heading.', $number );
		}
		if ( $area === $entry['area'] && null !== $previous && $number < $previous ) {
			$what[] = sprintf( 'D-%d comes after D-%d: an area\'s index lines are in number order.', $number, $previous );
		}
		if ( $area !== $entry['area'] ) {
			$previous = null;
			$area     = $entry['area'];
		}
		$previous = $number;
		if ( array() !== $what ) {
			$faults[ $entry['line'] ] = implode( ' ', $what );
		}
	}
	ksort( $faults );
	$lines = array();
	foreach ( $faults as $line => $what ) {
		$lines[] = $line . ': ' . $what;
	}
	return $lines;
}

/**
 * The headings on the wave base that HEAD lost or changed.
 *
 * @param string      $base   The wave base's file.
 * @param string      $head   HEAD's file.
 * @param string|null $merged The merge base's file, or null where there is none.
 * @return list<string>
 */
function cbuild_decisions_lost( string $base, string $head, ?string $merged ): array {
	$texts = static function ( string $text ): array {
		$by = array();
		foreach ( cbuild_decisions_read( $text )['headings'] as $heading ) {
			$by[ $heading['number'] ][] = $heading['text'];
		}
		return $by;
	};
	$at_head   = $texts( $head );
	$at_merged = null === $merged ? null : $texts( $merged );
	$lost      = array();
	foreach ( cbuild_decisions_read( $base )['headings'] as $heading ) {
		$number = $heading['number'];
		if ( in_array( $heading['text'], $at_head[ $number ] ?? array(), true ) ) {
			continue;
		}
		if ( isset( $at_head[ $number ] ) ) {
			$lost[] = sprintf( 'D-%d is "%s" on the wave base and "%s" here: a decision is amended by a new one, never renumbered or renamed.', $number, $heading['text'], implode( '", "', $at_head[ $number ] ) );
			continue;
		}
		if ( null !== $at_merged && ! in_array( $heading['text'], $at_merged[ $number ] ?? array(), true ) ) {
			continue;
		}
		$lost[] = sprintf( 'D-%d, "%s", is on the wave base and not here: a decision is never removed.', $number, $heading['text'] );
	}
	return $lost;
}

/**
 * How many of a list's numbers must move to put it in order: its length less its longest rising run.
 *
 * @param list<int> $numbers The numbers, in the order they stand.
 */
function cbuild_decisions_out_of_place( array $numbers ): int {
	$tails = array();
	foreach ( $numbers as $number ) {
		$low  = 0;
		$high = count( $tails );
		while ( $low < $high ) {
			$mid = intdiv( $low + $high, 2 );
			if ( $tails[ $mid ] < $number ) {
				$low = $mid + 1;
			} else {
				$high = $mid;
			}
		}
		$tails[ $low ] = $number;
	}
	return count( $numbers ) - count( $tails );
}

/**
 * A heading's index line, in the form the index writes: its text, linked to GitHub's anchor for it. The index's lines
 * up to D-1828 leave the date out of the text, and the anchor keeps it; short writes that form.
 *
 * @param string $text  The heading's text, after `### `.
 * @param bool   $short Whether the text leaves the date out.
 */
function cbuild_decisions_index_line( string $text, bool $short = false ): string {
	$anchor = (string) preg_replace( '/[^\p{L}\p{N}_\- ]/u', '', mb_strtolower( $text ) );
	$shown  = $short ? (string) preg_replace( '/ · \d{4}-\d{2}-\d{2}$/', '', $text ) : $text;
	return '- [' . $shown . '](#' . str_replace( ' ', '-', $anchor ) . ')';
}

/**
 * Each line's number, or null: a heading's `### D-n`, an index line's `- [D-n`.
 *
 * @param string $line The line.
 * @param string $kind `### D-` or `- [D-`.
 */
function cbuild_decisions_number( string $line, string $kind ): ?int {
	return 1 === preg_match( '/^' . preg_quote( $kind, '/' ) . '(\d+)\b/', $line, $found ) ? (int) $found[1] : null;
}

/**
 * The file put in step (D-2789): the entries, each heading with its body whole, in number order; each missing index line
 * written from its heading and put in the area of the index line whose number is nearest; each area's index lines in
 * number order. Nothing else changes, which it asserts: the non-blank lines after are those before and the index lines
 * it adds, and the result passes the gate. A number given twice, or an index line with no heading, is a person's.
 *
 * @param string $text The file's text.
 * @return array{text: string, moved: int, added: int, reordered: int}|string The result, or why it is refused.
 */
function cbuild_decisions_fix( string $text ) {
	$read    = cbuild_decisions_read( $text );
	$numbers = array_column( $read['headings'], 'number' );
	$listed  = array_column( $read['index'], 'number' );
	if ( count( $numbers ) !== count( array_unique( $numbers ) ) || count( $listed ) !== count( array_unique( $listed ) ) ) {
		return 'a number is given twice; which decision keeps it is for a person to say.';
	}
	$orphans = array_diff( $listed, $numbers );
	if ( array() !== $orphans ) {
		return sprintf( 'D-%d has an index line and no heading; whether the line or the decision is wrong is for a person to say.', reset( $orphans ) );
	}
	$missing = array_values( array_diff( $numbers, $listed ) );
	if ( array() !== $missing && array() === $listed ) {
		return 'the file has no index to add the missing lines to; a person writes its areas first.';
	}
	$lines = explode( "\n", $text );
	$count = count( $lines );
	// The entries: each heading's block runs to the next heading of level three or above; blocks that follow each other
	// make a run, and each run is put in number order, one blank line between entries.
	$out   = array();
	$moved = 0;
	$at    = 0;
	while ( $at < $count ) {
		if ( null === cbuild_decisions_number( $lines[ $at ], '### D-' ) ) {
			$out[] = $lines[ $at++ ];
			continue;
		}
		$blocks = array();
		while ( $at < $count && null !== cbuild_decisions_number( $lines[ $at ], '### D-' ) ) {
			$block = array( $lines[ $at++ ] );
			while ( $at < $count && 1 !== preg_match( '/^#{1,3} /', $lines[ $at ] ) ) {
				$block[] = $lines[ $at++ ];
			}
			$blocks[] = $block;
		}
		$tail = array();
		$last = array_pop( $blocks );
		while ( count( $last ) > 1 && '' === end( $last ) ) {
			array_unshift( $tail, array_pop( $last ) );
		}
		$blocks[] = $last;
		$before   = array_map( static fn( array $block ): int => (int) cbuild_decisions_number( $block[0], '### D-' ), $blocks );
		$moved += cbuild_decisions_out_of_place( $before );
		usort( $blocks, static fn( array $a, array $b ): int => cbuild_decisions_number( $a[0], '### D-' ) <=> cbuild_decisions_number( $b[0], '### D-' ) );
		foreach ( $blocks as $k => $block ) {
			while ( count( $block ) > 1 && '' === end( $block ) ) {
				array_pop( $block );
			}
			array_push( $out, ...$block );
			if ( $k < count( $blocks ) - 1 ) {
				$out[] = '';
			}
		}
		array_push( $out, ...$tail );
	}
	// The index: each run of index lines that follow each other, the missing lines added to the run that holds the
	// nearest number, then each run in number order.
	$texts = array();
	foreach ( $read['headings'] as $heading ) {
		$texts[ $heading['number'] ] = $heading['text'];
	}
	$runs  = array();
	$run   = null;
	$added = array();
	foreach ( $out as $k => $line ) {
		if ( null !== cbuild_decisions_number( $line, '- [D-' ) ) {
			if ( null === $run ) {
				$run          = $k;
				$runs[ $run ] = array();
			}
			$runs[ $run ][] = $line;
		} else {
			$run = null;
		}
	}
	foreach ( $missing as $number ) {
		$nearest = null;
		foreach ( $runs as $start => $held ) {
			foreach ( $held as $line ) {
				$neighbour = (int) cbuild_decisions_number( $line, '- [D-' );
				$distance  = abs( $neighbour - $number );
				if ( null === $nearest || $distance < $nearest[0] ) {
					$nearest = array( $distance, $start, $line !== cbuild_decisions_index_line( $texts[ $neighbour ] ?? '' ) );
				}
			}
		}
		// Written in its neighbour's form, with the date or without it.
		$line                        = cbuild_decisions_index_line( $texts[ $number ], (bool) $nearest[2] );
		$added[]                     = $line;
		$runs[ (int) $nearest[1] ][] = $line;
	}
	$reordered = 0;
	$result    = array();
	$skip      = -1;
	foreach ( $out as $k => $line ) {
		if ( $k <= $skip ) {
			continue;
		}
		if ( ! isset( $runs[ $k ] ) ) {
			$result[] = $line;
			continue;
		}
		$held   = $runs[ $k ];
		$sorted = $held;
		usort( $sorted, static fn( string $a, string $b ): int => cbuild_decisions_number( $a, '- [D-' ) <=> cbuild_decisions_number( $b, '- [D-' ) );
		$was        = array_values( array_filter( $held, static fn( string $l ): bool => in_array( $l, $out, true ) ) );
		$reordered += cbuild_decisions_out_of_place( array_map( static fn( string $l ): int => (int) cbuild_decisions_number( $l, '- [D-' ), $was ) );
		array_push( $result, ...$sorted );
		$skip = $k;
		while ( $skip + 1 < count( $out ) && null !== cbuild_decisions_number( $out[ $skip + 1 ], '- [D-' ) ) {
			++$skip;
		}
	}
	$fixed = implode( "\n", $result );
	// The assertion: the same non-blank lines, and the added index lines, and nothing else; and the gate passes.
	$kept  = static function ( string $t ): array {
		$l = array_values( array_filter( explode( "\n", $t ), static fn( string $x ): bool => '' !== $x ) );
		sort( $l );
		return $l;
	};
	if ( $kept( $fixed ) !== $kept( implode( "\n", array_merge( array( $text ), $added ) ) ) ) {
		return 'the fix would change a line, not only move one; nothing is written.';
	}
	if ( array() !== cbuild_decisions_faults( $fixed ) ) {
		return 'the fix leaves the file out of step: ' . implode( ' ', cbuild_decisions_faults( $fixed ) );
	}
	return array(
		'text'      => $fixed,
		'moved'     => $moved,
		'added'     => count( $added ),
		'reordered' => $reordered,
	);
}

// Run only from the command line, not when a test includes the functions.
if ( 'gate-decisions.php' === basename( (string) ( $argv[0] ?? '' ) ) ) {
	$cbuild_read = static function ( string $path ): string {
		$text = is_file( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A tool, outside WordPress.
		if ( false === $text ) {
			fwrite( STDERR, "gate-decisions: {$path} can't be read.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- A tool.
			exit( 2 );
		}
		return $text;
	};
	// The decisions one file each (D-3780): a folder in place of the single file.
	if ( 3 === $argc && '--fix' === $argv[1] && is_dir( $argv[2] ) ) {
		$cbuild_folder = rtrim( $argv[2], '/' );
		$cbuild_index  = dirname( $cbuild_folder ) . '/DECISIONS.md';
		$cbuild_fixed  = cbuild_decisions_folder_fix( cbuild_decisions_load( $cbuild_folder ), $cbuild_read( $cbuild_index ) );
		if ( is_string( $cbuild_fixed ) ) {
			fwrite( STDERR, "gate-decisions --fix: nothing is written: {$cbuild_fixed}\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- A tool.
			exit( 2 );
		}
		file_put_contents( $cbuild_index, $cbuild_fixed['index'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A tool.
		file_put_contents( $cbuild_folder . '/README.md', $cbuild_fixed['readme'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A tool.
		printf( "gate-decisions --fix: %s and %s/README.md written from the files.\n", $cbuild_index, $cbuild_folder ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A tool's report.
		exit( 0 );
	}
	if ( 2 === $argc && is_dir( $argv[1] ) ) {
		$cbuild_folder = rtrim( $argv[1], '/' );
		$cbuild_lines  = cbuild_decisions_folder_faults( cbuild_decisions_load( $cbuild_folder ), $cbuild_read( dirname( $cbuild_folder ) . '/DECISIONS.md' ) );
		foreach ( $cbuild_lines as $cbuild_line ) {
			echo $cbuild_line, "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A tool's report.
		}
		exit( array() === $cbuild_lines ? 0 : 1 );
	}
	if ( '--fix' === ( $argv[1] ?? '' ) && 3 === $argc ) {
		$cbuild_text  = $cbuild_read( $argv[2] );
		$cbuild_fixed = cbuild_decisions_fix( $cbuild_text );
		if ( is_string( $cbuild_fixed ) ) {
			fwrite( STDERR, "gate-decisions --fix: {$argv[2]} is left as it is: {$cbuild_fixed}\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- A tool.
			exit( 2 );
		}
		if ( $cbuild_fixed['text'] !== $cbuild_text ) {
			file_put_contents( $argv[2], $cbuild_fixed['text'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A tool.
		}
		printf( "gate-decisions --fix: %s: %d entries moved, %d index lines added, %d index lines moved.\n", $argv[2], $cbuild_fixed['moved'], $cbuild_fixed['added'], $cbuild_fixed['reordered'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A tool's report.
		exit( 0 );
	}
	if ( '--kept' === ( $argv[1] ?? '' ) && ( 4 === $argc || 5 === $argc ) ) {
		$cbuild_lines = cbuild_decisions_lost( $cbuild_read( $argv[2] ), $cbuild_read( $argv[3] ), 5 === $argc ? $cbuild_read( $argv[4] ) : null );
		$cbuild_name  = '';
	} elseif ( 2 === $argc && '--kept' !== $argv[1] ) {
		$cbuild_lines = cbuild_decisions_faults( $cbuild_read( $argv[1] ) );
		$cbuild_name  = $argv[1] . ':';
	} else {
		fwrite( STDERR, "Usage: php tools/gate-decisions.php <decisions.md | decisions folder>\n       php tools/gate-decisions.php --fix <decisions.md | decisions folder>\n       php tools/gate-decisions.php --kept <wave base's file> <HEAD's file> [<merge base's file>]\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- A tool.
		exit( 2 );
	}
	foreach ( $cbuild_lines as $cbuild_line ) {
		echo $cbuild_name, $cbuild_line, "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A tool's report.
	}
	exit( array() === $cbuild_lines ? 0 : 1 );
}
