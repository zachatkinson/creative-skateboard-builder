<?php
/**
 * The orders' flags, in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\ApprovalMarks;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;

/**
 * Records each order marked, in the order asked, and answers the list from what a test sets.
 */
final class MarkedOrders implements ApprovalMarks, GraphicsToApprove {

	/**
	 * The orders marked, in the order asked.
	 *
	 * @var list<int>
	 */
	public array $marked = array();

	/**
	 * What `orders()` answers.
	 *
	 * @var list<array{order: int, number: string, edit: string, placed: \DateTimeImmutable|null, decks: list<string>}>
	 */
	public array $waiting = array();

	public function mark( int $order ): void {
		$this->marked[] = $order;
	}

	public function count(): int {
		return count( $this->waiting );
	}

	public function orders( int $most ): array {
		return array_slice( $this->waiting, 0, $most );
	}
}
