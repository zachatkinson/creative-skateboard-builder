<?php
/**
 * Gate 32's scanner (the 1.6.0 audit's S9-6; D-1253): every issue a test's exemption cites, so the gate can ask
 * whether it is still open. A flaky test is fixed, or quarantined with an issue the same day (CLAUDE.md: Tests), and a
 * quarantine whose issue is closed never ends: it checks nothing and says it does, as axe's `target-size` was left out
 * of a variation's Part specs for #22 a fortnight after #22 closed.
 *
 * An exemption is a statement that leaves a check out: a constant named `QUARANTINED` or `EXEMPT…` (the rules a call
 * of axe() leaves out are given so), Playwright's or Vitest's `skip`, `fixme`, `fail` and `todo`, and PHPUnit's
 * `markTestSkipped()` and `markTestIncomplete()`, called on `$this->` or `self::` (D-2310). Its text is the statement
 * itself, up to its closing bracket, and the comment lines just above it. It is a quarantine when that text says so ("quarantined", `QUARANTINED`), and a
 * quarantine's issues are what it cites: `#` and a number, which a colour (`#fff`, `#000000`) is not. A skip for what
 * a browser cannot do is no quarantine, though its comment may cite the change that found it.
 *
 * Prints one cited issue a line, as `<number> <file>:<line>`; prints nothing when no quarantine cites one.
 *
 * Run: php tools/gate-exempts.php tests
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

const CBUILD_EXEMPTS_STATEMENT = '/\b(?:QUARANTINED|EXEMPT[A-Z_]*)\s*[=:]|\b(?:test|it|describe)(?:\.describe)?\.(?:skip|fixme|fail|todo)\s*\(|(?:->|::)\s*markTest(?:Skipped|Incomplete)\s*\(/';
const CBUILD_EXEMPTS_ISSUE     = '/(?<![\w&#\/])#(\d{1,5})(?![\w])/';
const CBUILD_EXEMPTS_COMMENT   = '/^\s*(?:\/\/|\/\*|\*|#(?!\d))/';

$cbuild_dir = $argv[1] ?? '';
if ( ! is_dir( $cbuild_dir ) ) {
	exit( 0 );
}
$cbuild_paths = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cbuild_dir, FilesystemIterator::SKIP_DOTS ) ) as $cbuild_file ) {
	if ( $cbuild_file instanceof SplFileInfo && in_array( $cbuild_file->getExtension(), array( 'ts', 'tsx', 'mts', 'js', 'mjs', 'php' ), true ) && ! str_contains( $cbuild_file->getPathname(), '/Fixtures/' ) ) {
		$cbuild_paths[] = $cbuild_file->getPathname();
	}
}
sort( $cbuild_paths );
foreach ( $cbuild_paths as $cbuild_path ) {
	$cbuild_lines = explode( "\n", (string) file_get_contents( $cbuild_path ) );
	foreach ( $cbuild_lines as $cbuild_index => $cbuild_line ) {
		if ( 1 !== preg_match( CBUILD_EXEMPTS_STATEMENT, $cbuild_line ) || 1 === preg_match( CBUILD_EXEMPTS_COMMENT, $cbuild_line ) ) {
			continue;
		}
		// The statement, to the bracket that closes what it opens, or to its semicolon: 40 lines at most.
		$cbuild_text  = '';
		$cbuild_depth = 0;
		$cbuild_count = count( $cbuild_lines );
		for ( $cbuild_at = $cbuild_index; $cbuild_at < $cbuild_count && $cbuild_at < $cbuild_index + 40; ++$cbuild_at ) {
			$cbuild_text  .= $cbuild_lines[ $cbuild_at ] . "\n";
			$cbuild_depth += substr_count( $cbuild_lines[ $cbuild_at ], '(' ) + substr_count( $cbuild_lines[ $cbuild_at ], '[' ) - substr_count( $cbuild_lines[ $cbuild_at ], ')' ) - substr_count( $cbuild_lines[ $cbuild_at ], ']' );
			if ( $cbuild_depth <= 0 && ( str_contains( $cbuild_lines[ $cbuild_at ], ';' ) || str_contains( $cbuild_lines[ $cbuild_at ], ')' ) || str_contains( $cbuild_lines[ $cbuild_at ], ']' ) ) ) {
				break;
			}
		}
		// The comment lines just above it.
		for ( $cbuild_at = $cbuild_index - 1; $cbuild_at >= 0 && 1 === preg_match( CBUILD_EXEMPTS_COMMENT, $cbuild_lines[ $cbuild_at ] ); --$cbuild_at ) {
			$cbuild_text = $cbuild_lines[ $cbuild_at ] . "\n" . $cbuild_text;
		}
		// A quarantine says so; a skip for what a browser cannot do may cite the change that found it, and is no quarantine.
		if ( 1 === preg_match( '/quarantin/i', $cbuild_text ) && preg_match_all( CBUILD_EXEMPTS_ISSUE, $cbuild_text, $cbuild_found ) ) {
			foreach ( array_unique( $cbuild_found[1] ) as $cbuild_issue ) {
				echo $cbuild_issue . ' ' . $cbuild_path . ':' . ( $cbuild_index + 1 ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
			}
		}
	}
}
