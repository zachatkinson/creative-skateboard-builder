<?php
/**
 * What a command's flags ask.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cli;

use function WP_CLI\Utils\get_flag_value;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's commands' flags, read through WP-CLI's own `get_flag_value()`: a switch such as `--background` or
 * `--dry-run`, and `--format`, a table unless another is asked (the 1.13.0 whole read's W6-15, D-3920).
 *
 * @since 1.13.0
 */
final class Flags {

	/**
	 * Whether a switch is on: given, and not false, which WP-CLI reads `--no-<flag>` as.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $assoc The command's flags.
	 * @param string               $flag  The switch's name.
	 */
	public static function on( array $assoc, string $flag ): bool {
		return false !== get_flag_value( $assoc, $flag, false );
	}

	/**
	 * The format asked for, `table` where none is.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $assoc The command's flags.
	 */
	public static function format( array $assoc ): string {
		$format = get_flag_value( $assoc, 'format', 'table' );
		return is_string( $format ) ? $format : 'table';
	}
}
