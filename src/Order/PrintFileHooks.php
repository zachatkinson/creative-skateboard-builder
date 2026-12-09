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
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\PrintFiles;
use CreativeBranding\SkateboardBuilder\Service\PrintOutcome;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Order;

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
	 */
	public function __construct( private Closure $files, private Closure $reviews ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.10.0
	 */
	public function register(): void {
		add_action( GraphicApproval::PRINT_JOB, array( $this, 'make' ), 10, 2 );
	}

	/**
	 * Make a line's print file, and note how it went.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order's ID.
	 * @param mixed $item  The line's ID.
	 */
	public function make( mixed $order, mixed $item = 0 ): void {
		$order   = Cast::int( $order );
		$item    = Cast::int( $item );
		$files   = ( $this->files )();
		$outcome = $files->make( $order, $item );
		$found   = wc_get_order( $order );
		$line    = $found instanceof WC_Order ? $found->get_item( $item ) : false;
		$deck    = false === $line ? '' : $line->get_name();
		// Where GD has no room, the note says the file's size and the memory it needs (D-2504).
		$needs = PrintOutcome::NoMemory === $outcome ? $files->needs( $order, $item ) : null;
		$said  = null === $needs ? ReviewWords::printed( $outcome, $deck ) : ReviewWords::noMemory( $deck, $needs['width'], $needs['height'], $needs['megabytes'] );
		( $this->reviews )()->note( $order, $said, false );
	}
}
