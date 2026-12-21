<?php
/**
 * Every string the code gives the text domain, translated in every shipped translation, read with no site (D-3991).
 *
 * Make-pot needs WP-CLI in wp-env, so a lane and the pre-commit hook could not tell that a new string had no French
 * until CI's strict i18n check made the POT ("form 0 is not translated", wave 2's run 50908639110). This reads the
 * strings itself: PHP's gettext calls in src/, templates/ and the main and uninstall files through token_get_all, with
 * their context and plural, the scripts' @wordpress/i18n calls in assets/src and each block.json's words, and fails where a string (with its
 * context) has no entry in a languages/*.po, a fuzzy one, or one with a form left empty. That fr_CA is there at all
 * is tools/i18n-check.php's to say (D-233). Seconds, so it runs before every commit.
 *
 * Run: php tools/i18n-strings.php [--list] [<root>]
 *   exits 1 with each finding; with --list it prints them and exits 0, as tools/gates.sh's scanners do (gate 55).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

require_once __DIR__ . '/i18n-lib.php';

const CBUILD_STRINGS_DOMAIN = 'creative-skateboard-builder';

/**
 * Each gettext function: where its text, plural and context are among its arguments, and its domain's place.
 */
const CBUILD_STRINGS_CALLS = array(
	'__'         => array( 0, null, null, 1 ),
	'_e'         => array( 0, null, null, 1 ),
	'esc_html__' => array( 0, null, null, 1 ),
	'esc_html_e' => array( 0, null, null, 1 ),
	'esc_attr__' => array( 0, null, null, 1 ),
	'esc_attr_e' => array( 0, null, null, 1 ),
	'_x'         => array( 0, null, 1, 2 ),
	'_ex'        => array( 0, null, 1, 2 ),
	'esc_html_x' => array( 0, null, 1, 2 ),
	'esc_attr_x' => array( 0, null, 1, 2 ),
	'_n'         => array( 0, 1, null, 3 ),
	'_nx'        => array( 0, 1, 3, 4 ),
	'_n_noop'    => array( 0, 1, null, 2 ),
	'_nx_noop'   => array( 0, 1, 2, 3 ),
);

/**
 * The scripts' calls (@wordpress/i18n): the same places as PHP's.
 */
const CBUILD_STRINGS_SCRIPT_CALLS = array(
	'__'  => array( 0, null, null, 1 ),
	'_x'  => array( 0, null, 1, 2 ),
	'_n'  => array( 0, 1, null, 3 ),
	'_nx' => array( 0, 1, 3, 4 ),
);

/**
 * A PHP string literal's value.
 *
 * @param string $literal The literal, with its quotes.
 */
function cbuild_strings_php_literal( string $literal ): string {
	$inner = substr( $literal, 1, -1 );
	if ( "'" === $literal[0] ) {
		return (string) preg_replace_callback( "/\\\\(['\\\\])/", static fn( array $m ): string => $m[1], $inner );
	}
	return stripcslashes( $inner );
}

/**
 * Each argument of a call as its tokens, from the token after the opening bracket to the closing one.
 *
 * @param array<int, mixed> $tokens The file's tokens.
 * @param int               $open   The opening bracket's index.
 * @return list<list<mixed>>
 */
function cbuild_strings_php_arguments( array $tokens, int $open ): array {
	$arguments = array( array() );
	$depth     = 0;
	$count     = count( $tokens );
	for ( $index = $open + 1; $index < $count; $index++ ) {
		$token = $tokens[ $index ];
		$text  = is_array( $token ) ? $token[1] : $token;
		if ( in_array( $text, array( '(', '[', '{' ), true ) || ( is_array( $token ) && in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
			++$depth;
		} elseif ( in_array( $text, array( ')', ']', '}' ), true ) ) {
			if ( 0 === $depth ) {
				return $arguments;
			}
			--$depth;
		} elseif ( ',' === $text && 0 === $depth ) {
			$arguments[] = array();
			continue;
		}
		$arguments[ count( $arguments ) - 1 ][] = $token;
	}
	return $arguments;
}

/**
 * An argument's string, where it is string literals alone, joined by dots; null otherwise.
 *
 * @param list<mixed> $argument The argument's tokens.
 */
function cbuild_strings_php_value( array $argument ): ?string {
	$value = null;
	foreach ( $argument as $token ) {
		if ( is_array( $token ) && in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
			continue;
		}
		if ( is_array( $token ) && T_CONSTANT_ENCAPSED_STRING === $token[0] ) {
			$value = ( $value ?? '' ) . cbuild_strings_php_literal( $token[1] );
			continue;
		}
		if ( '.' === $token ) {
			continue;
		}
		return null;
	}
	return $value;
}

/**
 * The text domain's strings a PHP file gives gettext.
 *
 * @param string $file The file.
 * @param string $name Its name, for the finding.
 * @return list<array{ctx: string, id: string, plural: ?string, at: string}>
 */
function cbuild_strings_php( string $file, string $name ): array {
	$tokens = token_get_all( (string) file_get_contents( $file ) ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- a tool reading a local file.
	$found  = array();
	$count  = count( $tokens );
	$before = null;
	foreach ( $tokens as $index => $token ) {
		if ( ! is_array( $token ) || in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
			if ( ! is_array( $token ) || T_WHITESPACE !== $token[0] ) {
				$before = $token;
			}
			continue;
		}
		$called = ltrim( $token[1], '\\' );
		$member = is_array( $before ) && in_array( $before[0], array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST ), true );
		$before = $token;
		if ( ! in_array( $token[0], array( T_STRING, T_NAME_FULLY_QUALIFIED ), true ) || $member || ! isset( CBUILD_STRINGS_CALLS[ $called ] ) ) {
			continue;
		}
		$open = $index + 1;
		while ( $open < $count && is_array( $tokens[ $open ] ) && T_WHITESPACE === $tokens[ $open ][0] ) {
			++$open;
		}
		if ( $open >= $count || '(' !== $tokens[ $open ] ) {
			continue;
		}
		$arguments = array_map( 'cbuild_strings_php_value', cbuild_strings_php_arguments( $tokens, $open ) );
		$entry     = cbuild_strings_entry( CBUILD_STRINGS_CALLS[ $called ], $arguments, $name . ':' . $token[2] );
		if ( null !== $entry ) {
			$found[] = $entry;
		}
	}
	return $found;
}

/**
 * A call's string, where its domain is the plugin's and its text a literal.
 *
 * @param array{0: int, 1: ?int, 2: ?int, 3: int} $places    Where its text, plural, context and domain are.
 * @param list<?string>                           $arguments Its arguments' values, null where not literals.
 * @param string                                  $at        Where it is.
 * @return array{ctx: string, id: string, plural: ?string, at: string}|null
 */
function cbuild_strings_entry( array $places, array $arguments, string $at ): ?array {
	[ $text, $plural, $context, $domain ] = $places;
	if ( CBUILD_STRINGS_DOMAIN !== ( $arguments[ $domain ] ?? null ) || null === ( $arguments[ $text ] ?? null ) || '' === $arguments[ $text ] ) {
		return null;
	}
	return array(
		'ctx'    => null === $context ? '' : (string) ( $arguments[ $context ] ?? '' ),
		'id'     => $arguments[ $text ],
		'plural' => null === $plural ? null : ( $arguments[ $plural ] ?? null ),
		'at'     => $at,
	);
}

/**
 * A script's string literal's value: its escapes read as JavaScript reads them.
 *
 * @param string $inner The literal, without its quotes.
 */
function cbuild_strings_script_literal( string $inner ): string {
	return (string) preg_replace_callback(
		'/\\\\(u\{([0-9A-Fa-f]+)\}|u([0-9A-Fa-f]{4})|x([0-9A-Fa-f]{2})|.)/s',
		static function ( array $m ): string {
			$hex = ( $m[2] ?? '' ) . ( $m[3] ?? '' ) . ( $m[4] ?? '' );
			if ( '' !== $hex ) {
				return mb_chr( (int) hexdec( $hex ), 'UTF-8' );
			}
			return array(
				'n' => "\n",
				't' => "\t",
				'r' => "\r",
				'0' => "\0",
			)[ $m[1] ] ?? $m[1];
		},
		$inner
	);
}

/**
 * The text domain's strings a script gives @wordpress/i18n: each call's arguments split at the commas outside its
 * strings and brackets, and each argument read where it is string literals alone, joined by `+`.
 *
 * @param string $file The file.
 * @param string $name Its name, for the finding.
 * @return list<array{ctx: string, id: string, plural: ?string, at: string}>
 */
function cbuild_strings_script( string $file, string $name ): array {
	$code    = (string) file_get_contents( $file ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- a tool reading a local file.
	$found   = array();
	$literal = '(?:\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"|`(?:[^`\\\\$]|\\\\.)*`)';
	preg_match_all( '/(?<![\w.$])(__|_x|_nx|_n)\s*\(/', $code, $calls, PREG_OFFSET_CAPTURE );
	foreach ( $calls[0] as $index => $call ) {
		$at        = $call[1] + strlen( $call[0] );
		$arguments = array( '' );
		$depth     = 0;
		$length    = strlen( $code );
		while ( $at < $length ) {
			$char = $code[ $at ];
			if ( 1 === preg_match( '/\G' . $literal . '/', $code, $m, 0, $at ) ) {
				$arguments[ count( $arguments ) - 1 ] .= $m[0];
				$at                                   += strlen( $m[0] );
				continue;
			}
			if ( str_contains( '([{', $char ) ) {
				++$depth;
			} elseif ( str_contains( ')]}', $char ) ) {
				if ( 0 === $depth ) {
					break;
				}
				--$depth;
			} elseif ( ',' === $char && 0 === $depth ) {
				$arguments[] = '';
				++$at;
				continue;
			}
			$arguments[ count( $arguments ) - 1 ] .= $char;
			++$at;
		}
		$values = array_map(
			static function ( string $argument ) use ( $literal ): ?string {
				$argument = trim( $argument );
				if ( 1 !== preg_match( '/^' . $literal . '(\s*\+\s*' . $literal . ')*$/s', $argument ) ) {
					return null;
				}
				preg_match_all( '/' . $literal . '/s', $argument, $parts );
				return implode( '', array_map( static fn( string $part ): string => cbuild_strings_script_literal( substr( $part, 1, -1 ) ), $parts[0] ) );
			},
			$arguments
		);
		$line   = substr_count( $code, "\n", 0, $call[1] ) + 1;
		$entry  = cbuild_strings_entry( CBUILD_STRINGS_SCRIPT_CALLS[ $calls[1][ $index ][0] ], $values, $name . ':' . $line );
		if ( null !== $entry ) {
			$found[] = $entry;
		}
	}
	return $found;
}

/**
 * The files under a folder whose names end so, sorted.
 *
 * @param string $folder The folder.
 * @param string $end    The end of their names.
 * @return list<string>
 */
function cbuild_strings_files( string $folder, string $end ): array {
	if ( ! is_dir( $folder ) ) {
		return array();
	}
	$files = array();
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		$path = (string) $file;
		if ( str_ends_with( $path, $end ) && ! str_ends_with( $path, '.d.ts' ) ) {
			$files[] = $path;
		}
	}
	sort( $files );
	return $files;
}

$cbuild_list    = in_array( '--list', $argv, true );
$cbuild_root    = rtrim( array_values( array_diff( array_slice( $argv, 1 ), array( '--list' ) ) )[0] ?? dirname( __DIR__ ), '/' );
$cbuild_strings = array();
$cbuild_php     = array_merge(
	array_filter( array( $cbuild_root . '/creative-skateboard-builder.php', $cbuild_root . '/uninstall.php' ), 'is_file' ),
	cbuild_strings_files( $cbuild_root . '/src', '.php' ),
	cbuild_strings_files( $cbuild_root . '/templates', '.php' )
);
foreach ( $cbuild_php as $cbuild_file ) {
	array_push( $cbuild_strings, ...cbuild_strings_php( $cbuild_file, substr( $cbuild_file, strlen( $cbuild_root ) + 1 ) ) );
}
foreach ( array_merge( cbuild_strings_files( $cbuild_root . '/assets/src', '.ts' ), cbuild_strings_files( $cbuild_root . '/assets/src', '.tsx' ) ) as $cbuild_file ) {
	array_push( $cbuild_strings, ...cbuild_strings_script( $cbuild_file, substr( $cbuild_file, strlen( $cbuild_root ) + 1 ) ) );
}
// A block's own words, as make-pot reads them from its block.json, each with the context it gives them.
foreach ( cbuild_strings_files( $cbuild_root . '/assets/src', 'block.json' ) as $cbuild_file ) {
	$cbuild_block = json_decode( (string) file_get_contents( $cbuild_file ), true ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- a tool reading a local file.
	$cbuild_name  = substr( $cbuild_file, strlen( $cbuild_root ) + 1 );
	if ( ! is_array( $cbuild_block ) || CBUILD_STRINGS_DOMAIN !== ( $cbuild_block['textdomain'] ?? null ) ) {
		continue;
	}
	foreach ( array( 'title', 'description' ) as $cbuild_field ) {
		if ( is_string( $cbuild_block[ $cbuild_field ] ?? null ) && '' !== $cbuild_block[ $cbuild_field ] ) {
			$cbuild_strings[] = array(
				'ctx'    => 'block ' . $cbuild_field,
				'id'     => $cbuild_block[ $cbuild_field ],
				'plural' => null,
				'at'     => $cbuild_name,
			);
		}
	}
	foreach ( is_array( $cbuild_block['keywords'] ?? null ) ? $cbuild_block['keywords'] : array() as $cbuild_keyword ) {
		$cbuild_strings[] = array(
			'ctx'    => 'block keyword',
			'id'     => (string) $cbuild_keyword,
			'plural' => null,
			'at'     => $cbuild_name,
		);
	}
}

$cbuild_found    = glob( $cbuild_root . '/languages/*.po' );
$cbuild_pos      = false === $cbuild_found ? array() : $cbuild_found;
$cbuild_problems = array();
foreach ( $cbuild_pos as $cbuild_po ) {
	$cbuild_entries = cbuild_po_entries( $cbuild_po );
	$cbuild_forms   = 1 === preg_match( '/nplurals\s*=\s*(\d+)/', (string) file_get_contents( $cbuild_po ), $cbuild_m ) ? (int) $cbuild_m[1] : 2; // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- a tool reading a local file.
	$cbuild_said    = array();
	foreach ( $cbuild_strings as $cbuild_string ) {
		$cbuild_key = $cbuild_string['ctx'] . "\4" . $cbuild_string['id'];
		if ( isset( $cbuild_said[ $cbuild_key ] ) ) {
			continue;
		}
		$cbuild_entry = $cbuild_entries[ $cbuild_key ] ?? null;
		$cbuild_need  = null === $cbuild_string['plural'] ? 1 : $cbuild_forms;
		$cbuild_full  = null !== $cbuild_entry && ! $cbuild_entry['fuzzy'];
		for ( $cbuild_form = 0; $cbuild_full && $cbuild_form < $cbuild_need; $cbuild_form++ ) {
			$cbuild_full = '' !== ( $cbuild_entry['strs'][ $cbuild_form ] ?? '' );
		}
		if ( ! $cbuild_full ) {
			$cbuild_said[ $cbuild_key ] = true;
			$cbuild_what                = null === $cbuild_entry ? 'has no entry' : ( $cbuild_entry['fuzzy'] ? 'is fuzzy' : 'is not translated in every form' );
			$cbuild_problems[]          = substr( $cbuild_po, strlen( $cbuild_root ) + 1 ) . ': "' . $cbuild_string['id'] . '"' . ( '' === $cbuild_string['ctx'] ? '' : ' (context "' . $cbuild_string['ctx'] . '")' ) . ' ' . $cbuild_what . ', given at ' . $cbuild_string['at'];
		}
	}
}
foreach ( $cbuild_problems as $cbuild_problem ) {
	echo $cbuild_problem, "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a command-line tool's report.
}
exit( $cbuild_list || array() === $cbuild_problems ? 0 : 1 );
