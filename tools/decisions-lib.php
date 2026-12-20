<?php
/**
 * The decisions as one file each (D-3780): docs/decisions/D-NNNN.md, with docs/DECISIONS.md the index by area and
 * docs/decisions/README.md the index by release, both written from the files. tools/split-decisions.php turns the one
 * file the decisions were kept in until 1.12.0 into this layout, and tools/gate-decisions.php holds it in step (gate 44).
 *
 * A decision's file, in the shape of MADR's (Markdown Any Decision Records, 4.0): its metadata in YAML front matter,
 * then its title as the one H1, then its text, word for word as it was written:
 *
 *     ---
 *     status: accepted
 *     date: 2026-11-09
 *     release: 0.1.0
 *     area: "Project, scope and reviews"
 *     ---
 *
 *     # D-001 · The name: Creative Skateboard Builder · 2026-11-09
 *
 *     Zach chose …
 *
 * `status` is MADR's: accepted, proposed, rejected, deprecated, or superseded or amended by D-n; it is left out where
 * the text gives none. `date` is the title's. `release` is the release the decision first shipped in, and `area` the
 * index's area it is mostly about. The text's own headings are two levels up from the single file's (`####` there is
 * `##` here), as the title is `#` and was `###`; nothing else in it changes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- A tool run from the command line, outside WordPress.

/**
 * A decision's file name: its number, four digits at least.
 *
 * @param int $number The decision's number.
 */
function cbuild_decision_file( int $number ): string {
	return sprintf( 'D-%04d.md', $number );
}

/**
 * The keys a decision's front matter may hold, in the order they are written.
 *
 * @return list<string>
 */
function cbuild_decision_keys(): array {
	return array( 'status', 'date', 'release', 'area' );
}

/**
 * A text's headings moved by a number of levels, outside its fenced code; null where one would leave levels 1 to 6, or
 * land on a level the text must not hold (below $lowest).
 *
 * @param string $text   The text.
 * @param int    $by     The levels to add (negative to take away).
 * @param int    $lowest The lowest level a heading may have after the move.
 * @return string|null
 */
function cbuild_decision_shift( string $text, int $by, int $lowest ): ?string {
	$fenced = false;
	$lines  = explode( "\n", $text );
	foreach ( $lines as $at => $line ) {
		if ( 1 === preg_match( '/^\s*(```|~~~)/', $line ) ) {
			$fenced = ! $fenced;
			continue;
		}
		if ( $fenced || 1 !== preg_match( '/^(#{1,6}) /', $line, $found ) ) {
			continue;
		}
		$level = strlen( $found[1] ) + $by;
		if ( $level < $lowest || $level > 6 ) {
			return null;
		}
		$lines[ $at ] = str_repeat( '#', $level ) . substr( $line, strlen( $found[1] ) );
	}
	return implode( "\n", $lines );
}

/**
 * The status MADR's front matter takes, read from the text's `**Status:**` line, or null where it has none.
 *
 * @param string $body The decision's text.
 */
function cbuild_decision_status( string $body ): ?string {
	if ( 1 !== preg_match( '/^\*\*Status:\*\* (.*)$/m', $body, $found ) ) {
		return null;
	}
	$said = $found[1];
	if ( 1 === preg_match( '/^(?:Superseded|Replaced) by (D-\d+)/', $said, $by ) ) {
		return 'superseded by ' . $by[1];
	}
	if ( 1 === preg_match( '/^(Accepted|Proposed|Rejected|Deprecated)\b/', $said, $word ) ) {
		return strtolower( $word[1] );
	}
	if ( 1 === preg_match( '/\b(?:superseded|replaced|narrowed|amended) by (D-\d+)/i', $said, $by ) ) {
		return 'amended by ' . $by[1];
	}
	return null;
}

/**
 * One decision's file.
 *
 * @param array<string, string> $meta  Its front matter, by key.
 * @param string                $title Its title, after `# `.
 * @param string                $body  Its text below the title, as the single file held it (headings unmoved), no
 *                                     blank line at its end.
 * @return string|null The file, or null where the text's headings can't be moved.
 */
function cbuild_decision_render( array $meta, string $title, string $body ): ?string {
	$moved = cbuild_decision_shift( $body, -2, 2 );
	if ( null === $moved ) {
		return null;
	}
	$front = "---\n";
	foreach ( cbuild_decision_keys() as $key ) {
		if ( isset( $meta[ $key ] ) ) {
			$value  = 'area' === $key ? '"' . addcslashes( $meta[ $key ], '"\\' ) . '"' : $meta[ $key ];
			$front .= $key . ': ' . $value . "\n";
		}
	}
	return $front . "---\n\n# " . $title . "\n" . ( '' === $moved ? '' : $moved . "\n" );
}

/**
 * One decision's file read: its front matter, its title and its text as the single file held it.
 *
 * @param string $text The file.
 * @return array{meta: array<string, string>, title: string, body: string, number: int}|string The parts, or what is wrong.
 */
function cbuild_decision_parse( string $text ) {
	if ( 1 !== preg_match( '/\A---\n(.*?)\n---\n\n# (D-(\d+) [^\n]*)\n(.*)\z/s', $text, $found ) ) {
		return 'it is not front matter between two `---` lines, a blank line, and the title as `# D-n · …`.';
	}
	$meta = array();
	foreach ( explode( "\n", $found[1] ) as $line ) {
		if ( 1 !== preg_match( '/^([a-z]+): (.+)$/', $line, $pair ) ) {
			return sprintf( 'its front matter line "%s" is not `key: value`.', $line );
		}
		if ( ! in_array( $pair[1], cbuild_decision_keys(), true ) || isset( $meta[ $pair[1] ] ) ) {
			return sprintf( 'its front matter holds "%s" %s; the keys are %s, once each.', $pair[1], isset( $meta[ $pair[1] ] ) ? 'twice' : 'unknown', implode( ', ', cbuild_decision_keys() ) );
		}
		$value = $pair[2];
		if ( 1 === preg_match( '/^"((?:[^"\\\\]|\\\\.)*)"$/', $value, $quoted ) ) {
			$value = stripcslashes( $quoted[1] );
		}
		$meta[ $pair[1] ] = $value;
	}
	$body = $found[4];
	if ( '' !== $body && ! str_ends_with( $body, "\n" ) ) {
		return 'it does not end with a line break.';
	}
	$body  = '' === $body ? '' : substr( $body, 0, -1 );
	$moved = cbuild_decision_shift( $body, 2, 4 );
	if ( null === $moved ) {
		return 'its text holds a heading of level 1, or one deeper than 4; the title is its only H1.';
	}
	return array(
		'meta'   => $meta,
		'title'  => $found[2],
		'body'   => $moved,
		'number' => (int) $found[3],
	);
}

/**
 * What is wrong with one decision's front matter against its title and the index's areas.
 *
 * @param array{meta: array<string, string>, title: string, body: string, number: int} $decision The decision.
 * @param list<string>                                                                 $areas    The index's areas.
 * @return list<string>
 */
function cbuild_decision_meta_faults( array $decision, array $areas ): array {
	$meta   = $decision['meta'];
	$faults = array();
	$dated  = 1 === preg_match( '/ · (\d{4}-\d{2}-\d{2})$/', $decision['title'], $found ) ? $found[1] : null;
	if ( null === $dated ) {
		$faults[] = 'its title does not end with ` · YYYY-MM-DD`.';
	} elseif ( ( $meta['date'] ?? null ) !== $dated ) {
		$faults[] = sprintf( 'its date is "%s" and its title says %s.', $meta['date'] ?? '', $dated );
	}
	if ( 1 !== preg_match( '/^\d+\.\d+\.\d+$/', $meta['release'] ?? '' ) ) {
		$faults[] = 'its release is not a version, as `release: 1.12.0`: the release it ships in.';
	}
	if ( ! in_array( $meta['area'] ?? '', $areas, true ) ) {
		$faults[] = sprintf( 'its area, "%s", is none of the index\'s `###` areas in docs/DECISIONS.md.', $meta['area'] ?? '' );
	}
	if ( isset( $meta['status'] ) && 1 !== preg_match( '/^(?:accepted|proposed|rejected|deprecated|(?:superseded|amended) by D-\d+)$/', $meta['status'] ) ) {
		$faults[] = sprintf( 'its status, "%s", is not accepted, proposed, rejected, deprecated, or superseded or amended by D-n.', $meta['status'] );
	}
	return $faults;
}

/**
 * The index by area, docs/DECISIONS.md, with its index lines written from the decisions: under each `### ` area of its
 * `## Index by area`, a blank line, the area's decisions in number order, a blank line. Every other line is kept.
 *
 * @param string                                                    $index     The index as it stands.
 * @param array<int, array{title: string, area: string}>            $decisions The decisions, by number.
 * @return string|null The index, or null where it has no `## Index by area`.
 */
function cbuild_decisions_index( string $index, array $decisions ): ?string {
	$lines = explode( "\n", $index );
	$start = array_search( '## Index by area', $lines, true );
	if ( false === $start ) {
		return null;
	}
	$end = count( $lines );
	for ( $at = $start + 1; $at < count( $lines ); $at++ ) {
		if ( str_starts_with( $lines[ $at ], '## ' ) ) {
			$end = $at;
			break;
		}
	}
	ksort( $decisions );
	$out   = array_slice( $lines, 0, $start + 1 );
	$intro = true;
	for ( $at = $start + 1; $at < $end; $at++ ) {
		$line = $lines[ $at ];
		if ( str_starts_with( $line, '### ' ) ) {
			$intro = false;
			$area  = substr( $line, 4 );
			$out[] = $line;
			$out[] = '';
			foreach ( $decisions as $number => $decision ) {
				if ( $decision['area'] === $area ) {
					$out[] = '- [' . $decision['title'] . '](decisions/' . cbuild_decision_file( $number ) . ')';
				}
			}
			$out[] = '';
			continue;
		}
		if ( $intro ) {
			$out[] = $line;
		}
	}
	if ( $intro && $end > $start + 1 && '' !== end( $out ) ) {
		$out[] = '';
	}
	return implode( "\n", array_merge( $out, array_slice( $lines, $end ) ) );
}

/**
 * The areas of the index by area, in its order.
 *
 * @param string $index The index.
 * @return list<string>
 */
function cbuild_decisions_areas( string $index ): array {
	$areas  = array();
	$inside = false;
	foreach ( explode( "\n", $index ) as $line ) {
		if ( str_starts_with( $line, '## ' ) ) {
			$inside = '## Index by area' === $line;
			continue;
		}
		if ( $inside && str_starts_with( $line, '### ' ) ) {
			$areas[] = substr( $line, 4 );
		}
	}
	return $areas;
}

/**
 * The index by release, docs/decisions/README.md: each release, newest first, with its decisions in number order.
 *
 * @param array<int, array{title: string, release: string}> $decisions The decisions, by number.
 */
function cbuild_decisions_by_release( array $decisions ): string {
	ksort( $decisions );
	$releases = array();
	foreach ( $decisions as $number => $decision ) {
		$releases[ $decision['release'] ][] = '- [' . $decision['title'] . '](' . cbuild_decision_file( $number ) . ')';
	}
	uksort( $releases, static fn( $a, $b ): int => version_compare( (string) $b, (string) $a ) );
	$text = "# Decisions by release\n\nEach decision under the release it first shipped in, newest first, and in number order within it. `php tools/gate-decisions.php --fix docs/decisions` writes this page from each decision's `release`, and gate 44 holds it to them; [DECISIONS.md](../DECISIONS.md) is the index by area, and says how to add a decision.\n";
	foreach ( $releases as $release => $lines ) {
		$text .= "\n## " . $release . "\n\n" . implode( "\n", $lines ) . "\n";
	}
	return $text;
}

/**
 * The numbers the index lists as never given, from its `## Numbers not given` list of `- D-n` and `- D-n to D-m`.
 *
 * @param string $index The index.
 * @return array<int, true>|null The numbers, or null where the index has no such section.
 */
function cbuild_decisions_not_given( string $index ): ?array {
	$numbers = null;
	$inside  = false;
	foreach ( explode( "\n", $index ) as $line ) {
		if ( str_starts_with( $line, '## ' ) ) {
			$inside  = '## Numbers not given' === $line;
			$numbers = $inside ? array() : $numbers;
			continue;
		}
		if ( $inside && 1 === preg_match( '/^- D-(\d+)(?: to D-(\d+))?$/', $line, $found ) ) {
			$last = isset( $found[2] ) ? (int) $found[2] : (int) $found[1];
			for ( $number = (int) $found[1]; $number <= $last; $number++ ) {
				$numbers[ $number ] = true;
			}
		}
	}
	return $numbers;
}

/**
 * Numbers as the list's lines, each run of following numbers as one `- D-n to D-m`.
 *
 * @param list<int> $numbers The numbers.
 * @return list<string>
 */
function cbuild_decisions_ranges( array $numbers ): array {
	sort( $numbers );
	$lines = array();
	$count = count( $numbers );
	for ( $at = 0; $at < $count; $at++ ) {
		$first = $numbers[ $at ];
		while ( $at + 1 < $count && $numbers[ $at + 1 ] === $numbers[ $at ] + 1 ) {
			++$at;
		}
		$lines[] = $first === $numbers[ $at ] ? sprintf( '- D-%d', $first ) : sprintf( '- D-%d to D-%d', $first, $numbers[ $at ] );
	}
	return $lines;
}

/**
 * The index with its `## Numbers not given` list written again from the numbers given: each number it listed that a
 * decision now has is taken off. A number neither given nor listed stays unlisted, for a person to list (gate 44).
 *
 * @param string          $index The index.
 * @param array<int, int> $given The numbers given, as keys.
 */
function cbuild_decisions_not_given_kept( string $index, array $given ): string {
	$listed = cbuild_decisions_not_given( $index );
	if ( null === $listed ) {
		return $index;
	}
	$kept  = array_keys( array_diff_key( $listed, $given ) );
	$out   = array();
	$done  = false;
	$skip  = false;
	foreach ( explode( "\n", $index ) as $line ) {
		if ( str_starts_with( $line, '## ' ) ) {
			$skip = '## Numbers not given' === $line;
		}
		if ( $skip && 1 === preg_match( '/^- D-\d+/', $line ) ) {
			if ( ! $done ) {
				array_push( $out, ...cbuild_decisions_ranges( $kept ) );
				$done = true;
			}
			continue;
		}
		$out[] = $line;
	}
	return implode( "\n", $out );
}

/**
 * The decisions folder read: each decision by number, and the faults of each file.
 *
 * @param array<string, string> $files Each file of the folder, by name.
 * @return array{decisions: array<int, array{meta: array<string, string>, title: string, body: string, number: int}>, faults: list<string>}
 */
function cbuild_decisions_read_folder( array $files ): array {
	$decisions = array();
	$faults    = array();
	ksort( $files );
	foreach ( $files as $name => $text ) {
		if ( 'README.md' === $name ) {
			continue;
		}
		if ( 1 !== preg_match( '/^D-\d{4,}\.md$/', $name ) ) {
			$faults[] = sprintf( 'docs/decisions/%s: only decisions, D-NNNN.md, and the README are kept here.', $name );
			continue;
		}
		$decision = cbuild_decision_parse( $text );
		if ( is_string( $decision ) ) {
			$faults[] = sprintf( 'docs/decisions/%s: %s', $name, $decision );
			continue;
		}
		if ( cbuild_decision_file( $decision['number'] ) !== $name ) {
			$faults[] = sprintf( 'docs/decisions/%s: its title is D-%d, whose file is %s; a number is never given twice.', $name, $decision['number'], cbuild_decision_file( $decision['number'] ) );
			continue;
		}
		$decisions[ $decision['number'] ] = $decision;
	}
	return array(
		'decisions' => $decisions,
		'faults'    => $faults,
	);
}

/**
 * The decisions as the indexes take them: each one's title, area and release, by number.
 *
 * @param array<int, array{meta: array<string, string>, title: string, body: string, number: int}> $decisions The decisions read.
 * @return array<int, array{title: string, area: string, release: string}>
 */
function cbuild_decisions_listed( array $decisions ): array {
	return array_map(
		static fn( array $decision ): array => array(
			'title'   => $decision['title'],
			'area'    => $decision['meta']['area'] ?? '',
			'release' => $decision['meta']['release'] ?? '',
		),
		$decisions
	);
}

/**
 * Gate 44 on the layout (D-2786, D-3780): each file a decision whose name is its number and whose front matter its
 * title, date, release and area; the index by area and the index by release exactly as the files write them, so each
 * decision has one line in each, in number order; and every number up to the highest given either given or listed
 * under `## Numbers not given`, and none listed there given.
 *
 * @param array<string, string> $files  The decisions folder's files, by name.
 * @param string                $index  docs/DECISIONS.md.
 * @return list<string> Each fault, as `<file>: <what>`.
 */
function cbuild_decisions_folder_faults( array $files, string $index ): array {
	$read      = cbuild_decisions_read_folder( $files );
	$faults    = $read['faults'];
	$decisions = $read['decisions'];
	$areas     = cbuild_decisions_areas( $index );
	if ( array() === $areas ) {
		return array_merge( $faults, array( 'docs/DECISIONS.md: it has no `## Index by area` with `### ` areas.' ) );
	}
	foreach ( $decisions as $number => $decision ) {
		foreach ( cbuild_decision_meta_faults( $decision, $areas ) as $what ) {
			$faults[] = sprintf( 'docs/decisions/%s: %s', cbuild_decision_file( $number ), $what );
		}
	}
	if ( array() !== $faults ) {
		return $faults;
	}
	$listed = array();
	foreach ( explode( "\n", $index ) as $line ) {
		if ( 1 === preg_match( '/^- \[D-(\d+)\b/', $line, $found ) ) {
			$listed[ (int) $found[1] ] = ( $listed[ (int) $found[1] ] ?? 0 ) + 1;
		}
	}
	foreach ( $decisions as $number => $decision ) {
		if ( ! isset( $listed[ $number ] ) ) {
			$faults[] = sprintf( 'docs/DECISIONS.md: D-%d has no index line.', $number );
		}
	}
	foreach ( $listed as $number => $times ) {
		if ( ! isset( $decisions[ $number ] ) ) {
			$faults[] = sprintf( 'docs/DECISIONS.md: D-%d has an index line and no file, docs/decisions/%s.', $number, cbuild_decision_file( $number ) );
		} elseif ( $times > 1 ) {
			$faults[] = sprintf( 'docs/DECISIONS.md: D-%d has %d index lines.', $number, $times );
		}
	}
	$written = cbuild_decisions_index( $index, cbuild_decisions_listed( $decisions ) );
	if ( array() === $faults && $written !== $index ) {
		$faults[] = 'docs/DECISIONS.md: its index lines are not the files\' (a title, an area, or the order differs).';
	}
	if ( cbuild_decisions_by_release( cbuild_decisions_listed( $decisions ) ) !== ( $files['README.md'] ?? '' ) ) {
		$faults[] = 'docs/decisions/README.md: it is not the index by release the files write.';
	}
	if ( array() !== $faults ) {
		$faults[] = 'Run `php tools/gate-decisions.php --fix docs/decisions` to write both indexes from the files.';
	}
	$not_given = cbuild_decisions_not_given( $index );
	if ( null === $not_given ) {
		$faults[] = 'docs/DECISIONS.md: it has no `## Numbers not given`.';
		return $faults;
	}
	$highest = array() === $decisions ? 0 : max( array_keys( $decisions ) );
	$missing = array();
	for ( $number = 1; $number < $highest; $number++ ) {
		if ( ! isset( $decisions[ $number ] ) && ! isset( $not_given[ $number ] ) ) {
			$missing[] = $number;
		}
	}
	if ( array() !== $missing ) {
		$faults[] = sprintf( 'docs/DECISIONS.md: these numbers are given to no decision and not listed under `## Numbers not given`; list each, as a person decides they are left: %s', implode( ', ', array_map( static fn( string $line ): string => substr( $line, 2 ), cbuild_decisions_ranges( $missing ) ) ) );
	}
	$given = array_keys( array_intersect_key( $not_given, $decisions ) );
	if ( array() !== $given ) {
		$faults[] = sprintf( 'docs/DECISIONS.md: `## Numbers not given` lists %s, which a decision has; --fix takes it off.', implode( ', ', array_map( static fn( string $line ): string => substr( $line, 2 ), cbuild_decisions_ranges( $given ) ) ) );
	}
	return $faults;
}

/**
 * Both indexes written from the files (gate 44's --fix): the index lines by area, the index by release, and the numbers
 * now given taken off the list of those not given.
 *
 * @param array<string, string> $files The decisions folder's files, by name.
 * @param string                $index docs/DECISIONS.md.
 * @return array{index: string, readme: string}|string The two, or why nothing is written.
 */
function cbuild_decisions_folder_fix( array $files, string $index ) {
	$read = cbuild_decisions_read_folder( $files );
	if ( array() !== $read['faults'] ) {
		return 'a file is not a decision in its shape, which is for a person to put right: ' . implode( ' ', $read['faults'] );
	}
	$areas = cbuild_decisions_areas( $index );
	foreach ( $read['decisions'] as $number => $decision ) {
		$what = cbuild_decision_meta_faults( $decision, $areas );
		if ( array() !== $what ) {
			return sprintf( 'docs/decisions/%s: %s', cbuild_decision_file( $number ), implode( ' ', $what ) );
		}
	}
	$written = cbuild_decisions_index( $index, cbuild_decisions_listed( $read['decisions'] ) );
	if ( null === $written ) {
		return 'docs/DECISIONS.md has no `## Index by area`.';
	}
	return array(
		'index'  => cbuild_decisions_not_given_kept( $written, array_fill_keys( array_keys( $read['decisions'] ), 1 ) ),
		'readme' => cbuild_decisions_by_release( cbuild_decisions_listed( $read['decisions'] ) ),
	);
}

/**
 * A decisions folder on disk, each file by name.
 *
 * @param string $folder The folder.
 * @return array<string, string>
 */
function cbuild_decisions_load( string $folder ): array {
	$files = array();
	foreach ( is_dir( $folder ) ? ( scandir( $folder ) ?: array() ) : array() as $name ) {
		if ( is_file( $folder . '/' . $name ) && str_ends_with( $name, '.md' ) ) {
			$files[ $name ] = (string) file_get_contents( $folder . '/' . $name );
		}
	}
	return $files;
}
