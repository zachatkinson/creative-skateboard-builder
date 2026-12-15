<?php
/**
 * Gate 51's scanner (the 1.11.0 audit's S-2, D-3601): PRIVACY.md lists every line the plugin writes to the log, and
 * says where the export's archive stops. 1.11.0 added a log line, the export's (`Service\BilledGraphics`), and the
 * chart editor's of 1.9.0 (`Service\SpecTableEditor`, D-2378) was never listed, so the document named neither; and its
 * Export said nothing of the archive stopping at 1,000 orders. CLAUDE.md asks everything stored in PRIVACY.md.
 *
 * - Each file under src/ that calls the logger (`->log(` or `->hourly(`, the port's two methods) is named in a Log row
 *   of PRIVACY.md's table, by its class in backticks, bare or with its namespace (`BilledGraphics`,
 *   `Service\BilledGraphics`). The logger's adapter, which writes for the others, is left out.
 * - Each file that logs through the routes' boundary, `RouteGuard::failed(` or `RouteGuard::around(` with its mark's
 *   prefix written out, is named in a Log row by its class, or the row names its mark (`graphic_form_<hash>`): a row
 *   naming RouteGuard, which writes the line, does not say which lines it writes for whom (the 1.11.0 audit's NF-1,
 *   D-3640: the plain form's failure line was in no row while RouteGuard was in two).
 * - Where `src/Service/BilledGraphics.php` holds PAGE and PAGES, PRIVACY.md's Export says the archive stops at their
 *   product, written with a thousands comma ("1,000 orders").
 *
 * Prints one problem a line and nothing when all is well.
 *
 * Run: php tools/gate-log-rows.php <PRIVACY.md> <file under src>…
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

const CBUILD_LOG_ROWS_WRITER = 'src/Adapter/WooCommerceLogger.php';

/**
 * The classes PRIVACY.md's Log rows name in backticks, by their last part.
 *
 * @param string $cbuild_privacy The document.
 * @return array<string, true>
 */
function cbuild_log_rows_named( string $cbuild_privacy ): array {
	$cbuild_named = array();
	preg_match_all( '/^\| Log \|.*$/m', $cbuild_privacy, $cbuild_rows );
	foreach ( $cbuild_rows[0] as $cbuild_row ) {
		preg_match_all( '/`(?:[A-Z]\w*\\\\)*([A-Z]\w+)`/', $cbuild_row, $cbuild_classes );
		foreach ( $cbuild_classes[1] as $cbuild_class ) {
			$cbuild_named[ $cbuild_class ] = true;
		}
	}
	return $cbuild_named;
}

/**
 * Every backticked word of PRIVACY.md's Log rows.
 *
 * @param string $cbuild_privacy The document.
 * @return array<string>
 */
function cbuild_log_rows_words( string $cbuild_privacy ): array {
	preg_match_all( '/^\| Log \|.*$/m', $cbuild_privacy, $cbuild_rows );
	preg_match_all( '/`([^`]+)`/', implode( "\n", $cbuild_rows[0] ), $cbuild_words );
	return $cbuild_words[1];
}

/**
 * The problems with a file that logs through RouteGuard: one for each call whose mark no Log row names, where no row
 * names the file's class either. Every call of the file is read, not the first alone (the 1.11.0 audit 2's N2-5,
 * D-3664: a second route guarded in the same file, by another mark, passed unseen).
 *
 * @param string                $cbuild_file  The file.
 * @param string                $cbuild_code  Its code.
 * @param array<string, true>   $cbuild_named The classes the rows name.
 * @param array<string>         $cbuild_words Every backticked word of the rows.
 * @param string                $cbuild_path  PRIVACY.md.
 * @return array<string>
 */
function cbuild_log_rows_guarded( string $cbuild_file, string $cbuild_code, array $cbuild_named, array $cbuild_words, string $cbuild_path ): array {
	$cbuild_class = basename( $cbuild_file, '.php' );
	if ( isset( $cbuild_named[ $cbuild_class ] ) ) {
		return array();
	}
	preg_match_all( "/\\bRouteGuard::(?:failed|around)\\([^;]*?'([a-z][a-z0-9_]*_)'/s", $cbuild_code, $cbuild_marks );
	$cbuild_problems = array();
	foreach ( array_unique( $cbuild_marks[1] ) as $cbuild_mark ) {
		$cbuild_listed = array_filter( $cbuild_words, static fn( string $cbuild_word ): bool => str_starts_with( $cbuild_word, $cbuild_mark ) );
		if ( array() === $cbuild_listed ) {
			$cbuild_problems[] = "{$cbuild_file}: logs through RouteGuard by the mark `{$cbuild_mark}`, and no Log row of {$cbuild_path} names `{$cbuild_class}` or the mark";
		}
	}
	return $cbuild_problems;
}

/**
 * Each problem: a file that logs with no row, and an export cap the Export does not state.
 *
 * @param string        $cbuild_path  PRIVACY.md.
 * @param array<string> $cbuild_files The files under src/.
 * @return array<string>
 */
function cbuild_log_rows( string $cbuild_path, array $cbuild_files ): array {
	$cbuild_privacy  = (string) file_get_contents( $cbuild_path );
	$cbuild_named    = cbuild_log_rows_named( $cbuild_privacy );
	$cbuild_words    = cbuild_log_rows_words( $cbuild_privacy );
	$cbuild_problems = array();
	foreach ( $cbuild_files as $cbuild_file ) {
		if ( CBUILD_LOG_ROWS_WRITER === $cbuild_file || ! str_ends_with( $cbuild_file, '.php' ) ) {
			continue;
		}
		$cbuild_code    = (string) file_get_contents( $cbuild_file );
		$cbuild_problems = array( ...$cbuild_problems, ...cbuild_log_rows_guarded( $cbuild_file, $cbuild_code, $cbuild_named, $cbuild_words, $cbuild_path ) );
		if ( 1 !== preg_match( '/->(?:log|hourly)\(/', $cbuild_code ) ) {
			continue;
		}
		$cbuild_class = basename( $cbuild_file, '.php' );
		if ( ! isset( $cbuild_named[ $cbuild_class ] ) ) {
			$cbuild_problems[] = "{$cbuild_file}: writes to the log, and no Log row of {$cbuild_path} names `{$cbuild_class}`";
		}
	}
	foreach ( $cbuild_files as $cbuild_file ) {
		if ( ! str_ends_with( $cbuild_file, 'src/Service/BilledGraphics.php' ) ) {
			continue;
		}
		$cbuild_code = (string) file_get_contents( $cbuild_file );
		if ( 1 !== preg_match( '/const(?: int)? PAGE = (\d+);/', $cbuild_code, $cbuild_page ) || 1 !== preg_match( '/const(?: int)? PAGES = (\d+);/', $cbuild_code, $cbuild_pages ) ) {
			continue;
		}
		$cbuild_cap = number_format( (int) $cbuild_page[1] * (int) $cbuild_pages[1] );
		if ( 1 !== preg_match( '/^- \*\*Export\.\*\*.*$/m', $cbuild_privacy, $cbuild_export ) || ! str_contains( $cbuild_export[0], "{$cbuild_cap} orders" ) ) {
			$cbuild_problems[] = "{$cbuild_path}: the graphics' Export does not say the archive stops at {$cbuild_cap} orders, as `BilledGraphics` does";
		}
	}
	return $cbuild_problems;
}

foreach ( cbuild_log_rows( (string) ( $argv[1] ?? 'docs/PRIVACY.md' ), array_slice( $argv, 2 ) ) as $cbuild_problem ) {
	echo $cbuild_problem, "\n";
}
