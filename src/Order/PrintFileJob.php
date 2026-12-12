<?php
/**
 * The print file's job: the file made, and how it went noted on the order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\PrintFiles;
use CreativeBranding\SkateboardBuilder\Service\PrintOutcome;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the queue's action does for one line: `PrintFiles` makes the file, and the order is told how it went in a
 * staff note, with the file's size and the memory it needs where GD had no room (D-2504). A job that throws is
 * logged by its class and code, with the order's and the line's IDs and nothing of the shopper's, noted as a file not
 * made, and thrown again, so the queue marks it failed and Site Health counts it (the release audit's UPD-3, D-2835).
 * `PrintFileHooks` held it; a hook holds no logic (COH-P's P-7, D-2985). It stays in this layer for the note's
 * words, which a service may not reach.
 *
 * @since 1.10.0
 */
final class PrintFileJob {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param PrintFiles     $files   Makes the file.
	 * @param GraphicReviews $reviews The orders' graphics, for the note.
	 * @param Logger         $logger  Where a job that threw is said.
	 */
	public function __construct( private PrintFiles $files, private GraphicReviews $reviews, private Logger $logger ) {}

	/**
	 * Make a line's print file, and note how it went.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @throws Throwable What making it threw, once logged and noted.
	 */
	public function run( int $order, int $item ): void {
		$deck = DeckLineName::of( $order, $item );
		try {
			$outcome = $this->files->make( $order, $item );
		} catch ( Throwable $failed ) {
			$this->logger->log(
				Logger::ERROR,
				'A print file\'s job failed; the file was not made.',
				array(
					'class' => $failed::class,
					'code'  => $failed->getCode(),
					'order' => $order,
					'item'  => $item,
				)
			);
			$this->reviews->note( $order, ReviewWords::printed( PrintOutcome::Failed, $deck ), false );
			throw $failed;
		}
		// Where GD has no room, the note says the file's size and the memory it needs (D-2504).
		$needs = PrintOutcome::NoMemory === $outcome ? $this->files->needs( $order, $item ) : null;
		$said  = null === $needs ? ReviewWords::printed( $outcome, $deck ) : ReviewWords::noMemory( $deck, $needs['width'], $needs['height'], $needs['megabytes'] );
		$this->reviews->note( $order, $said, false );
	}
}
