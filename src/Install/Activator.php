<?php
/**
 * Activation.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use Closure;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRunner;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RunResult;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs the migrations, which create the plugin's tables and seed nothing (docs/ROADMAP.md, milestone 1). On a network
 * activation every site gets the same (D-025). Activation is an admin action, so the run is inline, under the lock.
 * Then every part is asked to be read again: a new install has an empty index, and while the plugin was switched off
 * its jobs were cancelled and no save was heard (D-082).
 */
final class Activator {

	/**
	 * Activation hook.
	 *
	 * @since 0.1.0
	 *
	 * @param bool|mixed $networkWide Whether the plugin is being network-activated.
	 */
	public static function activate( $networkWide = false ): void {
		// On a network, the must-use file that keeps a site's or an account's deletion whole (#8, D-220). Where it
		// cannot be written, Site Health says so.
		NetworkFile::ensure();
		if ( is_multisite() && true === $networkWide ) {
			Sites::each( array( self::class, 'site' ) );
			return;
		}
		self::site();
	}

	/**
	 * Activate the current site.
	 *
	 * @since 0.1.0
	 */
	public static function site(): void {
		$result = Plugin::container()->get( MigrationRunner::class )->run();
		// Asked once: up to three information_schema queries a site (the 1.13.0 whole read's W5-14).
		$queue = Sites::hasQueueTables();
		// A run that stopped short asks when it finishes (Hooks\InstallHooks). A site with no queue yet has nowhere to
		// put the job: WooCommerce is missing. It is owed, and asked for on the first request with a queue (D-095).
		if ( in_array( $result, array( RunResult::Finished, RunResult::NotNeeded ), true ) ) {
			self::settle( $queue, Plugin::container()->get( Reindex::class ) );
		}
		// Deactivation cancelled every job, the upkeep's with them: they are queued again (SEC-10, D-1768, D-1773).
		if ( $queue ) {
			Plugin::container()->get( UpkeepOwed::class )->ensure();
			// The graphics' retention too, where any graphic is kept (UPD-1, D-2274).
			Plugin::container()->get( GraphicPurgeOwed::class )->ensure();
			// And the print files approved lines are owed, whose jobs it cancelled too (UPD-3, D-2835).
			Plugin::container()->get( PrintFilesOwed::class )->ensure();
		}
	}

	/**
	 * Ask for the reindex where there is a queue, and leave a mark where there is none. Activated while WooCommerce
	 * is missing, a site has no queue to put the job in; the first request that finds the queue asks and removes
	 * the mark (Hooks\InstallHooks, D-095).
	 *
	 * @since 0.3.0
	 *
	 * @param bool    $queue   Whether the site has its queue.
	 * @param Reindex $reindex What asks for every part to be read again.
	 */
	public static function settle( bool $queue, Reindex $reindex ): void {
		if ( ! $queue ) {
			update_option( Options::REINDEX_OWED, '1', true );
			return;
		}
		// Asked first, then the mark removed: a request that dies between the two asks again, and asking twice starts once.
		$reindex->requestReindex();
		delete_option( Options::REINDEX_OWED );
	}

	/**
	 * Ask for the reindex an activation without a queue could not, once the queue is there (D-095). A site that owes
	 * none spends no query here; one that does looks for the queue's tables until it finds them (S3-9, D-1130).
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Reindex $reindex What asks for every part to be read again, built only when it is owed.
	 */
	public static function settleOwed( Closure $reindex ): void {
		if ( self::owesReindex() && Sites::hasQueueTables() ) {
			self::settle( true, $reindex() );
		}
	}

	/**
	 * Whether a reindex is owed. The mark is an autoloaded option that exists only while one is, looked for among
	 * the options WordPress has already loaded, so a site that owes nothing spends no query finding that out.
	 *
	 * @since 0.3.0
	 */
	public static function owesReindex(): bool {
		return isset( wp_load_alloptions()[ Options::REINDEX_OWED ] );
	}
}
