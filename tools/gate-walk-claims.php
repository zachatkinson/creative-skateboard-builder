<?php
/**
 * Gate 50's scanner (the 1.11.0 audit's S-1, D-3600): what SECURITY.md's walk says a release's diff does, the diff
 * does. Three walks in a row said something of the diff that `git diff` showed false: 1.9.0's and 1.10.0's (DOCS-2,
 * DOCS-3, SEC-3), and 1.11.0's, which said `src/Repository` was touched in one file and no `$wpdb` and no logger call
 * was added, when the fix lanes had added both. Each claim below, in a walk line `- **v<version>:**` that names
 * "the diff since v<base>", is held to the diff from the tag v<base> to the tag v<version>, or to HEAD before the tag:
 *
 * - "adds no `a`, `b` or `c`": no added line under src/ holds any of them;
 * - "adds no logger call": no added line under src/ logs;
 * - from 1.11.0, "<n> log lines are added" (or "No log line is added", "one log line is added"), in a walk line with
 *   or without "the diff since": the diff adds that many lines that log, its base the release the line names or, where
 *   it names none, the walk line above it (D-3640).
 *
 * A line logs where it calls the logger, `->log(` or `->hourly(`, or the routes' boundary that logs for its caller,
 * `RouteGuard::failed(` or `RouteGuard::around(` (the 1.11.0 audit's NF-1: the plain form's line went through
 * RouteGuard and no count saw it). A line the diff removes and adds again, its text the same, is moved, not added.
 * - "touches `A` and `B` only in `C`[, `D`…]": every file under src/A or src/B the diff changes ends with one of those;
 * - "changes nothing in `A` or `B`": the diff changes no file under them;
 * - "Each of the <n> files added to `src/` outside the domain": the diff adds that many files under src/ outside
 *   src/Domain (with n in figures).
 *
 * A sentence it cannot read is left alone; a claim it reads is checked. Prints one problem a line, as `<file>:<line>:
 * <what>`, and nothing when all is well; exits 2 when a base or a release cannot be read, as in a shallow clone.
 *
 * Run: php tools/gate-walk-claims.php docs/SECURITY.md
 *
 * CBUILD_WALK_DIFF=<file> gives one unified diff for every range, in place of git, for the self-test's tree, which is
 * no repository.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

const CBUILD_WALK_LOGS = '/->(?:log|hourly)\(|\bRouteGuard::(?:failed|around)\(/';
const CBUILD_WALK_COUNTED_FROM = '1.11.0';
const CBUILD_WALK_NUMBERS = array( 'no' => 0, 'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10 );

/**
 * The diff of src/ between two refs: the files it adds, the files it changes and each added line with its file.
 *
 * @param string $cbuild_text The unified diff.
 * @return array{added: array<string>, touched: array<string>, lines: array<array{string, string}>, gone: array<string>}
 */
function cbuild_walk_read_diff( string $cbuild_text ): array {
	$cbuild_diff = array(
		'added'   => array(),
		'touched' => array(),
		'lines'   => array(),
		'gone'    => array(),
	);
	$cbuild_file = '';
	foreach ( explode( "\n", $cbuild_text ) as $cbuild_line ) {
		if ( 1 === preg_match( '#^diff --git a/(\S+) b/(\S+)#', $cbuild_line, $cbuild_match ) ) {
			$cbuild_file             = $cbuild_match[2];
			$cbuild_diff['touched'][] = $cbuild_file;
		} elseif ( str_starts_with( $cbuild_line, 'new file mode' ) ) {
			$cbuild_diff['added'][] = $cbuild_file;
		} elseif ( str_starts_with( $cbuild_line, '+' ) && ! str_starts_with( $cbuild_line, '+++ ' ) ) {
			$cbuild_diff['lines'][] = array( $cbuild_file, substr( $cbuild_line, 1 ) );
		} elseif ( str_starts_with( $cbuild_line, '-' ) && ! str_starts_with( $cbuild_line, '--- ' ) ) {
			$cbuild_diff['gone'][] = trim( substr( $cbuild_line, 1 ) );
		}
	}
	return $cbuild_diff;
}

/**
 * The lines the diff adds that log, each with its file: a line removed elsewhere with the same text is moved, not added.
 *
 * @param array{added: array<string>, touched: array<string>, lines: array<array{string, string}>, gone: array<string>} $cbuild_diff The diff.
 * @return array<array{string, string}>
 */
function cbuild_walk_logged( array $cbuild_diff ): array {
	$cbuild_gone   = array_count_values( $cbuild_diff['gone'] );
	$cbuild_logged = array();
	foreach ( $cbuild_diff['lines'] as list( $cbuild_file, $cbuild_line ) ) {
		if ( 1 !== preg_match( CBUILD_WALK_LOGS, $cbuild_line ) ) {
			continue;
		}
		$cbuild_text = trim( $cbuild_line );
		if ( ( $cbuild_gone[ $cbuild_text ] ?? 0 ) > 0 ) {
			--$cbuild_gone[ $cbuild_text ];
			continue;
		}
		$cbuild_logged[] = array( $cbuild_file, $cbuild_line );
	}
	return $cbuild_logged;
}

/**
 * The diff of src/ from the tag v<base> to the tag v<release>, or to HEAD where the release has no tag yet; null when
 * the base cannot be read.
 *
 * @param string $cbuild_base    The base version.
 * @param string $cbuild_release The release the walk line is of.
 */
function cbuild_walk_diff( string $cbuild_base, string $cbuild_release ): ?string {
	$cbuild_stand_in = getenv( 'CBUILD_WALK_DIFF' );
	if ( is_string( $cbuild_stand_in ) && '' !== $cbuild_stand_in ) {
		return (string) file_get_contents( $cbuild_stand_in );
	}
	$cbuild_has = static function ( string $cbuild_ref ): bool {
		exec( 'git rev-parse --verify --quiet ' . escapeshellarg( $cbuild_ref . '^{commit}' ) . ' 2>/dev/null', $cbuild_out, $cbuild_code );
		return 0 === $cbuild_code;
	};
	if ( ! $cbuild_has( 'v' . $cbuild_base ) ) {
		return null;
	}
	$cbuild_end = $cbuild_has( 'v' . $cbuild_release ) ? 'v' . $cbuild_release : 'HEAD';
	exec( 'git diff --no-color --no-renames --no-ext-diff ' . escapeshellarg( 'v' . $cbuild_base ) . ' ' . escapeshellarg( $cbuild_end ) . ' -- src', $cbuild_out, $cbuild_code );
	return 0 === $cbuild_code ? implode( "\n", $cbuild_out ) : null;
}

/**
 * The backticked names in a piece of text.
 *
 * @param string $cbuild_text The text.
 * @return array<string>
 */
function cbuild_walk_ticked( string $cbuild_text ): array {
	preg_match_all( '/`([^`]+)`/', $cbuild_text, $cbuild_match );
	return $cbuild_match[1];
}

/**
 * Whether a file is under one of the folders, given as src/X, X or X/.
 *
 * @param string        $cbuild_file    The file.
 * @param array<string> $cbuild_folders The folders.
 */
function cbuild_walk_under( string $cbuild_file, array $cbuild_folders ): bool {
	foreach ( $cbuild_folders as $cbuild_folder ) {
		$cbuild_folder = 'src/' . trim( (string) preg_replace( '#^src/#', '', $cbuild_folder ), '/' ) . '/';
		if ( str_starts_with( $cbuild_file, $cbuild_folder ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Each claim of one sentence that the diff shows false.
 *
 * @param string                                                                             $cbuild_sentence The sentence, from "the diff since" on.
 * @param array{added: array<string>, touched: array<string>, lines: array<array{string, string}>, gone: array<string>} $cbuild_diff     The diff.
 * @return array<string>
 */
function cbuild_walk_sentence( string $cbuild_sentence, array $cbuild_diff ): array {
	$cbuild_problems = array();
	$cbuild_adds     = static function ( callable $cbuild_test ) use ( $cbuild_diff ): array {
		$cbuild_files = array();
		foreach ( $cbuild_diff['lines'] as list( $cbuild_file, $cbuild_line ) ) {
			if ( $cbuild_test( $cbuild_line ) ) {
				$cbuild_files[ $cbuild_file ] = true;
			}
		}
		return array_keys( $cbuild_files );
	};
	if ( 1 === preg_match( '/\badds no ((?:`[^`]+`(?:, | or |, or )?)+)/', $cbuild_sentence, $cbuild_match ) ) {
		foreach ( cbuild_walk_ticked( $cbuild_match[1] ) as $cbuild_token ) {
			$cbuild_files = $cbuild_adds( static fn( string $cbuild_line ): bool => str_contains( $cbuild_line, $cbuild_token ) );
			if ( array() !== $cbuild_files ) {
				$cbuild_problems[] = "says the diff adds no `{$cbuild_token}`, and it adds one in " . implode( ', ', $cbuild_files );
			}
		}
	}
	if ( str_contains( $cbuild_sentence, 'adds no logger call' ) ) {
		$cbuild_files = array_keys( array_column( cbuild_walk_logged( $cbuild_diff ), 1, 0 ) );
		if ( array() !== $cbuild_files ) {
			$cbuild_problems[] = 'says the diff adds no logger call, and it adds one in ' . implode( ', ', $cbuild_files );
		}
	}
	if ( 1 === preg_match( '/\btouches ((?:`[^`]+`(?:, | and )?)+) only in ((?:`[^`]+`(?:, | and |, and )?)+)/', $cbuild_sentence, $cbuild_match ) ) {
		$cbuild_named = cbuild_walk_ticked( $cbuild_match[2] );
		foreach ( $cbuild_diff['touched'] as $cbuild_file ) {
			if ( ! cbuild_walk_under( $cbuild_file, cbuild_walk_ticked( $cbuild_match[1] ) ) ) {
				continue;
			}
			$cbuild_listed = array_filter( $cbuild_named, static fn( string $cbuild_name ): bool => str_ends_with( $cbuild_file, $cbuild_name ) );
			if ( array() === $cbuild_listed ) {
				$cbuild_problems[] = "says the diff touches {$cbuild_match[1]} only in " . implode( ', ', $cbuild_named ) . ", and it changes {$cbuild_file}";
			}
		}
	}
	if ( 1 === preg_match( '/\bchanges nothing in ((?:`[^`]+`(?:, | or )?)+)/', $cbuild_sentence, $cbuild_match ) ) {
		foreach ( $cbuild_diff['touched'] as $cbuild_file ) {
			if ( cbuild_walk_under( $cbuild_file, cbuild_walk_ticked( $cbuild_match[1] ) ) ) {
				$cbuild_problems[] = "says the diff changes nothing in {$cbuild_match[1]}, and it changes {$cbuild_file}";
			}
		}
	}
	return $cbuild_problems;
}

/**
 * The count of log lines a walk line says are added, from 1.11.0 on, held to the diff since its base: the release the
 * line's "the diff since" names, else the walk line above it. Null when the diff cannot be read; nothing to say where
 * the line says no count, is from before 1.11.0, or has no base.
 *
 * @param string      $cbuild_line     The walk line.
 * @param string      $cbuild_release  Its release.
 * @param string|null $cbuild_previous The release of the walk line just above it, where there is one.
 * @return array<string>|null
 */
function cbuild_walk_count( string $cbuild_line, string $cbuild_release, ?string $cbuild_previous ): ?array {
	if ( version_compare( $cbuild_release, CBUILD_WALK_COUNTED_FROM, '<' ) || 1 !== preg_match( '/\b(' . implode( '|', array_keys( CBUILD_WALK_NUMBERS ) ) . '|\d+) log lines? (?:is|are) added\b/i', $cbuild_line, $cbuild_said ) ) {
		return array();
	}
	$cbuild_base = 1 === preg_match( '/\b[Tt]he diff since v(\d+\.\d+\.\d+)/', $cbuild_line, $cbuild_since ) ? $cbuild_since[1] : $cbuild_previous;
	if ( null === $cbuild_base ) {
		return array();
	}
	$cbuild_text = cbuild_walk_diff( $cbuild_base, $cbuild_release );
	if ( null === $cbuild_text ) {
		return null;
	}
	$cbuild_word   = strtolower( $cbuild_said[1] );
	$cbuild_number = CBUILD_WALK_NUMBERS[ $cbuild_word ] ?? (int) $cbuild_word;
	$cbuild_logged = cbuild_walk_logged( cbuild_walk_read_diff( $cbuild_text ) );
	if ( count( $cbuild_logged ) === $cbuild_number ) {
		return array();
	}
	$cbuild_files = array_column( $cbuild_logged, 0 );
	return array( 'says ' . strtolower( $cbuild_said[0] ) . ", and the diff since v{$cbuild_base} adds " . count( $cbuild_logged ) . ( array() === $cbuild_files ? '' : ': ' . implode( ', ', $cbuild_files ) ) );
}

/**
 * Every claim of the walk that the diffs show false, as `<file>:<line>: <what>`; null when a diff cannot be read.
 *
 * @param string $cbuild_path The walk.
 * @return array<string>|null
 */
function cbuild_walk_claims( string $cbuild_path ): ?array {
	$cbuild_problems = array();
	$cbuild_previous = null;
	foreach ( (array) file( $cbuild_path, FILE_IGNORE_NEW_LINES ) as $cbuild_index => $cbuild_line ) {
		$cbuild_line = (string) $cbuild_line;
		if ( 1 !== preg_match( '/^- \*\*v(\d+\.\d+\.\d+):\*\*/', $cbuild_line, $cbuild_release ) ) {
			$cbuild_previous = null;
			continue;
		}
		$cbuild_where = $cbuild_path . ':' . ( $cbuild_index + 1 ) . ': v' . $cbuild_release[1] . ' ';
		$cbuild_count = cbuild_walk_count( $cbuild_line, $cbuild_release[1], $cbuild_previous );
		if ( null === $cbuild_count ) {
			return null;
		}
		foreach ( $cbuild_count as $cbuild_problem ) {
			$cbuild_problems[] = $cbuild_where . $cbuild_problem;
		}
		$cbuild_previous = $cbuild_release[1];
		preg_match_all( '/\b[Tt]he diff since v(\d+\.\d+\.\d+) ([^.;]*(?:\.(?=\w)[^.;]*)*)/', $cbuild_line, $cbuild_sentences, PREG_SET_ORDER );
		preg_match_all( '/Each of the (\d+) files added to `src\/` outside the domain since v(\d+\.\d+\.\d+)/', $cbuild_line, $cbuild_counts, PREG_SET_ORDER );
		foreach ( $cbuild_sentences as $cbuild_sentence ) {
			$cbuild_text = cbuild_walk_diff( $cbuild_sentence[1], $cbuild_release[1] );
			if ( null === $cbuild_text ) {
				return null;
			}
			foreach ( cbuild_walk_sentence( $cbuild_sentence[2], cbuild_walk_read_diff( $cbuild_text ) ) as $cbuild_problem ) {
				$cbuild_problems[] = $cbuild_where . $cbuild_problem;
			}
		}
		foreach ( $cbuild_counts as $cbuild_count ) {
			$cbuild_text = cbuild_walk_diff( $cbuild_count[2], $cbuild_release[1] );
			if ( null === $cbuild_text ) {
				return null;
			}
			$cbuild_added = count( array_filter( cbuild_walk_read_diff( $cbuild_text )['added'], static fn( string $cbuild_file ): bool => ! str_starts_with( $cbuild_file, 'src/Domain/' ) ) );
			if ( (int) $cbuild_count[1] !== $cbuild_added ) {
				$cbuild_problems[] = $cbuild_where . "says {$cbuild_count[1]} files were added to src/ outside the domain, and the diff adds {$cbuild_added}";
			}
		}
	}
	return $cbuild_problems;
}

$cbuild_problems = cbuild_walk_claims( (string) ( $argv[1] ?? 'docs/SECURITY.md' ) );
if ( null === $cbuild_problems ) {
	fwrite( STDERR, "A walk line's base or release is not a tag here; fetch the tags (fetch-depth: 0).\n" );
	exit( 2 );
}
foreach ( $cbuild_problems as $cbuild_problem ) {
	echo $cbuild_problem, "\n";
}
