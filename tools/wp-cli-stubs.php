<?php
/**
 * WP-CLI symbols the plugin uses, for PHPStan. The php-stubs WP-CLI package has no build for WordPress 7
 * stubs (see CLAUDE.md), so the few calls the plugin makes are declared by hand.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

// phpcs:ignoreFile -- declarations only.

namespace {
class WP_CLI {
	/**
	 * @param string               $name     Command name.
	 * @param callable|object|string $callable Handler.
	 * @param array<string, mixed> $args     Registration args.
	 */
	public static function add_command( string $name, $callable, array $args = array() ): bool {
		return true;
	}

	public static function get_runner(): \WP_CLI\Runner {
		return new \WP_CLI\Runner();
	}

	public static function log( string $message ): void {}

	public static function line( string $message = '' ): void {}

	public static function success( string $message ): void {}

	public static function warning( string $message ): void {}

	/**
	 * @param string               $question Question.
	 * @param array<string, mixed> $assoc    Flags; `yes` skips the question.
	 */
	public static function confirm( string $question, array $assoc = array() ): void {}

	/**
	 * @param string|\WP_Error $message Message.
	 * @param bool|int         $exit    Exit.
	 * @return never
	 */
	public static function error( $message, $exit = true ): void {
		exit( 1 );
	}
}
}

namespace WP_CLI {
/**
 * WP-CLI's runner. Its `arguments` are private and read through `__get()`.
 *
 * @property-read list<string> $arguments The call's positional arguments.
 */
class Runner {
	public function __get( string $key ): mixed {
		return null;
	}
}
}

namespace WP_CLI\Utils {

/**
 * @param string                           $format Format.
 * @param array<int, array<string, mixed>> $items  Rows.
 * @param string[]|string                  $fields Fields.
 */
function format_items( string $format, array $items, $fields ): void {}

/**
 * @param array<string, mixed> $assoc_args Flags.
 * @param string               $flag       Flag.
 * @param mixed                $default    What a flag not given reads as.
 */
function get_flag_value( array $assoc_args, string $flag, mixed $default = null ): mixed {}
}
