<?php
/**
 * A row of docs/HOOKS.md with the detail section its link names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * D-3696: a table row of docs/HOOKS.md keeps a short summary and links to a "Detail of" section under its table, so a
 * test that reads what a row names reads the row and that section as one text.
 */
final class HooksRow {

	/**
	 * The first line that starts with a prefix, then the detail section its `[Detail](#anchor)` link names, joined
	 * with spaces on one line; an empty string where no line starts with it.
	 *
	 * @param string $hooks  docs/HOOKS.md.
	 * @param string $prefix How the row starts.
	 */
	public static function of( string $hooks, string $prefix ): string {
		$lines = explode( "\n", $hooks );
		foreach ( $lines as $at => $line ) {
			if ( ! str_starts_with( $line, $prefix ) ) {
				continue;
			}
			$text = $line;
			if ( 1 === preg_match( '/\[Detail\]\(#([^)]+)\)/', $line, $link ) ) {
				$text .= ' ' . self::section( $lines, $link[1], $at );
			}
			return $text;
		}
		return '';
	}

	/**
	 * The lines under the heading whose anchor this is, up to the next heading.
	 *
	 * @param string[] $lines  The file's lines.
	 * @param string   $anchor The heading's anchor.
	 * @param int      $from   Where to start looking.
	 */
	private static function section( array $lines, string $anchor, int $from ): string {
		$count = count( $lines );
		for ( $at = $from; $at < $count; $at++ ) {
			if ( 1 !== preg_match( '/^#{1,6} /', $lines[ $at ] ) ) {
				continue;
			}
			$slug = (string) preg_replace( '/\s/', '-', strtolower( (string) preg_replace( '/[^\w\s-]/', '', ltrim( $lines[ $at ], "# \t" ) ) ) );
			if ( $slug !== $anchor ) {
				continue;
			}
			$body = array();
			for ( $next = $at + 1; $next < $count && 1 !== preg_match( '/^#{1,6} /', $lines[ $next ] ); $next++ ) {
				$body[] = $lines[ $next ];
			}
			return (string) preg_replace( '/\s+/', ' ', implode( ' ', $body ) );
		}
		return '';
	}
}
