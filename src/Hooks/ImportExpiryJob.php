<?php
/**
 * Runs the job that forgets a waiting import at its hour.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The job `Port\ImportExpiry::JOB`: a waiting import forgotten at its hour, wherever Action Scheduler runs (S9-4,
 * D-1584). `ImportHooks` attaches it beside the import's own job, so the container builds nothing more at boot.
 *
 * @since 1.7.0
 */
final class ImportExpiryJob {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): SpecImport $import Builds the import, when the job runs.
	 */
	public function __construct( private Closure $import ) {}

	/**
	 * The job: the import read, which forgets one that waited past its hour, the sender's ID with it. An import
	 * confirmed, put away or replaced since is left as it is.
	 *
	 * @since 1.7.0
	 */
	public function run(): void {
		( $this->import )()->state();
	}
}
