<?php
/**
 * The install and upgrade hooks.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Install\Migrations\InlineRule;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRunner;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RunResult;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Install\Uninstaller;
use CreativeBranding\SkateboardBuilder\Install\Sites;
use CreativeBranding\SkateboardBuilder\Install\Activator;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where migrations run when `cbuild_db_version` is behind (D-022): inline on `admin_init` where
 * the InlineRule allows it; everywhere else one
 * `cbuild_migrate` job is queued on `init`, and runs the migrations off the request. Also the `cbuild_migrate` action
 * itself, and `wpmu_drop_tables` for a deleted network site (D-025).
 */
final class InstallHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 *
	 * @param MigrationRunner|Closure(): MigrationRunner $runner  The migration runner, or from 1.7.0 what builds it when the
	 *                                                           schema is behind (S12-8, D-1113).
	 * @param InlineRule                                 $inline  Whether this request may run migrations itself.
	 * @param Closure(): Reindex                         $reindex Builds what asks for every part to be read again.
	 * @param MigrationStore|null                        $store   From 1.7.0, where the schema's version is read, so a
	 *                                                           request whose schema is current builds no runner. The
	 *                                                           previous release's container gives none, and the runner
	 *                                                           reads it.
	 */
	public function __construct( private MigrationRunner|Closure $runner, private InlineRule $inline, private Closure $reindex, private ?MigrationStore $store = null ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 0.1.0
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'queueWhenBehind' ) );
		add_action( 'init', array( $this, 'askWhenOwed' ) );
		add_action( 'admin_init', array( $this, 'runWhenBehind' ) );
		add_action( Options::JOB_MIGRATE, array( $this, 'runJob' ) );
		add_filter( 'wpmu_drop_tables', array( Uninstaller::class, 'siteTables' ) );
		add_action( 'admin_init', array( $this, 'networkFile' ) );
	}

	/**
	 * On a network, in wp-admin: write the must-use file where it is missing or out of date, as after an update (#8,
	 * D-220), for a network admin alone and never on admin-ajax.php, so no visitor's request writes a file that runs
	 * (Cowork's 0.8.0 review, F5; D-226). Nothing on a single site, and no read of the file for anyone else.
	 *
	 * @since 0.8.0
	 */
	public function networkFile(): void {
		if ( ! is_multisite() || wp_doing_ajax() || ! current_user_can( 'manage_network_plugins' ) ) {
			return;
		}
		NetworkFile::ensure();
	}

	/**
	 * On every request that cannot run the migrations itself: queue the job, once. After a failure nothing is queued
	 * until the wait has passed; the runner has already scheduled that attempt.
	 *
	 * @since 0.1.0
	 */
	public function queueWhenBehind(): void {
		if ( ! $this->inline->allows() && $this->behind() && $this->runner()->due() ) {
			$this->runner()->queue();
		}
	}

	/**
	 * On every request: ask for the reindex an activation without a queue could not (D-095). A site that owes none
	 * spends no query here; one that does looks for the queue's tables until it finds them.
	 *
	 * @since 0.3.0
	 */
	public function askWhenOwed(): void {
		if ( Activator::owesReindex() && Sites::hasQueueTables() ) {
			Activator::settle( true, ( $this->reindex )() );
		}
	}

	/**
	 * On an admin page, for a user who may: run the migrations now.
	 *
	 * @since 0.1.0
	 */
	public function runWhenBehind(): void {
		if ( $this->inline->allows() && $this->behind() ) {
			// A short budget: a long migration must not hold a manager's every admin page. The job takes the rest.
			$this->finished( $this->runner()->run( MigrationRunner::INLINE_BUDGET ) );
		}
	}

	/**
	 * The queued job: run within the budget, and queue again if there is more.
	 *
	 * @since 0.1.0
	 */
	public function runJob(): void {
		$this->finished( $this->runner()->run( MigrationRunner::BUDGET, true ) );
	}

	/**
	 * Whether the stored schema is behind the code's, read without building the runner where the store was given.
	 */
	private function behind(): bool {
		return null === $this->store ? $this->runner()->needed() : MigrationRunner::behind( $this->store );
	}

	/**
	 * The runner, built at the first ask.
	 */
	private function runner(): MigrationRunner {
		if ( $this->runner instanceof Closure ) {
			$this->runner = ( $this->runner )();
		}
		return $this->runner;
	}

	/**
	 * After a run that brought the schema up to date, every part is read again: an upgrade arrives with no
	 * activation, and the version before may have had no index, or have read a spec differently.
	 *
	 * @param RunResult $result How the run ended.
	 */
	private function finished( RunResult $result ): void {
		if ( RunResult::Finished === $result ) {
			( $this->reindex )()->requestReindex();
		}
	}
}
