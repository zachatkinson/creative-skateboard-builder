<?php
/**
 * docs/DECISIONS.md, the one file the decisions were kept in until 1.12.0, split into one file a decision (D-3780):
 *
 *     php tools/split-decisions.php [--check] [--next <version>]
 *
 * Writes docs/decisions/D-NNNN.md for each `### D-n` entry (tools/decisions-lib.php has their shape), the index by
 * release in docs/decisions/README.md, and docs/DECISIONS.md again as the index by area: its head and areas as they
 * were, each index line linked to its file, and a `## Numbers not given` list of every number up to the highest that no
 * decision has. Each decision's release is the first tag merged into HEAD whose docs/DECISIONS.md holds its heading, or
 * else the release being built: --next, or the newest such tag's next minor.
 *
 * It is deterministic and run again from the same file writes the same tree, so a landing drops the split's commit,
 * merges the lanes, and runs it again on the file they made. Before it writes, it proves the round trip: every entry is
 * in exactly one file, each file read back gives its entry's heading and text byte for byte, the files read back in
 * order give the section's every non-blank line in order, and the counts of headings, index lines and files are equal.
 * After it writes, gate 44 must pass on what it wrote. Any failure writes nothing, or names what it wrote, and exits 1.
 * --check proves the round trip and writes nothing.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- A tool run from the command line, outside WordPress.

require_once __DIR__ . '/decisions-lib.php';

/**
 * The single file read: its head, the index's note and areas, and each entry.
 *
 * @param string $text The file.
 * @return array{head: list<string>, note: list<string>, areas: list<string>, area_of: array<int, string>, listed: array<int, string>, entries: array<int, array{title: string, body: string}>, section: list<string>}|string
 */
function cbuild_split_read( string $text ) {
	$lines   = explode( "\n", $text );
	$index   = array_keys( $lines, '## Index by area', true );
	$entries = array_keys( $lines, '## The decisions', true );
	if ( 1 !== count( $index ) || 1 !== count( $entries ) || $index[0] > $entries[0] ) {
		return 'the file has no `## Index by area` followed by `## The decisions`, once each: it is not the single file, or is split already.';
	}
	$read = array(
		'head'    => array_slice( $lines, 0, $index[0] ),
		'note'    => array(),
		'areas'   => array(),
		'area_of' => array(),
		'listed'  => array(),
		'entries' => array(),
		'section' => array_slice( $lines, $entries[0] + 1 ),
	);
	$area = null;
	foreach ( array_slice( $lines, $index[0] + 1, $entries[0] - $index[0] - 1 ) as $line ) {
		if ( str_starts_with( $line, '### ' ) ) {
			$area             = substr( $line, 4 );
			$read['areas'][] = $area;
		} elseif ( 1 === preg_match( '/^- \[(D-(\d+)\b.*)\]\(#[^)]*\)$/', $line, $found ) && null !== $area ) {
			if ( isset( $read['area_of'][ (int) $found[2] ] ) ) {
				return sprintf( 'D-%d has two index lines.', (int) $found[2] );
			}
			$read['area_of'][ (int) $found[2] ] = $area;
			$read['listed'][ (int) $found[2] ]  = $found[1];
		} elseif ( null === $area ) {
			$read['note'][] = $line;
		} elseif ( '' !== $line ) {
			return sprintf( 'the index holds "%s" under %s, which is no index line.', $line, $area );
		}
	}
	$number = null;
	foreach ( $read['section'] as $line ) {
		if ( 1 === preg_match( '/^### (D-(\d+)\b.*)$/', $line, $found ) ) {
			$number = (int) $found[2];
			if ( isset( $read['entries'][ $number ] ) ) {
				return sprintf( 'D-%d has two entries.', $number );
			}
			$read['entries'][ $number ] = array(
				'title' => $found[1],
				'body'  => '',
				'lines' => array(),
			);
			continue;
		}
		if ( null === $number ) {
			if ( '' !== $line ) {
				return sprintf( '`## The decisions` holds "%s" before its first entry.', $line );
			}
			continue;
		}
		$read['entries'][ $number ]['lines'][] = $line;
	}
	foreach ( $read['entries'] as $at => $entry ) {
		$body = $entry['lines'];
		while ( array() !== $body && '' === end( $body ) ) {
			array_pop( $body );
		}
		$read['entries'][ $at ] = array(
			'title' => $entry['title'],
			'body'  => implode( "\n", $body ),
		);
	}
	return $read;
}

/**
 * The split's tree from the single file: each file by its path under docs/.
 *
 * @param string             $text     The single file.
 * @param array<int, string> $released Each decision's release where a tag holds it, by number.
 * @param string             $next     The release being built, for every other decision.
 * @return array{files: array<string, string>, count: int}|string The tree, or why there is none.
 */
function cbuild_split( string $text, array $released, string $next ) {
	$read = cbuild_split_read( $text );
	if ( is_string( $read ) ) {
		return $read;
	}
	$entries = $read['entries'];
	ksort( $entries );
	if ( count( $entries ) !== count( $read['listed'] ) || array() !== array_diff_key( $entries, $read['listed'] ) ) {
		$unlisted = array_keys( array_diff_key( $entries, $read['listed'] ) + array_diff_key( $read['listed'], $entries ) );
		return sprintf( 'the headings and the index lines are not the same decisions (D-%s): gate 44 puts that right first.', implode( ', D-', $unlisted ) );
	}
	$files     = array();
	$decisions = array();
	foreach ( $entries as $number => $entry ) {
		$shown = $read['listed'][ $number ];
		if ( $shown !== $entry['title'] && $shown . substr( $entry['title'], strlen( $shown ) ) !== $entry['title'] ) {
			return sprintf( 'D-%d\'s index line says "%s" and its heading "%s": the index would lose words.', $number, $shown, $entry['title'] );
		}
		if ( $shown !== $entry['title'] && 1 !== preg_match( '/^ · \d{4}-\d{2}-\d{2}$/', substr( $entry['title'], strlen( $shown ) ) ) ) {
			return sprintf( 'D-%d\'s index line leaves more than the date off its heading.', $number );
		}
		$meta = array_filter(
			array(
				'status'  => cbuild_decision_status( $entry['body'] ),
				'date'    => 1 === preg_match( '/ · (\d{4}-\d{2}-\d{2})$/', $entry['title'], $found ) ? $found[1] : null,
				'release' => $released[ $number ] ?? $next,
				'area'    => $read['area_of'][ $number ],
			),
			static fn( ?string $value ): bool => null !== $value
		);
		$file = cbuild_decision_render( $meta, $entry['title'], $entry['body'] );
		if ( null === $file ) {
			return sprintf( 'D-%d\'s text holds a heading above level 4, which its file could not hold below its title.', $number );
		}
		$files[ 'decisions/' . cbuild_decision_file( $number ) ] = $file;
		$decisions[ $number ]                                     = array(
			'title'   => $entry['title'],
			'area'    => $meta['area'],
			'release' => $meta['release'],
		);
	}
	$files['decisions/README.md'] = cbuild_decisions_by_release( $decisions );
	$files['DECISIONS.md']        = cbuild_split_index( $read, $decisions );
	$proof                        = cbuild_split_proof( $read, $files );
	if ( null !== $proof ) {
		return 'the round trip fails: ' . $proof;
	}
	return array(
		'files' => $files,
		'count' => count( $entries ),
	);
}

/**
 * The index by area: the single file's head, with the layout said and the contents pointed at the new parts, the
 * index's note and areas, and the numbers not given.
 *
 * @param array{head: list<string>, note: list<string>, areas: list<string>, entries: array<int, array{title: string, body: string}>} $read      The single file.
 * @param array<int, array{title: string, area: string, release: string}>                                                                  $decisions The decisions.
 */
function cbuild_split_index( array $read, array $decisions ): string {
	$head = array();
	foreach ( $read['head'] as $line ) {
		if ( str_starts_with( $line, 'Every decision about Creative Skateboard Builder' ) ) {
			$head[] = 'Every decision about Creative Skateboard Builder that the spec doesn\'t already make: numbered, dated, with its reason. Each is a file of its own, `docs/decisions/D-NNNN.md`, in the shape of MADR\'s (D-3780): front matter with its `status`, `date`, `release` and `area`, its title as `# D-n · Title · YYYY-MM-DD`, then its text. Claude Code adds one for each decision it makes on its own, as the next number in its block, and runs `php tools/gate-decisions.php --fix docs/decisions`, which writes its line in this index and in [the index by release](decisions/README.md). Gate 44 holds the files and both indexes in step. A decision is amended by a new one, never renumbered, renamed or removed. Where an entry changes something the spec says, the entry says so.';
			continue;
		}
		if ( '- [The decisions](#the-decisions)' === $line ) {
			$head[] = '- [Numbers not given](#numbers-not-given)';
			$head[] = '- [By release](decisions/README.md)';
			continue;
		}
		$head[] = $line;
	}
	$note = str_replace( 'The entries themselves follow in [The decisions](#the-decisions).', 'Each line links to the decision\'s own file.', implode( "\n", $read['note'] ) );
	$text = implode( "\n", $head ) . "\n## Index by area\n" . $note . "\n";
	foreach ( $read['areas'] as $area ) {
		$text .= '### ' . $area . "\n";
	}
	$given   = array_keys( $decisions );
	$missing = array_values( array_diff( range( 1, max( $given ) ), $given ) );
	$text   .= "## Numbers not given\n\nNo decision has these numbers: each was left unused, or held for a lane that did not need it. Gate 44 fails on a number up to the highest given that is neither a decision nor listed here, and on one listed here that a decision has.\n\n" . implode( "\n", cbuild_decisions_ranges( $missing ) ) . "\n";
	return (string) cbuild_decisions_index( $text, $decisions );
}

/**
 * The round trip, proved: null where it holds, else what fails.
 *
 * @param array{entries: array<int, array{title: string, body: string}>, section: list<string>, listed: array<int, string>} $read  The single file.
 * @param array<string, string>                                                                                               $files The split's tree.
 */
function cbuild_split_proof( array $read, array $files ): ?string {
	$back = array();
	foreach ( $files as $path => $text ) {
		if ( 1 !== preg_match( '#^decisions/D-\d+\.md$#', $path ) ) {
			continue;
		}
		$decision = cbuild_decision_parse( $text );
		if ( is_string( $decision ) ) {
			return $path . ': ' . $decision;
		}
		if ( isset( $back[ $decision['number'] ] ) ) {
			return sprintf( 'D-%d is in two files.', $decision['number'] );
		}
		$back[ $decision['number'] ] = $decision;
	}
	if ( count( $back ) !== count( $read['entries'] ) || count( $back ) !== count( $read['listed'] ) ) {
		return sprintf( '%d entries, %d index lines and %d files.', count( $read['entries'] ), count( $read['listed'] ), count( $back ) );
	}
	$rebuilt = array();
	ksort( $back );
	foreach ( $read['entries'] as $number => $entry ) {
		$file = $back[ $number ] ?? null;
		if ( null === $file ) {
			return sprintf( 'D-%d has no file.', $number );
		}
		if ( $file['title'] !== $entry['title'] || $file['body'] !== $entry['body'] ) {
			return sprintf( 'D-%d\'s file does not give back its heading and text as they were.', $number );
		}
	}
	foreach ( $back as $file ) {
		$rebuilt[] = '### ' . $file['title'];
		array_push( $rebuilt, ...explode( "\n", $file['body'] ) );
	}
	$filled = static fn( array $lines ): array => array_values( array_filter( $lines, static fn( string $line ): bool => '' !== $line ) );
	if ( $filled( $rebuilt ) !== $filled( $read['section'] ) ) {
		return 'the files read back in number order do not give the section\'s every line in its order.';
	}
	$folder = array();
	foreach ( $files as $path => $text ) {
		if ( str_starts_with( $path, 'decisions/' ) ) {
			$folder[ substr( $path, strlen( 'decisions/' ) ) ] = $text;
		}
	}
	$index = cbuild_decisions_folder_faults( $folder, $files['DECISIONS.md'] );
	return array() === $index ? null : 'gate 44 fails on the tree: ' . implode( ' ', $index );
}

/**
 * Each decision's release from the tags merged into HEAD: the first, by version, whose docs/DECISIONS.md holds its
 * heading. And the newest such tag.
 *
 * @return array{released: array<int, string>, newest: string|null}
 */
function cbuild_split_releases(): array {
	$tags = array_values( array_filter( explode( "\n", (string) shell_exec( 'git tag --merged HEAD --list "v[0-9]*"' ) ), static fn( string $tag ): bool => 1 === preg_match( '/^v\d+\.\d+\.\d+$/', $tag ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- A tool.
	usort( $tags, static fn( string $a, string $b ): int => version_compare( substr( $a, 1 ), substr( $b, 1 ) ) );
	$released = array();
	foreach ( $tags as $tag ) {
		$text = (string) shell_exec( 'git show ' . escapeshellarg( $tag . ':docs/DECISIONS.md' ) . ' 2>&1' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_shell_exec -- A tool.
		preg_match_all( '/^### D-(\d+)\b/m', $text, $found );
		foreach ( $found[1] as $number ) {
			$released[ (int) $number ] ??= substr( $tag, 1 );
		}
	}
	return array(
		'released' => $released,
		'newest'   => array() === $tags ? null : substr( (string) end( $tags ), 1 ),
	);
}

// Run only from the command line, not when a test includes the functions.
if ( 'split-decisions.php' === basename( (string) ( $argv[0] ?? '' ) ) ) {
	$cbuild_args  = array_slice( $argv, 1 );
	$cbuild_check = in_array( '--check', $cbuild_args, true );
	$cbuild_next  = null;
	$cbuild_at    = array_search( '--next', $cbuild_args, true );
	if ( false !== $cbuild_at ) {
		$cbuild_next = $cbuild_args[ $cbuild_at + 1 ] ?? '';
		if ( 1 !== preg_match( '/^\d+\.\d+\.\d+$/', $cbuild_next ) ) {
			fwrite( STDERR, "split-decisions: --next takes a version, as 1.12.0.\n" );
			exit( 2 );
		}
	}
	if ( array() !== array_diff( $cbuild_args, array( '--check', '--next', (string) $cbuild_next ) ) ) {
		fwrite( STDERR, "Usage: php tools/split-decisions.php [--check] [--next <version>]\n" );
		exit( 2 );
	}
	chdir( dirname( __DIR__ ) );
	$cbuild_text = is_file( 'docs/DECISIONS.md' ) ? (string) file_get_contents( 'docs/DECISIONS.md' ) : '';
	$cbuild_tags = cbuild_split_releases();
	if ( null === $cbuild_next ) {
		if ( null === $cbuild_tags['newest'] ) {
			fwrite( STDERR, "split-decisions: no release tag is merged into HEAD to read the releases from; fetch the tags, or give --next.\n" );
			exit( 2 );
		}
		[ $cbuild_major, $cbuild_minor ] = array_map( 'intval', explode( '.', $cbuild_tags['newest'] ) );
		$cbuild_next                     = sprintf( '%d.%d.0', $cbuild_major, $cbuild_minor + 1 );
	}
	$cbuild_tree = cbuild_split( $cbuild_text, $cbuild_tags['released'], $cbuild_next );
	if ( is_string( $cbuild_tree ) ) {
		fwrite( STDERR, "split-decisions: nothing is written: {$cbuild_tree}\n" );
		exit( 1 );
	}
	printf( "split-decisions: %d decisions, %d files and %d index lines; each file gives back its entry byte for byte; the release being built is %s.\n", $cbuild_tree['count'], $cbuild_tree['count'], $cbuild_tree['count'], $cbuild_next ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A tool's report.
	if ( $cbuild_check ) {
		exit( 0 );
	}
	foreach ( glob( 'docs/decisions/D-*.md' ) ?: array() as $cbuild_old ) {
		unlink( $cbuild_old );
	}
	if ( ! is_dir( 'docs/decisions' ) ) {
		mkdir( 'docs/decisions' );
	}
	foreach ( $cbuild_tree['files'] as $cbuild_path => $cbuild_file ) {
		file_put_contents( 'docs/' . $cbuild_path, $cbuild_file );
	}
	$cbuild_faults = cbuild_decisions_folder_faults( cbuild_decisions_load( 'docs/decisions' ), (string) file_get_contents( 'docs/DECISIONS.md' ) );
	if ( array() !== $cbuild_faults ) {
		fwrite( STDERR, "split-decisions: the tree is written, and gate 44 fails on it:\n" . implode( "\n", $cbuild_faults ) . "\n" );
		exit( 1 );
	}
	echo "split-decisions: written to docs/decisions/ and docs/DECISIONS.md, and gate 44 passes on them.\n";
	exit( 0 );
}
