<?php
/**
 * When a request queues the migrations, runs them itself, or is the queued job.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\Reindex;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rules Hooks\InstallHooks runs the migrations by, given whether the request may run them itself (InlineRule,
 * which reads WordPress's request), so Infection reaches them (the 1.9.0 audit's ALL-H4-1, D-2324). The runner is built
 * at the first ask, and not at all where the store says the schema is current (S12-8, D-1113).
 *
 * @since 1.9.0
 */
final class MigrationTurns {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param MigrationRunner|Closure(): MigrationRunner $runner  The runner, or what builds it.
	 * @param Closure(): Reindex                         $reindex Builds what asks for every part to be read again.
	 * @param MigrationStore|null                        $store   Where the schema's version is read without a runner;
	 *                                                           none, and the runner reads it.
	 */
	public function __construct( private MigrationRunner|Closure $runner, private Closure $reindex, private ?MigrationStore $store = null ) {}

	/**
	 * On every request that may not run the migrations itself: queue the job, once. After a failure nothing is queued
	 * until the wait has passed; the runner has already scheduled that attempt.
	 *
	 * @since 1.9.0
	 *
	 * @param bool $inline Whether this request may run them itself.
	 */
	public function onRequest( bool $inline ): void {
		if ( ! $inline && $this->behind() && $this->runner()->due() ) {
			$this->runner()->queue();
		}
	}

	/**
	 * On an admin page, for a user who may: run the migrations now, within a short budget, so a long one does not hold
	 * a manager's every admin page. The job takes the rest.
	 *
	 * @since 1.9.0
	 *
	 * @param bool $inline Whether this request may run them itself.
	 */
	public function onAdmin( bool $inline ): void {
		if ( $inline && $this->behind() ) {
			$this->finished( $this->runner()->run( MigrationRunner::INLINE_BUDGET ) );
		}
	}

	/**
	 * The queued job: run within the budget, and queue again if there is more.
	 *
	 * @since 1.9.0
	 */
	public function job(): void {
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
	 * After a run that brought the schema up to date, every part is read again: an upgrade arrives with no activation,
	 * and the version before may have had no index, or have read a spec differently.
	 *
	 * @param RunResult $result How the run ended.
	 */
	private function finished( RunResult $result ): void {
		if ( RunResult::Finished === $result ) {
			( $this->reindex )()->requestReindex();
		}
	}
}
