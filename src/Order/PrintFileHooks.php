<?php
/**
 * The print file's background job.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\PrintFiles;
use CreativeBranding\SkateboardBuilder\Service\PrintsOwed;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Action Scheduler runs the job an approval queues, wherever its queue runs (D-2207); the order's note says how it went,
 * for staff alone.
 *
 * @since 1.10.0
 */
final class PrintFileHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): PrintFiles     $files   Makes the file.
	 * @param Closure(): GraphicReviews $reviews The orders' graphics, for the note.
	 * @param Closure(): PrintsOwed     $owed    Queues the job again for the approved lines with no file (D-2835).
	 * @param Closure(): Logger         $logger  Where a job that threw is said (D-2835).
	 */
	public function __construct( private Closure $files, private Closure $reviews, private Closure $owed, private Closure $logger ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.10.0
	 */
	public function register(): void {
		add_action( GraphicApproval::PRINT_JOB, array( $this, 'make' ), 10, 2 );
		add_action( GraphicLineKeys::OWED, array( $this, 'owed' ), 10, 1 );
	}

	/**
	 * Queue the print job again for each approved line with no print file, as each activation asks (the release
	 * audit's UPD-3, D-2835).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $from How many graphics an earlier run read.
	 */
	public function owed( mixed $from = 0 ): void {
		( $this->owed )()->run( Cast::int( $from ) );
	}

	/**
	 * Make a line's print file, and note how it went (`PrintFileJob::run()`, COH-P's P-7, D-2985).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order's ID.
	 * @param mixed $item  The line's ID.
	 * @throws Throwable What making it threw, once logged and noted.
	 */
	public function make( mixed $order, mixed $item = 0 ): void {
		( new PrintFileJob( ( $this->files )(), ( $this->reviews )(), ( $this->logger )() ) )->run( Cast::int( $order ), Cast::int( $item ) );
	}
}
