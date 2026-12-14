<?php
/**
 * The types a release's templates say they are given, and the templates that no longer take one.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * D-1611 holds a template to the variables the previous release's caller sets; this holds it to their types (D-1762).
 * A request that began on 1.6.0 passes `check.php` an `int|null $offered`, which 1.7.0's template read as a string,
 * and `spec-tables.php` charts with `read_on` and no `read`, the key 1.7.0's template read.
 *
 * Each template's docblock names what its caller passes (`@var <type> $name`). The previous release's types are the
 * old callers', and this release's template must say it takes each of them:
 *
 * - every member of an old union is a member of the new one (`mixed` takes anything);
 * - an array shape keeps every key the old shape had, each taking the old key's type, and a key the old shape lacked
 *   or left optional is optional (`key?:`) in the new one, so the template reads it with a default;
 * - `list<…>`, `array<…>` and the like take their arguments the same way.
 *
 * The template's code is then held to its docblock by review and by `PreviousTemplatesTest`, which renders it with
 * the old caller's values.
 */
final class TemplateTypes {

	/**
	 * Each template in a release's folder, with the types its docblock gives its variables.
	 *
	 * @param string $root The release's folder.
	 * @return array<string, array<string, string>> By template, from the folder, then by variable (`$name`).
	 */
	public static function of( string $root ): array {
		$root  = rtrim( $root, '/' );
		$types = array();
		if ( ! is_dir( $root . '/templates' ) ) {
			return $types;
		}
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/templates', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() ) {
				continue;
			}
			$declared = self::declared( (string) file_get_contents( $file->getPathname() ) );
			if ( array() !== $declared ) {
				$types[ substr( $file->getPathname(), strlen( $root ) + 1 ) ] = $declared;
			}
		}
		ksort( $types );
		return $types;
	}

	/**
	 * Each variable whose type this release's template no longer takes as the previous release passed it: as
	 * `template: $name takes <new>, not <old>`, or, where the template is there and its `@var` gone, as
	 * `template: $name is no longer declared (@var), where the previous release took <old>`.
	 *
	 * @param string                                $root The release's folder.
	 * @param array<string, array<string, string>> $old  The previous release's types (`of()`).
	 * @return list<string>
	 */
	public static function narrowed( string $root, array $old ): array {
		$root   = rtrim( $root, '/' );
		$now    = self::of( $root );
		$narrow = array();
		foreach ( $old as $template => $variables ) {
			foreach ( $variables as $name => $type ) {
				$new = $now[ $template ][ $name ] ?? null;
				if ( null === $new && is_file( $root . '/' . $template ) ) {
					// The template is there and no longer says it takes the variable: its type can't be held (ALL-H4-6,
					// D-2438). A template that is gone is D-1611's to say.
					$narrow[] = $template . ': ' . $name . ' is no longer declared (@var), where the previous release took ' . $type;
				} elseif ( null !== $new && ! self::takes( self::parse( $new ), self::parse( $type ) ) ) {
					$narrow[] = $template . ': ' . $name . ' takes ' . $new . ', not ' . $type;
				}
			}
		}
		return $narrow;
	}

	/**
	 * The `@var` types of a template's first docblock, by variable.
	 *
	 * @param string $code The template.
	 * @return array<string, string>
	 */
	public static function declared( string $code ): array {
		$types = array();
		if ( 1 !== preg_match( '#/\*\*(.*?)\*/#s', $code, $block ) ) {
			return $types;
		}
		foreach ( explode( "\n", $block[1] ) as $line ) {
			$at = strpos( $line, '@var ' );
			if ( false === $at ) {
				continue;
			}
			$rest = ltrim( substr( $line, $at + 5 ) );
			$type = self::leading( $rest );
			if ( 1 === preg_match( '/^\s*(\$\w+)/', substr( $rest, strlen( $type ) ), $name ) ) {
				$types[ $name[1] ] = preg_replace( '/\s+/', ' ', trim( $type ) ) ?? $type;
			}
		}
		return $types;
	}

	/**
	 * The type at the start of a `@var` line: up to the first space outside brackets that a `$name` follows.
	 *
	 * @param string $rest The line after `@var `.
	 */
	private static function leading( string $rest ): string {
		$depth  = 0;
		$length = strlen( $rest );
		for ( $i = 0; $i < $length; $i++ ) {
			$c      = $rest[ $i ];
			$depth += self::nesting( $c );
			if ( 0 === $depth && ' ' === $c && str_starts_with( ltrim( substr( $rest, $i ) ), '$' ) ) {
				return substr( $rest, 0, $i );
			}
		}
		return $rest;
	}

	/**
	 * A type as a union of members: each an atom (`string`), a generic (`list` with its arguments) or a shape (its
	 * keys, each with its type and whether it is optional).
	 *
	 * @param string $type The type.
	 * @return list<array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}>
	 */
	public static function parse( string $type ): array {
		$type = trim( $type );
		if ( str_starts_with( $type, '?' ) ) {
			$type = substr( $type, 1 ) . '|null';
		}
		$members = array();
		foreach ( self::split( $type, '|' ) as $member ) {
			$members[] = self::member( trim( $member ) );
		}
		return $members;
	}

	/**
	 * One member of a union.
	 *
	 * @param string $member The member's text.
	 * @return array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}
	 */
	private static function member( string $member ): array {
		if ( 1 === preg_match( '/^array\{(.*)\}$/s', $member, $shape ) ) {
			$keys = array();
			foreach ( self::split( $shape[1], ',' ) as $entry ) {
				if ( 1 === preg_match( '/^\s*[\'"]?([\w-]+)[\'"]?(\?)?\s*:\s*(.+)$/s', $entry, $key ) ) {
					$keys[ $key[1] ] = array(
						'type'     => self::parse( $key[3] ),
						'optional' => '?' === $key[2],
					);
				}
			}
			return array( 'kind' => 'shape', 'name' => 'array', 'args' => array(), 'keys' => $keys );
		}
		if ( 1 === preg_match( '/^([\w\\\\-]+)<(.*)>$/s', $member, $generic ) ) {
			return array( 'kind' => 'generic', 'name' => strtolower( $generic[1] ), 'args' => array_map( self::parse( ... ), self::split( $generic[2], ',' ) ), 'keys' => array() );
		}
		return array( 'kind' => 'atom', 'name' => strtolower( ltrim( $member, '\\' ) ), 'args' => array(), 'keys' => array() );
	}

	/**
	 * A text split at a separator outside brackets.
	 *
	 * @param string $text      The text.
	 * @param string $separator One character.
	 * @return list<string>
	 */
	private static function split( string $text, string $separator ): array {
		$parts  = array();
		$depth  = 0;
		$start  = 0;
		$length = strlen( $text );
		for ( $i = 0; $i < $length; $i++ ) {
			$c      = $text[ $i ];
			$depth += self::nesting( $c );
			if ( 0 === $depth && $separator === $c ) {
				$parts[] = substr( $text, $start, $i - $start );
				$start   = $i + 1;
			}
		}
		$parts[] = substr( $text, $start );
		return array_values( array_filter( array_map( 'trim', $parts ), static fn( string $part ): bool => '' !== $part ) );
	}

	/**
	 * Whether a new type takes every value of an old one.
	 *
	 * @param list<array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}> $new The new type.
	 * @param list<array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}> $old The old type.
	 */
	public static function takes( array $new, array $old ): bool {
		foreach ( $old as $was ) {
			$taken = false;
			foreach ( $new as $is ) {
				$taken = $taken || self::memberTakes( $is, $was );
			}
			if ( ! $taken ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether one member of the new type takes one of the old type.
	 *
	 * @param array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>} $is  The new member.
	 * @param array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>} $was The old member.
	 */
	private static function memberTakes( array $is, array $was ): bool {
		if ( 'atom' === $is['kind'] && 'mixed' === $is['name'] ) {
			return true;
		}
		if ( $is['kind'] !== $was['kind'] || $is['name'] !== $was['name'] ) {
			return false;
		}
		if ( 'shape' === $is['kind'] ) {
			return self::shapeTakes( $is['keys'], $was['keys'] );
		}
		if ( count( $is['args'] ) !== count( $was['args'] ) ) {
			return false;
		}
		foreach ( $is['args'] as $i => $arg ) {
			/** @var list<array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}> $arg */
			/** @var list<array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}> $old */
			$old = $was['args'][ $i ];
			if ( ! self::takes( $arg, $old ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether a new array shape takes an old one: each old key kept with a type that takes the old one, optional
	 * where the old was, and each key the old lacked optional.
	 *
	 * @param array<string, array{type: mixed, optional: bool}> $is  The new keys.
	 * @param array<string, array{type: mixed, optional: bool}> $was The old keys.
	 */
	private static function shapeTakes( array $is, array $was ): bool {
		foreach ( $was as $key => $old ) {
			/** @var list<array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}> $before */
			$before = $old['type'];
			$now    = $is[ $key ] ?? null;
			/** @var list<array{kind: string, name: string, args: list<mixed>, keys: array<string, array{type: mixed, optional: bool}>}>|null $after */
			$after = $now['type'] ?? null;
			if ( null === $now || null === $after || ! self::takes( $after, $before ) || ( $old['optional'] && ! $now['optional'] ) ) {
				return false;
			}
		}
		foreach ( $is as $key => $now ) {
			if ( ! isset( $was[ $key ] ) && ! $now['optional'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * How a character moves the depth of brackets a type is read at: up at an opening one, down at a closing one.
	 *
	 * @param string $c The character.
	 */
	private static function nesting( string $c ): int {
		return (int) str_contains( '<{(', $c ) - (int) str_contains( '>})', $c );
	}
}
