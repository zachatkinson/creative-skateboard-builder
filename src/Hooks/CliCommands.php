<?php
/**
 * WP-CLI registration, built when asked.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use Closure;
use CreativeBranding\SkateboardBuilder\Cli\CheckCommand;
use CreativeBranding\SkateboardBuilder\Cli\ReindexCommand;
use CreativeBranding\SkateboardBuilder\Cli\SpecsCommand;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Support\HookGuards;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers `wp cbuild` on a WP-CLI call that may name it (S12-8, D-1113). WP-CLI reads each command's synopsis from
 * its class's docblocks when it is added, so a command is built to be added; a call such as a host's
 * `wp cron event run` each minute builds none of them. In place of 1.6.0's `CliHooks`, removed in 1.15.0 once the
 * previous release's container no longer listed it (D-4119).
 *
 * @since 1.7.0
 */
final class CliCommands implements Hookable {

	/**
	 * The first words of a WP-CLI call that may reach `wp cbuild`: the command, WP-CLI's help, and its `cli` commands,
	 * such as `wp cli has-command`. A call with no words shows the help.
	 *
	 * @since 1.7.0
	 */
	public const array ASKING = array( 'cbuild', 'help', 'cli', '' );

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): SpecsCommand   $specs   Builds `wp cbuild specs`.
	 * @param Closure(): CheckCommand   $check   Builds `wp cbuild check`.
	 * @param Closure(): ReindexCommand $reindex Builds `wp cbuild reindex`.
	 */
	public function __construct( private Closure $specs, private Closure $check, private Closure $reindex ) {}

	/**
	 * Add the commands, where the call may name one.
	 *
	 * @since 1.7.0
	 */
	public function register(): void {
		if ( ! class_exists( WP_CLI::class ) || ! HookGuards::asks( (string) ( WP_CLI::get_runner()->arguments[0] ?? '' ), self::ASKING ) ) {
			return;
		}
		WP_CLI::add_command( 'cbuild specs', ( $this->specs )() );
		WP_CLI::add_command( 'cbuild check', ( $this->check )() );
		WP_CLI::add_command( 'cbuild reindex', ( $this->reindex )() );
	}
}
