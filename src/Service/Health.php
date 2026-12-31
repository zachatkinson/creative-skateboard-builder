<?php
/**
 * What Site Health says of the plugin.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the specs index is up to date, and whether background work has failed (spec: Resilience, failures are
 * found). It reads the reindex's saved place and asks the queue two questions; it reads no part, so Site Health's
 * page and its weekly check cost next to nothing.
 *
 * @since 0.3.0
 */
final class Health {

	/**
	 * How bad: Site Health's own three words.
	 */
	public const string GOOD        = 'good';
	public const string RECOMMENDED = 'recommended';
	public const string CRITICAL    = 'critical';

	/**
	 * What the index's test finds.
	 */
	public const string INDEX_CURRENT  = 'index_current';
	public const string INDEX_BUILDING = 'index_building';
	public const string INDEX_STALLED  = 'index_stalled';
	public const string INDEX_FAILED   = 'index_failed';

	/**
	 * What the jobs' test finds.
	 */
	public const string JOBS_FINE      = 'jobs_fine';
	public const string JOBS_FAILED    = 'jobs_failed';
	public const string IMPORT_FAILED  = 'import_failed';
	public const string IMPORT_STALLED = 'import_stalled';

	/**
	 * What the Catalogue check's verdict can say.
	 */
	public const string CHECK_CLEAR  = 'check_clear';
	public const string CHECK_FOUND  = 'check_found';
	public const string CHECK_LAYERS = 'check_layers';

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param ReindexStore $reindex The reindex's place.
	 * @param Queue        $queue   The background queue.
	 * @param ImportStore  $import  The import in hand.
	 */
	public function __construct( private ReindexStore $reindex, private Queue $queue, private ImportStore $import ) {}

	/**
	 * Whether the index is up to date.
	 *
	 * A reindex that stopped after its failures leaves parts with what they held before: critical, since the
	 * builder then offers by old figures. One that is under way is fine. One that is under way with no action of
	 * its own pending or running has lost its job, and waits to be asked for again.
	 *
	 * @since 0.3.0
	 *
	 * @return array{status: string, code: string, parts: int}
	 */
	public function index(): array {
		$state = ReindexState::fromArray( $this->reindex->load() );
		$parts = $state->parts ?? 0;
		if ( null === $state || ReindexState::DONE === $state->phase ) {
			return self::verdict( self::GOOD, self::INDEX_CURRENT, $parts );
		}
		if ( ReindexState::FAILED === $state->phase ) {
			return self::verdict( self::CRITICAL, self::INDEX_FAILED, $parts );
		}
		if ( $this->queue->isPending( IndexJobs::JOB_REINDEX ) ) {
			return self::verdict( self::GOOD, self::INDEX_BUILDING, $parts );
		}
		return self::verdict( self::RECOMMENDED, self::INDEX_STALLED, $parts );
	}

	/**
	 * Whether any of the plugin's background work has failed or stopped.
	 *
	 * A job that failed before the last reindex finished is not counted: that reindex read every part again. An
	 * import catches its own failures, so its actions end well and its state says what happened: stopped after its
	 * failures, or still marked running with no action left to run it.
	 *
	 * @since 0.3.0
	 *
	 * @return array{status: string, code: string, failed: int}
	 */
	public function jobs(): array {
		$work   = ( new FailedWork( $this->reindex, $this->queue, $this->import ) )->read();
		$failed = $work['failed'];
		$import = $work['import'];
		$code   = self::JOBS_FINE;
		if ( $failed > 0 ) {
			$code = self::JOBS_FAILED;
		} elseif ( ImportState::FAILED === $import?->status ) {
			$code = self::IMPORT_FAILED;
		} elseif ( ImportState::RUNNING === $import?->status && ! $this->queue->isPending( SpecImport::JOB ) ) {
			$code = self::IMPORT_STALLED;
		}
		return array(
			'status' => self::JOBS_FINE === $code ? self::GOOD : self::RECOMMENDED,
			'code'   => $code,
			'failed' => $failed,
		);
	}

	/**
	 * What the Catalogue check found, for Site Health: the things to fix, as `ThingsToFix::among()` has them, counted as the
	 * Catalogue check counts them (D-1168), and parts with no layer image counted apart, by part (D-211).
	 *
	 * @since 0.3.0
	 * @since 1.7.0 Background work that failed is counted, as on the Catalogue check.
	 *
	 * @param list<CheckFinding> $found The check's findings.
	 * @return array{status: string, code: string, findings: int, parts: int, layers: int}
	 */
	public static function catalogue( array $found ): array {
		$fixes    = ThingsToFix::among( $found );
		$parts    = FindingParts::count( array_filter( $fixes, static fn( CheckFinding $finding ): bool => $finding->part > 0 ) );
		$layers   = FindingParts::count( array_filter( $found, static fn( CheckFinding $finding ): bool => CatalogueCheck::LAYER_MISSING === $finding->code ) );
		$findings = count( $fixes );
		$code     = self::CHECK_CLEAR;
		if ( $findings > 0 ) {
			$code = self::CHECK_FOUND;
		} elseif ( $layers > 0 ) {
			$code = self::CHECK_LAYERS;
		}
		return array(
			'status'   => self::CHECK_CLEAR === $code ? self::GOOD : self::RECOMMENDED,
			'code'     => $code,
			'findings' => $findings,
			'parts'    => $parts,
			'layers'   => $layers,
		);
	}

	/**
	 * The moment failed jobs count from, as `FailedWork::since()` says.
	 *
	 * @since 0.3.0
	 * @api No code calls it since 1.6.0's `CatalogueCheck`; 1.15.0's container still lists it among this service's
	 *      members (`tests/Fixtures/previous-release/services.json`), since its code calls a `since()` on another
	 *      object (`tools/upgrade/calls.php`, D-1271), and `PreviousContainerTest` holds that list (D-208). It goes in
	 *      1.17.0 if 1.16.0's list no longer names it (W2-14, D-3929).
	 *
	 * @deprecated 1.7.0 Use `FailedWork::since()`.
	 *
	 * @param ReindexState|null $reindex The reindex's state.
	 * @return int A UTC timestamp, 0 for the beginning.
	 */
	public static function since( ?ReindexState $reindex ): int {
		return FailedWork::since( $reindex );
	}

	/**
	 * The index's verdict.
	 *
	 * @param string $status How bad.
	 * @param string $code   What was found.
	 * @param int    $parts  The parts the last reindex has read.
	 * @return array{status: string, code: string, parts: int}
	 */
	private static function verdict( string $status, string $code, int $parts ): array {
		return array(
			'status' => $status,
			'code'   => $code,
			'parts'  => $parts,
		);
	}
}
