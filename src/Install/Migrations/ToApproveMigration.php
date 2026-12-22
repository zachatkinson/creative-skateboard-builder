<?php
/**
 * Marks each order placed before 1.14.0 whose graphic waits for staff.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Support\PluginException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.14.0 an order with a graphic waiting for staff carries `_cbuild_graphic_to_approve`, which the Overview and
 * the Orders list read (#391, D-4070). An order placed before it has none, so this step marks it. No query lists
 * every deck line's review; the graphics' records list the orders still going that hold each graphic (D-2507), so the
 * step reads them a page at a time and marks each order from its lines, as a review does. An order marked twice is
 * written once, and run again the step writes nothing. 1.13.0 reads no such meta, so a rollback changes nothing.
 *
 * @since 1.14.0
 */
final class ToApproveMigration implements Migration {

	/**
	 * How many graphics' records a run reads.
	 *
	 * @since 1.14.0
	 */
	public const int PAGE = 50;

	/**
	 * Writes an order's flag, given by the container's additions (D-208); null where 1.13.0's container, which binds no
	 * such port, built the step during the update's own request.
	 *
	 * @var GraphicsToApprove|null
	 */
	private ?GraphicsToApprove $approve = null;

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param GraphicStore $graphics The graphics' records.
	 */
	public function __construct( private GraphicStore $graphics ) {}

	/**
	 * The step, with what writes an order's flag. Called by the container's additions (D-208).
	 *
	 * @since 1.14.0
	 *
	 * @param GraphicsToApprove $approve Writes an order's flag.
	 */
	public function withApprove( GraphicsToApprove $approve ): self {
		$this->approve = $approve;
		return $this;
	}

	/**
	 * The key.
	 *
	 * @since 1.14.0
	 */
	public function key(): string {
		return 'to_approve_1';
	}

	/**
	 * Mark the orders of one page of the records, from where the run before stopped.
	 *
	 * @since 1.14.0
	 *
	 * @param Cursor $cursor How many records the runs before read, or the start.
	 * @throws PluginException Where the step was built without its writer, so the runner tries it again later.
	 */
	public function run( Cursor $cursor ): Cursor {
		if ( null === $this->approve ) {
			// The runner records the step failed and tries it again later, on a request this release's container serves.
			throw new PluginException( 'The step was built without its writer; it runs on a later request.' );
		}
		$from = is_int( $cursor->position ) ? $cursor->position : 0;
		$page = $this->graphics->page( $from, self::PAGE );
		// The first order as well as those still going: the mark reads the order again, so a settled one is cleared.
		$orders = array();
		foreach ( $page->graphics as $graphic ) {
			array_push( $orders, $graphic->order, ...$graphic->orders );
		}
		foreach ( array_diff( array_unique( $orders ), array( 0 ) ) as $order ) {
			$this->approve->mark( $order );
		}
		return self::PAGE === $page->read() ? Cursor::at( $from + self::PAGE ) : Cursor::done();
	}
}
