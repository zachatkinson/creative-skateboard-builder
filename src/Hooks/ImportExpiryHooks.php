<?php
/**
 * Runs the job that forgets a waiting import at its hour.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A waiting import is forgotten wherever Action Scheduler runs, so this fires on any request (S9-4, D-1584).
 *
 * @since 1.7.0
 */
final class ImportExpiryHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): SpecImport $import Builds the import, when the job runs.
	 */
	public function __construct( private Closure $import ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.7.0
	 */
	public function register(): void {
		add_action( ImportExpiry::JOB, array( $this, 'run' ), 10, 0 );
	}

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
