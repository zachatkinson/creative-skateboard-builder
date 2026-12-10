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
 *     php tools/gate-decisions.php --kept <wave base's file> <HEAD's file> [<merge base's file>]
 *
 * Prints one line for each heading on the wave base that is not at HEAD with the same text (D-2787). A decision is
 * amended by a new one, never renumbered, renamed or removed. A heading the wave base gained after the merge base, and
 * HEAD does not have yet, is not lost: the lane has not merged it. One HEAD has under the same number with other text is
 * refused all the same, as the two would meet at the landing as one number given twice.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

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
	if ( '--kept' === ( $argv[1] ?? '' ) && ( 4 === $argc || 5 === $argc ) ) {
		$cbuild_lines = cbuild_decisions_lost( $cbuild_read( $argv[2] ), $cbuild_read( $argv[3] ), 5 === $argc ? $cbuild_read( $argv[4] ) : null );
		$cbuild_name  = '';
	} elseif ( 2 === $argc && '--kept' !== $argv[1] ) {
		$cbuild_lines = cbuild_decisions_faults( $cbuild_read( $argv[1] ) );
		$cbuild_name  = $argv[1] . ':';
	} else {
		fwrite( STDERR, "Usage: php tools/gate-decisions.php <decisions.md>\n       php tools/gate-decisions.php --kept <wave base's file> <HEAD's file> [<merge base's file>]\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- A tool.
		exit( 2 );
	}
	foreach ( $cbuild_lines as $cbuild_line ) {
		echo $cbuild_name, $cbuild_line, "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A tool's report.
	}
	exit( array() === $cbuild_lines ? 0 : 1 );
}
