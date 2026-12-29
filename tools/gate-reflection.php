<?php
/**
 * Gate 48's scanner (the 1.11.0 release audit's T-1, D-3588): a test that reaches a member of the plugin's that is not
 * public, by `ReflectionMethod`, `ReflectionProperty`, `ReflectionClassConstant` or `Closure::bind()` into a plugin
 * class, tests what the class keeps to itself, and holds a private shape in place. A test asks through the public path;
 * where none exists, `tools/reflection-allowed.txt` lists the reach with its decision.
 *
 * Each reach whose class is named (`X::class`, through the file's `use` lines) and whose member is a literal is judged
 * by the member's declaration in `src/`: a public one passes, as does any class outside the plugin's namespace. A reach
 * the scanner cannot name, its class or its member in a variable, is listed too, so nothing passes unread. Prints one
 * problem a line: the reach, then any entry of the list that no longer matches; prints nothing when all is well.
 *
 * Run: php tools/gate-reflection.php tests tools/reflection-allowed.txt
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

const CBUILD_REFLECTION_PLUGIN = 'CreativeBranding\\SkateboardBuilder\\';

/**
 * A file's code without its comments.
 *
 * @param string $cbuild_source The file's text.
 * @return string
 */
function cbuild_reflection_code( string $cbuild_source ): string {
	$cbuild_code = '';
	foreach ( PhpToken::tokenize( $cbuild_source ) as $cbuild_token ) {
		$cbuild_code .= $cbuild_token->is( array( T_COMMENT, T_DOC_COMMENT ) ) ? str_repeat( "\n", substr_count( $cbuild_token->text, "\n" ) ) : $cbuild_token->text;
	}
	return $cbuild_code;
}

/**
 * A class name as the file names it, in full: through its `use` lines, or its own namespace.
 *
 * @param string $cbuild_name The name written, such as `Cards` or `\Foo\Bar`.
 * @param string $cbuild_code The file's code.
 * @return string
 */
function cbuild_reflection_class( string $cbuild_name, string $cbuild_code ): string {
	if ( str_starts_with( $cbuild_name, '\\' ) ) {
		return ltrim( $cbuild_name, '\\' );
	}
	$cbuild_head = strstr( $cbuild_name, '\\', true );
	$cbuild_head = false === $cbuild_head ? $cbuild_name : $cbuild_head;
	if ( 1 === preg_match( '/^use\s+([\w\\\\]+)\s+as\s+' . preg_quote( $cbuild_head, '/' ) . '\s*;/m', $cbuild_code, $cbuild_found )
		|| 1 === preg_match( '/^use\s+((?:[\w\\\\]*\\\\)?' . preg_quote( $cbuild_head, '/' ) . ')\s*;/m', $cbuild_code, $cbuild_found ) ) {
		return $cbuild_found[1] . substr( $cbuild_name, strlen( $cbuild_head ) );
	}
	$cbuild_namespace = 1 === preg_match( '/^namespace\s+([\w\\\\]+)\s*;/m', $cbuild_code, $cbuild_found ) ? $cbuild_found[1] . '\\' : '';
	return $cbuild_namespace . $cbuild_name;
}

/**
 * How a member of a plugin class is declared: 'public', another visibility, or '' where the class's own file does not
 * declare it (a file not found, or the member inherited or a trait's).
 *
 * @param string $cbuild_class  The class, in full.
 * @param string $cbuild_kind   Method, Property or ClassConstant.
 * @param string $cbuild_member The member.
 * @return string
 */
function cbuild_reflection_visibility( string $cbuild_class, string $cbuild_kind, string $cbuild_member ): string {
	$cbuild_file = 'src/' . str_replace( '\\', '/', substr( $cbuild_class, strlen( CBUILD_REFLECTION_PLUGIN ) ) ) . '.php';
	if ( ! is_file( $cbuild_file ) ) {
		return '';
	}
	$cbuild_code   = cbuild_reflection_code( (string) file_get_contents( $cbuild_file ) );
	$cbuild_member = preg_quote( $cbuild_member, '/' );
	$cbuild_shape  = array(
		'Method'        => '/(?:^|[\s;{}])((?:(?:public|protected|private|static|final|abstract)\s+)*)function\s+&?' . $cbuild_member . '\s*\(/',
		'Property'      => '/(?:^|[\s,(])((?:(?:public|protected|private|static|readonly|var)\s+)+)(?:[?\w\\\\|&]+\s+)?\$' . $cbuild_member . '\b/',
		'ClassConstant' => '/(?:^|[\s;{}])((?:(?:public|protected|private|final)\s+)*)const\s+(?:[?\w\\\\|]+\s+)?' . $cbuild_member . '\s*=/',
	);
	if ( 1 !== preg_match( $cbuild_shape[ $cbuild_kind ], $cbuild_code, $cbuild_found ) ) {
		return '';
	}
	if ( 1 === preg_match( '/\b(private|protected)\b/', $cbuild_found[1], $cbuild_visible ) ) {
		return $cbuild_visible[1];
	}
	return 'public';
}

$cbuild_root    = $argv[1] ?? 'tests';
$cbuild_allowed = $argv[2] ?? 'tools/reflection-allowed.txt';
if ( ! is_dir( $cbuild_root ) ) {
	return;
}
$cbuild_listed = array();
foreach ( is_file( $cbuild_allowed ) ? (array) file( $cbuild_allowed, FILE_IGNORE_NEW_LINES ) : array() as $cbuild_line ) {
	$cbuild_line = (string) $cbuild_line;
	if ( '' === trim( $cbuild_line ) || str_starts_with( $cbuild_line, '#' ) ) {
		continue;
	}
	if ( 1 !== preg_match( '/^(\S+) D-\d+ \S/', $cbuild_line, $cbuild_found ) ) {
		echo $cbuild_allowed . ': an entry without its decision and reason: ' . $cbuild_line . "\n";
		continue;
	}
	$cbuild_listed[ $cbuild_found[1] ] = false;
}

$cbuild_reach = '/new\s+\\\\?Reflection(Method|Property|ClassConstant)\(\s*([^,()]+?)\s*,\s*([^)]+?)\s*\)|Closure::bind\((?:[^;]*?),\s*([\\\\\w]+)::class\s*\)|(\$\w+)->(?:getConstructor\(\s*\)|getMethod\(\s*\'(\w+)\'\s*\))\s*\??->invoke(?:Args)?\(/';
$cbuild_files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cbuild_root, FilesystemIterator::SKIP_DOTS ) );
$cbuild_paths = array();
foreach ( $cbuild_files as $cbuild_file ) {
	$cbuild_path = str_replace( '\\', '/', (string) $cbuild_file );
	if ( $cbuild_file instanceof SplFileInfo && $cbuild_file->isFile() && str_ends_with( $cbuild_path, '.php' ) && 1 !== preg_match( '~/(Fixtures|vendor|node_modules)/~', $cbuild_path ) ) {
		$cbuild_paths[] = $cbuild_path;
	}
}
sort( $cbuild_paths );
$cbuild_said = array();
foreach ( $cbuild_paths as $cbuild_path ) {
	$cbuild_code = cbuild_reflection_code( (string) file_get_contents( $cbuild_path ) );
	preg_match_all( $cbuild_reach, $cbuild_code, $cbuild_reaches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	foreach ( $cbuild_reaches as $cbuild_found ) {
		$cbuild_at = substr_count( substr( $cbuild_code, 0, $cbuild_found[0][1] ), "\n" ) + 1;
		if ( isset( $cbuild_found[5] ) && '' !== $cbuild_found[5][0] ) {
			// A method or a constructor called through the class's reflection (the 1.14.0 audit's TDOM-C4): named where
			// the variable is the file's `new ReflectionClass( X::class )`, else by the variable, so it is listed.
			$cbuild_kind   = 'Invoke';
			$cbuild_class  = 1 === preg_match( '/' . preg_quote( $cbuild_found[5][0], '/' ) . '\s*=\s*new\s+\\\\?ReflectionClass\(\s*([\\\\\w]+)::class\s*\)/', $cbuild_code, $cbuild_named ) ? cbuild_reflection_class( $cbuild_named[1], $cbuild_code ) : $cbuild_found[5][0];
			$cbuild_member = isset( $cbuild_found[6] ) && '' !== $cbuild_found[6][0] ? $cbuild_found[6][0] : '__construct';
		} elseif ( isset( $cbuild_found[4] ) && '' !== $cbuild_found[4][0] ) {
			$cbuild_kind   = 'Scope';
			$cbuild_class  = cbuild_reflection_class( $cbuild_found[4][0], $cbuild_code );
			$cbuild_member = '*';
		} else {
			$cbuild_kind   = $cbuild_found[1][0];
			$cbuild_owner  = $cbuild_found[2][0];
			$cbuild_class  = 1 === preg_match( '/^([\\\\\w]+)::class$/', $cbuild_owner, $cbuild_named ) ? cbuild_reflection_class( $cbuild_named[1], $cbuild_code ) : $cbuild_owner;
			$cbuild_member = 1 === preg_match( '/^\'(\w+)\'$/', $cbuild_found[3][0], $cbuild_named ) ? $cbuild_named[1] : $cbuild_found[3][0];
		}
		// A class named in full: one outside the plugin, or the tests' own, is not the plugin's to keep.
		$cbuild_known = 1 === preg_match( '/^[\\\\\w]+$/', $cbuild_class );
		if ( $cbuild_known && ( ! str_starts_with( $cbuild_class, CBUILD_REFLECTION_PLUGIN ) || str_starts_with( $cbuild_class, CBUILD_REFLECTION_PLUGIN . 'Tests\\' ) ) ) {
			continue;
		}
		// A constructor is read for its parameters, which the container's and the contracts' tests compare.
		if ( '__construct' === $cbuild_member && 'Invoke' !== $cbuild_kind ) {
			continue;
		}
		$cbuild_named = $cbuild_known && 1 === preg_match( '/^\w+$/', $cbuild_member );
		if ( $cbuild_named && 'Scope' !== $cbuild_kind && 'public' === cbuild_reflection_visibility( $cbuild_class, 'Invoke' === $cbuild_kind ? 'Method' : $cbuild_kind, $cbuild_member ) ) {
			continue;
		}
		$cbuild_short = str_starts_with( $cbuild_class, CBUILD_REFLECTION_PLUGIN ) ? substr( $cbuild_class, strlen( CBUILD_REFLECTION_PLUGIN ) ) : $cbuild_class;
		$cbuild_key   = $cbuild_path . ':' . $cbuild_short . '::' . $cbuild_member;
		if ( array_key_exists( $cbuild_key, $cbuild_listed ) ) {
			$cbuild_listed[ $cbuild_key ] = true;
			continue;
		}
		$cbuild_said[] = $cbuild_path . ':' . $cbuild_at . ': ' . ( array( 'Scope' => 'Closure::bind() into ', 'Invoke' => 'a reflected call of ' )[ $cbuild_kind ] ?? 'Reflection' . $cbuild_kind . ' on ' ) . $cbuild_short . '::' . $cbuild_member . ' (' . $cbuild_key . ')';
	}
}
foreach ( array_unique( $cbuild_said ) as $cbuild_line ) {
	echo $cbuild_line . "\n";
}
foreach ( $cbuild_listed as $cbuild_key => $cbuild_used ) {
	if ( ! $cbuild_used ) {
		echo $cbuild_allowed . ': ' . $cbuild_key . " is listed, but no test reaches it any more; take it off\n";
	}
}
